<?php

namespace App\Services\Membership;

use App\Enumeration\PaymentPurpose;
use App\Models\Account\AccountHead;
use App\Models\ShomriddhiAdvance\ShomriddhiAccount;
use App\Models\ShomriddhiAdvance\ShomriddhiTransaction;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PurchaseReferralPayoutService
{
    private static function commissions(int $customerId): Builder
    {
        return DB::table('ecommerce_referral_commissions as c')
            ->where('c.referrer_id', $customerId)->whereIn('c.referrer_type', ['member', 'membership_agent'])
            ->where('c.commission_amount', '>', 0);
    }

    private static function payouts(int $customerId): Builder
    {
        return DB::table('purchase_referral_payouts')->where('customer_id', $customerId);
    }

    private static function balances(int $customerId, CarbonImmutable $cutoff): array
    {
        $adjustments = self::commissions($customerId)
            ->join('ecommerce_referral_commission_adjustments as adjustment', 'adjustment.commission_id', '=', 'c.id')
            ->selectRaw('adjustment.commission_id, SUM(adjustment.reversed_amount) AS reversed')
            ->groupBy('adjustment.commission_id');
        $row = self::commissions($customerId)->leftJoinSub($adjustments, 'a', 'a.commission_id', '=', 'c.id')
            ->selectRaw("SUM(CASE WHEN c.status = 'earned' AND c.earned_at <= ? THEN c.commission_amount - COALESCE(a.reversed, 0) ELSE 0 END) AS mature", [$cutoff])
            ->selectRaw("SUM(CASE WHEN c.status = 'pending' OR (c.status = 'earned' AND c.earned_at > ?) THEN c.commission_amount - COALESCE(a.reversed, 0) ELSE 0 END) AS pending", [$cutoff])
            ->selectRaw("SUM(CASE WHEN c.status = 'earned' THEN c.commission_amount - COALESCE(a.reversed, 0) ELSE 0 END) AS earned")
            ->first();

        $paid = CashoutService::minor(self::payouts($customerId)->sum('amount'));

        return [
            'available' => max(0, CashoutService::minor($row->mature) - $paid),
            'pending' => CashoutService::minor($row->pending),
            'paid' => $paid,
            'recovery_due' => max(0, $paid - CashoutService::minor($row->earned)),
        ];
    }

    public static function statement(Supplier $customer, int $page): array
    {
        $days = (int) membership_transaction_settings('purchase_referral')->hold_days;
        $balance = self::balances($customer->id, CarbonImmutable::now()->subDays($days));
        $commissions = self::commissions($customer->id)
            ->join('sale_orders as o', 'o.id', '=', 'c.sale_order_id')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->selectRaw("'bonus' AS event, c.id AS entry_id, c.status, c.commission_amount AS amount, c.quantity, o.order_no AS reference, p.name AS product, COALESCE(c.earned_at, c.created_at) AS event_at, c.earned_at, NULL AS request_key");
        $adjustments = self::commissions($customer->id)
            ->join('ecommerce_referral_commission_adjustments as a', 'a.commission_id', '=', 'c.id')
            ->join('sale_orders as o', 'o.id', '=', 'c.sale_order_id')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->selectRaw("a.event, a.id AS entry_id, c.status, -a.reversed_amount AS amount, ABS(a.returned_quantity) AS quantity, o.order_no AS reference, p.name AS product, a.created_at AS event_at, NULL AS earned_at, NULL AS request_key");
        $payouts = self::payouts($customer->id)->join('vouchers as v', 'v.id', '=', 'purchase_referral_payouts.voucher_id')
            ->selectRaw("'payout' AS event, purchase_referral_payouts.id AS entry_id, 'paid' AS status, -purchase_referral_payouts.amount AS amount, NULL AS quantity, v.voucher_no AS reference, NULL AS product, purchase_referral_payouts.created_at AS event_at, NULL AS earned_at, purchase_referral_payouts.request_key");

        $history = DB::query()->fromSub($commissions->unionAll($adjustments)->unionAll($payouts), 'statement')
            ->orderByDesc('event_at')->orderBy('event')->orderByDesc('entry_id')->paginate(20, ['*'], 'page', $page)
            ->through(function ($row) use ($days) {
                $row->amount = CashoutService::money(CashoutService::minor($row->amount));
                $row->available_at = $row->earned_at ? CarbonImmutable::parse($row->earned_at)->addDays($days)->toIso8601String() : null;
                $row->event_at = CarbonImmutable::parse($row->event_at)->toIso8601String();

                return $row;
            });

        return [
            'customer_id' => $customer->id,
            'hold_days' => $days,
            ...array_map(CashoutService::money(...), $balance),
            'history' => $history,
        ];
    }

    public static function payout(Supplier $customer, string $amount, string $pin, string $key): object
    {
        $settings = membership_transaction_settings('purchase_referral');
        $cutoff = CarbonImmutable::now()->subDays((int) $settings->hold_days);
        $requested = CashoutService::minor($amount);

        return DB::transaction(function () use ($customer, $pin, $key, $settings, $cutoff, $requested) {
            $customer = Supplier::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if ($customer->status != 1 || ! $customer->pin || ! Hash::check($pin, $customer->pin)) {
                CashoutService::fail('Member is inactive or PIN is incorrect.', 'মেম্বার নিষ্ক্রিয় অথবা পিন সঠিক নয়।');
            }

            $existing = self::payouts($customer->id)->where('request_key', $key)->lockForUpdate()->first();
            if ($existing) {
                if (CashoutService::minor($existing->amount) !== $requested) {
                    CashoutService::fail('Request key already used.', 'অনুরোধটি আগে ব্যবহার হয়েছে।');
                }

                return $existing;
            }

            // Return adjustments acquire the same commission locks before modifying a balance.
            self::commissions($customer->id)->where('c.status', 'earned')->orderBy('c.id')->lockForUpdate()->get(['c.id']);
            $available = self::balances($customer->id, $cutoff)['available'];
            if ($requested <= 0 || $requested > $available) {
                CashoutService::fail('The available bonus has changed. Refresh and try again.', 'উত্তোলনযোগ্য বোনাস বদলেছে। রিফ্রেশ করে আবার চেষ্টা করুন।');
            }

            $accounts = ShomriddhiAccount::where('customer_id', $customer->id)->where('status', 'Active')->lockForUpdate()->get();
            if ($accounts->count() !== 1) {
                CashoutService::fail('Exactly one active savings account is required.', 'একটি সক্রিয় সঞ্চয় হিসাব থাকতে হবে।');
            }
            $account = $accounts->first();
            $heads = AccountHead::where('supplier_id', $customer->id)->where('head_type', 'savings')->where('status', 1)->where('nature', 'Credit')->get();
            $savings = $heads->first();
            if ($heads->count() !== 1 || ($savings->sister_concern_id && $savings->sister_concern_id != $account->origin_sister_concern_id)) {
                CashoutService::fail('Savings ledger is missing or ambiguous.', 'সঞ্চয় লেজার পাওয়া যায়নি অথবা একাধিক আছে।');
            }

            $referral = membership_transaction_settings('referral');
            $actor = User::whereKey($settings->posting_user_id ?? $referral->posting_user_id)->where('status', 1)->first();
            if (! $actor) {
                CashoutService::fail('Purchase bonus payout is not configured. Contact support.', 'বোনাস পেআউট সেটআপ হয়নি। সাপোর্টে যোগাযোগ করুন।');
            }
            $expense = ReferralRewardService::ledger($settings->expense_head_id ?? $referral->expense_head_id, 'Debit', 5);
            $voucher = ReferralRewardService::post(
                $account->origin_sister_concern_id, $actor->id, PaymentPurpose::$PURCHASE_REFERRAL_PAYOUT,
                $requested, 'Purchase Referral Bonus / member '.$customer->id, $expense->id, $savings->id
            );

            ShomriddhiTransaction::create([
                'customer_id' => $customer->id, 'type' => 'deposit', 'amount' => $voucher->amount,
                'date' => $voucher->date, 'note' => $voucher->notes, 'status' => 'Approved', 'voucher_id' => $voucher->id,
                'created_by' => $actor->id, 'approved_by' => $actor->id, 'approved_at' => now(),
            ]);
            $account->principal_balance = CashoutService::money(CashoutService::minor($account->principal_balance) + $requested);
            $account->save();
            $id = DB::table('purchase_referral_payouts')->insertGetId([
                'customer_id' => $customer->id, 'account_id' => $account->id, 'voucher_id' => $voucher->id,
                'request_key' => $key, 'amount' => $voucher->amount, 'created_at' => now(),
            ]);

            return self::payouts($customer->id)->find($id);
        }, 3);
    }
}
