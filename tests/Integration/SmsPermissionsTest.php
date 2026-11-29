<?php
namespace Tests\Integration;

use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use App\Models\SmsManagement\SmsGateway;
use App\Models\SmsManagement\SmsTemplate;
use App\Models\UserManagement\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SmsPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    private SmsTemplate $template;
    private SmsGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions([]);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id' => SisterConcern::firstOrFail()->id]);
        $this->template = SmsTemplate::create(['event_name' => 'audit_'.Str::random(16), 'title' => 'Permission fixture', 'body' => 'Test text', 'is_active' => false]);
        $this->gateway = SmsGateway::create(['provider_name' => 'SMS Bangladesh', 'api_url' => 'https://example.invalid', 'api_key' => '', 'status' => false, 'is_active' => false]);
    }

    private function assertNoSmsAccess(): void
    {
        foreach (['dashboard','templates.index','logs.index','logs.data','campaign.index','gateways.index'] as $name) {
            $this->getJson(route('sms_management.'.$name))->assertForbidden();
        }
        $this->postJson(route('sms_management.templates.store'), [])->assertForbidden();
        $this->putJson(route('sms_management.templates.update', $this->template), [])->assertForbidden();
        $this->postJson(route('sms_management.templates.toggle_status', $this->template), [])->assertForbidden();
        $this->postJson(route('sms_management.campaign.send'), [])->assertForbidden();
        $this->postJson(route('sms_management.gateways.store'), [])->assertForbidden();
        $this->putJson(route('sms_management.gateways.update', $this->gateway), [])->assertForbidden();
        $this->postJson(route('sms_management.gateways.make_active', $this->gateway), [])->assertForbidden();
    }

    public function test_every_sms_route_denies_users_without_leaf_permissions(): void
    {
        $this->assertNoSmsAccess();
        $this->assertFalse((bool) $this->template->fresh()->is_active);
        $this->assertFalse((bool) $this->gateway->fresh()->is_active);
    }

    public function test_module_permission_alone_does_not_grant_leaf_access(): void
    {
        $this->user->givePermissionTo('sms_management');
        $this->assertNoSmsAccess();
    }

    public function test_dashboard_permission_does_not_expose_logs_or_unavailable_actions(): void
    {
        $this->user->givePermissionTo('sms_dashboard');
        $response = $this->get(route('sms_management.dashboard'))->assertOk();
        $this->assertCount(0, $response->viewData('recentLogs'));
        $response->assertDontSee('Recent SMS Logs')->assertDontSee('Start Bulk Campaign')
            ->assertDontSee('Add SMS Template')->assertDontSee('Configure Gateway');
        $this->getJson(route('sms_management.logs.data'))->assertForbidden();
        $this->postJson(route('sms_management.campaign.send'), [])->assertForbidden();
    }

    public function test_templates_permission_allows_template_crud_but_not_campaign_or_logs(): void
    {
        $this->user->givePermissionTo('sms_templates');
        $this->get(route('sms_management.templates.index'))->assertOk();
        $this->postJson(route('sms_management.templates.store'), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['event_name','title','body']);
        $this->putJson(route('sms_management.templates.update', $this->template), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['title','body']);
        $this->post(route('sms_management.templates.toggle_status', $this->template))->assertOk();
        $this->assertTrue((bool) $this->template->fresh()->is_active);
        $this->getJson(route('sms_management.logs.index'))->assertForbidden();
        $this->postJson(route('sms_management.campaign.send'), [])->assertForbidden();
    }

    public function test_campaign_permission_reaches_validation_and_does_not_allow_gateway_changes(): void
    {
        $this->user->givePermissionTo('sms_campaign');
        $this->get(route('sms_management.campaign.index'))->assertOk();
        // Deliberately invalid: no SMS is sent during authorization testing.
        $this->postJson(route('sms_management.campaign.send'), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['numbers','message']);
        $this->getJson(route('sms_management.gateways.index'))->assertForbidden();
    }

    public function test_role_inherited_log_permission_works_and_is_not_a_dashboard_grant(): void
    {
        $role = Role::create(['name' => 'SmsAudit_'.Str::random(16), 'guard_name' => 'web']);
        $role->givePermissionTo('sms_logs');
        $this->user->assignRole($role);
        $this->assertCount(0, $this->user->getDirectPermissions());
        $this->get(route('sms_management.logs.index'))->assertOk();
        $this->getJson(route('sms_management.logs.data', ['draw' => 1, 'length' => 1]))->assertOk()->assertJsonStructure(['data']);
        $this->getJson(route('sms_management.dashboard'))->assertForbidden();
    }
}
