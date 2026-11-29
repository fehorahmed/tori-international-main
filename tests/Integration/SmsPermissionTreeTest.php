<?php
namespace Tests\Integration;

use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SmsPermissionTreeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_moving_sms_group_preserves_ids_children_and_assignments(): void
    {
        $group = DB::table('permissions')->where('name', 'sms_management')->where('guard_name', 'web')->first();
        $settings = DB::table('permissions')->where('name', 'settings')->where('guard_name', 'web')->value('id');
        $children = DB::table('permissions')->where('parent_id', $group->id)->orderBy('id')->get(['id','name','parent_id'])->toJson();
        $roles = DB::table('role_has_permissions')->orderBy('role_id')->orderBy('permission_id')->get()->toJson();
        $users = DB::table('model_has_permissions')->orderBy('model_id')->orderBy('permission_id')->get()->toJson();
        $migration = require database_path('migrations/2026_11_29_010000_move_sms_permissions_under_settings.php');
        $migration->up();
        $migration->up(); // Reapplying does not recreate or reassign permissions.
        $this->assertSame((int) $settings, (int) DB::table('permissions')->where('id', $group->id)->value('parent_id'));
        $this->assertSame($children, DB::table('permissions')->where('parent_id', $group->id)->orderBy('id')->get(['id','name','parent_id'])->toJson());
        $this->assertSame($roles, DB::table('role_has_permissions')->orderBy('role_id')->orderBy('permission_id')->get()->toJson());
        $this->assertSame($users, DB::table('model_has_permissions')->orderBy('model_id')->orderBy('permission_id')->get()->toJson());
        $migration->down();
        $this->assertNull(DB::table('permissions')->where('id', $group->id)->value('parent_id'));
        $this->assertSame(17, (int) DB::table('permissions')->where('id', $group->id)->value('sort'));
    }

    public function test_user_permission_page_shows_sms_under_settings_with_all_checkboxes(): void
    {
        $migration = require database_path('migrations/2026_11_29_010000_move_sms_permissions_under_settings.php');
        $migration->up();
        $user = User::firstOrFail();
        $user->syncRoles([]);
        $user->syncPermissions(['user_management','user_permission_manage','sms_logs']);
        $user->role = 'Branch_Manager';
        $user->status = 1;
        $user->email_verified_at = now();
        $this->actingAs($user);
        session(['active_sister_concern_id' => SisterConcern::where('is_head_office', 1)->firstOrFail()->id]);
        $response = $this->get(route('user.permission', $user))->assertOk();
        $roots = $response->viewData('permissions');
        $this->assertNull($roots->firstWhere('name', 'sms_management'));
        $sms = $roots->firstWhere('name', 'settings')->children->firstWhere('name', 'sms_management');
        $this->assertNotNull($sms);
        foreach (['sms_dashboard','sms_gateways','sms_templates','sms_campaign','sms_logs'] as $name) {
            $this->assertNotNull($sms->children->firstWhere('name', $name));
            $response->assertSee('value="'.$name.'"', false);
        }
        $this->assertTrue($user->can('sms_logs'));
        $this->assertFalse($user->can('sms_gateways'));
    }
}
