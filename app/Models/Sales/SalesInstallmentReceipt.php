<?php

namespace App\Models\Sales;

use App\Models\Account\Voucher;
use Illuminate\Database\Eloquent\Model;

class SalesInstallmentReceipt extends Model
{
    protected $guarded = [];

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }
}
