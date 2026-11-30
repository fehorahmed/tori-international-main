<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
class RemainingOperationPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        // The legacy microfinance module is disabled in production routes.
        // Load it only in this test so its guards can be exercised without enabling it.
        Route::middleware(['web', 'auth'])->prefix('__permission_test')->group(base_path('routes/microfinance.php'));
        Route::getRoutes()->refreshNameLookups();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions([]);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }

    public function test_operation_permissions_exist_under_the_correct_parent(): void {
        foreach (['advance_from_customer'=>'customer', 'mf_collection_sheet'=>'mf_collection', 'mf_day_closing_execute'=>'mf_day_closing', 'incentive_payment_create'=>'incentive_payment'] as $name=>$parent) {
            $permission = Permission::findByName($name, 'web');
            $this->assertEquals(Permission::findByName($parent, 'web')->id, $permission->parent_id);
        }
    }
    public function test_read_permissions_do_not_allow_financial_writes(): void {
        $this->user->givePermissionTo(['microfinance','mf_collection','mf_collection_view','mf_collection_sheet','mf_day_closing','incentive_management','incentive_payment']);
        foreach (['microfinance.collection.collect','microfinance.collection.save_sheet','microfinance.day-closing.store','incentive-payments.store'] as $name) {
            $this->postJson(route($name), [])->assertForbidden();
        }
    }
    public function test_explicit_operation_permissions_reach_validation_without_posting(): void {
        $this->user->givePermissionTo(['microfinance','mf_collection','mf_collection_collect','mf_collection_sheet','mf_day_closing','mf_day_closing_execute','incentive_management','incentive_payment','incentive_payment_create']);
        foreach (['microfinance.collection.collect','microfinance.collection.save_sheet','microfinance.day-closing.store','incentive-payments.store'] as $name) {
            $this->postJson(route($name), [])->assertUnprocessable();
        }
    }
    public function test_incentive_helpers_require_the_payment_permission(): void {
        $this->user->givePermissionTo('incentive_management');
        foreach (['incentive-payments.employee-balance','incentive-payments.employee-ledger'] as $name) $this->getJson(route($name))->assertForbidden();
    }
}
