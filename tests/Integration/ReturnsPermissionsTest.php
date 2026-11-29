<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class ReturnsPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['returns_management']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::firstOrFail()->id]);
    }
    private function url($name, $args=[]): string { return route('returns-management.'.$name,$args); }
    public function test_every_route_requires_module_permission(): void {
        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->getName() ?? '', 'returns-management.')) continue;
            $this->assertContains('permission:returns_management',$route->gatherMiddleware(),$route->getName());
        }
        foreach (['sales-returns','purchase-returns'] as $kind) {
            $this->assertFalse(Route::has('returns-management.'.$kind.'.edit'));
            $this->assertFalse(Route::has('returns-management.'.$kind.'.update'));
        }
    }
    public function test_module_alone_cannot_access_operations_helpers_or_reports(): void {
        foreach (['sales-returns.index','sales-returns.datatable','sales-returns.create','sales-returns.get-customer-invoices','sales-returns.get-invoice-items','purchase-returns.index','purchase-returns.datatable','getSupplierOrders','getOrderItems','defect-stock.index','defect-stock.details','defect-stock.datatable','report.sales_returns','report.purchase_returns','report.defect_stock','report.return_summary'] as $name) {
            $this->getJson($this->url($name))->assertForbidden();
        }
        foreach (['sales-returns','purchase-returns'] as $kind) {
            $this->postJson($this->url($kind.'.store'),[])->assertForbidden();
            $this->deleteJson($this->url($kind.'.destroy',999999))->assertForbidden();
            $this->getJson($this->url($kind.'.show',999999))->assertForbidden();
        }
    }
    public function test_create_requires_approval_and_delete_is_separate(): void {
        foreach (['sales'=>'sales_return','purchase'=>'purchase_return'] as $kind=>$permission) {
            $this->user->givePermissionTo([$permission,$permission.'_create']);
            $this->postJson($this->url($kind.'-returns.store'),[])->assertForbidden();
            $this->getJson($this->url($kind.'-returns.create'))->assertForbidden();
            $this->user->givePermissionTo($permission.'_approve');
            $this->postJson($this->url($kind.'-returns.store'),[])->assertUnprocessable();
            $this->deleteJson($this->url($kind.'-returns.destroy',999999))->assertForbidden();
        }
    }
    public function test_child_permissions_without_module_cannot_access_routes(): void {
        $this->user->syncPermissions(['sales_return','sales_return_create','sales_return_approve']);
        $this->postJson($this->url('sales-returns.store'),[])->assertForbidden();
        $this->getJson($this->url('sales-returns.index'))->assertForbidden();
    }
    public function test_dashboard_does_not_load_or_render_unpermitted_recent_returns(): void {
        $response=$this->get($this->url('dashboard'))->assertOk();
        $this->assertCount(0,$response->viewData('recentSalesReturns'));
        $this->assertCount(0,$response->viewData('recentPurchaseReturns'));
        $response->assertDontSee('Recent Sales Returns')->assertDontSee('Recent Purchase Returns');
    }
}
