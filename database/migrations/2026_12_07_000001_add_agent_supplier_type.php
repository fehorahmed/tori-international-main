<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('type')->change();
        });
    }

    public function down(): void
    {
        // Preserve Agent records when rolling back; reverting to an enum would discard data.
    }
};
