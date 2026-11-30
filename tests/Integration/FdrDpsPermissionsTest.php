<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class FdrDpsPermissionsTest extends TestCase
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

    public function test_module_and_list_permissions_do_not_allow_writes(): void {
        foreach (['fdr','dps'] as $module) {
            $this->user->givePermissionTo(['shomriddhi_'.$module,'shomriddhi_'.$module.'_accounts','shomriddhi_'.$module.'_schemes']);
            foreach (['accounts','schemes'] as $res) $this->postJson(route('shomriddhi-'.$module.'.'.$res.'.store'),[])->assertForbidden();
        }
    }
    public function test_create_permissions_reach_validation_without_posting(): void {
        foreach (['fdr','dps'] as $module) {
            $this->user->givePermissionTo(['shomriddhi_'.$module,'shomriddhi_'.$module.'_accounts','shomriddhi_'.$module.'_account_create']);
            $this->postJson(route('shomriddhi-'.$module.'.accounts.store'),[])->assertUnprocessable();
        }
    }
    public function test_report_parent_does_not_grant_leaf_reports(): void {
        foreach (['fdr'=>['maturity','transaction','ledger','active-accounts','closed-accounts','scheme-summary'], 'dps'=>['active-accounts','matured-accounts','closed-accounts','defaulted-accounts','transaction','ledger','scheme-summary']] as $module=>$reports) {
            $this->user->givePermissionTo(['shomriddhi_'.$module,'shomriddhi_'.$module.'_reports']);
            foreach ($reports as $report) $this->getJson(route('shomriddhi-'.$module.'.reports.'.$report))->assertForbidden();
        }
    }
    public function test_fdr_review_checks_the_decision_permission_before_account_lookup(): void {
        $this->user->givePermissionTo(['shomriddhi_fdr','shomriddhi_fdr_accounts','shomriddhi_fdr_account_approve']);
        $this->postJson(route('shomriddhi-fdr.encashment-requests.review',99999999),['decision'=>'reject'])->assertForbidden();
        $this->user->revokePermissionTo('shomriddhi_fdr_account_approve');
        $this->user->givePermissionTo('shomriddhi_fdr_account_reject');
        $this->postJson(route('shomriddhi-fdr.encashment-requests.review',99999999),['decision'=>'approve'])->assertForbidden();
    }
    public function test_dps_financial_routes_require_specific_action(): void {
        foreach (['accounts.approve'=>'shomriddhi_dps_account_approve','accounts.encash'=>'shomriddhi_dps_account_encash','accounts.pay_installment'=>'shomriddhi_dps_account_pay_installment','transactions.approve'=>'shomriddhi_dps_account_approve'] as $route=>$permission) {
            $this->assertContains('permission:'.$permission, Route::getRoutes()->getByName('shomriddhi-dps.'.$route)->gatherMiddleware());
        }
    }
}
