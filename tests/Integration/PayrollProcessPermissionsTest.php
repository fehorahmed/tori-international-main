<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class PayrollProcessPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['payroll']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_payroll_module_alone_denies_process_lists_actions_and_reports(): void {
        foreach (['salary-processes.index','salary-processes.datatable','salary-processes.create','salary-processes.details.datatable','report.salary-sheet'] as $name) $this->getJson(route($name))->assertForbidden();
        foreach (['salary-processes.store','salary-processes.preview','salary-processes.disburse'] as $name) $this->postJson(route($name),[])->assertForbidden();
    }
    public function test_salary_process_permission_reaches_validation_without_posting(): void {
        $this->user->givePermissionTo('salary_process');
        $this->postJson(route('salary-processes.store'),[])->assertUnprocessable();
        $this->postJson(route('salary-processes.preview'),[])->assertUnprocessable();
        $this->postJson(route('salary-processes.disburse'),[])->assertForbidden();
        $this->getJson(route('salary-processes.index'))->assertForbidden();
    }
    public function test_role_list_permission_does_not_grant_create_or_disbursement(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_payroll_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo('salary_process_lists');
        $this->user->assignRole($role);
        $this->get(route('salary-processes.index'))->assertOk();
        $this->postJson(route('salary-processes.store'),[])->assertForbidden();
        $this->postJson(route('salary-processes.disburse'),[])->assertForbidden();
    }
    public function test_dashboard_hides_recent_processes_without_list_permission(): void {
        $r=$this->get(route('payroll.dashboard'))->assertOk();
        $this->assertCount(0,$r->viewData('recentProcesses'));
        $r->assertDontSee('Recent Salary Processes')->assertDontSee('href="'.route('salary-processes.index').'"',false);
    }
    public function test_process_and_item_delete_have_independent_route_guards(): void {
        $routes=\Illuminate\Support\Facades\Route::getRoutes();
        $this->assertContains('permission:salary_process_delete',$routes->getByName('salary-processes.destroy')->gatherMiddleware());
        $this->assertContains('permission:salary_process_item_delete',$routes->getByName('salary-processes.details.destroy')->gatherMiddleware());
        foreach (['show','edit','update'] as $action) $this->assertFalse(\Illuminate\Support\Facades\Route::has('salary-processes.'.$action));
    }
}
