<?php

namespace App\Http\Controllers\ShomriddhiAdvance;

use App\Http\Controllers\Controller;
use App\Models\ShomriddhiAdvance\ShomriddhiAccount;
use Illuminate\Http\Request;
use App\Models\ShomriddhiAdvance\ShomriddhiTransaction;
use App\Models\Account\AccountHead;
use App\Models\Supplier;

class DashboardController extends Controller
{
    public function index()
    {
        $branchId = auth()->user()->activeConcernId();
        abort_unless($branchId, 403, 'Select an active branch.');
        $today = now()->toDateString();
        $todayJoinedMembers = Supplier::where('type', \App\Enumeration\SupplierType::$CUSTOMER)
            ->where('origin_sister_concern_id', $branchId)
            ->whereDate('created_at', $today)->count();
        $todayReport = app(\App\Services\Reports\MembershipReports::class)->deposit_withdraw($branchId, [
            'start_date' => $today, 'end_date' => $today, 'status' => 'Approved',
        ]);
        $todayBranchDeposit = $todayReport['totals']['Approved Deposit (Tk)'];
        $todayBranchWithdraw = $todayReport['totals']['Approved Withdraw (Tk)'];

        // Total customers with savings account
        $totalMembers = ShomriddhiAccount::where('status',1)->count();

        // Total Pending Deposits
        $pendingDepositAmount = ShomriddhiTransaction::where('status', 'Pending')->where('type', 'deposit')->sum('amount');
        
        // Total Pending Withdrawals
        $pendingWithdrawAmount = ShomriddhiTransaction::where('status', 'Pending')->where('type', 'withdraw')->sum('amount');

        // Note: For total savings liability, we would sum the balances of all 'savings' account heads.
        // We'll calculate a basic aggregate.
        $totalLiability = 0; // This can be calculated properly via Account Transactions

        $recentTransactions = ShomriddhiTransaction::with(['customer', 'creator'])
            ->whereDate('date', auth()->user()->business_date)
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $recentMembers = Supplier::where('type', \App\Enumeration\SupplierType::$CUSTOMER)
            ->where('origin_sister_concern_id', auth()->user()->activeConcernId())
            ->orderByDesc('created_at')->orderByDesc('id')->limit(10)
            ->get(['id', 'name', 'member_no', 'mobile_no', 'status', 'created_at']);

        return view('shomriddhi_advance.dashboard', compact('todayJoinedMembers', 'todayBranchDeposit', 'todayBranchWithdraw', 'totalMembers', 'pendingDepositAmount', 'pendingWithdrawAmount', 'totalLiability', 'recentTransactions', 'recentMembers'));
    }
}
