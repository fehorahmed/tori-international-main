<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class HrmConfigurationPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['hrm']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    private array $resources=['leave'=>'leave','leave-types'=>'leave_type','shifts'=>'shift','holidays'=>'holiday','employee-statuses'=>'employee_status'];
    public function test_module_alone_denies_lists_and_datatables(): void {
        foreach ($this->resources as $resource=>$permission) {
            $this->getJson(route($resource.'.index'))->assertForbidden();
            $this->getJson(route($resource.'.datatable'))->assertForbidden();
        }
    }
    public function test_list_permissions_do_not_grant_create_and_buttons_are_hidden(): void {
        $this->user->givePermissionTo(array_values($this->resources));
        foreach ($this->resources as $resource=>$permission) {
            $this->get(route($resource.'.index'))->assertOk()->assertDontSee('href="'.route($resource.'.create').'"',false);
            $this->postJson(route($resource.'.store'),[])->assertForbidden();
            $this->getJson(route($resource.'.create'))->assertForbidden();
        }
    }
    public function test_create_permissions_reach_validation_without_writes(): void {
        foreach ($this->resources as $resource=>$permission) {
            $this->user->givePermissionTo([$permission,$permission.'_create']);
            $this->postJson(route($resource.'.store'),[])->assertUnprocessable();
            $this->get(route($resource.'.index'))->assertOk()->assertSee('href="'.route($resource.'.create').'"',false);
        }
    }
    public function test_all_actions_have_route_guards_and_no_missing_show_actions(): void {
        foreach ($this->resources as $resource=>$permission) {
            foreach (['create'=>'create','store'=>'create','edit'=>'edit','update'=>'edit','destroy'=>'delete'] as $action=>$suffix) {
                $r=\Illuminate\Support\Facades\Route::getRoutes()->getByName($resource.'.'.$action);
                $this->assertContains('permission:'.$permission,$r->gatherMiddleware());
                $this->assertContains('permission:'.$permission.'_'.$suffix,$r->gatherMiddleware());
            }
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($resource.'.show'));
        }
    }
    public function test_role_inherited_employee_status_permission_allows_datatable(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_hrm_config_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo('employee_status');
        $this->user->assignRole($role);
        $this->getJson(route('employee-statuses.datatable',['draw'=>1,'length'=>1]))->assertOk();
        $this->postJson(route('employee-statuses.store'),[])->assertForbidden();
    }
}
