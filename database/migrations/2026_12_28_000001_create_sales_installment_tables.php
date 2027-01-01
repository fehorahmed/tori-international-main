<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_installment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_order_id')->unique()->constrained()->restrictOnDelete();
            $table->string('frequency', 7);
            $table->date('first_due_date');
            $table->unsignedSmallInteger('installment_count');
            $table->unsignedSmallInteger('charge_basis_points');
            $table->unsignedBigInteger('principal_minor');
            $table->unsignedBigInteger('charge_minor');
            $table->unsignedBigInteger('collected_minor')->default(0);
            $table->timestamps();
        });

        Schema::create('sales_installment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_installment_plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('voucher_id')->unique()->constrained()->restrictOnDelete();
            $table->uuid('request_key');
            $table->unsignedBigInteger('principal_minor');
            $table->unsignedBigInteger('charge_minor');
            $table->timestamps();
            $table->unique(['sales_installment_plan_id', 'request_key'], 'sales_installment_receipt_request_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_installment_receipts');
        Schema::dropIfExists('sales_installment_plans');
    }
};
