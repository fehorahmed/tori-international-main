<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\BranchManagement\SisterConcern;
use App\Models\Sales\ServiceCatalogItem;
use App\Models\Settings\Brand;
use App\Models\Settings\Category;
use App\Models\Settings\Product;
use App\Services\Reports\DayWiseSalesReport;
use App\Support\ApplicationDate;
use App\Support\ReportBranch;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DayWiseSalesReportController extends Controller
{
    public function __invoke(Request $request, DayWiseSalesReport $report)
    {
        $filters = $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
            'item' => ['nullable', 'string', 'regex:/^(product|service):[1-9]\d*$/'],
            'brand' => 'nullable|integer|min:1',
            'group' => 'nullable|integer|min:1',
        ]);
        $today = ApplicationDate::today();
        $from = $filters['start_date'] ?? $today;
        $to = $filters['end_date'] ?? $today;
        if ($to < $from) {
            throw ValidationException::withMessages(['end_date' => 'End date cannot be before start date.']);
        }

        $branchId = ReportBranch::id($request);

        return view('sales.reports.day_wise_sales', [
            'days' => $report->build($branchId, $from, $to, $filters),
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'branchCodes' => $branchId === null ? SisterConcern::pluck('code', 'id') : collect(),
            'products' => Product::withTrashed()->orderBy('name')->get(['id', 'name', 'code']),
            'services' => ServiceCatalogItem::when($branchId !== null, fn ($query) => $query->where('sister_concern_id', $branchId))
                ->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::withTrashed()->orderBy('name')->get(['id', 'name']),
            'groups' => Category::withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
