<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class CompanyLoanPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['company_loan']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_cannot_access_lists_create_or_reports(): void {
        foreach (['index','datatable','create','reports.statement','reports.receivable_summary','reports.payable_summary','reports.due_installments'] as $n) $this->getJson(route('company_loan.'.$n))->assertForbidden();
        $this->postJson(route('company_loan.store'),[])->assertForbidden();
    }
    public function test_create_requires_module_base_and_action(): void {
        $this->user->givePermissionTo('company_loan_create');
        $this->postJson(route('company_loan.store'),[])->assertForbidden();
        $this->user->givePermissionTo('manage_company_loan');
        $this->postJson(route('company_loan.store'),[])->assertUnprocessable();
        $this->user->revokePermissionTo('company_loan');
        $this->postJson(route('company_loan.store'),[])->assertForbidden();
    }
    public function test_reports_require_group_and_leaf(): void {
        $this->user->givePermissionTo('company_loan_report_statement');
        $this->getJson(route('company_loan.reports.statement'))->assertForbidden();
        $this->get(route('company_loan.dashboard'))->assertOk()->assertDontSee('href="'.route('company_loan.reports.statement').'"',false);
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_companyloan_'.uniqid(),'guard_name'=>'web']);$role->givePermissionTo('company_loan_reports');$this->user->assignRole($role);
        $this->get(route('company_loan.dashboard'))->assertOk()->assertSee('href="'.route('company_loan.reports.statement').'"',false);
    }
    public function test_financial_action_routes_require_base_and_leaf(): void {
        foreach (['approve'=>'company_loan_approve','pay_installment'=>'company_loan_payment','update'=>'company_loan_edit'] as $n=>$perm) {
            $m=\Illuminate\Support\Facades\Route::getRoutes()->getByName('company_loan.'.$n)->gatherMiddleware();
            $this->assertContains('permission:manage_company_loan',$m);
            $this->assertContains('permission:'.$perm,$m);
            $this->assertContains('permission:company_loan',$m);
        }
    }
}
