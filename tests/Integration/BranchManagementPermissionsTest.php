<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class BranchManagementPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['branch_management']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_branch_helpers_actions_and_reports(): void {
        $branch=SisterConcern::where('is_head_office',1)->firstOrFail();
        foreach (['sister-concerns.index','sister-concerns.datatable','sister-concerns.create','sister-concerns.report','branch.employee_report','branch_report.ledger','branch_report.cash_or_bank_book','branch_report.receipt_and_payment','branch_report.trial_balance','branch_report.income_statement','branch_report.balance_sheet','branch_report.branch_ledger'] as $name) $this->getJson(route($name))->assertForbidden();
        $this->getJson(route('sister-concerns.certificate',$branch))->assertForbidden();
        $this->postJson(route('sister-concerns.store'),[])->assertForbidden();
        $this->putJson(route('sister-concerns.update',$branch),[])->assertForbidden();
        $this->postJson(route('sister-concerns.update-business-date'),[])->assertForbidden();
    }
    public function test_report_menu_requires_both_report_permissions(): void {
        $this->user->givePermissionTo('branch_report');
        $this->getJson(route('branch_report.ledger'))->assertForbidden();
        $this->get(route('branch_management.dashboard'))->assertOk()->assertDontSee("Today's P&amp;L Summary",false)->assertDontSee(route('branch_report.ledger'),false);
        $this->user->givePermissionTo('branch_management_reports');
        $this->get(route('branch_management.dashboard'))->assertOk()->assertSee(route('branch_report.ledger'),false);
    }
    public function test_dashboard_without_report_permission_loads_no_financial_details(): void {
        $r=$this->get(route('branch_management.dashboard'))->assertOk();
        $this->assertSame([], $r->viewData('branchProfits'));
        $this->assertCount(0,$r->viewData('recentBranches'));
        $r->assertDontSee('Recently Added Branches');
    }
    public function test_role_inherited_view_permission_allows_list_but_not_create(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_branch_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo('branch_view');
        $this->user->assignRole($role);
        $this->get(route('sister-concerns.index'))->assertOk();
        $this->getJson(route('sister-concerns.datatable',['draw'=>1,'length'=>1]))->assertOk();
        $this->postJson(route('sister-concerns.store'),[])->assertForbidden();
    }
    public function test_dashboard_financial_details_respect_all_branch_permission(): void {
        $this->user->givePermissionTo(['branch_management_reports','branch_report']);
        $r=$this->get(route('branch_management.dashboard'))->assertOk();
        foreach ($r->viewData('branchProfits') as $row) $this->assertEquals($this->user->activeConcernId(),$row['branch']->id);
        $this->assertEquals(0,$r->viewData('allBranchesProfit'));
        $this->user->givePermissionTo('all_branch_permission');
        $this->get(route('branch_management.dashboard'))->assertOk()->assertSee('report_branch_id=all',false);
    }
    public function test_all_registered_branch_financial_reports_require_leaf_permission(): void {
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $r) {
            if (!str_starts_with($r->getName() ?? '', 'branch_report.')) continue;
            $this->assertContains('permission:branch_management_reports',$r->gatherMiddleware());
            $this->assertContains('permission:branch_report',$r->gatherMiddleware());
        }
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('sister-concerns.destroy'));
    }
}
