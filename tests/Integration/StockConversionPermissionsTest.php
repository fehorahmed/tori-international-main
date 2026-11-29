<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class StockConversionPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['stock_conversion_management']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_list_create_and_reports(): void {
        foreach (['index','datatable','create','report'] as $n) $this->getJson(route('stock-conversions.'.$n))->assertForbidden();
        $this->postJson(route('stock-conversions.store'),[])->assertForbidden();
    }
    public function test_transfer_create_does_not_grant_conversion_create(): void {
        $this->user->givePermissionTo(['stock_conversion','stock_transfer_create']);
        $this->get(route('stock-conversions.index'))->assertOk()->assertDontSee('href="'.route('stock-conversions.create').'"',false);
        $this->postJson(route('stock-conversions.store'),[])->assertForbidden();
        $this->user->givePermissionTo('stock_conversion_create');
        $this->get(route('stock-conversions.index'))->assertOk()->assertSee('href="'.route('stock-conversions.create').'"',false);
        $this->postJson(route('stock-conversions.store'),[])->assertUnprocessable();
    }
    public function test_report_requires_parent_and_module_permissions(): void {
        $this->user->givePermissionTo('stock_conversion_report');
        $this->getJson(route('stock-conversions.report'))->assertForbidden();
        $this->user->syncPermissions(['stock_conversion_reports','stock_conversion_report']);
        $this->getJson(route('stock-conversions.report'))->assertForbidden();
    }
    public function test_all_mutation_routes_have_specific_action_guards(): void {
        foreach (['store'=>'create','update'=>'edit','destroy'=>'delete','approve'=>'approve'] as $n=>$p) {
            $r=\Illuminate\Support\Facades\Route::getRoutes()->getByName('stock-conversions.'.$n);
            $this->assertContains('permission:stock_conversion_'.$p,$r->gatherMiddleware());
            $this->assertContains('permission:stock_conversion_management',$r->gatherMiddleware());
        }
    }
}
