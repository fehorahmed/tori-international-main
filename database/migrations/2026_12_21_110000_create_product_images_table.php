<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_images')) {
            return;
        }

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('thumbs')->nullable();
            $table->unsignedInteger('sort')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['product_id', 'sort']);
        });
    }

    public function down(): void
    {
        // Keep gallery data: this table may have existed before the migration.
    }
};
