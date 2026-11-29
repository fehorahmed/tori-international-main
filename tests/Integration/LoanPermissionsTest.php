<?php
namespace Tests\Integration;

use App\Models\User;
use App\Models\Supplier;
use App\Models\Sales\SaleOrder;
use App\Models\UserManagement\Role;
use App\Models\ShomriddhiLoan\LoanAccount;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoanPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    private LoanAccount $loan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['shomriddhi_loan']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        $branch = SisterConcern::firstOrFail()->id;
        session(['active_sister_concern_id' => $branch]);
        $this->loan = LoanAccount::create(['loan_no' => 'AUD-'.Str::random(12), 'customer_id' => Supplier::where('type','Customer')->firstOrFail()->id,
            'origin_sister_concern_id' => $branch, 'type' => 'cash', 'status' => 'pending', 'principal_amount' => 100,
            'total_payable' => 100, 'installment_type' => 'monthly', 'total_installments' => 1, 'installment_amount' => 100, 'created_by' => $this->user->id]);
    }
    private function url(string $name, $parameters = []): string { return route('shomriddhi-loan.'.$name, $parameters); }

    public function test_all_registered_loan_routes_have_module_and_leaf_guards_and_implemented_actions(): void
    {
        $count = 0;
        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->getName() ?? '', 'shomriddhi-loan.')) continue;
            $middleware = $route->gatherMiddleware();
            $this->assertContains('permission:shomriddhi_loan', $middleware, $route->getName());
            $this->assertGreaterThanOrEqual(2, count(array_filter($middleware, fn ($m) => str_starts_with($m,'permission:'))), $route->getName());
            [$class,$method] = explode('@',$route->getActionName());
            $this->assertTrue(method_exists($class,$method), $route->getName().' points to a missing method');
            $count++;
        }
        $this->assertGreaterThan(20, $count);
        foreach (['accounts.edit','accounts.update','accounts.destroy','accounts.schedule','collections.show','product-loans.destroy','product-loans.installment.pay'] as $name) {
            $this->assertFalse(Route::has('shomriddhi-loan.'.$name));
        }
    }
    public function test_module_permission_alone_does_not_allow_any_operation(): void
    {
        foreach (['dashboard','accounts.index','accounts.datatable','accounts.create','collections.index','collections.datatable','collections.create',
            'reports.loan_ledger','reports.collection_summary','reports.overdue_installments','reschedule.index','product-loans.index','product-loans.create'] as $name) {
            $this->getJson($this->url($name))->assertForbidden();
        }
        $this->getJson($this->url('accounts.show',$this->loan))->assertForbidden();
        foreach (['accounts.store','collections.store','reschedule.process','product-loans.store'] as $name) $this->postJson($this->url($name),[])->assertForbidden();
        $this->postJson($this->url('accounts.approve',$this->loan),[])->assertForbidden();
        $order = SaleOrder::firstOrFail();
        $this->getJson($this->url('product-loans.edit',['emi_sale'=>$order->id]))->assertForbidden();
        $this->putJson($this->url('product-loans.update',['emi_sale'=>$order->id]),[])->assertForbidden();
        $this->assertSame('pending',$this->loan->fresh()->status);
    }
    public function test_accounts_list_does_not_enable_view_create_or_approval(): void
    {
        $this->user->givePermissionTo('shomriddhi_loan_accounts');
        $this->get($this->url('accounts.index'))->assertOk()->assertDontSee('Open New Loan Account')->assertDontSee('Approve &amp; Disburse', false);
        $this->getJson($this->url('accounts.show',$this->loan))->assertForbidden();
        $this->getJson($this->url('accounts.create'))->assertForbidden();
        $this->postJson($this->url('accounts.store'),[])->assertForbidden();
        $this->postJson($this->url('accounts.approve',$this->loan),[])->assertForbidden();
        $response=$this->getJson($this->url('accounts.datatable',['draw'=>1,'length'=>1,'search'=>['value'=>$this->loan->loan_no]]))->assertOk();
        $this->assertCount(1,$response->json('data'));
        $this->assertSame('', $response->json('data.0.action'));
    }
    public function test_create_and_approve_permissions_allow_validation_without_financial_posting(): void
    {
        $this->user->givePermissionTo(['shomriddhi_loan_accounts','shomriddhi_loan_account_create','shomriddhi_loan_account_approve']);
        $this->get($this->url('accounts.create'))->assertOk();
        $this->postJson($this->url('accounts.store'),[])->assertUnprocessable()->assertJsonValidationErrors('customer_id');
        $this->postJson($this->url('accounts.approve',$this->loan),[])->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->assertSame('pending',$this->loan->fresh()->status);
    }
    public function test_collection_and_reschedule_permissions_are_independent(): void
    {
        $this->user->givePermissionTo('shomriddhi_loan_collections');
        $this->postJson($this->url('collections.store'),[])->assertForbidden();
        $this->getJson($this->url('collections.index'))->assertForbidden();
        $this->user->givePermissionTo('shomriddhi_loan_collection_create');
        $this->postJson($this->url('collections.store'),[])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->getJson($this->url('collections.index'))->assertForbidden();
        $this->postJson($this->url('reschedule.process'),[])->assertForbidden();
        $this->user->givePermissionTo('shomriddhi_loan_reschedule');
        $this->postJson($this->url('reschedule.process'),[])->assertUnprocessable()->assertJsonValidationErrors('holiday_id');
    }
    public function test_report_permissions_are_inherited_from_roles_and_require_the_module(): void
    {
        $role = Role::create(['name'=>'LoanAudit_'.Str::random(12),'guard_name'=>'web']);
        $role->givePermissionTo(['shomriddhi_loan_reports','shomriddhi_loan_ledger_report']);
        $this->user->assignRole($role);
        $this->get($this->url('reports.loan_ledger'))->assertOk();
        $this->getJson($this->url('reports.collection_summary'))->assertForbidden();
        $this->user->revokePermissionTo('shomriddhi_loan');
        $this->getJson($this->url('reports.loan_ledger'))->assertForbidden();
    }
    public function test_product_loan_store_requires_its_create_grant(): void
    {
        $this->user->givePermissionTo('product_loans');
        $this->postJson($this->url('product-loans.store'),[])->assertForbidden();
        $this->user->givePermissionTo('product_loans_create');
        $this->postJson($this->url('product-loans.store'),[])->assertUnprocessable()->assertJsonValidationErrors('customer');
    }
    public function test_dashboard_does_not_expose_collection_history_or_unauthorized_links(): void
    {
        $this->user->givePermissionTo('shomriddhi_loan_dashboard');
        $response=$this->get($this->url('dashboard'))->assertOk()->assertDontSee('Recent Loan Collections');
        $this->assertCount(0,$response->viewData('data')['recent_transactions']);
        $response->assertDontSee('href="'.$this->url('accounts.index').'"',false);
    }
    public function test_account_view_does_not_load_or_render_collection_history_without_permission(): void
    {
        $this->user->givePermissionTo(['shomriddhi_loan_accounts','shomriddhi_loan_account_view']);
        $response=$this->get($this->url('accounts.show',$this->loan))->assertOk()->assertDontSee('Collection History');
        $this->assertFalse($response->viewData('loan')->relationLoaded('transactions'));
    }
}
