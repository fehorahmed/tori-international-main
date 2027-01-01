<?php

namespace App\Http\Controllers\Sales;

use App\Enumeration\SupplierType;
use App\Http\Controllers\Controller;
use App\Models\Account\AccountHead;
use App\Models\BranchManagement\SisterConcern;
use App\Models\Division;
use App\Models\Sales\SaleOrder;
use App\Models\Sales\SaleOrderItem;
use App\Models\Settings\Product;
use App\Models\Supplier;
use App\Services\Reports\CustomerDueBalances;
use App\Support\ApplicationDate;
use App\Support\ReportBranch;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function saleReport(Request $request){
        $customers = Supplier::whereReportBranch('origin_sister_concern_id')->where('type', SupplierType::$CUSTOMER)->get();
        $reportProducts = Product::withTrashed()->whereIn('id', SaleOrderItem::select('product_id')
            ->whereHas('saleOrder', fn ($sales) => $sales->whereReportBranch('sister_concern_id')));
        $query = SaleOrder::with('customer'); 
        
        if ($request->has('search')) {
            $productId = $request->validate(['product' => ['nullable', 'integer', 'min:1']])['product'] ?? null;
            $selectedProduct = $productId ? $reportProducts->findOrFail($productId, ['id', 'name', 'code']) : null;
            $query->whereReportBranch('sister_concern_id');

            if ($selectedProduct) {
                $items = fn ($items) => $items->where('product_id', $selectedProduct->id);
                $query->whereHas('saleOrderItems', $items)
                    ->withSum(['saleOrderItems as item_quantity' => $items], 'quantity')
                    ->withSum(['saleOrderItems as item_value' => $items], DB::raw('quantity * selling_price'));
            }

            if ($request->customer != ''){
                $query = $query->where('customer_id', $request->customer);
            }
            $query = $query->whereBetween('date',[
                Carbon::parse($request->start_date)->format('Y-m-d'),
                Carbon::parse($request->end_date)->format('Y-m-d')
            ]);
            $orders = $query->get();

            return view('sales.reports.sale_report_data', compact('orders', 'selectedProduct'));
        }
        $sister_concerns = SisterConcern::where('status',1)->get();
        $divisions = Division::orderBy('name')->get();
        $products = $reportProducts->orderBy('name')->get(['id', 'name', 'code']);
        return view('sales.reports.sale', compact('customers','sister_concerns','divisions','products'));
    }
    public function customerDueReport(Request $request)
    {
        $filters = $request->validate([
            'report_type' => 'nullable|in:all,due,advance',
            'customer_id' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', ...($request->filled('start_date') ? ['after_or_equal:start_date'] : [])],
        ]);
        $reportType = $filters['report_type'] ?? 'all';
        $selectedCustomerId = $filters['customer_id'] ?? null;
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;
        $branchId = ReportBranch::id($request);

        $query = Supplier::whereIn('type', [SupplierType::$CUSTOMER, SupplierType::$CORPORATE_CUSTOMER, SupplierType::$DEALER])
            ->whereReportBranch('origin_sister_concern_id', $branchId);

        if ($request->customer_type) {
            $query->where('type', $request->customer_type);
        }
        
        if ($request->division_id) {
            $query->where('division_id', $request->division_id);
        }
        if ($request->district_id) {
            $query->where('district_id', $request->district_id);
        }
        if ($request->upazila_id) {
            $query->where('upazila_id', $request->upazila_id);
        }
        if ($request->union_id) {
            if (strpos($request->union_id, 'union_') !== false) {
                $query->where('union_id', str_replace('union_', '', $request->union_id));
            } elseif (strpos($request->union_id, 'pourashava_') !== false) {
                $query->where('pourashava_id', str_replace('pourashava_', '', $request->union_id));
            }
        }
        if ($request->village_id) {
            $query->where('village_id', $request->village_id);
        }

        if ($request->has('search')) {
            $customers = $query->with('division', 'district', 'upazila', 'union')
                ->when($selectedCustomerId, fn ($query) => $query->whereKey($selectedCustomerId))
                ->orderBy('name')->get();

            app(CustomerDueBalances::class)->populate($customers, $branchId, $startDate, $endDate);

            $customers = match ($reportType) {
                'due' => $customers->filter(fn ($customer) => $customer->real_current_balance > 0),
                'advance' => $customers->filter(fn ($customer) => $customer->real_current_balance < 0),
                default => $customers,
            };

            return view('sales.reports.customer_due_report_data', compact('customers', 'reportType', 'startDate', 'endDate'));
        }

        $divisions = Division::orderBy('name')->get();
        $customers = $query->orderBy('name')->orderBy('id')->get(['id', 'name', 'member_no']);
        return view('sales.reports.customer_due_report', compact('divisions', 'reportType', 'customers', 'selectedCustomerId'));
    }

    public function customerReport(Request $request)
    {
        if ($request->has('search')) {
            $branchId = ReportBranch::id($request);
            $query = Supplier::whereIn('type', [SupplierType::$CUSTOMER, SupplierType::$CORPORATE_CUSTOMER, SupplierType::$DEALER])
                ->whereReportBranch('origin_sister_concern_id', $branchId);

            if ($request->customer_type) {
                $query->where('type', $request->customer_type);
            }
            if ($request->division_id) {
                $query->where('division_id', $request->division_id);
            }
            if ($request->district_id) {
                $query->where('district_id', $request->district_id);
            }
            if ($request->upazila_id) {
                $query->where('upazila_id', $request->upazila_id);
            }
            if ($request->union_id) {
                if (strpos($request->union_id, 'union_') !== false) {
                    $query->where('union_id', str_replace('union_', '', $request->union_id));
                } elseif (strpos($request->union_id, 'pourashava_') !== false) {
                    $query->where('pourashava_id', str_replace('pourashava_', '', $request->union_id));
                }
            }
            if ($request->village_id) {
                $query->where('village_id', $request->village_id);
            }

            $customers = $query->with('village')->orderBy('name')->get();
            $balanceDate = ApplicationDate::today();
            app(CustomerDueBalances::class)->populate($customers, $branchId, endDate: $balanceDate);

            $today = Carbon::parse($balanceDate);
            $ledgerStartDate = Carbon::create($today->year - (int) ($today->month < 7), 7, 1)->toDateString();

            return view('sales.reports.customer_report_data', compact('customers', 'branchId', 'balanceDate', 'ledgerStartDate'));
        }

        $divisions = Division::orderBy('name')->get();

        return view('sales.reports.customer_report', compact('divisions'));
    } 

    public function customerLedger(Request $request)
    {
        $customerId = $request->validate(['customer_id' => ['nullable', 'integer', 'min:1']])['customer_id'] ?? null;
        $startDate = $request->start_date ? date('Y-m-d', strtotime($request->start_date)) : null;
        $endDate = $request->end_date ? date('Y-m-d', strtotime($request->end_date)) : null;

        $customersQuery = Supplier::whereIn('type', [SupplierType::$CUSTOMER, SupplierType::$CORPORATE_CUSTOMER, SupplierType::$DEALER])
            ->when($customerId, fn ($query) => $query->whereKey($customerId), fn ($query) => $query->where('status', 1))
            ->whereReportBranch('origin_sister_concern_id');

        if ($request->division_id) {
            $customersQuery->where('division_id', $request->division_id);
        }
        if ($request->district_id) {
            $customersQuery->where('district_id', $request->district_id);
        }
        if ($request->upazila_id) {
            $customersQuery->where('upazila_id', $request->upazila_id);
        }
        if ($request->union_id) {
            if (strpos($request->union_id, 'union_') !== false) {
                $customersQuery->where('union_id', str_replace('union_', '', $request->union_id));
            } elseif (strpos($request->union_id, 'pourashava_') !== false) {
                $customersQuery->where('pourashava_id', str_replace('pourashava_', '', $request->union_id));
            }
        }
        if ($request->village_id) {
            $customersQuery->where('village_id', $request->village_id);
        }

        $customers = $customersQuery->orderBy('name')->get();
        $selectedCustomerInfo = $customerId ? $customers->first() : null;
        abort_if($customerId && !$selectedCustomerInfo, 404);
        $customerIds = $customers->modelKeys();

        $accountHeads = [];
        if ($startDate && $endDate) {
            $previousDay = date('Y-m-d', strtotime('-1 day', strtotime($startDate)));

            $query = AccountHead::query()
                ->when($customerId, fn ($query) => $query->withTrashed(), fn ($query) => $query->where('status', 1))
                ->where('head_type','primary')
                ->whereIn('supplier_id', $customerIds);

            $query->with([
                'openingTransactions' => function ($query) use ($previousDay) {
                    $query->whereReportBranch('sister_concern_id');
                    $query->whereDate('date', '<=', $previousDay)
                        ->select(DB::raw('account_head_id,
                            SUM(CASE WHEN transaction_type IN (1) THEN amount ELSE 0 END) AS previous_debit,
                            SUM(CASE WHEN transaction_type IN (2) THEN amount ELSE 0 END) AS previous_credit'))
                        ->groupBy('account_head_id');
                }, 'transactions' => function ($query) use ($startDate, $endDate) {
                    $query->whereReportBranch('sister_concern_id');
                    $query->with(['payeeDepositorHead', 'saleOrder', 'voucher.saleOrder', 'voucher.salesReturn'])
                        ->whereBetween('date', [$startDate, $endDate])
                        ->orderBy('date')
                        ->orderBy('voucher_no_group_sl');
                },
                'supplier'
            ]);

            $accountHeads = $query->orderBy('name')->get();
        }

        $currentMonth = date('m');
        if ($currentMonth < 7) {
            $currentYear = date('Y') - 1;
            $currentDate = date('01-07-' . $currentYear);
        } else {
            $currentDate = date('01-07-Y');
        }

        $divisions = Division::orderBy('name')->get();

        if ($request->has('search') || $request->has('customer_id')) {
            return view('sales.reports.customer_ledger_report', compact('accountHeads', 'currentDate', 'customers', 'divisions', 'selectedCustomerInfo'));
        }

        return view('sales.reports.customer_ledger', compact('accountHeads', 'currentDate', 'customers', 'divisions'));
    }

    public function invoiceProfitLossReport(Request $request)
    {
        $orders = [];
        $query = SaleOrder::with(['customer', 'saleOrderItems', 'serviceItems']);
        
        if ($request->has('search')) {
            $query->whereReportBranch('sister_concern_id');
            $query->whereNotIn('status', [1, 4]); // Exclude pending and cancelled
            
            $query = $query->whereBetween('date',[
                Carbon::parse($request->start_date)->format('Y-m-d'),
                Carbon::parse($request->end_date)->format('Y-m-d')
            ]);
            
            $orders = $query->get()->map(function($order) {
                $totalSalesValue = $order->total; // Final paid/payable amount (sub_total - discount)
                
                $totalCost = $order->saleOrderItems->sum(function($item) {
                     return $item->unit_price * $item->quantity; // unit_price holds the purchase cost
                });
                
                $order->service_revenue = $order->serviceItems->sum('line_total');
                $order->total_cost = $totalCost;
                $order->profit = $order->serviceItems->isEmpty() ? $totalSalesValue - $totalCost : null;
                return $order;
            });

            return view('sales.reports.invoice_profit_loss_data', compact('orders'));
        }
        
        return view('sales.reports.invoice_profit_loss');
    }

    public function productProfitLossReport(Request $request)
    {
        $productsData = [];
        
        if ($request->has('search')) {
            $startDate = Carbon::parse($request->start_date)->format('Y-m-d');
            $endDate = Carbon::parse($request->end_date)->format('Y-m-d');
            $concernId = auth()->user()->activeConcernId();
            
            $productsData = DB::table('sale_order_items')
                ->join('products', 'sale_order_items.product_id', '=', 'products.id')
                ->join('sale_orders', 'sale_order_items.sale_order_id', '=', 'sale_orders.id')
                ->whereReportBranch('sale_order_items.sister_concern_id')
                ->whereNotIn('sale_orders.status', [1, 4])
                ->whereBetween('sale_order_items.date', [$startDate, $endDate])
                ->whereNull('sale_order_items.deleted_at')
                ->whereNull('sale_orders.deleted_at')
                ->selectRaw('
                    products.name as product_name,
                    SUM(sale_order_items.quantity) as sold_qty,
                    SUM(sale_order_items.selling_price * sale_order_items.quantity) as total_revenue,
                    SUM(sale_order_items.unit_price * sale_order_items.quantity) as total_cost,
                    SUM((sale_order_items.selling_price * sale_order_items.quantity) - (sale_order_items.unit_price * sale_order_items.quantity)) as profit
                ')
                ->groupBy('products.id', 'products.name')
                ->orderByDesc('profit')
                ->get();

            return view('sales.reports.product_profit_loss_data', compact('productsData'));
        }
        
        return view('sales.reports.product_profit_loss');
    }
}
