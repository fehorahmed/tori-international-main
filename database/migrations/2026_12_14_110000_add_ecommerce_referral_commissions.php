<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('referral_bonus_percent', 5, 2)->default(0);
        });

        Schema::table('sale_order_items', function (Blueprint $table) {
            $table->unsignedInteger('checkout_line_no')->nullable();
        });

        Schema::table('sales_return_items', function (Blueprint $table) {
            $table->foreignId('sale_order_item_id')->nullable()->constrained('sale_order_items');
        });

        Schema::create('ecommerce_referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_order_id')->constrained('sale_orders');
            $table->foreignId('referral_id')->constrained('membership_referrals');
            $table->string('referrer_type', 16);
            $table->unsignedBigInteger('referrer_id');
            $table->unsignedInteger('checkout_line_no');
            $table->foreignId('product_id')->constrained('products');
            $table->unsignedInteger('quantity');
            $table->decimal('net_amount', 15, 2);
            $table->decimal('rate_percent', 5, 2);
            $table->decimal('commission_amount', 15, 2);
            $table->string('status', 12)->default('pending');
            $table->timestamp('earned_at')->nullable();
            $table->timestamps();

            $table->unique(['sale_order_id', 'checkout_line_no', 'product_id'], 'ecom_commission_line_unique');
            $table->index(['referrer_type', 'referrer_id', 'status'], 'ecom_commission_referrer_idx');
        });

        Schema::create('ecommerce_referral_commission_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commission_id')->constrained('ecommerce_referral_commissions', indexName: 'ecom_adjustment_commission_fk');
            $table->foreignId('sales_return_item_id')->constrained('sales_return_items', indexName: 'ecom_adjustment_return_item_fk');
            $table->string('event', 12);
            $table->decimal('returned_quantity', 10, 2);
            $table->decimal('reversed_amount', 15, 2);
            $table->timestamp('created_at');

            $table->unique(['commission_id', 'sales_return_item_id', 'event'], 'ecom_commission_return_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_referral_commission_adjustments');
        Schema::dropIfExists('ecommerce_referral_commissions');

        Schema::table('sales_return_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sale_order_item_id');
        });

        Schema::table('sale_order_items', function (Blueprint $table) {
            $table->dropColumn('checkout_line_no');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('referral_bonus_percent');
        });
    }
};
