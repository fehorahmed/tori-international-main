<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class CrmPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['crm']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_cannot_access_operations_helpers_or_reports(): void {
        foreach (['customer-types.index','customer-types.datatable','leads.index','leads.datatable','leads.nearby_clients','markets.index','markets.datatable','report.leads','report.outlet_types','report.markets'] as $name) $this->getJson(route($name))->assertForbidden();
        foreach (['leads.store','leads.feedback','leads.convert','customer-types.store','markets.store'] as $name) $this->postJson(route($name),[])->assertForbidden();
    }
    public function test_lead_entry_cannot_convert_or_update_feedback_without_action_permission(): void {
        $this->user->givePermissionTo('lead_entry');
        $this->postJson(route('leads.convert'),[])->assertForbidden();
        $this->postJson(route('leads.feedback'),[])->assertForbidden();
        $this->user->givePermissionTo('lead_entry_promoted_to_prospect');
        $this->postJson(route('leads.convert'),[])->assertUnprocessable();
        $this->user->givePermissionTo('lead_entry_feedback_update');
        $this->postJson(route('leads.feedback'),[])->assertUnprocessable();
    }
    public function test_create_permissions_reach_validation_without_writes(): void {
        $this->user->givePermissionTo(['customer_type','manage_markets']);
        $this->postJson(route('customer-types.store'),[])->assertForbidden();
        $this->postJson(route('markets.store'),[])->assertForbidden();
        $this->user->givePermissionTo(['customer_type_create','market_create']);
        $this->postJson(route('customer-types.store'),[])->assertUnprocessable();
        $this->postJson(route('markets.store'),[])->assertUnprocessable();
    }
    public function test_dashboard_hides_unpermitted_details_and_report_links(): void {
        $r=$this->get(route('crm.dashboard'))->assertOk();
        $this->assertCount(0,$r->viewData('recentLeads'));
        $r->assertDontSee(route('leads.index'),false)->assertDontSee(route('report.leads'),false);
        $this->user->givePermissionTo('leads_report');
        $this->getJson(route('report.leads'))->assertForbidden();
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_crm_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo('crm_reports');
        $this->user->assignRole($role);
        $this->get(route('crm.dashboard'))->assertOk()->assertSee(route('report.leads'),false);
        $this->get(route('report.leads'))->assertOk();
    }
    public function test_nearby_clients_route_resolves_before_resource_parameter(): void {
        $r=\Illuminate\Support\Facades\Route::getRoutes()->match(\Illuminate\Http\Request::create(route('leads.nearby_clients')));
        $this->assertSame('leads.nearby_clients',$r->getName());
        $this->assertContains('permission:lead_entry',$r->gatherMiddleware());
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('leads.show'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('customer-types.show'));
    }
}
