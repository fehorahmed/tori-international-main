<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class UserManagementPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['user_management']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_lists_actions_and_report(): void {
        foreach (['user.index','user.datatable','role.index','role.datatable','user.report','user.create','role.create'] as $name) $this->getJson(route($name))->assertForbidden();
        foreach (['user.generate.otp','user.tracking.status','user.permission.update'] as $name) $this->postJson(route($name,['user'=>$this->user->id]),[])->assertForbidden();
        $this->deleteJson(route('user.destroy',$this->user))->assertForbidden();
        $this->assertTrue($this->user->fresh()->exists);
    }
    public function test_list_access_does_not_grant_actions_and_tracking_is_plain_text(): void {
        $this->user->givePermissionTo(['users','role_management']);
        $this->get(route('user.index'))->assertOk()->assertDontSee('Create User');
        $response=$this->getJson(route('user.datatable',['draw'=>1,'length'=>10000]))->assertOk();
        foreach ($response->json('data') as $row) {
            $this->assertStringNotContainsString('btn-tracking-status',$row['tracking_status']);
            $this->assertStringNotContainsString('user-permission',$row['action']);
        }
        $this->postJson(route('user.store'),[])->assertForbidden();
        $this->postJson(route('role.store'),[])->assertForbidden();
        $this->deleteJson(route('role.destroy',\App\Models\UserManagement\Role::firstOrFail()))->assertForbidden();
        $this->getJson(route('user.report'))->assertForbidden();
    }
    public function test_report_menu_matches_route_permissions_and_role_inheritance(): void {
        $this->user->givePermissionTo('users');
        $this->get(route('user.index'))->assertOk()->assertDontSee(route('user.report'),false);
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo(['user_management_reports','users_report']);
        $this->user->assignRole($role);
        $this->get(route('user.index'))->assertOk()->assertSee(route('user.report'),false);
        $this->get(route('user.report'))->assertOk();
    }
    public function test_dashboard_does_not_load_recent_users_without_list_access(): void {
        $r=$this->get(route('user_management.dashboard'))->assertOk();
        $this->assertCount(0,$r->viewData('recentUsers'));
        $r->assertDontSee('Recently Added Users');
    }
    public function test_action_permissions_reach_validation_without_writes(): void {
        $this->user->givePermissionTo(['users','user_create','role_management','role_create']);
        $this->postJson(route('user.store'),[])->assertUnprocessable();
        $this->postJson(route('role.store'),[])->assertUnprocessable();
    }
}
