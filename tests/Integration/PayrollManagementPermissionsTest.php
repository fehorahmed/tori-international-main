<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class PayrollManagementPermissionsTest extends TestCase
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
    public function test_module_alone_denies_structures_advances_and_report(): void {
        foreach (['salary-structures.index','salary-structures.datatable','salary-structures.create','employee-advances.index','employee-advances.requests','employee-advances.datatable','employee-advances.requests-datatable','employee-advances.create'] as $name) $this->getJson(route($name))->assertForbidden();
        foreach (['salary-structures.store','employee-advances.store'] as $name) $this->postJson(route($name),[])->assertForbidden();
    }
    public function test_list_access_does_not_grant_create_or_approval(): void {
        $this->user->givePermissionTo(['salary_structures','employee_advances']);
        $this->get(route('salary-structures.index'))->assertOk()->assertDontSee('href="'.route('salary-structures.create').'"',false);
        $r=$this->get(route('employee-advances.requests'))->assertOk();
        $this->assertCount(0,$r->viewData('paymentModes'));
        $r->assertDontSee('id="btn-confirm-approve"',false);
        $this->postJson(route('salary-structures.store'),[])->assertForbidden();
        $this->postJson(route('employee-advances.store'),[])->assertForbidden();
    }
    public function test_create_permissions_reach_validation_without_financial_writes(): void {
        $this->user->givePermissionTo(['salary_structures','salary_structure_create','employee_advances','employee_advance_create']);
        $this->postJson(route('salary-structures.store'),[])->assertUnprocessable();
        $this->postJson(route('employee-advances.store'),[])->assertUnprocessable();
    }
    public function test_approve_and_reject_are_independent_and_branch_scoped(): void {
        $a=\App\Models\Payroll\EmployeeAdvance::create(['employee_id'=>\App\Models\Hrm\Employee::firstOrFail()->id,'sister_concern_id'=>$this->user->activeConcernId(),'date'=>today(),'amount'=>10,'status'=>'Pending','created_by'=>$this->user->id]);
        $this->user->givePermissionTo('employee_advances');
        $this->postJson(route('employee-advances.approve',$a),[])->assertForbidden();
        $this->postJson(route('employee-advances.reject',$a),[])->assertForbidden();
        $this->user->givePermissionTo('employee_advance_approve');
        $this->postJson(route('employee-advances.approve',$a),[])->assertUnprocessable();
        $this->postJson(route('employee-advances.reject',$a),[])->assertForbidden();
        $a->sister_concern_id=999999;$a->save();
        $this->user->givePermissionTo('employee_advance_reject');
        $this->postJson(route('employee-advances.approve',$a),[])->assertForbidden();
        $this->postJson(route('employee-advances.reject',$a),[])->assertForbidden();
        $this->assertSame('Pending',$a->fresh()->status);
    }
    public function test_role_permission_allows_structure_list_without_edit_controls(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_payroll_mgmt_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo('salary_structures');$this->user->assignRole($role);
        $r=$this->getJson(route('salary-structures.datatable',['draw'=>1,'length'=>10]))->assertOk();
        foreach ($r->json('data') as $row) $this->assertStringNotContainsString('btn-change-status',$row['action']);
    }
}
