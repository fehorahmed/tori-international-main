<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class HrmCorePermissionsTest extends TestCase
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
    public function test_base_permissions_do_not_allow_create_or_designation_helper(): void {
        $this->user->givePermissionTo(['department','designation','employee']);
        foreach (['departments','designations','employees'] as $resource) {
            $this->getJson(route($resource.'.create'))->assertForbidden();
            $this->postJson(route($resource.'.store'),[])->assertForbidden();
        }
        $this->getJson(route('get_designation'))->assertForbidden();
    }
    public function test_create_permissions_reach_validation_without_writes(): void {
        $this->user->givePermissionTo(['department','department_create','designation','designation_create','employee','employee_create']);
        foreach (['departments','designations','employees'] as $resource) $this->postJson(route($resource.'.store'),[])->assertUnprocessable();
        $this->getJson(route('get_designation',['id'=>999999]))->assertOk();
    }
    public function test_core_resource_routes_require_action_permissions(): void {
        foreach (['departments'=>'department','designations'=>'designation','employees'=>'employee'] as $resource=>$permission) {
            foreach (['store'=>'create','create'=>'create','edit'=>'edit','update'=>'edit','destroy'=>'delete'] as $action=>$suffix) {
                $route=\Illuminate\Support\Facades\Route::getRoutes()->getByName($resource.'.'.$action);
                $this->assertContains('permission:'.$permission,$route->gatherMiddleware());
                $this->assertContains('permission:'.$permission.'_'.$suffix,$route->gatherMiddleware());
            }
        }
    }
    public function test_dashboard_hides_employee_details_and_inaccessible_links(): void {
        $r=$this->get(route('hrm.dashboard'))->assertOk();
        $this->assertCount(0,$r->viewData('recentEmployees'));
        $r->assertDontSee('Recently Added Employees');
        foreach (['employees.index','departments.index','designations.index','leave.index'] as $name) $r->assertDontSee('href="'.route($name).'"',false);
    }
    public function test_reminder_menu_does_not_require_summary_and_role_permissions_work(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_hrm_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo(['hrm_reports','attendance_reminder']);
        $this->user->assignRole($role);
        $this->get(route('hrm.dashboard'))->assertOk()->assertSee(route('report.attendance-reminder'),false)->assertDontSee(route('report.attendance-summary'),false);
        $this->getJson(route('report.attendance-summary'))->assertForbidden();
    }
}
