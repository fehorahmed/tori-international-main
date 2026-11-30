<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class PurchasePaymentPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['purchase']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_order_and_payment_helpers(): void {
        foreach (['purchase.index','purchase.datatable','purchase.supplier_payments.datatable','purchase.supplier_payment.create','purchase.supplier_receipt.create','purchase.supplier_due_orders','purchase.supplier_payment_history.datatable'] as $n) $this->getJson(route($n))->assertForbidden();
        foreach (['purchase.store','purchase.supplier_payment.store','purchase.supplier_receipt.store'] as $n) $this->postJson(route($n),[])->assertForbidden();
    }
    public function test_payment_list_permission_does_not_grant_payment_writes(): void {
        $this->user->givePermissionTo('supplier_payment');
        $this->get(route('purchase.supplier_payments_list'))->assertOk();
        $r=$this->getJson(route('purchase.supplier_payments.datatable',['draw'=>1,'length'=>1]))->assertOk();
        foreach ($r->json('data') as $row) {
            $this->assertStringNotContainsString('supplier-pay ',$row['action']);
            $this->assertStringNotContainsString('supplier-receipt ',$row['action']);
        }
        $this->postJson(route('purchase.supplier_payment.store'),[])->assertForbidden();
        $this->postJson(route('purchase.supplier_receipt.store'),[])->assertForbidden();
    }
    public function test_write_permissions_reach_validation_without_financial_posting(): void {
        $this->user->givePermissionTo(['purchase_create','purchase_payment']);
        $this->postJson(route('purchase.store'),[])->assertUnprocessable();
        $this->postJson(route('purchase.supplier_payment.store'),[])->assertUnprocessable();
        $this->postJson(route('purchase.supplier_receipt.store'),[])->assertUnprocessable();
    }
    public function test_order_actions_have_route_guards(): void {
        foreach (['store'=>'create','update'=>'edit','destroy'=>'delete'] as $n=>$suffix) $this->assertContains('permission:purchase_'.$suffix,\Illuminate\Support\Facades\Route::getRoutes()->getByName('purchase.'.$n)->gatherMiddleware());
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('purchase.show'));
    }
}
