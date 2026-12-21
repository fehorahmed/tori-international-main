<?php

namespace App\Services\Ecommerce;

use App\Enumeration\SaleType;
use App\Models\ReturnsManagement\SalesReturnItem;
use App\Models\Sales\SaleOrder;
use App\Models\Settings\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Membership\CashoutService;
use App\Services\Packages\ProductPackageService;
use Illuminate\Support\Facades\DB;

class ReferralCommissionService
{
    public static function snapshot(SaleOrder $order, array $lines, Supplier $buyer): void
    {
        if (User::where('supplier_id', $buyer->id)->whereNotNull('employee_id')->exists()) {
            return;
        }

        $settings = membership_transaction_settings('purchase_referral');
        $ownAgentOrder = $buyer->type === 'Agent'
            || $buyer->membershipAgent()->where('status', 'Active')->exists();
        $referral = null;
        if (! $ownAgentOrder) {
            $referral = DB::table('membership_referrals')->where('customer_id', $buyer->id)->first();
            if (! $referral || ! in_array($referral->referrer_type, $settings->eligible_referrer_types, true)) {
                return;
            }
        }
        $agentShareRate = $ownAgentOrder ? CashoutService::minor($settings->agent_order_share_percent) : null;

        $productIds = collect($lines)->flatMap(fn ($line) => array_column($line['components'], 'product_id'))->unique()->all();
        $rates = Product::whereIn('id', $productIds)->where('catalog_type', 'single')->pluck('referral_bonus_percent', 'id');

        $rows = [];
        $now = now();
        foreach ($lines as $lineNumber => $line) {
            foreach (ProductPackageService::allocateComponents($line) as $component) {
                $rate = CashoutService::minor($rates[$component['product_id']] ?? 0);
                $net = $component['net'];
                $amount = self::prorate($net, $rate, 10000);
                if ($amount === 0) {
                    continue;
                }
                $recipientAmount = $ownAgentOrder ? self::prorate($amount, $agentShareRate, 10000) : $amount;

                $rows[] = [
                    'sale_order_id' => $order->id,
                    'referral_id' => $referral?->id,
                    'referrer_type' => $referral?->referrer_type ?? 'membership_agent',
                    'referrer_id' => $referral?->referrer_id ?? $buyer->id,
                    'checkout_line_no' => $lineNumber,
                    'product_id' => $component['product_id'],
                    'quantity' => $component['sold_quantity'],
                    'net_amount' => CashoutService::money($net),
                    'rate_percent' => CashoutService::money($rate),
                    'commission_amount' => CashoutService::money($recipientAmount),
                    'company_share_amount' => CashoutService::money($amount - $recipientAmount),
                    'agent_share_percent' => $ownAgentOrder ? CashoutService::money($agentShareRate) : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('ecommerce_referral_commissions')->insert($rows);
        }
    }

    // Call inside the same transaction that changes the locked sale order.
    public static function sync(SaleOrder $order): void
    {
        if ($order->type != SaleType::$ECOMMERCE) {
            return;
        }

        $pending = DB::table('ecommerce_referral_commissions')->where('sale_order_id', $order->id)->where('status', 'pending');
        $now = now();
        if ((int) $order->status === 4) {
            $pending->update(['status' => 'cancelled', 'updated_at' => $now]);
        } elseif ((int) $order->status === 3 && CashoutService::minor($order->due) <= 0
            && CashoutService::minor($order->paid) >= CashoutService::minor($order->total)) {
            $pending->update(['status' => 'earned', 'earned_at' => $now, 'updated_at' => $now]);
        }
    }

    public static function adjustReturn(int $orderId, int $lineNumber, SalesReturnItem $item, bool $undo = false): void
    {
        $commission = DB::table('ecommerce_referral_commissions')
            ->where('sale_order_id', $orderId)->where('checkout_line_no', $lineNumber)
            ->where('product_id', $item->product_id)->lockForUpdate()->first();
        if (! $commission) {
            return;
        }

        $adjustments = DB::table('ecommerce_referral_commission_adjustments')
            ->where('commission_id', $commission->id)->lockForUpdate()->get();
        $events = $adjustments->where('sales_return_item_id', $item->id)->pluck('event');
        $event = $undo ? 'undo' : 'return';
        if ($events->contains($event) || ($undo && ! $events->contains('return'))) {
            return;
        }

        $quantity = CashoutService::minor($item->quantity) * ($undo ? -1 : 1);
        $previousQuantity = $adjustments->sum(fn ($adjustment) => CashoutService::minor($adjustment->returned_quantity));
        $soldQuantity = $commission->quantity * 100;
        $amount = CashoutService::minor($commission->commission_amount);
        $companyAmount = CashoutService::minor($commission->company_share_amount);
        $previousAmount = self::prorate($amount, $previousQuantity, $soldQuantity);
        $newAmount = self::prorate($amount, $previousQuantity + $quantity, $soldQuantity);

        DB::table('ecommerce_referral_commission_adjustments')->insert([
            'commission_id' => $commission->id,
            'sales_return_item_id' => $item->id,
            'event' => $event,
            'returned_quantity' => CashoutService::money($quantity),
            'reversed_amount' => CashoutService::money($newAmount - $previousAmount),
            'company_reversed_amount' => CashoutService::money(
                self::prorate($companyAmount, $previousQuantity + $quantity, $soldQuantity)
                - self::prorate($companyAmount, $previousQuantity, $soldQuantity)
            ),
            'created_at' => now(),
        ]);
    }

    private static function prorate(int $amount, int $part, int $whole): int
    {
        return intdiv($amount, $whole) * $part
            + intdiv(($amount % $whole) * $part + intdiv($whole, 2), $whole);
    }
}
