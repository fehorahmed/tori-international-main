<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_referral_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('suppliers');
            $table->unsignedBigInteger('account_id');
            $table->foreignId('voucher_id')->unique()->constrained('vouchers');
            $table->uuid('request_key');
            $table->decimal('amount', 15, 2);
            $table->timestamp('created_at');
            $table->unique(['customer_id', 'request_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_referral_payouts');
    }
};
