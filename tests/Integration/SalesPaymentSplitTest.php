<?php

namespace Tests\Integration;

use App\Enumeration\ReservedAccountGroup;
use App\Enumeration\SupplierType;
use App\Enumeration\TransactionType;
use App\Enumeration\VoucherType;
use App\Jobs\CalculateIncentiveJob;
use App\Models\Account\AccountGroup;
use App\Models\Account\AccountHead;
use App\Models\Account\Transaction;
use App\Models\BranchManagement\SisterConcern;
use App\Models\Hrm\Employee;
use App\Models\Inventory\Inventory;
use App\Models\Sales\SaleOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class SalesPaymentSplitTest extends TestCase
{
    use DatabaseTransactions;

    private Supplier $customer;
    private Inventory $inventory;
    private Employee $salesRep;
    private AccountHead $paymentHead;
    private Transaction $openingCredit;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = SisterConcern::where('is_head_office', true)->firstOrFail();
        $user = User::firstOrFail();
        $user->syncRoles([]);
        $user->syncPermissions(['sales', 'sales_create', 'sales_payment_receive', 'sales_delete']);
        $user->forceFill(['role' => 'Branch_Manager', 'status' => 1, 'email_verified_at' => now()]);
        $this->actingAs($user)->withSession(['active_sister_concern_id' => $branch->id]);
        Bus::fake([CalculateIncentiveJob::class]);

        $this->customer = Supplier::withoutEvents(fn () => Supplier::create([
            'name' => 'Payment split test customer',
            'type' => SupplierType::$CUSTOMER,
            'status' => 1,
            'origin_sister_concern_id' => $branch->id,
        ]));
        $this->inventory = Inventory::where('sister_concern_id', $branch->id)
            ->where('quantity', '>=', 4)->whereHas('product')->firstOrFail();
        $this->salesRep = Employee::where('sister_concern_id', $branch->id)->firstOrFail();
        $this->paymentHead = AccountHead::where('payment_mode', '>', 0)
            ->where(fn ($query) => $query->whereNull('sister_concern_id')->orWhere('sister_concern_id', $branch->id))
            ->firstOrFail();

        $receivables = AccountGroup::where('reserved_id', ReservedAccountGroup::ACCOUNTS_RECEIVABLE)->firstOrFail();
        $customerHead = AccountHead::create([
            'account_group_id' => $receivables->id,
            'code' => generateAccountCode($receivables->top_reserved_id),
            'head_type' => 'primary',
            'name' => $this->customer->name,
            'supplier_id' => $this->customer->id,
        ]);
        $this->openingCredit = Transaction::create([
            'sister_concern_id' => $branch->id,
            'voucher_id' => 0,
            'voucher_no' => 'test-opening-credit',
            'voucher_no_group_sl' => 0,
            'voucher_type' => VoucherType::$JOURNAL_VOUCHER,
            'account_head_id' => $customerHead->id,
            'transaction_type' => TransactionType::$CREDIT,
            'amount' => 21200,
            'date' => today(),
            'user_id' => $user->id,
        ]);
    }

    public function test_unpaid_invoice_automatically_uses_available_advance(): void
    {
        $this->saveInvoice(0);
        $sale = SaleOrder::where('customer_id', $this->customer->id)->sole();

        $this->assertEquals(21200, $sale->advance_adjust);
        $this->assertEquals(3300, $sale->due);
        $this->assertNull($sale->instantCollection);
        $this->assertEquals(0, $this->customer->availableSalesAdvance());
    }

    public function test_new_payment_is_applied_before_existing_advance(): void
    {
        $this->saveInvoice(3500);
        $sale = SaleOrder::where('customer_id', $this->customer->id)->sole();

        $this->assertEquals(3500, $sale->instantCollection->amount);
        $this->assertEquals(21000, $sale->advance_adjust);
        $this->assertEquals(24500, $sale->paid);
        $this->assertEquals(0, $sale->due);
        $this->assertEquals(200, $this->customer->availableSalesAdvance());
    }

    public function test_overpayment_creates_a_separate_advance_receipt_visible_in_customer_payment_history(): void
    {
        $this->saveInvoice(25000);
        $sale = SaleOrder::where('customer_id', $this->customer->id)->sole();

        $this->assertEquals(24500, $sale->instantCollection->amount);
        $this->assertEquals(24500, $sale->paid);
        $this->assertEquals(0, $sale->advance_adjust);
        $this->assertEquals(0, $sale->due);
        $this->assertEquals(21700, $this->customer->availableSalesAdvance());

        $receipt = $sale->excessAdvanceReceipt()->sole();
        $this->assertEquals(500, $receipt->amount);
        $this->assertEquals($this->paymentHead->id, $receipt->payment_account_head_id);
        $this->assertCount(2, $receipt->transactions);
        $this->assertTrue($sale->instantCollection->isPartOfSaleOverpayment());
        $this->assertTrue($receipt->isPartOfSaleOverpayment());

        $this->getJson(route('customer-payment.history.datatable', ['customer' => $this->customer->id]))
            ->assertOk()->assertSee('Advance Receive')->assertSee('500.00');
        $this->get(route('sales.details', $sale))->assertOk()->assertSee('Excess Received as Customer Advance');
        $this->deleteJson(route('sales.destroy', $sale))->assertJsonPath('success', false);
        $this->assertNotSoftDeleted($sale);
        $this->assertNotSoftDeleted($receipt);
    }

    public function test_customer_without_advance_can_still_make_a_partial_payment(): void
    {
        $this->openingCredit->delete();
        $this->get(route('sales.create'))->assertOk()->assertSee('Advance Used')
            ->assertSee('New Payment')->assertSee('Excess to Customer Advance');
        $this->saveInvoice(3500);

        $sale = SaleOrder::where('customer_id', $this->customer->id)->sole();
        $this->assertEquals(21000, $sale->due);
        $this->assertEquals(0, $this->customer->availableSalesAdvance());
    }

    public function test_excess_does_not_bypass_the_existing_due_before_advance_rule(): void
    {
        $this->openingCredit->delete();
        $this->saveInvoice(24000);

        $this->postJson(route('sales.store'), $this->invoice(25000))
            ->assertUnprocessable()->assertJsonValidationErrors('paid_amount');
        $this->assertSame(1, SaleOrder::where('customer_id', $this->customer->id)->count());
    }

    private function saveInvoice(int $newPayment): void
    {
        $this->post(route('sales.store'), $this->invoice($newPayment))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull(session('error'), (string) session('error'));
    }

    private function invoice(int $newPayment): array
    {
        return [
            'is_pos' => 0,
            'customer' => $this->customer->id,
            'memo_no' => 'payment-split-test',
            'date' => today()->toDateString(),
            'discount_type' => 1,
            'sub_total' => 24500,
            'total_amount' => 24500,
            'paid_amount' => $newPayment,
            'payment_method' => $newPayment > 0 ? $this->paymentHead->id : null,
            'warehouse' => $this->inventory->warehouse_id,
            'sr' => $this->salesRep->id,
            'product_id' => [$this->inventory->product_id],
            'inventory_id' => [$this->inventory->id],
            'product_quantity' => [4],
            'product_unit_price' => [6125],
            'product_code' => [$this->inventory->product_code],
        ];
    }
}
