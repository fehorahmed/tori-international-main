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
                'customer' => ['advance_from_customer' => 4],
                'mf_collection' => ['mf_collection_sheet' => 3],
                'mf_day_closing' => ['mf_day_closing_execute' => 1],
                'incentive_payment' => ['incentive_payment_create' => 1],
            ] as $parentName => $children) {
                $parent = Permission::where('name', $parentName)->where('guard_name', 'web')->firstOrFail();
                foreach ($children as $name => $sort) {
                    $permission = Permission::updateOrCreate(
                        ['name' => $name, 'guard_name' => 'web'],
                        ['parent_id' => $parent->id, 'sort' => $sort]
                    );
                    if ($admin) $admin->givePermissionTo($permission);
                }
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Preserve configured grants on rollback.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
