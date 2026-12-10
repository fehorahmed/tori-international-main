<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['divisions', 'districts', 'upazilas', 'pourashavas'] as $table) {
            Schema::table($table, function (Blueprint $table) { $table->boolean('ecommerce_active')->default(false); });
        }
        foreach (['upazilas', 'pourashavas'] as $table) {
            Schema::table($table, function (Blueprint $table) { $table->decimal('delivery_charge', 10, 2)->nullable(); });
        }
    }
    public function down(): void
    {
        foreach (['upazilas', 'pourashavas'] as $table) {
            Schema::table($table, function (Blueprint $table) { $table->dropColumn('delivery_charge'); });
        }
        foreach (['divisions', 'districts', 'upazilas', 'pourashavas'] as $table) {
            Schema::table($table, function (Blueprint $table) { $table->dropColumn('ecommerce_active'); });
        }
    }
};
