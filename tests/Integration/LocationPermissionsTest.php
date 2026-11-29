<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class LocationPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['settings']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_list_permission_does_not_grant_actions(): void {
        $this->user->givePermissionTo('location_setup');
        $this->get(route('locations.index','divisions'))->assertOk()->assertDontSee('href="'.route('locations.create','divisions').'"',false);
        $this->postJson(route('locations.store','divisions'),[])->assertForbidden();
        $this->getJson(route('locations.create','divisions'))->assertForbidden();
        $this->putJson(route('locations.update',['divisions',1]),[])->assertForbidden();
        $this->deleteJson(route('locations.destroy',['divisions',1]))->assertForbidden();
    }
    public function test_module_and_location_permission_required_for_helper(): void {
        $this->getJson(route('locations.unions_by_upazila'))->assertForbidden();
        $this->user->syncPermissions(['location_setup']);
        $this->getJson(route('locations.unions_by_upazila'))->assertForbidden();
    }
    public function test_role_create_permission_reaches_validation_without_writes(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_location_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo(['location_setup','location_setup_create']);$this->user->assignRole($role);
        $this->postJson(route('locations.store','divisions'),[])->assertUnprocessable();
        $this->get(route('locations.index','divisions'))->assertOk()->assertSee('href="'.route('locations.create','divisions').'"',false);
    }
    public function test_dynamic_location_routes_require_action_permissions(): void {
        foreach (['store'=>'create','update'=>'edit','destroy'=>'delete'] as $n=>$p) $this->assertContains('permission:location_setup_'.$p,\Illuminate\Support\Facades\Route::getRoutes()->getByName('locations.'.$n)->gatherMiddleware());
    }
}
