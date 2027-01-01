<?php

namespace App\Services\Reports;

use App\Enumeration\ReservedAccountHead;
use App\Enumeration\TransactionType;
use App\Enumeration\VoucherType;
use App\Models\ReturnsManagement\SalesReturn;
use App\Models\Sales\SaleOrder;
use App\Models\Sales\Service\Service;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesGrossProfit
{
    public function build(?int $branchId, string $from, string $to): array
    {
        $postings = $this->journalLines($branchId)
            ->leftJoin('sales_returns as r', function ($join) {
                $join->on('r.sister_concern_id', '=', 'v.sister_concern_id')
                    ->whereNull('r.deleted_at')
                    ->where(fn ($join) => $join->on('r.return_voucher_id', '=', 'v.id')
                        ->orOn('r.replacement_voucher_id', '=', 'v.id'));
            })
            ->leftJoin('sale_orders as s', fn ($join) => $join->on('s.id', '=', 'v.sale_order_id')
                ->on('s.sister_concern_id', '=', 'v.sister_concern_id'))
            ->leftJoin('services as service', fn ($join) => $join->on('service.id', '=', 'v.service_id')
                ->on('service.sister_concern_id', '=', 'v.sister_concern_id'))
            ->leftJoin('suppliers as customer', 'customer.id', '=', DB::raw('COALESCE(r.customer_id, s.customer_id, service.customer_id)'))
            ->where(fn ($query) => $query->whereNotNull('r.id')->orWhereNotNull('s.id')->orWhereNotNull('service.id'))
            ->whereBetween('t.date', [$from, $to])
            ->orderBy('t.date')->orderBy('t.id')
            ->get([
                't.date', 'v.sister_concern_id as branch', 's.id as sale_id', 'r.id as return_id', 'service.id as service_id',
                's.order_no', 'r.return_no', 'service.service_no', 'customer.name as customer',
                'h.reserved_id as account', 't.transaction_type', 't.amount',
            ]);

        $orders = SaleOrder::withTrashed()->whereIntegerInRaw('id', $postings->pluck('sale_id')->filter()->unique()->all())
            ->with([
                'saleOrderItems' => fn ($items) => $items->orderBy('id'),
                'saleOrderItems.product' => fn ($products) => $products->withTrashed()->select('id', 'name'),
                'serviceItems' => fn ($items) => $items->orderBy('id'),
                'packageCheckout',
            ])->get()->keyBy('id');

        $entries = $postings->groupBy(function ($line) {
            $type = $line->return_id ? 'return' : ($line->sale_id ? 'sale' : 'service');

            return self::key($type, $line->branch, $line->date, $line->return_id ?? $line->sale_id ?? $line->service_id);
        })->map(function (Collection $journal) use ($orders) {
            $first = $journal->first();
            $type = $first->return_id ? 'return' : ($first->sale_id ? 'sale' : 'service');
            $order = $type === 'sale' ? $orders->get($first->sale_id) : null;
            $amounts = ['product_revenue' => 0, 'service_revenue' => 0, 'adjustment' => 0, 'cost' => 0];
            $hasCost = false;
            $hasServiceRevenue = false;
            foreach ($journal as $line) {
                $amount = (int) round((float) $line->amount * 100)
                    * ((int) $line->transaction_type === TransactionType::$CREDIT ? 1 : -1);
                switch ((int) $line->account) {
                    case ReservedAccountHead::SALES_REVENUE:
                        $amounts['product_revenue'] += $amount;
                        break;
                    case ReservedAccountHead::SERVICE_REVENUE:
                        $amounts['service_revenue'] += $amount;
                        $hasServiceRevenue = true;
                        break;
                    case ReservedAccountHead::COST_OF_GOODS_SOLD:
                        $amounts['cost'] -= $amount;
                        $hasCost = true;
                        break;
                    default:
                        $amounts['adjustment'] += $amount;
                }
            }

            $net = $amounts['product_revenue'] + $amounts['service_revenue'] + $amounts['adjustment'];

            return $amounts + [
                'type' => $type, 'branch' => $first->branch, 'date' => $first->date, 'return_id' => $first->return_id,
                'reference' => $first->return_no ?? $first->order_no ?? $first->service_no,
                'customer' => $first->customer, 'order' => $order, 'net' => $net, 'profit' => $net - $amounts['cost'],
                'partial' => (!$hasCost && ($order?->saleOrderItems->contains(fn ($item) => $item->unit_price > 0)
                        || ($order?->saleOrderItems->isNotEmpty() && $amounts['product_revenue'] > 0)))
                    || ($order?->serviceItems->contains(fn ($item) => $item->line_total > 0) && !$hasServiceRevenue),
            ];
        });

        // A later/earlier posting is not missing; it belongs to its own accounting period.
        $unposted = SaleOrder::query()->whereReportBranch('sale_orders.sister_concern_id', $branchId)
            ->whereBetween('sale_orders.date', [$from, $to])->whereNotIn('sale_orders.status', [0, 1, 4])
            ->whereNotExists($this->journalLines($branchId)->selectRaw('1')
                ->whereColumn('v.sale_order_id', 'sale_orders.id')
                ->whereColumn('v.sister_concern_id', 'sale_orders.sister_concern_id'))
            ->with('customer:id,name')->get(['id', 'sister_concern_id', 'date', 'order_no', 'customer_id']);
        foreach ($unposted as $order) {
            $date = $order->getRawOriginal('date');
            $entries->put(self::key('sale', $order->sister_concern_id, $date, $order->id),
                $this->unposted('sale', $order->sister_concern_id, $date, $order->order_no, $order->customer?->name, $order));
        }

        $unpostedServices = Service::query()->whereReportBranch('services.sister_concern_id', $branchId)
            ->whereBetween('services.date', [$from, $to])->whereIn('services.status', [4, 5])->where('service_charge', '>', 0)
            ->whereNotExists($this->journalLines($branchId)->selectRaw('1')
                ->whereColumn('v.service_id', 'services.id')
                ->whereColumn('v.sister_concern_id', 'services.sister_concern_id'))
            ->with('customer:id,name')->get();
        foreach ($unpostedServices as $service) {
            $entries->put(self::key('service', $service->sister_concern_id, $service->date, $service->id),
                $this->unposted('service', $service->sister_concern_id, $service->date, $service->service_no, $service->customer?->name));
        }

        $this->flagMissingReturns($entries, $branchId, $from, $to);

        return [
            'entries' => $entries->sortBy('date'),
            'profit' => $entries->sum('profit'),
            'partial' => $entries->contains('partial', true),
        ];
    }

    public static function key(string $type, int $branch, string $date, int $id): string
    {
        return "{$type}:{$branch}:{$date}:{$id}";
    }

    private function unposted(string $type, int $branch, string $date, string $reference, ?string $customer, ?SaleOrder $order = null): array
    {
        return [
            'type' => $type, 'branch' => $branch, 'date' => $date, 'reference' => $reference,
            'customer' => $customer, 'order' => $order, 'product_revenue' => 0, 'service_revenue' => 0,
            'adjustment' => 0, 'cost' => 0, 'net' => 0, 'profit' => null, 'partial' => true,
        ];
    }

    private function flagMissingReturns(Collection $entries, ?int $branchId, string $from, string $to): void
    {
        $postedReturns = $entries->filter(fn ($entry) => $entry['type'] === 'return')->groupBy('return_id', true);
        $returns = SalesReturn::query()->whereReportBranch('sister_concern_id', $branchId)
            ->where('status', 2)->where(fn ($query) => $query->whereBetween('date', [$from, $to])
                ->orWhereIntegerInRaw('id', $postedReturns->keys()->all()))
            ->with('customer:id,name')->get();
        $voucherIds = $returns->flatMap(fn ($return) => [$return->return_voucher_id, $return->replacement_voucher_id])
            ->filter()->unique()->all();
        $postedVouchers = $this->journalLines($branchId)->whereIntegerInRaw('v.id', $voucherIds)
            ->distinct()->pluck('v.sister_concern_id', 'v.id');

        foreach ($returns as $return) {
            $missingReturn = ($return->return_voucher_id || $return->total_return_amount > $return->return_deduction)
                && $postedVouchers->get($return->return_voucher_id ?? 0) != $return->sister_concern_id;
            $missingReplacement = ($return->replacement_voucher_id || $return->total_replacement_amount > 0)
                && $postedVouchers->get($return->replacement_voucher_id ?? 0) != $return->sister_concern_id;
            if (!$missingReturn && !$missingReplacement) {
                continue;
            }

            $related = $postedReturns->get($return->id, collect());
            foreach ($related as $key => $entry) {
                $entry['partial'] = true;
                $entries->put($key, $entry);
            }
            if ($related->isEmpty()) {
                $entries->put(self::key('return', $return->sister_concern_id, $return->date, $return->id),
                    $this->unposted('return', $return->sister_concern_id, $return->date, $return->return_no, $return->customer?->name));
            }
        }
    }

    public function byItem(Collection $entries): Collection
    {
        return $entries->filter(fn ($entry) => $entry['profit'] !== null)
            ->groupBy(fn ($entry) => $entry['order'] ? 'sale:'.$entry['order']->id : $entry['type'])
            ->flatMap(function (Collection $postings) {
                $entry = $postings->first();
                foreach (['product_revenue', 'service_revenue', 'adjustment', 'cost', 'net'] as $field) {
                    $entry[$field] = $postings->sum($field);
                }

                return $this->itemRows($entry);
            })
            ->groupBy('key')->map(function (Collection $rows) {
                $item = $rows->first();
                $item['quantity'] = $item['quantity'] === null ? null : $rows->sum('quantity');
                $item['net'] = $rows->sum('net');
                $item['cost'] = $rows->sum('cost');
                $item['profit'] = $item['net'] - $item['cost'];

                return $item;
            })->sortByDesc('profit')->values();
    }

    private function itemRows(array $entry): Collection
    {
        if ($entry['type'] !== 'sale') {
            $label = $entry['type'] === 'return' ? 'Sales returns / replacements' : 'Standalone services';

            return collect([[
                'key' => $entry['type'], 'name' => $label, 'quantity' => null,
                'net' => $entry['net'], 'cost' => $entry['cost'],
            ]]);
        }

        $order = $entry['order'];
        $products = $order->saleOrderItems->map(fn ($item) => [
            'key' => 'product:'.$item->product_id, 'name' => $item->product?->name ?? 'Product #'.$item->product_id,
            'quantity' => $item->quantity, 'weight' => max(0, $item->quantity * $item->selling_price),
            'cost_weight' => max(0, $item->quantity * $item->unit_price),
        ]);
        if ($order->packageCheckout?->lines) {
            $componentCosts = $order->saleOrderItems->filter(fn ($item) => $item->checkout_line_no !== null)
                ->groupBy('checkout_line_no')->map(fn ($items) => $items->sum(fn ($item) => $item->quantity * $item->unit_price));
            $products = collect($order->packageCheckout->lines)->map(fn ($line, $index) => [
                'key' => 'product:'.$line['product_id'], 'name' => $line['name'], 'quantity' => $line['quantity'],
                'weight' => max(0, $line['quantity'] * $line['unit_price'] - ($line['discount_total'] ?? 0)),
                'cost_weight' => $componentCosts->get($index, 0),
            ]);
        }
        $services = $order->serviceItems->map(fn ($item) => [
            'key' => 'service:'.$item->service_catalog_item_id.':'.$item->service_name,
            'name' => $item->service_name, 'quantity' => $item->quantity,
            'weight' => max(0, $item->line_total), 'cost_weight' => $products->isEmpty() ? max(0, $item->line_total) : 0,
        ]);
        $revenues = $this->allocate($products, 'weight', $entry['product_revenue'])
            ->concat($this->allocate($services, 'weight', $entry['service_revenue']));
        $lines = $products->concat($services)->values();
        $adjustments = $this->allocate($lines, 'weight', $entry['adjustment']);
        $costs = $this->allocate($lines, 'cost_weight', $entry['cost']);
        $rows = $lines->map(fn ($line, $index) => [
            'key' => $line['key'], 'name' => $line['name'], 'quantity' => $line['quantity'],
            'net' => $revenues[$index] + $adjustments[$index], 'cost' => $costs[$index],
        ]);

        $remainingNet = $entry['net'] - $rows->sum('net');
        $remainingCost = $entry['cost'] - $rows->sum('cost');
        if ($remainingNet !== 0 || $remainingCost !== 0) {
            $rows->push([
                'key' => 'unallocated', 'name' => 'Posted amounts without item allocation', 'quantity' => null,
                'net' => $remainingNet, 'cost' => $remainingCost,
            ]);
        }

        return $rows;
    }

    private function allocate(Collection $lines, string $field, int $amount): Collection
    {
        $total = $lines->sum($field);
        $running = $allocated = 0;

        return $lines->values()->map(function ($line) use ($field, $amount, $total, &$running, &$allocated) {
            $running += $line[$field];
            $share = $total > 0 ? (int) round($amount * ($running / $total)) : 0;
            $difference = $share - $allocated;
            $allocated = $share;

            return $difference;
        });
    }

    private function journalLines(?int $branchId): Builder
    {
        return DB::table('vouchers as v')
            ->join('transactions as t', fn ($join) => $join->on('t.voucher_id', '=', 'v.id')
                ->on('t.sister_concern_id', '=', 'v.sister_concern_id'))
            ->join('account_heads as h', 'h.id', '=', 't.account_head_id')
            ->whereReportBranch('v.sister_concern_id', $branchId)
            ->whereNull('v.deleted_at')->whereNull('t.deleted_at')
            ->where('v.voucher_type', VoucherType::$JOURNAL_VOUCHER)
            ->whereIn('t.transaction_type', [TransactionType::$DEBIT, TransactionType::$CREDIT])
            ->whereIn('h.reserved_id', [
                ReservedAccountHead::SALES_REVENUE, ReservedAccountHead::SERVICE_REVENUE,
                ReservedAccountHead::SALES_DISCOUNT, ReservedAccountHead::SALES_RETURN, ReservedAccountHead::COST_OF_GOODS_SOLD,
            ]);
    }
}
