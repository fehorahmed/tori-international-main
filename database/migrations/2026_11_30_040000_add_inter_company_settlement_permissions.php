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
            $root = Permission::firstOrCreate(['name' => 'accounts', 'guard_name' => 'web'], ['sort' => 15]);
            $groups = ['inter_company_settlements' => ['inter_company_settlement_create', 'inter_company_settlement_receive', 'inter_company_settlement_cancel']];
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
