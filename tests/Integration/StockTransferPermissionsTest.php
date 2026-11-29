<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class StockTransferPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['stock_transfer_management']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_list_helpers_and_reports(): void {
        foreach (['index','datatable','create','receive_list','receive_datatable','report','return_report'] as $name) $this->getJson(route('stock-transfers.'.$name))->assertForbidden();
        $this->postJson(route('stock-transfers.store'),[])->assertForbidden();
    }
    public function test_list_permission_does_not_allow_create_or_dispatch(): void {
        $this->user->givePermissionTo('stock_transfer');
        $this->postJson(route('stock-transfers.store'),[])->assertForbidden();
        $r=\Illuminate\Support\Facades\Route::getRoutes()->getByName('stock-transfers.dispatch');
        $this->assertContains('permission:stock_transfer_edit',$r->gatherMiddleware());
        $this->user->givePermissionTo('stock_transfer_create');
        $this->postJson(route('stock-transfers.store'),[])->assertUnprocessable();
    }
    public function test_reports_require_parent_and_leaf_permissions(): void {
        $this->user->givePermissionTo('stock_transfer_report');
        $this->getJson(route('stock-transfers.report'))->assertForbidden();
        $this->getJson(route('stock-transfers.return_report'))->assertForbidden();
        foreach (['report','return_report'] as $name) $this->assertContains('permission:stock_transfer_reports',\Illuminate\Support\Facades\Route::getRoutes()->getByName('stock-transfers.'.$name)->gatherMiddleware());
    }
    public function test_all_write_routes_use_specific_action_permissions(): void {
        foreach (['store'=>'stock_transfer_create','update'=>'stock_transfer_edit','destroy'=>'stock_transfer_delete','dispatch'=>'stock_transfer_edit','manual_return_store'=>'stock_transfer_create','receive_store'=>'stock_transfer_receive','reject'=>'stock_transfer_receive'] as $name=>$p) {
            $this->assertContains('permission:'.$p,\Illuminate\Support\Facades\Route::getRoutes()->getByName('stock-transfers.'.$name)->gatherMiddleware());
        }
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('stock-transfers.show'));
    }
}
