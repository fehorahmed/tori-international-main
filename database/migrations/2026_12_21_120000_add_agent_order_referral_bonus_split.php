<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_referral_commissions', function (Blueprint $table) {
            $table->unsignedBigInteger('referral_id')->nullable()->change();
            $table->decimal('agent_share_percent', 5, 2)->nullable();
            $table->decimal('company_share_amount', 15, 2)->default(0);
        });

        Schema::table('ecommerce_referral_commission_adjustments', function (Blueprint $table) {
            $table->decimal('company_reversed_amount', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        if (DB::table('ecommerce_referral_commissions')->whereNull('referral_id')->exists()) {
            throw new LogicException('Cannot roll back while agent order bonus records exist.');
        }

        Schema::table('ecommerce_referral_commission_adjustments', function (Blueprint $table) {
            $table->dropColumn('company_reversed_amount');
        });

        Schema::table('ecommerce_referral_commissions', function (Blueprint $table) {
            $table->unsignedBigInteger('referral_id')->nullable(false)->change();
            $table->dropColumn(['agent_share_percent', 'company_share_amount']);
        });
    }
};
