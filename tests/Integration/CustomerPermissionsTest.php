<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use App\Enumeration\SaleType;
use App\Models\Sales\SaleOrder;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class CustomerPermissionsTest extends TestCase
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
    public function test_customer_and_payment_routes_deny_without_permission(): void {
        foreach (['customer.index','customer.datatable','customer.create','customer-payment.index','customer-payment.datatable','customer-payment.history','customer-payment.history.datatable','customer-payment.create'] as $n) $this->getJson(route($n))->assertForbidden();
        foreach (['customer.store','customer.store-direct','customer-payment.store'] as $n) $this->postJson(route($n),[])->assertForbidden();
    }
    public function test_list_permission_does_not_allow_creating_or_receiving_payment(): void {
        $this->user->givePermissionTo('customer');
        $this->get(route('customer.index'))->assertOk()->assertDontSee('Create Client');
        $this->getJson(route('customer.datatable',['draw'=>1,'length'=>1]))->assertOk();
        $this->postJson(route('customer.store'),[])->assertForbidden();
        $this->postJson(route('customer-payment.store'),[])->assertForbidden();
    }
    public function test_role_create_permission_reaches_validation_without_writes(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_customer_'.uniqid(),'guard_name'=>'web']);$role->givePermissionTo(['customer','customer_create']);$this->user->assignRole($role);
        $this->postJson(route('customer.store'),[])->assertUnprocessable();
        $this->get(route('customer.index'))->assertOk()->assertSee('Create Client');
        $this->postJson(route('customer.store-direct'),[])->assertUnprocessable();
    }
    public function test_direct_create_uses_existing_customer_create_permission(): void {
        $this->user->givePermissionTo('customer_create');
        $this->postJson(route('customer.store-direct'),[])->assertUnprocessable();
    }
    public function test_actions_have_route_guards(): void {
        foreach (['store'=>'create','update'=>'edit','destroy'=>'delete'] as $n=>$suffix) $this->assertContains('permission:customer_'.$suffix,\Illuminate\Support\Facades\Route::getRoutes()->getByName('customer.'.$n)->gatherMiddleware());
    }

    public function test_payment_form_renders_unpaid_sales_and_ecommerce_order_links(): void
    {
        $this->user->givePermissionTo('sales_payment_receive');
        $customer = Supplier::create(['name' => 'Payment test customer', 'type' => 'Customer', 'status' => 1]);
        $responseRoutes = [
            SaleType::$GENERAL => 'sales.details',
            SaleType::$ECOMMERCE => 'ecom_order.details',
        ];
        $orders = [];
        foreach ($responseRoutes as $type => $route) {
            $order = SaleOrder::create([
                'customer_id' => $customer->id, 'sister_concern_id' => session('active_sister_concern_id'),
                'order_no' => 'PAY-'.uniqid(), 'type' => $type, 'date' => now()->toDateString(),
                'sub_total' => 100, 'total' => 100, 'paid' => 0, 'due' => 100, 'status' => 3,
                'user_id' => $this->user->id,
            ]);
            $orders[] = [$order, $route];
        }

        $response = $this->get(route('customer-payment.create', ['customer_id' => $customer->id]))->assertOk();
        foreach ($orders as [$order, $route]) {
            $response->assertSee($order->order_no)->assertSee(route($route, $order->id), false);
        }
    }
}
