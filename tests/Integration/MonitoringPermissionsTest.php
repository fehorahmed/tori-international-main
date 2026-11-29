<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class MonitoringPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['monitoring']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_cannot_read_locations(): void {
        foreach (['tracking.dashboard','tracking.live_location','tracking.initial_location','tracking.search_user','tracking.location_history'] as $n) $this->getJson(route($n))->assertForbidden();
    }
    public function test_history_permission_cannot_access_live_locations(): void {
        $this->user->givePermissionTo('location_history');
        $this->get(route('tracking.dashboard'))->assertOk()->assertDontSee('href="'.route('tracking.live_location').'"',false)->assertSee('href="'.route('tracking.location_history').'"',false);
        $this->getJson(route('tracking.initial_location'))->assertForbidden();
        $this->user->revokePermissionTo('monitoring');
        $this->getJson(route('tracking.location_history'))->assertForbidden();
    }
    public function test_history_cannot_read_other_branch_or_disabled_users(): void {
        $this->user->givePermissionTo('location_history');
        $target=\App\Models\User::where('id','!=',$this->user->id)->firstOrFail();
        $target->sister_concern_id=999999;$target->is_tracking_enabled=1;$target->save();
        $this->getJson(route('tracking.user_history',[$target->id,today()->toDateString()]))->assertNotFound();
        $target->sister_concern_id=$this->user->activeConcernId();$target->is_tracking_enabled=0;$target->save();
        $this->getJson(route('tracking.user_history',[$target->id,today()->toDateString()]))->assertNotFound();
    }
    public function test_role_live_permission_allows_scoped_location_read(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_monitor_'.uniqid(),'guard_name'=>'web']);$role->givePermissionTo('live_location');$this->user->assignRole($role);
        $this->getJson(route('tracking.initial_location'))->assertOk();
        $this->getJson(route('tracking.location_history'))->assertForbidden();
    }
}
