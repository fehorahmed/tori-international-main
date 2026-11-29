<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            $root = Permission::firstOrCreate(['name' => 'shomriddhi_advance', 'guard_name' => 'web'], ['sort' => 15]);
            $groups = [
                'shomriddhi_advance_groups' => ['shomriddhi_advance_group_create', 'shomriddhi_advance_group_edit', 'shomriddhi_advance_group_delete'],
                'shomriddhi_advance_passbooks' => ['shomriddhi_advance_passbook_create', 'shomriddhi_advance_passbook_edit', 'shomriddhi_advance_passbook_print'],
                'shomriddhi_advance_settings' => ['shomriddhi_advance_slab_create', 'shomriddhi_advance_slab_edit', 'shomriddhi_advance_slab_delete'],
            ];
            $admin = Role::where('name', 'Admin')->where('guard_name', 'web')->first();
            $sort = 4;
            foreach ($groups as $name => $children) {
                $parent = Permission::updateOrCreate(['name' => $name, 'guard_name' => 'web'], ['parent_id' => $root->id, 'sort' => $sort++]);
                if ($admin) $admin->givePermissionTo($parent);
                foreach ($children as $index => $child) {
                    $permission = Permission::updateOrCreate(['name' => $child, 'guard_name' => 'web'], ['parent_id' => $parent->id, 'sort' => $index + 1]);
                    if ($admin) $admin->givePermissionTo($permission);
                }
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Retain additive permission records and assignments on rollback to avoid
        // destroying grants that administrators may have configured after rollout.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
