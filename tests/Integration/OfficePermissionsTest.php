<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class OfficePermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['office_management']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_lists_and_writes(): void {
        foreach (['notices','meetings'] as $n) {
            $this->getJson(route($n.'.datatable'))->assertForbidden();
            $this->postJson(route($n.'.store'),[])->assertForbidden();
        }
    }
    public function test_meeting_create_uses_meeting_permission_not_notice_permission(): void {
        $this->user->givePermissionTo(['meeting_management','notice_create']);
        $this->getJson(route('meetings.create'))->assertForbidden();
        $this->user->givePermissionTo('meeting_create');
        $this->get(route('meetings.create'))->assertOk();
        $this->postJson(route('meetings.store'),[])->assertUnprocessable();
    }
    public function test_dashboard_hides_notice_details_and_inaccessible_links(): void {
        $r=$this->get(route('office_management.dashboard'))->assertOk();
        $this->assertCount(0,$r->viewData('recentNotices'));
        $r->assertDontSee('Recent Notices')->assertDontSee('href="'.route('notices.index').'"',false)->assertDontSee('href="'.route('meetings.index').'"',false);
    }
    public function test_resource_actions_require_specific_permissions(): void {
        foreach (['notices'=>'notice','meetings'=>'meeting'] as $res=>$base) {
            foreach (['show'=>'view','store'=>'create','update'=>'edit','destroy'=>'delete'] as $action=>$suffix) $this->assertContains('permission:'.$base.'_'.$suffix,\Illuminate\Support\Facades\Route::getRoutes()->getByName($res.'.'.$action)->gatherMiddleware());
        }
    }
}
