<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('branch_products', function (Blueprint $table) {
            $table->foreignId('sister_concern_id')->constrained('sister_concerns');
            $table->foreignId('product_id')->constrained('products');
            $table->primary(['sister_concern_id', 'product_id']);
            $table->index('product_id');
            $table->timestamps();
        });

        DB::table('branch_products')->insertUsing(
            ['sister_concern_id', 'product_id', 'created_at', 'updated_at'],
            DB::table('inventories as i')
                ->join('sister_concerns as b', 'b.id', '=', 'i.sister_concern_id')
                ->join('products as p', 'p.id', '=', 'i.product_id')
                ->where('b.is_head_office', 0)->whereNull('i.deleted_at')
                ->where('i.quantity', '<>', 0)->distinct()
                ->selectRaw('b.id, p.id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP')
        );

        // Stock is also changed by bulk queries which bypass Eloquent events.
        $stock = 'SELECT 1 FROM inventories WHERE sister_concern_id = OLD.sister_concern_id
            AND product_id = OLD.product_id AND deleted_at IS NULL AND quantity <> 0';
        $needsAssignment = 'NEW.deleted_at IS NULL AND NEW.quantity <> 0 AND EXISTS
            (SELECT 1 FROM sister_concerns WHERE id = NEW.sister_concern_id AND is_head_office = 0)';
        $assignment = 'SELECT 1 FROM branch_products WHERE sister_concern_id = NEW.sister_concern_id
            AND product_id = NEW.product_id';
        $sqlite = DB::getDriverName() === 'sqlite';
        foreach (['INSERT', 'UPDATE'] as $event) {
            $name = 'branch_inventory_' . strtolower($event);
            $body = $sqlite
                ? "WHEN $needsAssignment AND NOT EXISTS ($assignment)
                   BEGIN SELECT RAISE(ABORT, 'Product is not assigned to this branch'); END"
                : "FOR EACH ROW BEGIN IF $needsAssignment AND NOT EXISTS ($assignment LOCK IN SHARE MODE)
                   THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product is not assigned to this branch'; END IF; END";
            DB::unprepared("CREATE TRIGGER $name BEFORE $event ON inventories $body");
        }
        $body = $sqlite
            ? "WHEN EXISTS ($stock) BEGIN SELECT RAISE(ABORT, 'Branch still has stock'); END"
            : "FOR EACH ROW BEGIN IF EXISTS ($stock FOR UPDATE)
               THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Branch still has stock'; END IF; END";
        DB::unprepared("CREATE TRIGGER branch_product_remove BEFORE DELETE ON branch_products $body");
    }

    public function down(): void
    {
        foreach (['branch_inventory_insert', 'branch_inventory_update', 'branch_product_remove'] as $name) {
            DB::unprepared("DROP TRIGGER IF EXISTS $name");
        }
        Schema::dropIfExists('branch_products');
    }
};
