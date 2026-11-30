<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class SalesActionPermissionsTest extends TestCase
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
    public function test_base_sales_permissions_cannot_create_orders(): void {
        $this->user->givePermissionTo(['sales','pre_orders','corporate_customer','corporate_sales','dealer','dealer_sales','service_request']);
        foreach (['sales','pre-orders','corporate-customer','corporate-sales','dealer','dealer-sales','service.request'] as $n) $this->postJson(route($n.'.store'),[])->assertForbidden();
        $this->getJson(route('pos'))->assertForbidden();
        $this->getJson(route('service.request.get_orders'))->assertForbidden();
    }
    public function test_preorder_create_reaches_validation(): void {
        $this->user->givePermissionTo(['pre_orders','pre_orders_create']);
        $this->postJson(route('pre-orders.store'),[])->assertUnprocessable();
    }
    public function test_action_guards_and_registered_methods_are_consistent(): void {
        foreach (['sales'=>'sales','pre-orders'=>'pre_orders','corporate-customer'=>'corporate_customer','corporate-sales'=>'corporate_sales','dealer'=>'dealer','dealer-sales'=>'dealer_sales'] as $res=>$p) {
            foreach (['store'=>'create','update'=>'edit','destroy'=>'delete'] as $a=>$suffix) $this->assertContains('permission:'.$p.'_'.$suffix,\Illuminate\Support\Facades\Route::getRoutes()->getByName($res.'.'.$a)->gatherMiddleware());
        }
        foreach (['sales.show','service.request.show','service.request.edit','service.request.update','service.request.destroy'] as $n) $this->assertFalse(\Illuminate\Support\Facades\Route::has($n));
        $this->assertContains('permission:pre_orders_edit',\Illuminate\Support\Facades\Route::getRoutes()->getByName('pre-orders.delivery_store')->gatherMiddleware());
    }
}
