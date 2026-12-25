<?php

namespace App\Services\Reports;

use App\Enumeration\SaleType;
use App\Models\Sales\SaleOrder;
use App\Models\Settings\Product;
use Illuminate\Support\Collection;

class DayWiseSalesReport
{
    public function build(?int $branchId, string $from, string $to, array $filters): Collection
    {
        $orders = SaleOrder::query()
            ->when($branchId !== null, fn ($query) => $query->where('sister_concern_id', $branchId))
            ->whereBetween('date', [$from, $to])
            ->whereNotIn('status', [0, 4])
            ->where(fn ($query) => $query->where('type', '!=', SaleType::$PRE_ORDER)->orWhere('is_delivered', 1))
            ->with([
                'customer' => fn ($query) => $query->withTrashed()->select('id', 'name', 'mobile_no', 'address'),
                'saleOrderItems' => fn ($query) => $query->orderBy('id'),
                'saleOrderItems.product' => fn ($query) => $query->withTrashed()->select('id', 'name', 'code', 'brand_id', 'category_id'),
                'serviceItems' => fn ($query) => $query->orderBy('id'),
                'packageCheckout',
            ])
            ->orderBy('date')->orderBy('id')->get();

        $snapshotProductIds = $orders->flatMap(fn ($order) => array_column($order->packageCheckout?->lines ?? [], 'product_id'))
            ->filter()->unique()->all();
        $snapshotProducts = Product::withTrashed()->whereIntegerInRaw('id', $snapshotProductIds)
            ->get(['id', 'brand_id', 'category_id'])->keyBy('id');

        return $orders->map(function (SaleOrder $order) use ($filters, $snapshotProducts) {
            $lines = $this->lines($order, $snapshotProducts)->filter(fn ($line) =>
                (empty($filters['item']) || $line['item_key'] === $filters['item'])
                && (empty($filters['brand']) || $line['brand'] == $filters['brand'])
                && (empty($filters['group']) || $line['group'] == $filters['group'])
            )->values();

            return ['order' => $order, 'lines' => $lines];
        })->filter(fn ($invoice) => $invoice['lines']->isNotEmpty())
            ->groupBy(fn ($invoice) => $invoice['order']->date);
    }

    private function lines(SaleOrder $order, Collection $snapshotProducts): Collection
    {
        // Package checkout records the sold item, not the individual inventory components.
        if ($order->packageCheckout) {
            return collect($order->packageCheckout->lines)->map(function (array $item) use ($snapshotProducts) {
                $product = $snapshotProducts->get($item['product_id']);
                return $this->line('product:'.$item['product_id'], $item['name'], $item['code'] ?? null,
                    $item['quantity'], $item['unit_price'], $product?->brand_id, $product?->category_id,
                    $this->minor($item['discount_total'] ?? 0));
            });
        }

        $lines = $order->saleOrderItems->map(fn ($item) => $this->line(
            'product:'.$item->product_id, $item->product?->name ?? 'Product #'.$item->product_id,
            $item->product?->code ?? $item->product_code, $item->quantity, $item->selling_price,
            $item->product?->brand_id, $item->product?->category_id
        ))->concat($order->serviceItems->map(fn ($item) => $this->line(
            'service:'.$item->service_catalog_item_id, $item->service_name, null, $item->quantity, $item->unit_sale_price
        )));

        // Allocate the saved invoice discount before applying filters; cumulative rounding preserves its total.
        $gross = $lines->sum('gross');
        $discount = max(0, min($gross, $this->minor($order->discount)));
        $runningGross = $allocated = 0;
        return $lines->map(function ($line) use ($gross, $discount, &$runningGross, &$allocated) {
            $runningGross += $line['gross'];
            $share = $gross > 0 ? (int) round($discount * ($runningGross / $gross)) : 0;
            $line['discount'] = $share - $allocated;
            $line['net'] = $line['gross'] - $line['discount'];
            $allocated = $share;

            return $line;
        });
    }

    private function line(string $itemKey, string $name, ?string $code, float $quantity, float $price, ?int $brand = null, ?int $group = null, int $discount = 0): array
    {
        $gross = $this->minor($quantity * $price);

        return [
            'item_key' => $itemKey, 'name' => $name, 'code' => $code, 'quantity' => $quantity,
            'price' => $this->minor($price), 'brand' => $brand, 'group' => $group,
            'gross' => $gross, 'discount' => $discount, 'net' => $gross - $discount,
        ];
    }

    private function minor(float|string|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
