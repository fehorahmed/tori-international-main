<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class SettingsCorePermissionsTest extends TestCase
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
    public function test_settings_alone_denies_datatables_and_writes(): void {
        foreach (['brand.datatable','unit.datatable','price_book.datatable'] as $n) $this->getJson(route($n))->assertForbidden();
        foreach (['brand.store','unit.store','price_book.update'] as $n) $this->postJson(route($n),[])->assertForbidden();
    }
    public function test_list_access_does_not_grant_write(): void {
        $this->user->givePermissionTo(['brand','product_unit','price_book']);
        foreach (['brand.store','unit.store','price_book.update'] as $n) $this->postJson(route($n),[])->assertForbidden();
        $this->get(route('price_book.index'))->assertOk()->assertDontSee('id="btn-save-prices"',false);
        $r=$this->getJson(route('price_book.datatable',['draw'=>1,'length'=>1]))->assertOk();
        foreach ($r->json('data') as $row) {
            $this->assertStringNotContainsString('<input',$row['new_dp']);
            $this->assertStringNotContainsString('<input',$row['new_mrp']);
        }
    }
    public function test_write_permissions_reach_validation_without_updates(): void {
        $this->user->givePermissionTo(['brand','brand_create','product_unit','product_unit_create','price_book','price_book_edit']);
        foreach (['brand.store','unit.store','price_book.update'] as $n) $this->postJson(route($n),[])->assertUnprocessable();
        $this->get(route('price_book.index'))->assertOk()->assertSee('id="btn-save-prices"',false);
    }
    public function test_resource_action_routes_match_permissions(): void {
        foreach (['brand'=>'brand','unit'=>'product_unit'] as $resource=>$permission) {
            foreach (['store'=>'create','update'=>'edit','destroy'=>'delete'] as $action=>$suffix) $this->assertContains('permission:'.$permission.'_'.$suffix,\Illuminate\Support\Facades\Route::getRoutes()->getByName($resource.'.'.$action)->gatherMiddleware());
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($resource.'.show'));
        }
    }
}
