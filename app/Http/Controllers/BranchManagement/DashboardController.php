<?php

namespace App\Http\Controllers\BranchManagement;

use App\Http\Controllers\Controller;
use App\Models\BranchManagement\SisterConcern;

use App\Services\BranchManagement\FinancialService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        if (!auth()->user()->can('branch_management')) {
            abort(403, 'Unauthorized');
        }

        $totalBranches = SisterConcern::count();
        $activeBranches = SisterConcern::where('status', 1)->count();
        $recentBranches = auth()->user()->can('branch_view') ? SisterConcern::orderBy('created_at', 'desc')->take(5)->get() : collect();

        $activeSisterConcern = SisterConcern::find(auth()->user()->activeConcernId());
        $today = $activeSisterConcern && $activeSisterConcern->business_date 
            ? Carbon::parse($activeSisterConcern->business_date)->format('Y-m-d') 
            : Carbon::now()->format('Y-m-d');
        
        $canReport = auth()->user()->can('branch_management_reports') && auth()->user()->can('branch_report');
        // Calculate for All Branches
        $allBranchesData = $canReport && \App\Support\ReportBranch::allowed() ? FinancialService::calculateDailyIncomeStatement($today, $today, null) : ['netProfit'=>0];
        $allBranchesProfit = $allBranchesData['netProfit'];

        // Calculate for individual branches
        $branchProfits = [];
        $branches = $canReport ? SisterConcern::where('status', 1)
            ->when(!\App\Support\ReportBranch::allowed(), fn ($q) => $q->whereKey(auth()->user()->activeConcernId()))->get() : collect();
        foreach ($branches as $branch) {
            $branchData = FinancialService::calculateDailyIncomeStatement($today, $today, $branch->id);
            $branchProfits[] = [
                'branch' => $branch,
                'profit' => $branchData['netProfit']
            ];
        }

        return view('branch_management.dashboard', compact('totalBranches', 'activeBranches', 'recentBranches', 'allBranchesProfit', 'branchProfits', 'today'));
    }
}
