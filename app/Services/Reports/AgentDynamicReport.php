<?php

namespace App\Services\Reports;

use App\Enumeration\SaleType;
use App\Models\MembershipAgent;
use App\Models\MembershipAgentTransaction;
use App\Models\Sales\SaleOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AgentDynamicReport
{
    public const TYPES = [
        'admission' => 'Admission',
        'cash_in' => 'Cash In',
        'cash_out' => 'Cash Out',
        'sale' => 'Sale',
        'pre_order' => 'Pre-Order',
    ];

    public function build(MembershipAgent $agent, ?int $branchId, array $filters): array
    {
        $start = $filters['start_date'];
        $end = $filters['end_date'];
        $from = $start.' 00:00:00';
        $until = CarbonImmutable::parse($end)->addDay()->toDateString().' 00:00:00';

        return match ($filters['report_type']) {
            'admission' => $this->admissions($agent, $branchId, $from, $until),
            'cash_in' => $this->cash($agent, 'agent_cashin', $from, $until),
            'cash_out' => $this->cash($agent, 'agent_cashout', $from, $until),
            'sale' => $this->orders($agent, $branchId, $start, $end, false),
            'pre_order' => $this->orders($agent, $branchId, $start, $end, true),
        };
    }

    private function admissions(MembershipAgent $agent, ?int $branchId, string $from, string $until): array
    {
        $members = DB::table('membership_referrals as referral')
            ->join('suppliers as member', 'member.id', '=', 'referral.customer_id')
            ->where('referral.referrer_type', 'membership_agent')
            ->where('referral.referrer_id', $agent->customer_id)
            ->whereReportBranch('member.origin_sister_concern_id', $branchId)
            ->where('referral.created_at', '>=', $from)->where('referral.created_at', '<', $until)
            ->orderBy('referral.created_at')->orderBy('referral.id')
            ->get(['referral.created_at', 'member.member_no', 'member.name', 'member.mobile_no', 'member.registration_source']);

        return [
            'date_label' => 'Registration Date',
            'columns' => ['Registered At', 'Member No', 'Name', 'Mobile', 'Registration Source'],
            'rows' => $members->map(fn ($member) => [
                $member->created_at, $member->member_no, $member->name, $member->mobile_no, $member->registration_source,
            ])->all(),
            'totals' => ['Total Admissions' => $members->count()],
            'note' => 'Includes completed registrations recorded under this agent’s referral.',
        ];
    }

    private function cash(MembershipAgent $agent, string $type, string $from, string $until): array
    {
        $transactions = MembershipAgentTransaction::where('agent_id', $agent->id)
            ->where('type', $type)->where('status', 'Completed')
            ->where('completed_at', '>=', $from)->where('completed_at', '<', $until)
            ->with(['customer' => fn ($query) => $query->withTrashed()])
            ->orderBy('completed_at')->orderBy('id')->get();

        return [
            'date_label' => 'Completion Date',
            'columns' => ['Completed At', 'Reference', 'Member No', 'Customer', 'Amount (Tk)', 'Charge (Tk)', 'Commission (Tk)'],
            'rows' => $transactions->map(fn ($transaction) => [
                $transaction->completed_at, $transaction->reference, $transaction->customer?->member_no, $transaction->customer?->name,
                $this->money($transaction->amount), $this->money($transaction->customer_charge), $this->money($transaction->agent_commission),
            ])->all(),
            'totals' => [
                'Transactions' => $transactions->count(),
                'Total Amount (Tk)' => $this->money($transactions->sum('amount')),
                'Total Charge (Tk)' => $this->money($transactions->sum('customer_charge')),
                'Total Commission (Tk)' => $this->money($transactions->sum('agent_commission')),
            ],
            'note' => 'Includes completed agent transactions, not the agent’s own savings deposits or withdrawals.',
        ];
    }

    private function orders(MembershipAgent $agent, ?int $branchId, string $start, string $end, bool $preOrder): array
    {
        $orders = SaleOrder::whereReportBranch('sister_concern_id', $branchId)
            ->whereBetween('date', [$start, $end])
            ->where('type', $preOrder ? '=' : '!=', SaleType::$PRE_ORDER)
            ->where(function ($query) use ($agent) {
                $query->whereHas('packageCheckout', fn ($checkout) => $checkout->where('customer_id', $agent->customer_id))
                    // The ERP user on online checkouts may be a posting user rather than the person who ordered.
                    ->orWhere(fn ($entered) => $entered->whereDoesntHave('packageCheckout')
                        ->whereHas('user', fn ($user) => $user->withTrashed()->where('supplier_id', $agent->customer_id)));
            })
            ->with(['customer' => fn ($query) => $query->withTrashed()])
            ->orderBy('date')->orderBy('id')->get();
        $statuses = [0 => 'Initial', 1 => 'Pending', 2 => 'Processing', 3 => 'Completed', 4 => 'Cancelled'];

        return [
            'date_label' => 'Order Date',
            'columns' => ['Order Date', 'Order No', 'Customer', 'Status', 'Total (Tk)', 'Paid (Tk)', 'Due (Tk)'],
            'rows' => $orders->map(fn ($order) => [
                $order->date, $order->order_no, $order->customer?->name, $statuses[$order->status] ?? 'Unknown',
                $this->money($order->total), $this->money($order->paid), $this->money($order->due),
            ])->all(),
            'totals' => [
                'Orders' => $orders->count(),
                'Order Value, Excluding Cancelled (Tk)' => $this->money($orders->where('status', '!=', 4)->sum('total')),
            ],
            'note' => 'Orders are matched to the agent’s own checkout or linked ERP creator account, not to referred customers.',
        ];
    }

    private function money($value): string
    {
        return number_format((float) $value, 2);
    }
}
