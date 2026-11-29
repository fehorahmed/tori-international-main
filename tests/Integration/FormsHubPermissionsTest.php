<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class FormsHubPermissionsTest extends TestCase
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
    public function test_all_form_pages_require_forms_permission(): void {
        foreach (['dashboard','customer','supplier','dealer','dps','fdr','shomriddhi.index','shomriddhi.generate_print'] as $n) $this->getJson(route('forms_hub.'.$n))->assertForbidden();
        $this->getJson(route('forms_hub.shomriddhi.print',1))->assertForbidden();
    }
    public function test_role_permission_allows_blank_forms(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_forms_'.uniqid(),'guard_name'=>'web']);$role->givePermissionTo('forms_hub');$this->user->assignRole($role);
        foreach (['dashboard','customer','supplier','dealer','dps','fdr'] as $n) $this->get(route('forms_hub.'.$n))->assertOk();
    }
    public function test_print_urls_cannot_read_account_in_another_branch(): void {
        $this->user->givePermissionTo('forms_hub');
        $account=\App\Models\ShomriddhiAdvance\ShomriddhiAccount::firstOrFail();
        $account->origin_sister_concern_id=999999;$account->save();
        $this->getJson(route('forms_hub.shomriddhi.print',$account->id))->assertNotFound();
        $this->getJson(route('forms_hub.shomriddhi.generate_print',['account_id'=>$account->id]))->assertNotFound();
        $this->getJson(route('forms_hub.shomriddhi.generate_print',['account_id'=>'abc']))->assertUnprocessable();
    }
}
