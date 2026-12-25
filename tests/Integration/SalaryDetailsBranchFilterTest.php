<?php

namespace Tests\Integration;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SalaryDetailsBranchFilterTest extends TestCase
{
    use DatabaseTransactions;

    private int $activeBranch;

    private int $otherBranch;

    private int $activeProcess;

    private int $otherProcess;

    private int $activeItem;

    private int $otherItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activeBranch = DB::table('sister_concerns')->insertGetId(['name' => 'Salary filter branch A']);
        $this->otherBranch = DB::table('sister_concerns')->insertGetId(['name' => 'Salary filter branch B']);
        [$this->activeProcess, $this->activeItem] = $this->salaryItem($this->activeBranch, 5);
        [$this->otherProcess, $this->otherItem] = $this->salaryItem($this->otherBranch, 5);
        $this->salaryItem($this->otherBranch, 6);
    }

    public function test_branch_user_cannot_override_active_branch_or_open_a_foreign_process(): void
    {
        $this->login('Branch_Manager');

        $this->get(route('salary-processes.details', ['salary_process' => $this->activeProcess]))
            ->assertOk()->assertViewHas('branchId', $this->activeBranch)->assertDontSee('id="branch_id"', false);
        $this->getJson(route('salary-processes.details.datatable', ['branch_id' => $this->otherBranch]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->activeItem);
        $this->getJson(route('salary-processes.details.datatable', ['salary_process' => $this->otherProcess]))->assertNotFound();
        $this->get(route('salary-processes.details', ['salary_process' => $this->otherProcess]))->assertNotFound();
        $this->getJson(route('salary-processes.item_history', ['salary_process_item' => $this->otherItem]))->assertForbidden();
    }

    public function test_admin_defaults_to_active_branch_and_can_filter_the_same_period_across_branches(): void
    {
        $this->login('Admin');

        $this->get(route('salary-processes.details', ['salary_process' => $this->activeProcess]))
            ->assertOk()->assertViewHas('branchId', $this->activeBranch)->assertSee('All Branches');
        $this->getJson(route('salary-processes.details.datatable', ['salary_process' => $this->activeProcess]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->activeItem);
        $this->getJson(route('salary-processes.details.datatable', ['salary_process' => $this->activeProcess, 'branch_id' => $this->otherBranch]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->otherItem)
            ->assertJsonPath('data.0.branch_name', 'Salary filter branch B')->assertJsonPath('data.0.checkbox', '');
        $this->getJson(route('salary-processes.details.datatable', ['salary_process' => $this->activeProcess, 'branch_id' => '']))
            ->assertOk()->assertJsonCount(2, 'data');
        $this->getJson(route('salary-processes.details.datatable', ['branch_id' => 'invalid']))->assertUnprocessable();

        $this->postJson(route('salary-processes.disburse'), [
            'item_ids' => [$this->activeItem, $this->otherItem],
            'payment_mode' => '1|2',
            'disburse_date' => '2097-05-01',
        ])->assertForbidden();
        $this->assertDatabaseHas('salary_process_items', ['id' => $this->otherItem, 'voucher_id' => null]);
    }

    private function login(string $role): void
    {
        $user = User::factory()->create(['role' => $role, 'sister_concern_id' => $this->otherBranch]);
        $user->givePermissionTo('payroll', 'salary_process_items', 'salary_process_item_edit');
        $this->actingAs($user)->withSession(['active_sister_concern_id' => $this->activeBranch]);
    }

    private function salaryItem(int $branch, int $month): array
    {
        $period = ['sister_concern_id' => $branch, 'year' => 2097, 'month' => $month];
        $process = DB::table('salary_processes')->insertGetId($period + [
            'process_date' => sprintf('2097-%02d-01', $month), 'payment_mode_account_head_id' => 1, 'create_user_id' => 1,
        ]);
        $employee = DB::table('employees')->insertGetId([
            'sister_concern_id' => $branch, 'id_no' => 'PR-'.$process, 'name' => 'Salary filter employee '.$process,
            'department_id' => 1, 'designation_id' => 1, 'shift_id' => 1, 'create_user_id' => 1, 'employee_status_id' => 1,
        ]);
        $item = DB::table('salary_process_items')->insertGetId($period + [
            'salary_process_id' => $process, 'employee_id' => $employee, 'gross' => 100, 'net_pay' => 100,
        ]);

        return [$process, $item];
    }
}
