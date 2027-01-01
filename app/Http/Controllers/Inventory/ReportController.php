<?php

namespace App\Http\Controllers\Inventory;

use App\Enumeration\InventoryLogType;
use App\Http\Controllers\Controller;
use App\Support\ApplicationDate;
use App\Support\ReportBranch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use App\Models\Settings\Product;
use App\Models\Settings\Warehouse;
use App\Models\Settings\Category;
use App\Models\Inventory\Inventory;
use App\Models\Inventory\InventoryLog;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function stockReport(Request $request) {
        $branch = ReportBranch::id($request);
        $categories = Category::where('status', 1)->get();
        $warehouses = Warehouse::whereReportBranch('sister_concern_id', $branch)->where('status', 1)->get();

        if ($request->has('search')) {
            $filters = $request->validate([
                'warehouse' => ['nullable', 'integer', 'min:1'],
                'product' => ['nullable', 'integer', 'min:1'],
                'category' => ['nullable', 'integer', 'min:1'],
                'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.ApplicationDate::today()],
            ]);
            $asOf = $filters['date'] ?? null;
            $selectedWarehouseId = $request->warehouse;
            if (empty($selectedWarehouseId) && $warehouses->isNotEmpty()) {
                $selectedWarehouseId = $warehouses->first()->id;
            }

            if ($asOf) {
                $inTypes = InventoryLogType::inTypes();
                $placeholders = implode(', ', array_fill(0, count($inTypes), '?'));
                $query = InventoryLog::where('date', '<=', $asOf)
                    ->whereIn('type', [...$inTypes, ...InventoryLogType::outTypes()])
                    ->select('product_id')
                    ->selectRaw("SUM(CASE WHEN type IN ({$placeholders}) THEN quantity ELSE -quantity END) AS total_quantity", $inTypes)
                    ->with(['product' => fn ($product) => $product->withTrashed()->with(['category', 'unit'])]);
            } else {
                $query = Inventory::select('product_id')
                    ->selectRaw('SUM(quantity) AS total_quantity')
                    ->with(['product.category', 'product.unit']);
            }
            $query->whereReportBranch('sister_concern_id', $branch);

            if (!empty($selectedWarehouseId)) {
                $query->where('warehouse_id', $selectedWarehouseId);
            }
            if ($product = $filters['product'] ?? null) {
                $query->where('product_id', $product);
            }
            if ($category = $filters['category'] ?? null) {
                $query->whereHas('product', function ($product) use ($category, $asOf) {
                    $product->when($asOf, fn ($product) => $product->withTrashed())->where('category_id', $category);
                });
            }

            $inventories = $query->groupBy('product_id')->having('total_quantity', '>', 0)->get();
                
            $selectedWh = $warehouses->firstWhere('id', $selectedWarehouseId);

            return view('inventory.reports.stock_report_data', compact('inventories', 'selectedWh', 'asOf'));
        }

        $products = $this->stockProducts($branch)->get(['id', 'name', 'code']);
        return view('inventory.reports.stock_report', compact('products', 'warehouses', 'categories'));
    }

    public function stockProductOptions(Request $request)
    {
        $filters = $request->validate(['category_id' => ['nullable', 'integer', 'min:1']]);
        $products = $this->stockProducts(ReportBranch::id($request), $filters['category_id'] ?? null)
            ->toBase()->get(['id', 'name', 'code']);

        return response()->json($products);
    }

    private function stockProducts(?int $branch, ?int $category = null): Builder
    {
        return Product::withTrashed()
            ->where(function ($products) use ($branch) {
                $products->whereIn('id', Inventory::select('product_id')->whereReportBranch('sister_concern_id', $branch))
                    ->orWhereIn('id', InventoryLog::select('product_id')->whereReportBranch('sister_concern_id', $branch))
                    ->orWhere(fn ($assigned) => $assigned->where('status', 1)->whereNull('products.deleted_at')
                        ->whereHas('branches', fn ($branches) => $branches->when($branch !== null, fn ($branches) => $branches->whereKey($branch))));
            })
            ->when($category, fn ($products) => $products->where('category_id', $category))
            ->orderBy('name')->orderBy('id');
    }

    public function batchStockReport(Request $request) {
        $products = Product::where('status', 1)->get();
        $categories = Category::where('status', 1)->get();
        $warehouses = Warehouse::whereReportBranch('sister_concern_id')->where('status', 1)->get();

        if ($request->has('search')) {
            $selectedWarehouseId = $request->warehouse;
            if (empty($selectedWarehouseId) && $warehouses->isNotEmpty()) {
                $selectedWarehouseId = $warehouses->first()->id;
            }

            $query = Inventory::whereReportBranch('sister_concern_id')->with('product', 'warehouse');

            if (!empty($selectedWarehouseId)) {
                $query->where('warehouse_id', $selectedWarehouseId);
            }
            if ($request->product != '') {
                $query->where('product_id', $request->product);
            }
            if ($request->category != '') {
                $query->whereHas('product', function($q) use ($request) {
                    $q->where('category_id', $request->category);
                });
            }
            if ($request->batch_no != '') {
                $query->where('batch_no', 'like', '%' . $request->batch_no . '%');
            }

            $query->where('quantity', '>', 0);

            $inventories = $query->orderBy('batch_no', 'asc')->get();
            $selectedWh = $warehouses->firstWhere('id', $selectedWarehouseId);

            return view('inventory.reports.batch_stock_report_data', compact('inventories', 'selectedWh'));
        }

        return view('inventory.reports.batch_stock_report', compact('products', 'warehouses', 'categories'));
    }

    public function stockValuationReport(Request $request) {
        $products = Product::where('status', 1)->get();
        $categories = Category::where('status', 1)->get();
        $warehouses = Warehouse::whereReportBranch('sister_concern_id')->where('status', 1)->get();

        if ($request->has('search')) {
            $selectedWarehouseId = $request->warehouse;
            if (empty($selectedWarehouseId) && $warehouses->isNotEmpty()) {
                $selectedWarehouseId = $warehouses->first()->id;
            }

            $query = Inventory::whereReportBranch('sister_concern_id')->with('product.productCategory');

            if (!empty($selectedWarehouseId)) {
                $query->where('warehouse_id', $selectedWarehouseId);
            }
            if ($request->product != '') {
                $query->where('product_id', $request->product);
            }
            if ($request->category != '') {
                $query->whereHas('product', function($q) use ($request) {
                    $q->where('category_id', $request->category);
                });
            }

            $inventories = $query->select(
                    'product_id',
                    DB::raw('SUM(quantity) as total_quantity'),
                    DB::raw('SUM(quantity * unit_price) as total_valuation')
                )
                ->groupBy('product_id')
                ->havingRaw('SUM(quantity) > 0')
                ->get()
                ->groupBy(function($item) {
                    return $item->product && $item->product->productCategory ? $item->product->productCategory->name : 'Uncategorized';
                });
                
            $selectedWh = $warehouses->firstWhere('id', $selectedWarehouseId);

            return view('inventory.reports.stock_valuation_report_data', compact('inventories', 'selectedWh'));
        }

        return view('inventory.reports.stock_valuation_report', compact('products', 'warehouses', 'categories'));
    }

    public function batchStockValuationReport(Request $request) {
        $products = Product::where('status', 1)->get();
        $categories = Category::where('status', 1)->get();
        $warehouses = Warehouse::whereReportBranch('sister_concern_id')->where('status', 1)->get();

        if ($request->has('search')) {
            $selectedWarehouseId = $request->warehouse;
            if (empty($selectedWarehouseId) && $warehouses->isNotEmpty()) {
                $selectedWarehouseId = $warehouses->first()->id;
            }

            $query = Inventory::whereReportBranch('sister_concern_id')->with('product.productCategory', 'warehouse');

            if (!empty($selectedWarehouseId)) {
                $query->where('warehouse_id', $selectedWarehouseId);
            }
            if ($request->product != '') {
                $query->where('product_id', $request->product);
            }
            if ($request->category != '') {
                $query->whereHas('product', function($q) use ($request) {
                    $q->where('category_id', $request->category);
                });
            }
            if ($request->batch_no != '') {
                $query->where('batch_no', 'like', '%' . $request->batch_no . '%');
            }

            $query->where('quantity', '>', 0);

            $inventories = $query->orderBy('batch_no', 'asc')->get()
                ->groupBy(function($item) {
                    return $item->product && $item->product->productCategory ? $item->product->productCategory->name : 'Uncategorized';
                });
            $selectedWh = $warehouses->firstWhere('id', $selectedWarehouseId);

            return view('inventory.reports.batch_stock_valuation_report_data', compact('inventories', 'selectedWh'));
        }

        return view('inventory.reports.batch_stock_valuation_report', compact('products', 'warehouses', 'categories'));
    }
    public function productLedger(Request $request) {
        $categories = Category::where('status', 1)->get();
        
        if ($request->has('search')) {
            $filters = $request->validate([
                'product' => ['required', 'integer', 'min:1'],
                'category' => ['nullable', 'integer', 'min:1'],
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $branch = ReportBranch::id($request);
            $product = $this->stockProducts($branch, $filters['category'] ?? null)->findOrFail($filters['product']);
            $startDate = \Carbon\Carbon::parse($request->start_date)->startOfDay();
            $endDate = \Carbon\Carbon::parse($request->end_date)->endOfDay();
            
            // IN Types (add to balance)
            $inTypes = InventoryLogType::inTypes();

            // Calculate Opening Balance (Before start_date)
            $openingIn = InventoryLog::whereReportBranch('sister_concern_id', $branch)
                ->where('product_id', $product->id)
                ->where('date', '<', $startDate->toDateString())
                ->whereIn('type', $inTypes)
                ->sum('quantity');

            $openingOut = InventoryLog::whereReportBranch('sister_concern_id', $branch)
                ->where('product_id', $product->id)
                ->where('date', '<', $startDate->toDateString())
                ->whereNotIn('type', $inTypes)
                ->sum('quantity');

            $openingBalance = $openingIn - $openingOut;

            // Get Logs for the period
            $logs = InventoryLog::whereReportBranch('sister_concern_id', $branch)
                ->where('product_id', $product->id)
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
                ->with(['purchaseOrder', 'saleOrder', 'supplier', 'warehouse', 'stockTransfer'])
                ->orderBy('date', 'asc')
                ->orderBy('created_at', 'asc')
                ->get();

            return view('inventory.reports.product_ledger_data', compact('product', 'logs', 'openingBalance', 'startDate', 'endDate', 'inTypes'));
        }

        return view('inventory.reports.product_ledger', compact('categories'));
    }
}
