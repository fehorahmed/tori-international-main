<?php

namespace Tests\Integration;

use App\Models\Account\AccountHead;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MembershipActivityResetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_reset_removes_both_sides_of_app_postings_and_keeps_unrelated_accounts(): void
    {
        $member = DB::table('suppliers')->insertGetId(['name' => 'Reset member', 'type' => 'Customer', 'status' => 1, 'registration_source' => 'app']);
        $agent = DB::table('suppliers')->insertGetId(['name' => 'Reset agent', 'type' => 'Agent', 'status' => 1]);
        $erpCustomer = DB::table('suppliers')->insertGetId(['name' => 'ERP-only customer', 'type' => 'Customer', 'status' => 1, 'member_no' => 'ERP-001']);
        $memberAccount = $this->savings($member);
        $agentAccount = $this->savings($agent);
        $erpAccount = $this->savings($erpCustomer);
        $memberHead = $this->accountHead($member);
        $agentHead = $this->accountHead($agent);
        $erpHead = $this->accountHead($erpCustomer);
        $cash = $this->accountHead();

        $source = $this->journal($agentHead, $cash, 28);
        $receiver = $this->journal($cash, $memberHead, 28);
        $fee = $this->journal($memberHead, $cash, 29);
        $commission = $this->journal($cash, $agentHead);
        $legacySavings = $this->journal($cash, $memberHead);
        $unrelated = $this->journal($cash, $erpHead);

        $settlement = DB::table('inter_company_settlements')->insertGetId([
            'from_sister_concern_id' => 1, 'to_sister_concern_id' => 2, 'date' => '2026-12-01',
            'amount' => 100, 'sender_voucher_id' => $source, 'receiver_voucher_id' => $receiver,
        ]);
        $transfer = DB::table('membership_transfers')->insertGetId([
            'reference' => 'reset-transfer', 'sender_id' => $agent, 'recipient_id' => $member,
            'sender_account_id' => $agentAccount, 'recipient_account_id' => $memberAccount,
            'idempotency_key' => Str::uuid()->toString(), 'quote_hash' => str_repeat('1', 64),
            'amount' => 100, 'fee' => 100, 'total' => 200, 'channel' => 'agent_cashin',
            'voucher_id' => $source, 'recipient_voucher_id' => $receiver, 'fee_voucher_id' => $fee, 'settlement_id' => $settlement,
        ]);
        DB::table('membership_agent_transactions')->insert([
            'reference' => 'reset-agent', 'type' => 'agent_cashin', 'agent_id' => 1, 'initiator_id' => $agent,
            'customer_id' => $member, 'transfer_id' => $transfer, 'idempotency_key' => Str::uuid()->toString(),
            'quote_hash' => str_repeat('1', 64), 'amount' => 100, 'settings_snapshot' => '{}', 'commission_voucher_id' => $commission, 'completed_at' => now(),
        ]);
        $history = DB::table('shomriddhi_transactions')->insertGetId([
            'customer_id' => $member, 'voucher_id' => $receiver, 'type' => 'deposit', 'amount' => 100, 'date' => '2026-12-01',
            'status' => 'Approved', 'created_by' => 1, 'deleted_at' => now(),
        ]);
        $referral = DB::table('membership_referrals')->insertGetId([
            'customer_id' => $member, 'referrer_type' => 'membership_agent', 'referrer_id' => $agent, 'referral_code' => 'reset-agent',
        ]);
        $request = DB::table('membership_registration_requests')->insertGetId([
            'customer_id' => $member, 'mobile_no' => '01700000000', 'session_hash' => str_repeat('1', 64), 'device_id' => 'reset-device',
            'branch_id' => 1, 'name' => 'Reset member', 'website_password' => 'fixture', 'terms_accepted_at' => now(), 'otp_sent_at' => now(),
            'referral_type' => 'membership_agent', 'referrer_id' => $agent, 'referral_code' => 'reset-agent',
        ]);
        $payout = $this->journal($cash, $memberHead, 40);
        DB::table('purchase_referral_payouts')->insert([
            'customer_id' => $member, 'account_id' => $memberAccount, 'voucher_id' => $payout,
            'request_key' => Str::uuid()->toString(), 'amount' => 100, 'created_at' => now(),
        ]);

        $fdr = DB::table('fdr_accounts')->insertGetId([
            'fdr_no' => 'reset-fdr', 'customer_id' => $member, 'scheme_id' => 1, 'principal_amount' => 100,
            'opening_date' => '2026-12-01', 'maturity_date' => '2027-12-01', 'funding_source' => 'savings',
        ]);
        $fdrVoucher = $this->journal($cash, $cash);
        DB::table('fdr_transactions')->insert([
            'fdr_account_id' => $fdr, 'voucher_id' => $fdrVoucher, 'type' => 'Deposit', 'amount' => 100, 'date' => '2026-12-01',
        ]);
        DB::table('fdr_encashment_requests')->insert([
            'fdr_account_id' => $fdr, 'customer_id' => $member, 'origin_sister_concern_id' => 1,
            'idempotency_key' => 'reset-fdr-request', 'requested_date' => '2026-12-02', 'preview' => '{}',
        ]);

        $this->artisan('membership:reset-activity')->expectsOutput('Preview only. No data was changed.')->assertSuccessful();
        $this->assertDatabaseHas('vouchers', ['id' => $source]);
        $this->assertDatabaseHas('shomriddhi_accounts', ['id' => $memberAccount, 'principal_balance' => 125]);

        $confirmation = 'Permanently apply this reset to '.DB::connection()->getDatabaseName().'?';
        $this->artisan('membership:reset-activity', ['--apply' => true])->expectsConfirmation($confirmation, 'yes')->assertSuccessful();

        foreach ([$source, $receiver, $fee, $commission, $legacySavings, $payout, $fdrVoucher] as $voucher) {
            $this->assertDatabaseMissing('vouchers', ['id' => $voucher]);
            $this->assertDatabaseMissing('transactions', ['voucher_id' => $voucher]);
        }
        $this->assertDatabaseMissing('inter_company_settlements', ['id' => $settlement]);
        $this->assertDatabaseMissing('membership_transfers', ['id' => $transfer]);
        $this->assertDatabaseMissing('membership_agent_transactions', ['transfer_id' => $transfer]);
        $this->assertDatabaseMissing('shomriddhi_transactions', ['id' => $history]);
        $this->assertDatabaseMissing('membership_referrals', ['id' => $referral]);
        $this->assertDatabaseHas('membership_registration_requests', [
            'id' => $request, 'customer_id' => $member, 'referral_code' => null, 'referral_type' => null, 'referrer_id' => null,
        ]);
        $this->assertDatabaseMissing('purchase_referral_payouts', ['voucher_id' => $payout]);
        $this->assertDatabaseMissing('fdr_encashment_requests', ['fdr_account_id' => $fdr]);
        $this->assertDatabaseMissing('fdr_accounts', ['id' => $fdr]);
        foreach ([$memberAccount, $agentAccount] as $account) {
            $this->assertDatabaseHas('shomriddhi_accounts', ['id' => $account, 'principal_balance' => 0, 'accrued_interest' => 0]);
        }
        foreach ([$member, $agent] as $customer) {
            $this->assertDatabaseHas('suppliers', ['id' => $customer]);
        }
        $this->assertEquals(0, AccountHead::findOrFail($memberHead)->getCurrentBalance());
        $this->assertEquals(0, AccountHead::findOrFail($agentHead)->getCurrentBalance());
        $this->assertDatabaseHas('shomriddhi_accounts', ['id' => $erpAccount, 'principal_balance' => 125, 'accrued_interest' => 3]);
        $this->assertDatabaseHas('vouchers', ['id' => $unrelated]);
        $this->assertDatabaseHas('transactions', ['voucher_id' => $unrelated, 'account_head_id' => $cash]);
        $this->artisan('membership:reset-activity', ['--apply' => true])->expectsConfirmation($confirmation, 'yes')->assertSuccessful();
    }

    public function test_shared_sales_voucher_blocks_reset_without_changing_the_wallet(): void
    {
        $member = DB::table('suppliers')->insertGetId(['name' => 'Reset member', 'type' => 'Customer', 'status' => 1, 'registration_source' => 'app']);
        $account = $this->savings($member);
        $voucher = $this->journal($this->accountHead(), $this->accountHead($member));
        DB::table('vouchers')->where('id', $voucher)->update(['sale_order_id' => 123]);

        $this->artisan('membership:reset-activity', ['--apply' => true])
            ->expectsOutput('A selected voucher also belongs to an unrelated ERP record. Review voucher #'.$voucher.'.')
            ->assertFailed();
        $this->assertDatabaseHas('vouchers', ['id' => $voucher]);
        $this->assertDatabaseHas('shomriddhi_accounts', ['id' => $account, 'principal_balance' => 125]);
    }

    public function test_failed_posting_delete_rolls_back_earlier_deletions(): void
    {
        $member = DB::table('suppliers')->insertGetId(['name' => 'Reset member', 'type' => 'Customer', 'status' => 1, 'registration_source' => 'app']);
        $account = $this->savings($member);
        $voucher = $this->journal($this->accountHead(), $this->accountHead($member));
        $history = DB::table('shomriddhi_transactions')->insertGetId([
            'customer_id' => $member, 'voucher_id' => $voucher, 'type' => 'deposit', 'amount' => 100, 'date' => '2026-12-01',
            'status' => 'Approved', 'created_by' => 1,
        ]);
        DB::connection()->beforeExecuting(function (string $sql) {
            if (str_starts_with($sql, 'delete from `vouchers`')) {
                throw new \RuntimeException('Simulated failure deleting vouchers.');
            }
        });

        $this->artisan('membership:reset-activity', ['--apply' => true])
            ->expectsConfirmation('Permanently apply this reset to '.DB::connection()->getDatabaseName().'?', 'yes')
            ->expectsOutput('No reset changes were committed.')->assertFailed();

        $this->assertDatabaseHas('vouchers', ['id' => $voucher]);
        $this->assertDatabaseHas('transactions', ['voucher_id' => $voucher]);
        $this->assertDatabaseHas('shomriddhi_transactions', ['id' => $history]);
        $this->assertDatabaseHas('shomriddhi_accounts', ['id' => $account, 'principal_balance' => 125]);
    }

    public function test_live_checkout_is_blocked_and_refunded_checkout_keeps_its_sales_journal(): void
    {
        $member = DB::table('suppliers')->insertGetId(['name' => 'Reset member', 'type' => 'Customer', 'status' => 1]);
        $account = $this->savings($member);
        $order = DB::table('sale_orders')->insertGetId([
            'sister_concern_id' => 1, 'customer_id' => $member, 'date' => '2026-12-01', 'user_id' => 1, 'type' => 6, 'total' => 100, 'paid' => 100,
        ]);
        $checkout = DB::table('package_order_checkouts')->insertGetId([
            'sale_order_id' => $order, 'customer_id' => $member, 'warehouse_id' => 1, 'request_key' => Str::uuid()->toString(),
            'request_hash' => str_repeat('1', 64), 'billing' => '{}', 'lines' => '[]', 'payment_method' => 'membership', 'status' => 'Confirmed',
        ]);
        $advance = $this->accountHead();
        $savings = $this->accountHead($member);
        $debit = $this->journal($savings, $advance, 31);
        $reversal = $this->journal($advance, $savings, 32);
        $sales = $this->journal($this->accountHead(), $advance);
        DB::table('vouchers')->whereIn('id', [$debit, $reversal, $sales])->update(['sale_order_id' => $order]);
        DB::table('membership_order_payments')->insert([
            'checkout_id' => $checkout, 'customer_id' => $member, 'account_id' => $account, 'amount' => 100,
            'voucher_ids' => json_encode([$debit]), 'status' => 'Paid',
        ]);

        $this->artisan('membership:reset-activity')->expectsOutput('Ecommerce checkout #'.$checkout.' still uses a membership/points payment. Reconcile it before resetting.')->assertFailed();
        $this->assertDatabaseHas('vouchers', ['id' => $debit]);

        DB::table('membership_order_payments')->where('checkout_id', $checkout)->update(['status' => 'Refunded', 'refund_voucher_ids' => json_encode([$reversal])]);
        DB::table('package_order_checkouts')->where('id', $checkout)->update(['status' => 'Cancelled']);
        DB::table('sale_orders')->where('id', $order)->update(['status' => 4, 'paid' => 0]);

        $this->artisan('membership:reset-activity', ['--apply' => true])
            ->expectsConfirmation('Permanently apply this reset to '.DB::connection()->getDatabaseName().'?', 'yes')->assertSuccessful();
        $this->assertDatabaseMissing('membership_order_payments', ['checkout_id' => $checkout]);
        $this->assertDatabaseMissing('vouchers', ['id' => $debit]);
        $this->assertDatabaseMissing('vouchers', ['id' => $reversal]);
        $this->assertDatabaseHas('vouchers', ['id' => $sales]);
        $this->assertDatabaseHas('sale_orders', ['id' => $order, 'status' => 4]);
    }

    public function test_admin_url_previews_then_runs_artisan_only_after_confirmation(): void
    {
        if (! \Illuminate\Support\Facades\Route::has('membership.reset-activity.show')) {
            $this->markTestSkipped('The browser reset route is temporarily disabled.');
        }

        $url = '/admin/membership/reset-activity';
        $member = DB::table('suppliers')->insertGetId(['name' => 'Reset member', 'type' => 'Customer', 'status' => 1, 'registration_source' => 'app']);
        $account = $this->savings($member);
        $voucher = $this->journal($this->accountHead(), $this->accountHead($member));

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'Branch_Manager']));
        $this->get($url)->assertForbidden();
        $this->post($url, ['confirmation' => 'RESET'])->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->get($url)->assertOk()->assertSee('Preview only. No data was changed.');
        $this->assertDatabaseHas('vouchers', ['id' => $voucher]);
        $token = session('membership_reset_preview_token');
        $this->assertIsString($token);
        $this->from($url)->post($url, ['preview_token' => $token, 'confirmation' => 'wrong'])
            ->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('shomriddhi_accounts', ['id' => $account, 'principal_balance' => 125]);

        $submission = ['preview_token' => $token, 'confirmation' => 'RESET'];
        $this->post($url, $submission)->assertRedirect($url)->assertSessionHas('membership_reset_result.success', true);
        $this->assertDatabaseMissing('vouchers', ['id' => $voucher]);
        $this->assertDatabaseHas('shomriddhi_accounts', ['id' => $account, 'principal_balance' => 0]);
        $this->post($url, $submission)->assertRedirect($url)->assertSessionHasErrors('confirmation');
    }

    private function savings(int $customer): int
    {
        return DB::table('shomriddhi_accounts')->insertGetId(['customer_id' => $customer, 'principal_balance' => 125, 'accrued_interest' => 3]);
    }

    private function accountHead(?int $customer = null): int
    {
        return DB::table('account_heads')->insertGetId(['name' => 'Reset fixture', 'supplier_id' => $customer, 'head_type' => $customer ? 'savings' : 'primary']);
    }

    private function journal(int $debit, int $credit, ?int $purpose = null): int
    {
        $common = ['date' => '2026-12-01', 'voucher_no' => Str::uuid()->toString(), 'voucher_no_group_sl' => 1,
            'voucher_type' => 1, 'user_id' => 1, 'payment_purpose' => $purpose, 'amount' => 100];
        $voucher = DB::table('vouchers')->insertGetId($common);
        DB::table('transactions')->insert([
            $common + ['account_head_id' => $debit, 'transaction_type' => 1, 'voucher_id' => $voucher],
            $common + ['account_head_id' => $credit, 'transaction_type' => 2, 'voucher_id' => $voucher],
        ]);

        return $voucher;
    }
}
