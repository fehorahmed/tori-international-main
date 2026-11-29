<?php
namespace Tests\Integration;

use App\Models\Account\AccountHead;
use App\Models\BranchManagement\SisterConcern;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AccountHeadEditPermissionTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    private int $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['accounts']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        $this->branch = SisterConcern::firstOrFail()->id;
        session(['active_sister_concern_id' => $this->branch]);
    }

    private function makeAccountHead(int $mode = 0, bool $editable = true, ?int $branch = null): AccountHead
    {
        return AccountHead::create(['name' => 'Account permission fixture', 'payment_mode' => $mode,
            'is_editable' => $editable, 'sister_concern_id' => $branch ?? $this->branch]);
    }

    private function denied(AccountHead $head, int $flag): void
    {
        $params = ['account_head' => $head->id, 'payment_mode' => $flag];
        $this->getJson(route('account-head.edit', $params))->assertForbidden();
        $this->putJson(route('account-head.update', $params), [])->assertForbidden();
    }

    public function test_editable_heads_require_their_own_edit_permission(): void
    {
        $trade = $this->makeAccountHead();
        $cash = $this->makeAccountHead(2);
        $this->denied($trade, 0);
        $this->denied($cash, 1);
        $this->user->givePermissionTo('account_head_edit');
        $this->putJson(route('account-head.update', ['account_head' => $trade->id]), [])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->denied($cash, 0); // A forged flag cannot select the weaker permission.
        $this->user->revokePermissionTo('account_head_edit');
        $this->user->givePermissionTo('payment_modes_edit');
        $this->putJson(route('account-head.update', ['account_head' => $cash->id, 'payment_mode' => 0]), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'payment_mode_type']);
        $this->denied($trade, 1);
    }

    public function test_non_editable_heads_stay_locked_even_with_edit_permissions(): void
    {
        $this->user->givePermissionTo(['account_head_edit', 'payment_modes_edit']);
        $this->denied($this->makeAccountHead(0, false), 0);
        $this->denied($this->makeAccountHead(1, false), 1);
    }

    public function test_edit_permission_does_not_bypass_branch_or_module_scope(): void
    {
        $this->user->givePermissionTo(['account_head_edit', 'payment_modes_edit']);
        $foreign = SisterConcern::where('id', '!=', $this->branch)->firstOrFail()->id;
        $this->denied($this->makeAccountHead(0, true, $foreign), 0);
        $this->denied($this->makeAccountHead(3, true, $foreign), 1);
        $this->user->revokePermissionTo('accounts');
        $this->denied($this->makeAccountHead(), 0);
    }

    public function test_invalid_payment_mode_cannot_convert_a_payment_head_to_a_trade_head(): void
    {
        $this->user->givePermissionTo('payment_modes_edit');
        $head = $this->makeAccountHead(2);
        $this->putJson(route('account-head.update', ['account_head' => $head->id]), ['payment_mode_type' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_mode_type');
        $this->assertSame(2, (int) $head->fresh()->payment_mode);
    }
}
