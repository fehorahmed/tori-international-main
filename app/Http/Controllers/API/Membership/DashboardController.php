<?php

namespace App\Http\Controllers\API\Membership;

use App\Http\Controllers\Controller;
use App\Models\MembershipAgent;
use App\Models\Membership\AppBanner;
use App\Models\Membership\AppProduct;
use App\Models\MembershipCashout;
use App\Models\ShomriddhiAdvance\ShomriddhiAccount;
use App\Models\ShomriddhiDps\DpsAccount;
use App\Models\ShomriddhiFdr\FdrAccount;
use App\Models\ShomriddhiLoan\LoanAccount;
use App\Services\Membership\CashFlowService;
use App\Services\Membership\CashoutService;
use App\Services\Membership\RecentTransactionService;
use App\Services\Membership\ReferralRewardService;
use App\Services\Membership\TransactionWindowService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $customer = KycController::customer($request);

        // 1. Shomriddhi / Savings Account
        $savingsAccount = ShomriddhiAccount::where('customer_id', $customer->id)
            ->where('status', 'Active')
            ->first();

        $savingsBalance = $savingsAccount ? (float) $savingsAccount->principal_balance : 0.00;

        // 2. Loan Accounts & Active Due
        $activeLoans = LoanAccount::where('customer_id', $customer->id)
            ->whereIn('status', ['Active', 'Disbursed'])
            ->get();
        $totalLoanDue = $activeLoans->sum('total_outstanding') ?: 0.00;

        // Next upcoming loan EMI installment
        $upcomingEmi = null;
        if ($activeLoans->isNotEmpty()) {
            $firstLoan = $activeLoans->first();
            $nextInstallment = $firstLoan->installments()
                ->where('status', 'Pending')
                ->orderBy('due_date', 'asc')
                ->first();

            if ($nextInstallment) {
                $upcomingEmi = [
                    'loan_account_no' => $firstLoan->account_no,
                    'amount' => (float) $nextInstallment->installment_amount,
                    'due_date' => $nextInstallment->due_date,
                ];
            }
        }

        // 3. DPS Summary
        $dpsAccounts = DpsAccount::where('customer_id', $customer->id)
            ->where('status', 'Active')
            ->get();
        $totalDpsBalance = $dpsAccounts->sum('total_deposited') ?: 0.00;

        // 4. FDR Summary
        $fdrAccounts = FdrAccount::where('customer_id', $customer->id)
            ->where('status', 'Active')
            ->get();
        $totalFdrBalance = $fdrAccounts->sum('principal_amount') ?: 0.00;

        $agent = MembershipAgent::data($customer->id);
        $referral = null;
        if ((int) $customer->status === 1) {
            if (($agent['status'] ?? null) === 'Active' && ($agent['code'] || $customer->member_no)) {
                $referral = ['type' => 'membership_agent', 'ref' => $agent['code'] ?: $customer->member_no];
            } elseif ($customer->type === 'Customer' && $customer->member_no) {
                $referral = ['type' => 'member', 'ref' => $customer->member_no];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'agent' => $agent,
                'share_referral' => $referral,
                'transaction_window' => TransactionWindowService::status(),
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'member_no' => $customer->member_no,
                    'mobile_no' => $customer->mobile_no,
                    'email' => $customer->email,
                    'image' => $customer->image ? asset($customer->image) : null,
                    'is_verified' => true,
                ],
                'summary' => [
                    'referral_points' => ReferralRewardService::points($customer->id),
                    'savings_balance' => (float) $savingsBalance,
                    'available_savings_balance' => $savingsAccount ? CashoutService::available($savingsAccount) / 100 : 0,
                    'minimum_savings_balance' => CashoutService::minimumBalance() / 100,
                    'held_savings_balance' => $savingsAccount ? MembershipCashout::held($savingsAccount->id) / 100 : 0,
                    'dps_balance' => (float) $totalDpsBalance,
                    'fdr_balance' => (float) $totalFdrBalance,
                    'total_assets' => (float) ($savingsBalance + $totalDpsBalance + $totalFdrBalance),
                    'loan_due' => (float) $totalLoanDue,
                    'active_dps_count' => $dpsAccounts->count(),
                    'active_fdr_count' => $fdrAccounts->count(),
                    'active_loans_count' => $activeLoans->count(),
                ],
                'cash_flow' => app(CashFlowService::class)->forCustomer($customer),
                'recent_transactions' => app(RecentTransactionService::class)->forCustomer($customer),
                'app_banners' => AppBanner::where('status', true)->orderBy('sort_order')->orderByDesc('id')->get()
                    ->map(fn ($banner) => [
                        'id' => $banner->id,
                        'title' => $banner->title,
                        'image_path' => 'app-content/banners/'.$banner->id.'/image',
                        'url' => $banner->url,
                    ])->values(),
                'app_products' => AppProduct::with(['product' => fn ($query) => $query->where('status', 1)->where('is_show', 1)])
                    ->where('status', true)->orderBy('sort_order')->orderByDesc('id')->get()
                    ->filter(fn ($item) => $item->product !== null)
                    ->map(fn ($item) => [
                        'id' => $item->product->id,
                        'name' => $item->product->name,
                        'slug' => $item->product->slug,
                        'image_path' => $item->product->image ? 'app-content/products/'.$item->id.'/image' : null,
                        'price' => (float) $item->product->selling_price,
                        'old_price' => (float) ($item->product->old_selling_price ?? 0),
                        'discount_percent' => (float) ($item->product->discount_percent ?? 0),
                    ])->values(),
                'upcoming_loan_emi' => $upcomingEmi,
            ],
        ]);
    }
}
