<?php

namespace App\Services\Membership;

use App\Enumeration\PaymentPurpose;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ActivityReset
{
    // These tables are dedicated to membership activity, not the general ERP ledgers.
    private const ACTIVITY_VOUCHERS = [
        'membership_agent_transactions' => ['commission_voucher_id'],
        'membership_cashouts' => ['voucher_id', 'fee_voucher_id', 'source_voucher_id'],
        'membership_transfers' => ['voucher_id', 'recipient_voucher_id', 'fee_voucher_id'],
        'purchase_referral_payouts' => ['voucher_id'],
        'membership_milestone_bonuses' => ['voucher_id'],
        'membership_point_redemptions' => ['voucher_id'],
        'membership_point_transactions' => ['voucher_id'],
        'membership_referral_rewards' => ['voucher_id', 'payment_voucher_id'],
        'membership_registration_fees' => ['voucher_id'],
    ];

    public function run(bool $apply, array $preview = []): array
    {
        // Freeze app enrollment before removing the activity that helped identify legacy app members.
        $customers = $this->customers()->pluck('id')->all();
        $savingsHeadIds = DB::table('account_heads')->whereIntegerInRaw('supplier_id', $customers)->where('head_type', 'savings')->select('id');
        $savingsEntries = DB::table('transactions')->whereIn('account_head_id', $savingsHeadIds);
        $savingsHistory = DB::table('shomriddhi_transactions')->whereIntegerInRaw('customer_id', $customers);
        $savings = DB::table('shomriddhi_accounts')->whereIntegerInRaw('customer_id', $customers)
            ->where(fn (Builder $q) => $q->where('principal_balance', '!=', 0)->orWhere('accrued_interest', '!=', 0));

        $voucherIds = [];
        $this->addIds($voucherIds, $this->voucherIds($savingsHistory, ['voucher_id']));
        $this->addIds($voucherIds, $this->voucherIds($savingsEntries, ['voucher_id']));
        $this->addIds($voucherIds, DB::table('vouchers')->whereIn('account_head_payee_depositor_id', $savingsHeadIds)->pluck('id'));
        $activity = [];
        foreach (self::ACTIVITY_VOUCHERS as $table => $columns) {
            $activity[$table] = DB::table($table);
            $this->addIds($voucherIds, $this->voucherIds($activity[$table], $columns));
        }

        $payments = DB::table('membership_order_payments');
        foreach ($payments->select(['id', 'voucher_ids', 'refund_voucher_ids'])->lazyById() as $payment) {
            foreach ([$payment->voucher_ids, $payment->refund_voucher_ids] as $json) {
                $ids = $json === null ? [] : json_decode($json, true);
                if (! is_array($ids) || ! array_is_list($ids)) {
                    throw new RuntimeException('Invalid voucher links on membership order payment #'.$payment->id.'.');
                }
                $this->addIds($voucherIds, $ids);
            }
        }

        $checkoutPurposes = [OrderPaymentService::PAYMENT, OrderPaymentService::REFUND, PointOrderPaymentService::PAYMENT, PointOrderPaymentService::REFUND];
        // Recover historical membership-only postings even if the app-side row was already removed.
        $purposes = [...$checkoutPurposes, CashoutService::PURPOSE, CashoutService::FEE_PURPOSE,
            PaymentPurpose::$MEMBERSHIP_TRANSFER, PaymentPurpose::$MEMBERSHIP_TRANSFER_CHARGE,
            RegistrationFeeService::PURPOSE, ReferralRewardService::ACCRUAL, ReferralRewardService::REDEMPTION,
            PaymentPurpose::$REFERRAL_PAYMENT, MilestoneBonusService::PURPOSE, PaymentPurpose::$PURCHASE_REFERRAL_PAYOUT];
        $this->addIds($voucherIds, DB::table('vouchers')->whereIn('payment_purpose', $purposes)->pluck('id'));
        $this->addIds($voucherIds, $this->voucherIds(DB::table('transactions')->whereIn('payment_purpose', $purposes), ['voucher_id']));

        // A deposit funded from savings (or already posted against savings) must not survive the wallet reset.
        $fdrAccounts = DB::table('fdr_accounts')->whereIntegerInRaw('customer_id', $customers)->where(function (Builder $q) use ($voucherIds) {
            $q->where('funding_source', 'savings')->orWhereNotNull('idempotency_key')->orWhereIn('id',
                DB::table('fdr_transactions')->whereIntegerInRaw('voucher_id', array_keys($voucherIds))->select('fdr_account_id'));
        })->pluck('id')->all();
        $fdrHistory = DB::table('fdr_transactions')->whereIntegerInRaw('fdr_account_id', $fdrAccounts);
        $fdrRequests = DB::table('fdr_encashment_requests')->whereIntegerInRaw('fdr_account_id', $fdrAccounts);
        $this->addIds($voucherIds, $this->voucherIds($fdrHistory, ['voucher_id']));
        $this->addIds($voucherIds, $this->voucherIds($fdrRequests, ['voucher_id']));

        $explicitSettlements = [];
        foreach (['membership_cashouts', 'membership_transfers', 'membership_order_payments'] as $table) {
            $this->addIds($explicitSettlements, $this->voucherIds(DB::table($table), ['settlement_id']));
        }
        $settlements = DB::table('inter_company_settlements')->where(function (Builder $q) use ($explicitSettlements, $voucherIds) {
            $q->whereIntegerInRaw('id', array_keys($explicitSettlements))
                ->orWhereIntegerInRaw('sender_voucher_id', array_keys($voucherIds))
                ->orWhereIntegerInRaw('receiver_voucher_id', array_keys($voucherIds));
        });
        $settlementIds = [];
        foreach ($settlements->select('id', 'sender_voucher_id', 'receiver_voucher_id')->lazyById() as $settlement) {
            $settlementIds[] = $settlement->id;
            foreach (array_filter([$settlement->sender_voucher_id, $settlement->receiver_voucher_id]) as $voucherId) {
                if (! isset($voucherIds[$voucherId]) && ! isset($explicitSettlements[$settlement->id])) {
                    throw new RuntimeException('Accounts settlement #'.$settlement->id.' has an unclassified counterpart voucher.');
                }
                $voucherIds[$voucherId] = true;
            }
        }
        $ids = array_keys($voucherIds);

        $this->checkSharedPostings($ids, $checkoutPurposes, $customers, $fdrAccounts);

        $delete = [
            'ecommerce_referral_commission_adjustments' => DB::table('ecommerce_referral_commission_adjustments'),
            'ecommerce_referral_commissions' => DB::table('ecommerce_referral_commissions'),
            ...$activity,
            'membership_order_payments' => $payments,
            'membership_referrals' => DB::table('membership_referrals'),
            'fdr_encashment_requests' => $fdrRequests,
            'fdr_transactions' => $fdrHistory,
            'fdr_nominees' => DB::table('fdr_nominees')->whereIntegerInRaw('fdr_account_id', $fdrAccounts),
            'fdr_accounts' => DB::table('fdr_accounts')->whereIntegerInRaw('id', $fdrAccounts),
            'shomriddhi_transactions' => $savingsHistory,
            'inter_company_settlements' => DB::table('inter_company_settlements')->whereIntegerInRaw('id', $settlementIds),
            'transactions' => (clone $savingsEntries)->orWhereIntegerInRaw('voucher_id', $ids),
            'vouchers' => DB::table('vouchers')->whereIntegerInRaw('id', $ids),
        ];
        $delete['membership_registration_fees']->where(fn (Builder $q) => $q->whereNotNull('voucher_id')->orWhereNotNull('paid_at'));
        $registrationReferral = ['referral_type' => null, 'referral_code' => null, 'referrer_id' => null];
        $registrations = DB::table('membership_registration_requests')->where(function (Builder $q) {
            $q->whereNotNull('referral_type')->orWhereNotNull('referral_code')->orWhereNotNull('referrer_id');
        });
        $counts = array_map(fn (Builder $query) => $query->count(), $delete);
        $counts['registration referral fields cleared'] = $registrations->count();
        $counts['savings balances zeroed'] = $savings->count();

        if ($apply) {
            if ($counts !== $preview) {
                throw new RuntimeException('The reset counts changed after preview. Stop writes and run the command again.');
            }
            foreach ($delete as $table => $query) {
                $this->checkAffected($table, $counts[$table], $query->delete());
            }
            $this->checkAffected('registration referrals', $counts['registration referral fields cleared'], $registrations->update($registrationReferral));
            $this->checkAffected('savings balances', $counts['savings balances zeroed'], $savings->update(['principal_balance' => 0, 'accrued_interest' => 0]));
        }

        return $counts;
    }

    private function customers(): Builder
    {
        // A member number alone also exists on ordinary ERP customers. Require Member App activity or enrollment.
        return DB::table('suppliers')->whereIn('type', ['Customer', 'Agent'])->where(function (Builder $q) {
            $q->whereNotNull('pin')->orWhere('registration_source', 'app');
            $owners = [
                'customer_devices' => ['customer_id'], 'customer_kycs' => ['customer_id'],
                'membership_agents' => ['customer_id'], 'membership_registration_requests' => ['customer_id'],
                'membership_cashouts' => ['customer_id'], 'membership_transfers' => ['sender_id', 'recipient_id'],
                'membership_agent_transactions' => ['customer_id', 'initiator_id'], 'membership_order_payments' => ['customer_id'],
                'membership_registration_fees' => ['customer_id'], 'membership_referrals' => ['customer_id'],
                'membership_point_redemptions' => ['customer_id'], 'membership_point_transactions' => ['customer_id'],
                'purchase_referral_payouts' => ['customer_id'], 'fdr_encashment_requests' => ['customer_id'],
            ];
            foreach ($owners as $table => $columns) {
                foreach ($columns as $column) {
                    $q->orWhereIn('id', DB::table($table)->select($column));
                }
            }
        })->select('id');
    }

    private function checkSharedPostings(array $ids, array $checkoutPurposes, array $customers, array $fdrAccounts): void
    {
        // A live order's sales journal can contain both the ordinary sale and use of the app payment.
        // Deleting a capture in isolation would leave that sale marked paid with no funding.
        $checkout = DB::table('package_order_checkouts')->whereIn('payment_method', ['membership', 'points'])
            ->where('status', '!=', 'Cancelled')->value('id');
        if ($checkout !== null) {
            throw new RuntimeException('Ecommerce checkout #'.$checkout.' still uses a membership/points payment. Reconcile it before resetting.');
        }

        $foreignVouchers = DB::table('vouchers')->whereIntegerInRaw('id', $ids)->where(function (Builder $q) use ($checkoutPurposes) {
            $q->where(fn (Builder $sale) => $sale->where('sale_order_id', '>', 0)->where(fn (Builder $purpose) => $purpose
                ->whereNull('payment_purpose')->orWhereNotIn('payment_purpose', $checkoutPurposes)));
            foreach (['purchase_order_id', 'service_id', 'stock_conversion_id', 'stock_transfer_id', 'product_utilize_id', 'manufacture_finished_goods_id', 'company_loan_id', 'inventory_log_id'] as $column) {
                $q->orWhere($column, '>', 0);
            }
        });
        if ($foreignVouchers->exists()) {
            throw new RuntimeException('A selected voucher also belongs to an unrelated ERP record. Review voucher #'.$foreignVouchers->value('id').'.');
        }

        $otherSavingsHeads = DB::table('account_heads')->where('head_type', 'savings')->whereIntegerNotInRaw('supplier_id', $customers)->select('id');
        $kept = [
            DB::table('transactions')->whereIn('account_head_id', $otherSavingsHeads),
            DB::table('shomriddhi_transactions')->whereIntegerNotInRaw('customer_id', $customers),
            DB::table('fdr_transactions')->whereIntegerNotInRaw('fdr_account_id', $fdrAccounts),
            DB::table('fdr_encashment_requests')->whereIntegerNotInRaw('fdr_account_id', $fdrAccounts),
            DB::table('dps_transactions'), DB::table('loan_transactions'), DB::table('sale_payments'),
            DB::table('contractor_bills'), DB::table('contractor_payments'), DB::table('attachments'),
            DB::table('salary_process_items'), DB::table('fixed_asset_depreciation_logs'), DB::table('fixed_asset_disposals'),
        ];
        foreach ($kept as $query) {
            $id = $query->whereIntegerInRaw('voucher_id', $ids)->value('voucher_id');
            if ($id !== null) {
                throw new RuntimeException('Voucher #'.$id.' is also used by '.$query->from.'. No shared posting will be removed.');
            }
        }
        foreach (['salary_process_items' => ['jv_voucher_id'], 'fixed_assets' => ['purchase_voucher_id'], 'sales_returns' => ['return_voucher_id', 'replacement_voucher_id'],
            'purchase_returns' => ['return_voucher_id', 'replacement_voucher_id']] as $table => $columns) {
            foreach ($columns as $column) {
                $id = DB::table($table)->whereIntegerInRaw($column, $ids)->value($column);
                if ($id !== null) {
                    throw new RuntimeException('Voucher #'.$id.' is also used by '.$table.'. No shared posting will be removed.');
                }
            }
        }
    }

    private function checkAffected(string $table, int $expected, int $affected): void
    {
        if ($affected !== $expected) {
            throw new RuntimeException('Unexpected row count for '.$table.'. Stop writes and run the command again.');
        }
    }

    private function voucherIds(Builder $query, array $columns): iterable
    {
        foreach ($columns as $column) {
            yield from (clone $query)->whereNotNull($column)->pluck($column);
        }
    }

    private function addIds(array &$set, iterable $ids): void
    {
        foreach ($ids as $id) {
            if ((int) $id > 0) {
                $set[(int) $id] = true;
            }
        }
    }
}
