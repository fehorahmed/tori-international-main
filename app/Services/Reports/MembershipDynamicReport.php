<?php

namespace App\Services\Reports;

use App\Enumeration\SaleType;
use App\Models\MembershipAgent;
use App\Models\MembershipAgentTransaction;
use App\Models\MembershipCashout;
use App\Models\Sales\SaleOrder;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class MembershipDynamicReport
{
    public const TYPES = [
        'admission' => 'Admission',
        'cash_in' => 'Cash In',
        'cash_out' => 'Cash Out',
        'sale' => 'Sale',
        'pre_order' => 'Pre-Order',
    ];

    public function build(MembershipAgent|Supplier $party, ?int $branchId, array $filters): array
    {
        $start = $filters['start_date'];
        $end = $filters['end_date'];
        $from = $start.' 00:00:00';
        $until = CarbonImmutable::parse($end)->addDay()->toDateString().' 00:00:00';

        return match ($filters['report_type']) {
            'admission' => $this->admissions($party, $branchId, $from, $until),
            'cash_in', 'cash_out' => $this->cash($party, $branchId, $filters['report_type'] === 'cash_out', $from, $until),
            'sale', 'pre_order' => $this->orders($party, $branchId, $start, $end, $filters['report_type'] === 'pre_order'),
        };
    }

    private function admissions(MembershipAgent|Supplier $party, ?int $branchId, string $from, string $until): array
    {
        $isAgent = $party instanceof MembershipAgent;
        $members = DB::table('membership_referrals as referral')
            ->join('suppliers as member', 'member.id', '=', 'referral.customer_id')
            ->where('referral.referrer_type', $isAgent ? 'membership_agent' : 'member')
            ->where('referral.referrer_id', $isAgent ? $party->customer_id : $party->id)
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
        ];
    }

    private function cash(MembershipAgent|Supplier $party, ?int $branchId, bool $cashOut, string $from, string $until): array
    {
        $isAgent = $party instanceof MembershipAgent;
        $transactions = MembershipAgentTransaction::where($isAgent ? 'agent_id' : 'customer_id', $party->id)
            ->where('type', $cashOut ? 'agent_cashout' : 'agent_cashin')->where('status', 'Completed')
            ->where('completed_at', '>=', $from)->where('completed_at', '<', $until)
            ->with($isAgent ? ['customer' => fn ($query) => $query->withTrashed()] : ['agent.customer' => fn ($query) => $query->withTrashed()])
            ->orderBy('completed_at')->orderBy('id')->get();

        if (!$isAgent) {
            $records = $transactions->toBase()->map(fn ($transaction) => [
                'date' => $transaction->completed_at, 'reference' => $transaction->reference,
                'source' => $transaction->agent?->customer?->name ?? 'Agent',
                'amount' => $transaction->amount, 'charge' => $transaction->customer_charge,
            ]);
            if ($cashOut) {
                $branchCashouts = MembershipCashout::where('customer_id', $party->id)->where('status', 'Completed')
                    ->whereReportBranch('branch_id', $branchId)
                    ->where('completed_at', '>=', $from)->where('completed_at', '<', $until)->with('branch')->get();
                $records = $records->concat($branchCashouts->map(fn ($cashout) => [
                    'date' => $cashout->completed_at->toDateTimeString(), 'reference' => $cashout->reference,
                    'source' => $cashout->branch?->name ?? 'Branch cash-out',
                    'amount' => $cashout->amount, 'charge' => $cashout->fee,
                ]))->sortBy('date');
            }

            return [
                'date_label' => 'Completion Date',
                'columns' => ['Completed At', 'Reference', 'Agent / Branch', 'Amount (Tk)', 'Charge (Tk)'],
                'rows' => $records->map(fn ($row) => [
                    $row['date'], $row['reference'], $row['source'], $this->money($row['amount']), $this->money($row['charge']),
                ])->values()->all(),
                'totals' => [
                    'Transactions' => $records->count(),
                    'Total Amount (Tk)' => $this->money($records->sum('amount')),
                    'Total Charge (Tk)' => $this->money($records->sum('charge')),
                ],
            ];
        }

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
        ];
    }

    private function orders(MembershipAgent|Supplier $party, ?int $branchId, string $start, string $end, bool $preOrder): array
    {
        $query = SaleOrder::whereReportBranch('sister_concern_id', $branchId)
            ->whereBetween('date', [$start, $end])
            ->where('type', $preOrder ? '=' : '!=', SaleType::$PRE_ORDER);
        if ($party instanceof MembershipAgent) {
            $query->where(function ($query) use ($party) {
                $query->whereHas('packageCheckout', fn ($checkout) => $checkout->where('customer_id', $party->customer_id))
                    // The ERP user on online checkouts may be a posting user rather than the person who ordered.
                    ->orWhere(fn ($entered) => $entered->whereDoesntHave('packageCheckout')
                        ->whereHas('user', fn ($user) => $user->withTrashed()->where('supplier_id', $party->customer_id)));
            });
        } else {
            $query->where('customer_id', $party->id);
        }
        $orders = $query->with(['customer' => fn ($query) => $query->withTrashed()])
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
        ];
    }

    private function money($value): string
    {
        return number_format((float) $value, 2);
    }
}
