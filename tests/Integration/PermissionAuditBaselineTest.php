<?php
namespace Tests\Integration;

use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Documents current authorization gaps safely, without creating or posting records.
 * Expectations describe the current baseline; change to assertForbidden when fixing.
 */
class PermissionAuditBaselineTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();
        $user = User::firstOrFail();
        $user->syncRoles([]);
        $user->syncPermissions([]);
        $user->role = 'Branch_Manager';
        $user->status = 1;
        $user->email_verified_at = now();
        $this->actingAs($user);
        session(['active_sister_concern_id' => SisterConcern::firstOrFail()->id]);
    }

    public function test_interest_slab_post_reaches_validation_without_module_or_action_permission(): void
    {
        $this->postJson(route('shomriddhi-advance.slabs.store'), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['min_amount','interest_rate']);
    }

    public function test_group_create_post_reaches_validation_without_module_or_action_permission(): void
    {
        $this->postJson(route('shomriddhi-advance.groups.store'), [])
            ->assertUnprocessable();
    }

    public function test_sms_template_create_post_reaches_validation_without_sms_permission(): void
    {
        $this->postJson(route('sms_management.templates.store'), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['event_name','title','body']);
    }

    public function test_bulk_sms_post_reaches_validation_without_campaign_permission(): void
    {
        $this->postJson(route('sms_management.campaign.send'), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['numbers','message']);
    }

    public function test_editable_account_head_update_is_now_denied_without_edit_permission(): void
    {
        auth()->user()->givePermissionTo('accounts');
        $head = \App\Models\Account\AccountHead::create([
            'name' => 'Permission audit fixture', 'is_editable' => 1,
            'sister_concern_id' => auth()->user()->activeConcernId(),
        ]);
        $this->putJson(route('account-head.update', ['account_head' => $head->id, 'payment_mode' => 0]), [])
            ->assertForbidden();
    }

    public function test_member_create_does_enforce_controller_permission(): void
    {
        $this->postJson(route('shomriddhi-advance.members.store'), [])->assertForbidden();
    }

    public function test_existing_route_permission_blocks_dashboard_without_permission(): void
    {
        $this->getJson(route('shomriddhi-advance.dashboard'))->assertForbidden();
    }
}
