<?php
namespace Tests\Integration;

use App\Models\User;
use App\Models\UserManagement\Role;
use App\Models\ShomriddhiAdvance\ShomriddhiAccount;
use App\Models\ShomriddhiAdvance\ShomriddhiGroup;
use App\Models\ShomriddhiAdvance\ShomriddhiPassbook;
use App\Models\ShomriddhiAdvance\ShomriddhiInterestSlab;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class SavingsManagementPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    private ShomriddhiGroup $group;
    private ShomriddhiInterestSlab $slab;
    private ShomriddhiPassbook $passbook;
    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['shomriddhi_advance']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id' => SisterConcern::firstOrFail()->id]);
        $this->group = ShomriddhiGroup::create(['name_en' => 'Permission fixture', 'code' => 'AUD-'.Str::random(12), 'status' => 1]);
        $this->slab = ShomriddhiInterestSlab::create(['min_amount' => 0, 'max_amount' => 1, 'interest_rate' => 0]);
        $account = ShomriddhiAccount::firstOrFail();
        $this->passbook = ShomriddhiPassbook::create(['shomriddhi_account_id' => $account->id,
            'passbook_number' => 'AUD-'.Str::random(16), 'issued_by' => $this->user->id, 'status' => 'Active']);
    }
    private function url(string $name, $parameters = []): string
    {
        return route('shomriddhi-advance.'.$name, $parameters);
    }
    public function test_module_permission_alone_cannot_access_lists_or_mutations(): void
    {
        foreach (['groups.index','groups.create','groups.datatable','passbooks.index','passbooks.datatable','slabs.index'] as $route) {
            $this->getJson($this->url($route))->assertForbidden();
        }
        $this->getJson($this->url('groups.show', $this->group))->assertForbidden();
        $this->getJson($this->url('groups.edit', $this->group))->assertForbidden();
        $this->postJson($this->url('groups.store'), [])->assertForbidden();
        $this->putJson($this->url('groups.update', $this->group), [])->assertForbidden();
        $this->deleteJson($this->url('groups.destroy', $this->group))->assertForbidden();
        $this->postJson($this->url('passbooks.store'), [])->assertForbidden();
        $this->postJson($this->url('passbooks.update_status', $this->passbook), [])->assertForbidden();
        $this->getJson($this->url('accounts.blank_passbook', $this->passbook->shomriddhi_account_id))->assertForbidden();
        $this->postJson($this->url('slabs.store'), [])->assertForbidden();
        $this->postJson($this->url('slabs.update', $this->slab), [])->assertForbidden();
        $this->deleteJson($this->url('slabs.destroy', $this->slab))->assertForbidden();
    }
    public function test_list_permissions_do_not_enable_create_edit_delete_or_status_changes(): void
    {
        $this->user->givePermissionTo(['shomriddhi_advance_groups','shomriddhi_advance_passbooks','shomriddhi_advance_settings']);
        $this->get($this->url('groups.index'))->assertOk()->assertDontSee('Create Group');
        $this->get($this->url('passbooks.index'))->assertOk()->assertDontSee('Issue New Passbook');
        $this->get($this->url('slabs.index'))->assertOk()->assertDontSee('Add New Slab')->assertDontSee('Update Changes');
        $this->postJson($this->url('groups.store'), [])->assertForbidden();
        $this->putJson($this->url('groups.update', $this->group), [])->assertForbidden();
        $this->deleteJson($this->url('groups.destroy', $this->group))->assertForbidden();
        $this->postJson($this->url('passbooks.store'), [])->assertForbidden();
        $this->postJson($this->url('passbooks.update_status', $this->passbook), [])->assertForbidden();
        $this->postJson($this->url('slabs.store'), [])->assertForbidden();
        $this->postJson($this->url('slabs.update', $this->slab), [])->assertForbidden();
        $this->deleteJson($this->url('slabs.destroy', $this->slab))->assertForbidden();
    }
    public function test_granular_create_and_edit_grants_allow_validation_without_posting_interest(): void
    {
        $this->user->givePermissionTo(['shomriddhi_advance_groups','shomriddhi_advance_group_create','shomriddhi_advance_group_edit',
            'shomriddhi_advance_settings','shomriddhi_advance_slab_create','shomriddhi_advance_slab_edit',
            'shomriddhi_advance_passbooks','shomriddhi_advance_passbook_create','shomriddhi_advance_passbook_edit']);
        $this->get($this->url('groups.create'))->assertOk();
        $this->postJson($this->url('groups.store'), [])->assertUnprocessable()->assertJsonValidationErrors('name_en');
        $this->putJson($this->url('groups.update', $this->group), [])->assertUnprocessable();
        $this->postJson($this->url('slabs.store'), [])->assertUnprocessable()->assertJsonValidationErrors('interest_rate');
        $this->postJson($this->url('slabs.update', $this->slab), [])->assertUnprocessable();
        $this->postJson($this->url('passbooks.store'), [])->assertUnprocessable()->assertJsonValidationErrors('account_id');
        $this->postJson($this->url('passbooks.update_status', $this->passbook), [])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->deleteJson($this->url('slabs.destroy', $this->slab))->assertForbidden();
    }
    public function test_passbook_print_permission_works_through_a_role_and_requires_module_access(): void
    {
        $role = Role::create(['name' => 'SavingsAudit_'.Str::random(12), 'guard_name' => 'web']);
        $role->givePermissionTo(['shomriddhi_advance_passbooks','shomriddhi_advance_passbook_print']);
        $this->user->assignRole($role);
        $this->get($this->url('accounts.blank_passbook', $this->passbook->shomriddhi_account_id))->assertOk();
        $this->postJson($this->url('passbooks.update_status', $this->passbook), [])->assertForbidden();
        $this->user->revokePermissionTo('shomriddhi_advance');
        $this->getJson($this->url('accounts.blank_passbook', $this->passbook->shomriddhi_account_id))->assertForbidden();
    }
    public function test_permissions_are_under_savings_and_the_admin_role_receives_them(): void
    {
        $migration = require database_path('migrations/2026_11_29_020000_add_savings_management_permissions.php');
        $migration->up();
        $admin = Role::where('name', 'Admin')->where('guard_name', 'web')->firstOrFail();
        foreach (['shomriddhi_advance_groups','shomriddhi_advance_passbooks','shomriddhi_advance_settings'] as $name) {
            $parent = \App\Models\UserManagement\Permission::where('name', $name)->firstOrFail();
            $this->assertSame('shomriddhi_advance', $parent->parent->name);
            $this->assertCount(3, $parent->children);
            foreach ($parent->children as $child) $this->assertTrue($admin->hasPermissionTo($child));
        }
        $this->assertFalse($this->user->can('shomriddhi_advance_slab_delete'));
    }
}
