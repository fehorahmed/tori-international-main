<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class HrmOperationsPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['hrm']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_movement_attendance_and_settings(): void {
        foreach (['employee-movements.index','employee-movements.datatable','employee-movements.create','employees.attendance','employees.attendance.success','hrm-settings.index'] as $name) $this->getJson(route($name))->assertForbidden();
        $this->postJson(route('employee-movements.store'),[])->assertForbidden();
        $this->postJson(route('employees.attendance'),[])->assertForbidden();
        $this->postJson(route('hrm-settings.update'),[])->assertForbidden();
    }
    public function test_movement_list_does_not_grant_create(): void {
        $this->user->givePermissionTo('employee_movement');
        $this->get(route('employee-movements.index'))->assertOk()->assertDontSee('Employee Movement Create');
        $this->getJson(route('employee-movements.create'))->assertForbidden();
        $this->postJson(route('employee-movements.store'),[])->assertForbidden();
        $this->user->givePermissionTo('employee_movement_create');
        $this->postJson(route('employee-movements.store'),[])->assertUnprocessable();
    }
    public function test_cross_branch_movement_edit_update_and_delete_are_denied(): void {
        $this->user->givePermissionTo(['employee_movement','employee_movement_edit','employee_movement_delete']);
        $movement=\App\Models\Hrm\EmployeeMovement::create(['sister_concern_id'=>999999,'employee_id'=>\App\Models\Hrm\Employee::firstOrFail()->id,'start_date'=>today(),'end_date'=>today(),'create_user_id'=>$this->user->id]);
        $this->getJson(route('employee-movements.edit',$movement))->assertForbidden();
        $this->putJson(route('employee-movements.update',$movement),[])->assertForbidden();
        $this->deleteJson(route('employee-movements.destroy',$movement))->assertForbidden();
        $this->assertNull($movement->fresh()->deleted_at);
    }
    public function test_settings_role_permission_reaches_validation_without_writes(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_hrm_ops_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo('hrm_settings');
        $this->user->assignRole($role);
        $this->postJson(route('hrm-settings.update'),[])->assertUnprocessable();
        $this->get(route('hrm.dashboard'))->assertOk()->assertSee(route('hrm-settings.index'),false)->assertDontSee(route('employee-movements.index'),false);
    }
    public function test_attendance_permission_allows_form_and_invalid_submission_without_sending(): void {
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        $this->user->givePermissionTo('employee_attendance');
        $this->user->employee_id=\App\Models\Hrm\Employee::firstOrFail()->id;
        $this->get(route('employees.attendance'))->assertOk();
        $this->postJson(route('employees.attendance'),[])->assertUnprocessable();
    }
}
