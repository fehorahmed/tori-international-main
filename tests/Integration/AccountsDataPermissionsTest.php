<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
class AccountsDataPermissionsTest extends TestCase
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

    public function test_accounts_module_does_not_grant_datatable_data(): void {
        $this->user->givePermissionTo('accounts');
        $this->getJson(route('account-group.datatable'))->assertForbidden();
        foreach ([0,1] as $mode) $this->getJson(route('account-head.datatable',['payment_mode'=>$mode]))->assertForbidden();
        foreach ([1,2,3,4] as $type) $this->getJson(route('voucher.datatable',['voucher_type'=>$type]))->assertForbidden();
    }
    public function test_voucher_types_require_their_own_permission(): void {
        $this->user->givePermissionTo(['accounts','journal_voucher']);
        $this->getJson(route('voucher.datatable',['voucher_type'=>'1']))->assertOk()->assertJsonMissingPath('error');
        foreach ([2,3,4] as $type) $this->getJson(route('voucher.datatable',['voucher_type'=>$type]))->assertForbidden();
        $this->getJson(route('voucher.datatable',['voucher_type'=>'1x']))->assertForbidden();
    }
    public function test_account_heads_and_payment_modes_require_separate_permissions(): void {
        $this->user->givePermissionTo(['accounts','account_head']);
        $this->getJson(route('account-head.datatable',['payment_mode'=>0]))->assertOk()->assertJsonMissingPath('error');
        $this->getJson(route('account-head.datatable',['payment_mode'=>1]))->assertForbidden();
    }
    public function test_accounts_module_cannot_post_inter_company_settlements(): void {
        $this->user->givePermissionTo('accounts');
        foreach (['index','datatable','receive_list','receive_datatable'] as $action) $this->getJson(route('inter_company_settlements.'.$action))->assertForbidden();
        $this->postJson(route('inter_company_settlements.store'),[])->assertForbidden();
        $this->user->givePermissionTo('inter_company_settlements');
        foreach (['store','receive_store','reject'] as $action) $this->postJson(route('inter_company_settlements.'.$action),[])->assertForbidden();
        $this->postJson(route('inter_company_settlements.cancel',99999999),[])->assertForbidden();
        $this->user->givePermissionTo('inter_company_settlement_create');
        $this->postJson(route('inter_company_settlements.store'),[])->assertUnprocessable();
    }

    public function test_backups_are_admin_only_and_undefined_actions_are_not_registered(): void {
        foreach (['index','datatable','create'] as $action) $this->getJson(route('database-backups.'.$action))->assertForbidden();
        foreach (['store','show','edit','update'] as $action) $this->assertFalse(\Illuminate\Support\Facades\Route::has('database-backups.'.$action));
    }
    public function test_task_permissions_match_manager_and_sr_menus(): void {
        $this->getJson(route('tasks.index','sr'))->assertForbidden();
        $this->user->givePermissionTo(['sr_management','sr_tasks']);
        $this->postJson(route('tasks.store-distribute','sr'),[])->assertForbidden();
        $this->postJson(route('tasks.update-manage',['role'=>'sr','id'=>99999999]),[])->assertForbidden();
        $this->user->givePermissionTo('sr_tasks_create');
        $this->postJson(route('tasks.store-distribute','sr'),[])->assertUnprocessable();
        $this->getJson(route('tasks.index','area_manager'))->assertForbidden();
    }
    public function test_fixed_asset_categories_need_their_own_permission(): void {
        $this->user->givePermissionTo('fixed_asset');
        $this->getJson(route('fixed-assets.categories.index'))->assertForbidden();
        $this->getJson(route('fixed-assets.categories.datatable'))->assertForbidden();
        $this->postJson(route('fixed-assets.categories.store'),[])->assertForbidden();
    }

}
