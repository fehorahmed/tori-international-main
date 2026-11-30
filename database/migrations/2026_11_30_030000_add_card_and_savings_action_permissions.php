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
            $admin = Role::where('name', 'Admin')->where('guard_name', 'web')->first();
            foreach ([
                'shomriddhi_advance_transactions' => ['shomriddhi_advance_transaction_delete' => []],
                'card_management' => [
                    'card_collection' => ['card_collection_receive'],
                    'card_management_settings' => ['card_management_settings_edit'],
                ],
            ] as $rootName => $groups) {
                $root = Permission::where('name', $rootName)->where('guard_name', 'web')->firstOrFail();
                foreach ($groups as $name => $children) {
                    $parent = Permission::updateOrCreate(['name' => $name, 'guard_name' => 'web'], ['parent_id' => $root->id, 'sort' => 4]);
                    if ($admin) $admin->givePermissionTo($parent);
                    foreach ($children as $index => $child) {
                        $permission = Permission::updateOrCreate(['name' => $child, 'guard_name' => 'web'], ['parent_id' => $parent->id, 'sort' => $index + 1]);
                        if ($admin) $admin->givePermissionTo($permission);
                    }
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
