<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class InventoryReadPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions([]);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_without_inventory_permission_all_read_routes_are_denied(): void {
        foreach (['inventory.dashboard','inventory.index','inventory.datatable','inventory.details','inventory_log.datatable','get_products_by_category_group','report.stock','report.product_ledger'] as $n) $this->getJson(route($n))->assertForbidden();
    }
    public function test_inventory_list_does_not_grant_logs_or_reports(): void {
        $this->user->givePermissionTo('inventory');
        foreach (['inventory_log.datatable','inventory.details','report.stock','report.product_ledger'] as $n) $this->getJson(route($n))->assertForbidden();
        $this->get(route('inventory.dashboard'))->assertOk()->assertDontSee('href="'.route('report.stock').'"',false);
    }
    public function test_product_ledger_requires_report_leaf_permission(): void {
        $this->user->givePermissionTo(['inventory','inventory_reports']);
        $this->getJson(route('report.product_ledger'))->assertForbidden();
        $this->user->givePermissionTo('stock_report');
        $this->get(route('report.product_ledger'))->assertOk();
    }
}
