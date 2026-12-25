<?php

namespace App\Services\Reports;

use App\Enumeration\InventoryLogType;
use App\Enumeration\ReservedAccountHead;
use App\Enumeration\TransactionType;
use App\Models\Inventory\Inventory;
use App\Models\Inventory\InventoryLog;
use App\Models\Settings\Product;
use App\Models\Settings\ProductPriceHistory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BranchTopSheet
{
    public function build(?int $branchId, string $from, string $to): array
    {
        $inTypes = InventoryLogType::inTypes();
        $logs = InventoryLog::query()
            ->when($branchId !== null, fn ($query) => $query->where('sister_concern_id', $branchId))
            ->whereIn('type', [...$inTypes, ...InventoryLogType::outTypes()]);

        $opening = (clone $logs)->where('date', '<', $from)
            ->select('inventory_id', 'product_id')
            ->selectRaw('SUM(CASE WHEN type IN ('.implode(',', $inTypes).') THEN quantity ELSE -quantity END) as net_quantity')
            ->groupBy('inventory_id', 'product_id')->havingRaw('ABS(net_quantity) > 0.000001')->get();
        $movements = (clone $logs)->whereBetween('date', [$from, $to])
            ->with([
                'purchaseOrder:id,order_no', 'saleOrder:id,order_no',
                'salesReturn:id,return_no,return_voucher_id,replacement_voucher_id',
                'purchaseReturn:id,return_no', 'stockTransfer:id,order_no',
                'stockConversion:id,order_no', 'productUtilize:id,order_no',
            ])
            ->orderBy('date')->orderBy('id')->get();

        $relevantLogs = $opening->concat($movements);
        $costs = Inventory::withTrashed()->whereIntegerInRaw('id', $relevantLogs->pluck('inventory_id')->unique()->all())
            ->pluck('unit_price', 'id');
        $productIds = $relevantLogs->pluck('product_id')->unique()->all();
        [$prices, $fallbacks] = $this->mrpAt($productIds, $to);
        [$saleMargins, $voucherMargins] = $this->margins($movements);

        $balance = ['cost' => 0, 'mrp' => 0];
        $unvalued = ['cost' => [], 'mrp' => []];
        foreach ($opening as $line) {
            $this->value($line, (float) $line->net_quantity, $costs, $prices, $balance, $unvalued);
        }
        $openingBalance = $this->balance($balance, $unvalued);

        $total = $this->emptyRow();
        $rows = [];
        foreach ($movements->groupBy(fn ($log) => $this->movementKey($log)) as $group) {
            $first = $group->first();
            [$reference, $label, $profit, $unpostedProfit] = $this->describe($first, $saleMargins, $voucherMargins);
            $row = $this->emptyRow();
            foreach ($group as $line) {
                $isIn = in_array((int) $line->type, $inTypes, true);
                $quantity = (float) $line->quantity;
                $values = $this->value($line, $isIn ? $quantity : -$quantity, $costs, $prices, $balance, $unvalued);
                $direction = $isIn ? 'in' : 'out';
                foreach ($values as $basis => $amount) {
                    $row[$basis][$direction] += $amount === null ? 0 : ($isIn ? $amount : -$amount);
                    $row[$basis][$direction.'_partial'] = $row[$basis][$direction.'_partial'] || $amount === null;
                }
            }
            foreach (['cost', 'mrp'] as $basis) {
                foreach (['in', 'out'] as $direction) {
                    $total[$basis][$direction] += $row[$basis][$direction];
                    $total[$basis][$direction.'_partial'] = $total[$basis][$direction.'_partial'] || $row[$basis][$direction.'_partial'];
                }
            }
            $total['profit'] += $profit ?? 0;
            $total['profit_partial'] = $total['profit_partial'] || $unpostedProfit;
            $rows[] = array_replace_recursive($row, $this->balance($balance, $unvalued), [
                'date' => $first->date, 'branch' => $first->sister_concern_id, 'reference' => $reference,
                'movement' => $label, 'profit' => $profit, 'profit_partial' => $unpostedProfit,
            ]);
        }

        return [
            'opening' => $openingBalance,
            'rows' => $rows,
            'total' => array_replace_recursive($total, $this->balance($balance, $unvalued)),
            'missingMrp' => count(array_filter($productIds, fn ($id) => ($prices[$id] ?? 0) <= 0)),
            'fallbackMrp' => $fallbacks,
        ];
    }

    private function mrpAt(array $productIds, string $date): array
    {
        $catalog = Product::withTrashed()->whereIntegerInRaw('id', $productIds)->pluck('selling_price', 'id');
        $history = ProductPriceHistory::whereIntegerInRaw('product_id', $productIds)
            ->whereNotNull('effective_date')->orderBy('effective_date')->orderBy('id')->get()
            ->groupBy('product_id');

        $prices = [];
        $fallbacks = 0;
        foreach ($productIds as $id) {
            $changes = $history->get($id);
            if ($changes) {
                $change = $changes->last(fn ($entry) => $entry->effective_date <= $date);
                $prices[$id] = $change ? $change->new_selling_price : $changes->first()->old_selling_price;
            } else {
                $prices[$id] = $catalog[$id] ?? null;
                $fallbacks += $prices[$id] > 0 ? 1 : 0;
            }
        }

        return [$prices, $fallbacks];
    }

    private function value($line, float $quantity, Collection $costs, array $prices, array &$balance, array &$unvalued): array
    {
        $rates = ['cost' => $costs[$line->inventory_id] ?? null, 'mrp' => $prices[$line->product_id] ?? null];
        $keys = ['cost' => $line->inventory_id, 'mrp' => $line->product_id];
        $values = [];
        foreach ($rates as $basis => $rate) {
            $amount = $rate > 0 ? $quantity * $rate : null;
            $values[$basis] = $amount;
            $balance[$basis] += $amount ?? 0;
            if ($amount === null) {
                $key = $keys[$basis];
                $unvalued[$basis][$key] = ($unvalued[$basis][$key] ?? 0) + $quantity;
            }
        }

        return $values;
    }

    private function balance(array $balance, array $unvalued): array
    {
        $result = [];
        foreach ($balance as $basis => $amount) {
            $result[$basis] = [
                'balance' => $amount,
                'balance_partial' => (bool) array_filter($unvalued[$basis], fn ($quantity) => abs($quantity) > 0.000001),
            ];
        }

        return $result;
    }

    private function emptyRow(): array
    {
        $flows = ['in' => 0, 'out' => 0, 'in_partial' => false, 'out_partial' => false];
        return ['cost' => $flows, 'mrp' => $flows, 'profit' => 0, 'profit_partial' => false];
    }

    private function movementKey(InventoryLog $log): string
    {
        $source = $log->sales_return_id ? 'sales-return' : (string) $log->type;
        $reference = $log->sales_return_id ?? $log->purchase_return_id ?? $log->stock_transfer_id
            ?? $log->stock_conversion_id ?? $log->product_utilize_id ?? $log->manufacture_finished_goods_id
            ?? $log->sale_order_id ?? $log->purchase_order_id ?? $log->id;

        return implode(':', [$log->date, $log->sister_concern_id, $source, $reference]);
    }

    private function describe(InventoryLog $log, Collection $sales, Collection $vouchers): array
    {
        if ($log->sales_return_id) {
            $return = $log->salesReturn;
            $ids = array_filter([$return?->return_voucher_id, $return?->replacement_voucher_id]);
            $amounts = $vouchers->only($ids);
            return [$return?->return_no ?? 'Return #'.$log->sales_return_id, 'Sales return / replacement',
                $amounts->isEmpty() ? null : $amounts->sum(), $amounts->isEmpty() || $amounts->count() < count($ids)];
        }

        $reference = $log->purchaseReturn?->return_no ?? $log->stockTransfer?->order_no
            ?? $log->stockConversion?->order_no ?? $log->productUtilize?->order_no
            ?? $log->saleOrder?->order_no ?? $log->purchaseOrder?->order_no ?? 'Stock log #'.$log->id;
        $label = match ((int) $log->type) {
            InventoryLogType::$PURCHASE_IN => $log->sale_order_id ? 'Sale stock restored' : 'Purchase in',
            InventoryLogType::$SALE_OUT => 'Sales out',
            InventoryLogType::$FINISHED_GOODS_MANUFACTURED => 'Manufacturing in',
            InventoryLogType::$PRODUCT_UTILIZED => 'Stock utilized',
            InventoryLogType::$STOCK_TRANSFER_OUT => 'Transfer out',
            InventoryLogType::$STOCK_TRANSFER_IN => 'Transfer in',
            InventoryLogType::$STOCK_CONVERSION_OUT => 'Conversion out',
            InventoryLogType::$STOCK_CONVERSION_IN => 'Conversion in',
            InventoryLogType::$STOCK_TRANSFER_RETURN_OUT => 'Transfer return out',
            InventoryLogType::$STOCK_TRANSFER_RETURN_IN => 'Transfer return in',
            InventoryLogType::$OPENING_STOCK => 'Opening stock entry',
            InventoryLogType::$PURCHASE_RETURN_OUT => 'Purchase return',
            InventoryLogType::$PURCHASE_REPLACEMENT_IN => 'Purchase replacement',
            default => 'Stock movement',
        };
        $isSale = (int) $log->type === InventoryLogType::$SALE_OUT;
        $profit = $isSale ? $sales->get($log->sister_concern_id.':'.$log->sale_order_id) : null;

        return [$reference, $label, $profit, $isSale && $profit === null];
    }

    private function margins(Collection $movements): array
    {
        $saleIds = $movements->where('type', InventoryLogType::$SALE_OUT)->pluck('sale_order_id')->filter()->unique()->all();
        $returnVoucherIds = $movements->flatMap(fn ($log) => [
            $log->salesReturn?->return_voucher_id, $log->salesReturn?->replacement_voucher_id,
        ])->filter()->unique()->all();
        $posted = DB::table('transactions as t')->join('vouchers as v', 'v.id', '=', 't.voucher_id')
            ->join('account_heads as h', 'h.id', '=', 't.account_head_id')
            ->whereNull('t.deleted_at')->whereNull('v.deleted_at')
            ->where('v.voucher_type', \App\Enumeration\VoucherType::$JOURNAL_VOUCHER)
            ->whereIn('h.reserved_id', [
                ReservedAccountHead::SALES_REVENUE, ReservedAccountHead::SALES_DISCOUNT,
                ReservedAccountHead::SALES_RETURN, ReservedAccountHead::COST_OF_GOODS_SOLD,
            ])
            ->where(fn ($query) => $query->whereIntegerInRaw('v.sale_order_id', $saleIds)
                ->orWhereIntegerInRaw('v.id', $returnVoucherIds))
            ->select('v.id', 'v.sale_order_id', 'v.sister_concern_id')
            ->selectRaw('SUM(CASE WHEN t.transaction_type = ? THEN t.amount ELSE -t.amount END) as profit', [TransactionType::$CREDIT])
            ->groupBy('v.id', 'v.sale_order_id', 'v.sister_concern_id')->get();

        return [
            $posted->whereIn('sale_order_id', $saleIds)->groupBy(fn ($voucher) => $voucher->sister_concern_id.':'.$voucher->sale_order_id)
                ->map(fn ($vouchers) => $vouchers->sum('profit')),
            $posted->pluck('profit', 'id'),
        ];
    }
}
