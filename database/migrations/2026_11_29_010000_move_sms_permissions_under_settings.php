<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    public function up(): void
    {
        $settings = DB::table('permissions')->where('name', 'settings')->where('guard_name', 'web')->value('id');
        if ($settings !== null) {
            // Move only the group. IDs, child permissions and all assignments stay intact.
            DB::table('permissions')->where('name', 'sms_management')->where('guard_name', 'web')
                ->update(['parent_id' => $settings, 'sort' => 9, 'updated_at' => now()]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $settings = DB::table('permissions')->where('name', 'settings')->where('guard_name', 'web')->value('id');
        if ($settings !== null) {
            DB::table('permissions')->where('name', 'sms_management')->where('guard_name', 'web')->where('parent_id', $settings)
                ->update(['parent_id' => null, 'sort' => 17, 'updated_at' => now()]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
