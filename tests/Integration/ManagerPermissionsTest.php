<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class ManagerPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['manager_management']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_assignment_helpers_and_writes(): void {
        foreach (['manager-assignments.datatable','manager-assignments.create','area-manager-assignments.index','branch-manager-assignments.index'] as $n) $this->getJson(route($n))->assertForbidden();
        foreach (['manager-assignments.store','manager-assignments.release'] as $n) $this->postJson(route($n),[])->assertForbidden();
    }
    public function test_area_permissions_cannot_be_used_for_branch_requests(): void {
        $this->user->givePermissionTo(['area_manager_assignments','area_manager_assignment_view','area_manager_assignment_create']);
        $this->getJson(route('manager-assignments.datatable',['manager_type'=>'Area_Manager','draw'=>1,'length'=>1]))->assertOk();
        $this->getJson(route('manager-assignments.datatable',['manager_type'=>'Branch_Manager']))->assertForbidden();
        $this->getJson(route('manager-assignments.create',['type'=>'Branch_Manager']))->assertForbidden();
        $this->postJson(route('manager-assignments.store'),['manager_type'=>'Branch_Manager'])->assertForbidden();
        $this->postJson(route('manager-assignments.store'),['manager_type'=>'Area_Manager'])->assertUnprocessable();
    }
    public function test_release_checks_saved_assignment_type_and_does_not_mutate_denied_record(): void {
        $a=\App\Models\ManagerManagement\ManagerAssignment::create(['manager_id'=>\App\Models\Hrm\Employee::firstOrFail()->id,'sister_concern_id'=>$this->user->activeConcernId(),'manager_type'=>'Branch_Manager','assigned_date'=>today(),'status'=>1]);
        $this->user->givePermissionTo(['area_manager_assignments','area_manager_assignment_delete']);
        $this->postJson(route('manager-assignments.release'),['id'=>$a->id,'unassigned_date'=>today()->toDateString(),'manager_type'=>'Area_Manager'])->assertForbidden();
        $this->assertEquals(1,$a->fresh()->status);
    }
    public function test_role_view_permission_does_not_grant_create(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_manager_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo(['branch_manager_assignments','branch_manager_assignment_view']);$this->user->assignRole($role);
        $this->get(route('branch-manager-assignments.index'))->assertOk()->assertDontSee('href="'.route('manager-assignments.create',['type'=>'Branch_Manager']).'"',false);
        $this->getJson(route('manager-assignments.create'))->assertForbidden();
    }
}
