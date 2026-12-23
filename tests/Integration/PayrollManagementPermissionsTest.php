<?php
namespace Tests\Integration;
use App\Enumeration\ReservedAccountHead;
use App\Enumeration\TransactionType;
use App\Enumeration\VoucherType;
use App\Models\Account\AccountHead;
use App\Models\Account\Voucher;
use App\Models\Hrm\Employee;
use App\Models\Payroll\EmployeeAdvance;
use App\Models\Payroll\SalaryProcessItem;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class PayrollManagementPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['payroll']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_module_alone_denies_structures_advances_and_report(): void {
        foreach (['salary-structures.index','salary-structures.datatable','salary-structures.create','employee-advances.index','employee-advances.requests','employee-advances.datatable','employee-advances.requests-datatable','employee-advances.create'] as $name) $this->getJson(route($name))->assertForbidden();
        foreach (['salary-structures.store','employee-advances.store'] as $name) $this->postJson(route($name),[])->assertForbidden();
    }
    public function test_list_access_does_not_grant_create_or_approval(): void {
        $this->user->givePermissionTo(['salary_structures','employee_advances']);
        $this->get(route('salary-structures.index'))->assertOk()->assertDontSee('href="'.route('salary-structures.create').'"',false);
        $r=$this->get(route('employee-advances.requests'))->assertOk();
        $this->assertCount(0,$r->viewData('paymentModes'));
        $r->assertDontSee('id="btn-confirm-approve"',false);
        $this->postJson(route('salary-structures.store'),[])->assertForbidden();
        $this->postJson(route('employee-advances.store'),[])->assertForbidden();
    }
    public function test_create_permissions_reach_validation_without_financial_writes(): void {
        $this->user->givePermissionTo(['salary_structures','salary_structure_create','employee_advances','employee_advance_create']);
        $this->postJson(route('salary-structures.store'),[])->assertUnprocessable();
        $this->postJson(route('employee-advances.store'),[])->assertUnprocessable();
    }
    public function test_approve_and_reject_are_independent_and_branch_scoped(): void {
        $a=\App\Models\Payroll\EmployeeAdvance::create(['employee_id'=>\App\Models\Hrm\Employee::firstOrFail()->id,'sister_concern_id'=>$this->user->activeConcernId(),'date'=>today(),'amount'=>10,'status'=>'Pending','created_by'=>$this->user->id]);
        $this->user->givePermissionTo('employee_advances');
        $this->postJson(route('employee-advances.approve',$a),[])->assertForbidden();
        $this->postJson(route('employee-advances.reject',$a),[])->assertForbidden();
        $this->user->givePermissionTo('employee_advance_approve');
        $this->postJson(route('employee-advances.approve',$a),[])->assertUnprocessable();
        $this->postJson(route('employee-advances.reject',$a),[])->assertForbidden();
        $a->sister_concern_id=999999;$a->save();
        $this->user->givePermissionTo('employee_advance_reject');
        $this->postJson(route('employee-advances.approve',$a),[])->assertForbidden();
        $this->postJson(route('employee-advances.reject',$a),[])->assertForbidden();
        $this->assertSame('Pending',$a->fresh()->status);
    }
    public function test_role_permission_allows_structure_list_without_edit_controls(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_payroll_mgmt_'.uniqid(),'guard_name'=>'web']);
        $role->givePermissionTo('salary_structures');$this->user->assignRole($role);
        $r=$this->getJson(route('salary-structures.datatable',['draw'=>1,'length'=>10]))->assertOk();
        foreach ($r->json('data') as $row) $this->assertStringNotContainsString('btn-change-status',$row['action']);
    }

    public function test_pending_advance_can_only_be_deleted_with_permission_in_its_own_branch(): void
    {
        $advance = $this->advanceRequest();
        $url = route('employee-advances.destroy', $advance);
        $this->user->givePermissionTo('employee_advances');
        $this->deleteJson($url)->assertForbidden();

        $this->user->givePermissionTo('employee_advance_delete');
        $advance->update(['sister_concern_id' => 999999]);
        $this->deleteJson($url)->assertForbidden();

        $advance->update(['sister_concern_id' => $this->user->activeConcernId()]);
        $this->deleteJson($url)->assertOk();
        $this->assertSoftDeleted($advance);
    }

    public function test_salary_deduction_locks_approved_advance_even_without_a_salary_voucher(): void
    {
        $this->user->givePermissionTo(['employee_advances', 'employee_advance_delete']);
        $advance = $this->advanceRequest(['status' => 'Approved', 'approved_at' => now()->addDay()]);
        SalaryProcessItem::create([
            'sister_concern_id' => $advance->sister_concern_id,
            'salary_process_id' => 0,
            'employee_id' => $advance->employee_id,
            'year' => now()->year,
            'month' => now()->month,
            'advance' => 5,
            'updated_at' => now()->addDay()->addMinute(),
        ]);

        $this->getJson(route('employee-advances.requests-datatable', ['employee_id' => $advance->employee_id]))
            ->assertOk()->assertSee('Locked by salary process');
        $this->deleteJson(route('employee-advances.destroy', $advance))
            ->assertConflict()->assertJsonFragment([
                'message' => 'This advance cannot be deleted because it may be included in a processed salary deduction.',
            ]);
        $this->assertNotSoftDeleted($advance);
    }

    public function test_unused_approved_advance_deletes_its_voucher_and_both_entries(): void
    {
        $this->user->givePermissionTo(['employee_advances', 'employee_advance_delete']);
        $advanceHead = AccountHead::where('reserved_id', ReservedAccountHead::EMPLOYEE_ADVANCE)->firstOrFail();
        $paymentHead = AccountHead::where('payment_mode', '>', 0)->firstOrFail();
        $advance = $this->advanceRequest([
            'status' => 'Approved',
            'approved_at' => now()->addDay(),
            'voucher_no' => uniqid('advance-test-'),
        ]);
        $voucher = Voucher::create([
            'voucher_no' => $advance->voucher_no,
            'sister_concern_id' => $advance->sister_concern_id,
            'voucher_type' => VoucherType::$PAYMENT_VOUCHER,
            'voucher_no_group_sl' => 1,
            'date' => today(),
            'amount' => $advance->amount,
            'payment_account_head_id' => $paymentHead->id,
            'user_id' => $this->user->id,
        ]);
        $entries = $voucher->transactions()->createMany([
            ['account_head_id' => $advanceHead->id, 'transaction_type' => TransactionType::$DEBIT] + $this->voucherEntry($voucher, $advance),
            ['account_head_id' => $paymentHead->id, 'transaction_type' => TransactionType::$CREDIT] + $this->voucherEntry($voucher, $advance),
        ]);

        $this->deleteJson(route('employee-advances.destroy', $advance))->assertOk();
        $this->assertSoftDeleted($advance);
        $this->assertSoftDeleted($voucher);
        foreach ($entries as $entry) {
            $this->assertSoftDeleted($entry);
        }
    }

    private function advanceRequest(array $attributes = []): EmployeeAdvance
    {
        return EmployeeAdvance::create($attributes + [
            'employee_id' => Employee::firstOrFail()->id,
            'sister_concern_id' => $this->user->activeConcernId(),
            'date' => today(),
            'amount' => 10,
            'created_by' => $this->user->id,
        ]);
    }

    private function voucherEntry(Voucher $voucher, EmployeeAdvance $advance): array
    {
        return [
            'voucher_no' => $voucher->voucher_no,
            'sister_concern_id' => $voucher->sister_concern_id,
            'voucher_type' => $voucher->voucher_type,
            'voucher_no_group_sl' => $voucher->voucher_no_group_sl,
            'date' => today(),
            'employee_id' => $advance->employee_id,
            'amount' => $advance->amount,
            'user_id' => $this->user->id,
        ];
    }
}
