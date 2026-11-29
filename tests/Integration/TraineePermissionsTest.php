<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class TraineePermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['trainee_management']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_operations_and_reports(): void {
        foreach (['trainee.index','trainee.datatable','trainee.tasks.index','trainee.tasks.distribute','trainee.visit_type.index','trainee.visits.index','report.trainee_visits','report.trainee_performance','report.trainee_performance_summary'] as $n) $this->getJson(route($n))->assertForbidden();
        foreach (['trainee.tasks.store_distribute','trainee.visit_type.store','trainee.visits.store'] as $n) $this->postJson(route($n),[])->assertForbidden();
    }
    public function test_list_permissions_do_not_grant_create(): void {
        $this->user->givePermissionTo(['trainee_tasks','trainee_visits']);
        $this->postJson(route('trainee.tasks.store_distribute'),[])->assertForbidden();
        $this->postJson(route('trainee.visit_type.store'),[])->assertForbidden();
        $this->postJson(route('trainee.visits.store'),[])->assertForbidden();
        $this->user->givePermissionTo(['trainee_tasks_create','trainee_visits_create']);
        $this->postJson(route('trainee.tasks.store_distribute'),[])->assertUnprocessable();
        $this->postJson(route('trainee.visit_type.store'),[])->assertUnprocessable();
        // Existing business rule: only a Trainee can log visits.
        $this->postJson(route('trainee.visits.store'),[])->assertForbidden();
    }
    public function test_report_menu_requires_leaf_and_supports_role_inheritance(): void {
        $this->user->givePermissionTo('trainee_reports');
        $this->get(route('trainee_management.dashboard'))->assertOk()->assertDontSee(route('report.trainee_visits'),false)->assertDontSee('href="'.route('trainee.index').'"',false);
        $this->getJson(route('report.trainee_visits'))->assertForbidden();
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_trainee_'.uniqid(),'guard_name'=>'web']);$role->givePermissionTo('trainee_visits_report');$this->user->assignRole($role);
        $this->get(route('trainee_management.dashboard'))->assertOk()->assertSee(route('report.trainee_visits'),false)->assertDontSee(route('report.trainee_performance'),false);
    }
}
