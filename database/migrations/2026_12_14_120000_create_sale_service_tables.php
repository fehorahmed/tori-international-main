<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_catalog_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sister_concern_id')->constrained('sister_concerns');
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->unique(['sister_concern_id', 'name']);
        });

        Schema::create('sale_order_service_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_order_id')->constrained();
            $table->foreignId('service_catalog_item_id')->constrained();
            $table->string('service_name', 150);
            $table->decimal('quantity', 8, 2);
            $table->decimal('unit_sale_price', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_order_service_items');
        Schema::dropIfExists('service_catalog_items');
    }
};
