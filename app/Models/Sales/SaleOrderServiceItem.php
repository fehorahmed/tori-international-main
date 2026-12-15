<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Model;

class SaleOrderServiceItem extends Model
{
    protected $fillable = ['service_catalog_item_id', 'service_name', 'quantity', 'unit_sale_price'];

    public function getLineTotalAttribute(): float
    {
        return round($this->quantity * $this->unit_sale_price, 2);
    }
}
