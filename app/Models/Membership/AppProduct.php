<?php

namespace App\Models\Membership;

use App\Models\Settings\Product;
use Illuminate\Database\Eloquent\Model;

class AppProduct extends Model
{
    protected $table = 'membership_app_products';
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
