<?php

namespace App\Models\Ecommerce;

use App\Models\Sales\SaleOrder;
use App\Models\Sales\SaleOrderItem;
use Illuminate\Database\Eloquent\Model;

class PackageOrderCheckout extends Model
{
    protected $guarded = [];

    protected $casts = ['billing' => 'array', 'lines' => 'array'];

    public function pickupPoint(): ?array
    {
        return $this->billing['pickup_point'] ?? null;
    }

    public function ordinaryReturnLine(SaleOrderItem $item): ?int
    {
        $lines = $this->lines;
        if ($item->checkout_line_no !== null) {
            return ($lines[$item->checkout_line_no]['catalog_type'] ?? null) === 'single'
                ? (int) $item->checkout_line_no
                : null;
        }

        // Older orders did not store a line reference. Only use an unambiguous component match.
        $matches = array_filter($lines, fn ($line) => in_array($item->product_id, array_column($line['components'], 'product_id')));
        $lineNumber = array_key_first($matches);

        return count($matches) === 1 && $matches[$lineNumber]['catalog_type'] === 'single' ? $lineNumber : null;
    }

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrder::class);
    }
}
