<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class CardSavingsPermissionsTest extends TestCase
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

    public function test_card_module_does_not_grant_collection_or_settings(): void {
        $this->user->givePermissionTo('card_management');
        foreach (['card-management.collection.index','card-management.collection.datatable','card-management.settings.index'] as $route) $this->getJson(route($route))->assertForbidden();
        $this->postJson(route('card-management.collection.receive'),[])->assertForbidden();
        $this->postJson(route('card-management.settings.update'),[])->assertForbidden();
    }
    public function test_read_permissions_do_not_allow_collection_or_settings_update(): void {
        $this->user->givePermissionTo(['card_management','card_collection','card_management_settings']);
        $this->postJson(route('card-management.collection.receive'),[])->assertForbidden();
        $this->postJson(route('card-management.settings.update'),[])->assertForbidden();
    }
    public function test_savings_member_list_does_not_grant_creation(): void {
        $this->user->givePermissionTo(['shomriddhi_advance','customer']);
        $this->postJson(route('shomriddhi-advance.members.store'),[])->assertForbidden();
        $this->user->givePermissionTo('customer_create');
        $this->postJson(route('shomriddhi-advance.members.store'),[])->assertUnprocessable();
    }
    public function test_sensitive_routes_have_operation_guards(): void {
        foreach (['shomriddhi-advance.destroy'=>'shomriddhi_advance_transaction_delete', 'shomriddhi-advance.accounts.store_nominee'=>'shomriddhi_advance_transaction_create', 'card-management.member.datatable'=>'member_card', 'card-management.employee.datatable'=>'employee_card', 'card-management.member.bulk_log_print'=>'member_card_print'] as $route=>$permission) {
            $this->assertContains('permission:'.$permission,Route::getRoutes()->getByName($route)->gatherMiddleware());
        }
    }
}
