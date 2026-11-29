<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class SettingsProductPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['settings']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_settings_alone_denies_product_and_category_helpers(): void {
        foreach (['product-categories.datatable','sub-category.datatable','product.datatable','product.by_category','warehouses.datatable'] as $n) $this->getJson(route($n))->assertForbidden();
        foreach (['product-categories.store','sub-category.store','product.store','warehouses.store'] as $n) $this->postJson(route($n),[])->assertForbidden();
    }
    public function test_list_access_does_not_grant_creation(): void {
        $this->user->givePermissionTo(['product_category','product','warehouse']);
        foreach (['product-categories','sub-category','product','warehouses'] as $n) $this->postJson(route($n.'.store'),[])->assertForbidden();
        $this->get(route('sub-category.index'))->assertOk()->assertDontSee('href="'.route('sub-category.create').'"',false);
        $this->get(route('warehouses.index'))->assertOk();
        $r=$this->getJson(route('sub-category.datatable',['draw'=>1,'length'=>1]))->assertOk();
        foreach ($r->json('data') as $row) {
            $this->assertStringNotContainsString('btn-edit',$row['action']);
            $this->assertStringNotContainsString('btn-delete',$row['action']);
            $this->assertStringNotContainsString('<a',$row['status']);
        }
    }
    public function test_create_permissions_reach_validation_without_writes(): void {
        $this->user->givePermissionTo(['product_category','product_category_create','product','product_create','warehouse','warehouse_create']);
        foreach (['product-categories','sub-category','product','warehouses'] as $n) $this->postJson(route($n.'.store'),[])->assertUnprocessable();
    }
    public function test_action_and_helper_routes_have_expected_guards(): void {
        $routes=\Illuminate\Support\Facades\Route::getRoutes();
        foreach (['product-categories'=>'product_category','sub-category'=>'product_category','product'=>'product','warehouses'=>'warehouse'] as $res=>$base) {
            foreach (['store'=>'create','update'=>'edit'] as $action=>$suffix) $this->assertContains('permission:'.$base.'_'.$suffix,$routes->getByName($res.'.'.$action)->gatherMiddleware());
        }
        foreach (['product-categories.toggle_status','sub-category.toggle_status','product-categories.add_edit_filter'] as $name) $this->assertContains('permission:product_category_edit',$routes->getByName($name)->gatherMiddleware());
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('warehouses.destroy'));
    }
}
