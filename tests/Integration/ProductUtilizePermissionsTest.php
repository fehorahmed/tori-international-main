<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class ProductUtilizePermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['product_utilize']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_lists_writes_and_report(): void {
        foreach (['index','datatable','create','report'] as $n) $this->getJson(route('product-utilizes.'.$n))->assertForbidden();
        $this->postJson(route('product-utilizes.store'),[])->assertForbidden();
    }
    public function test_create_permission_reaches_validation_without_stock_posting(): void {
        $this->user->givePermissionTo('product_utilize_create');
        $this->postJson(route('product-utilizes.store'),[])->assertUnprocessable();
        $this->getJson(route('product-utilizes.index'))->assertForbidden();
    }
    public function test_dashboard_does_not_expose_recent_records_without_list_permission(): void {
        $r=$this->get(route('product-utilizes.dashboard'))->assertOk();
        $this->assertCount(0,$r->viewData('recentUtilizes'));
        $r->assertDontSee('Recent Product Utilizes')->assertDontSee('href="'.route('product-utilizes.index').'"',false);
    }
    public function test_report_parent_and_leaf_are_required(): void {
        $this->user->givePermissionTo('product_utilize_reports');
        $this->getJson(route('product-utilizes.report'))->assertForbidden();
        $this->get(route('product-utilizes.dashboard'))->assertOk()->assertDontSee('href="'.route('product-utilizes.report').'"',false);
        $this->user->syncPermissions(['product_utilize','product_utilize_report']);
        $this->getJson(route('product-utilizes.report'))->assertForbidden();
    }
    public function test_mutation_routes_have_action_guards(): void {
        foreach (['store'=>'create','update'=>'edit','destroy'=>'delete'] as $n=>$suffix) $this->assertContains('permission:product_utilize_'.$suffix,\Illuminate\Support\Facades\Route::getRoutes()->getByName('product-utilizes.'.$n)->gatherMiddleware());
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('product-utilizes.show'));
    }
}
