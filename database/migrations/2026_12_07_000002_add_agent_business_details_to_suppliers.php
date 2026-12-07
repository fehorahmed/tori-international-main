<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('suppliers', function (Blueprint $table) {
        $table->string('trade_licence')->nullable();
        $table->string('business_division')->nullable();
        $table->string('business_district')->nullable();
        $table->string('business_upazila')->nullable();
        $table->string('business_union')->nullable();
        $table->string('business_village')->nullable();
        $table->text('business_address')->nullable();
    }); }
    public function down(): void { Schema::table('suppliers', function (Blueprint $table) {
        $table->dropColumn(['trade_licence', 'business_division', 'business_district', 'business_upazila', 'business_union', 'business_village', 'business_address']);
    }); }
};
