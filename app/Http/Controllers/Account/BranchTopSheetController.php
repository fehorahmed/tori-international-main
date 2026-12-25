<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\BranchManagement\SisterConcern;
use App\Services\Reports\BranchTopSheet;
use App\Support\ApplicationDate;
use App\Support\ReportBranch;
use Illuminate\Http\Request;

class BranchTopSheetController extends Controller
{
    public function __invoke(Request $request, BranchTopSheet $report)
    {
        $today = ApplicationDate::today();
        $filters = $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
        ]);
        $from = $filters['start_date'] ?? $today;
        $to = $filters['end_date'] ?? $today;
        if ($to < $from) {
            throw \Illuminate\Validation\ValidationException::withMessages(['end_date' => 'End date cannot be before start date.']);
        }

        $branchId = ReportBranch::id($request);
        $branches = SisterConcern::query()->when($branchId !== null, fn ($query) => $query->whereKey($branchId))
            ->orderBy('code')->get(['id', 'code', 'name'])->keyBy('id');

        return view('accounts.reports.branch_top_sheet', [
            'sheet' => $report->build($branchId, $from, $to),
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'branches' => $branches,
        ]);
    }
}
