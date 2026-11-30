<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class OpeningStockPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['inventory']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_inventory_permission_cannot_change_opening_stock(): void {
        $this->getJson(route('inventory.opening_stock.create'))->assertForbidden();
        $this->getJson(route('inventory.opening_stock.datatable'))->assertForbidden();
        $this->postJson(route('inventory.opening_stock.store'),[])->assertForbidden();
        $this->postJson(route('inventory.opening_stock.destroy',999999),[])->assertForbidden();
        $this->get(route('inventory.index'))->assertOk()->assertDontSee('href="'.route('inventory.opening_stock.create').'"',false);
    }
    public function test_list_permission_cannot_create_or_delete(): void {
        $this->user->givePermissionTo('opening_stock');
        $r=$this->getJson(route('inventory.opening_stock.datatable',['draw'=>1,'length'=>1]))->assertOk();
        foreach ($r->json('data') as $row) $this->assertSame('',$row['action']);
        $this->postJson(route('inventory.opening_stock.store'),[])->assertForbidden();
        $this->postJson(route('inventory.opening_stock.destroy',999999),[])->assertForbidden();
    }
    public function test_role_create_permission_reaches_existing_business_restriction(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_opening_'.uniqid(),'guard_name'=>'web']);$role->givePermissionTo(['opening_stock','opening_stock_create']);$this->user->assignRole($role);
        $response=$this->get(route('inventory.opening_stock.create'));
        $this->assertContains($response->status(),[200,302]);
        $response=$this->postJson(route('inventory.opening_stock.store'),[]);
        $this->assertContains($response->status(),[302,422]);
        $this->postJson(route('inventory.opening_stock.destroy',999999),[])->assertForbidden();
    }
    public function test_mutation_routes_require_base_and_action_permissions(): void {
        foreach (['store'=>'opening_stock_create','destroy'=>'opening_stock_delete'] as $n=>$p) {
            $m=\Illuminate\Support\Facades\Route::getRoutes()->getByName('inventory.opening_stock.'.$n)->gatherMiddleware();
            $this->assertContains('permission:inventory',$m);
            $this->assertContains('permission:opening_stock',$m);
            $this->assertContains('permission:'.$p,$m);
        }
    }
}
