<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $parent = Permission::findByName('employee_advances', 'web');
            $permission = Permission::firstOrCreate(
                ['name' => 'employee_advance_delete', 'guard_name' => 'web'],
                ['parent_id' => $parent->id, 'sort' => 4]
            );

            Role::where('name', 'Admin')->where('guard_name', 'web')->first()?->givePermissionTo($permission);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep any role grants configured after rollout, like the other payroll permissions.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
