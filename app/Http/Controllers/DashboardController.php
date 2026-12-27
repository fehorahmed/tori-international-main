<?php

namespace App\Http\Controllers;

use App\Enumeration\SupplierType;
use App\Enumeration\VoucherType;
use App\Models\Account\AccountHead;
use App\Models\Settings\Product;
use App\Models\Purchase\PurchaseOrder;
use App\Models\Sales\SaleOrder;
use App\Models\BranchManagement\SisterConcern;
use App\Models\Hrm\Employee;
use App\Models\Supplier;
use App\Support\ModularNavigation;
use App\Models\Account\Transaction;
use App\Models\Account\Voucher;
use App\Models\Sales\SalePayment;
use App\Models\Sales\TaskAssignment;
use App\Models\Sales\TaskItem;
use App\Models\SrManagement\SrVisit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Enumeration\RoleType;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (auth()->user()->hasPermissionTo('dashboard')) {
            $user = auth()->user();
            $activeConcernId = $user->activeConcernId();
            $activeSisterConcern = SisterConcern::find($activeConcernId);
            $isHeadOffice = ($activeConcernId == 1);
            
            // --- Business Date Logic ---
            $businessDate = $activeSisterConcern && $activeSisterConcern->business_date ? Carbon::parse($activeSisterConcern->business_date) : Carbon::now();
            $currentMonthStart = $businessDate->copy()->startOfMonth()->format('Y-m-d');
            $currentMonthEnd = $businessDate->copy()->endOfMonth()->format('Y-m-d');

            if ($request->start_date != '' && $request->end_date != ''){
                $startDate = Carbon::parse($request->start_date)->format('Y-m-d');
                $endDate = Carbon::parse($request->end_date)->format('Y-m-d');
            }else{
                $startDate = $businessDate->copy()->startOfMonth()->format('Y-m-d');
                $endDate = $businessDate->copy()->format('Y-m-d');
            }

            if ($user->role == 'SR') {
                $totalSales = SaleOrder::where('sr_id', $user->employee_id)->whereBetween('date', [$startDate, $endDate])->sum('total');
                $totalDues = SaleOrder::where('sr_id', $user->employee_id)->whereBetween('date', [$startDate, $endDate])->sum('due');
                $totalDiscounts = SaleOrder::where('sr_id', $user->employee_id)->whereBetween('date', [$startDate, $endDate])->sum('discount');
                
                $totalCollection = SalePayment::where('sr_id', $user->employee_id)
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');

                $totalDueCollection = SalePayment::where('sr_id', $user->employee_id)
                    ->where('type', 2)
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');
            } else {
                $totalSales = SaleOrder::where('sister_concern_id', $activeConcernId)->whereBetween('date', [$startDate, $endDate])->sum('total');
                $totalDues = SaleOrder::where('sister_concern_id', $activeConcernId)->whereBetween('date', [$startDate, $endDate])->sum('due');
                $totalDiscounts = SaleOrder::where('sister_concern_id', $activeConcernId)->whereBetween('date', [$startDate, $endDate])->sum('discount');
                
                $totalCollection = SalePayment::where('sister_concern_id', $activeConcernId)
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');

                $totalDueCollection = SalePayment::where('sister_concern_id', $activeConcernId)
                    ->where('type', 2)
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');
            }
            
            $totalExpenses = Transaction::where('sister_concern_id', $activeConcernId)
                ->where('voucher_type', VoucherType::$PAYMENT_VOUCHER)
                ->whereBetween('date', [$startDate, $endDate])
                ->whereColumn('payment_account_head_id', '!=', 'account_head_id')
                ->sum('amount');

            $paymentModes = AccountHead::where(function($q) use ($activeConcernId) { $q->whereNull('sister_concern_id')->orWhere('sister_concern_id', $activeConcernId); })->where('payment_mode', '>', 0)->get();
            $products = Product::with('category')->where('status', 1)->take(4)->latest()->get();    
            $customers = Supplier::where('type', 2)->where('status', 1)->take(4)->latest()->get();

            $purchaseOrders = PurchaseOrder::where('sister_concern_id', $activeConcernId)->take(4)->latest()->get();   
            
            $saleOrders = SaleOrder::where('sister_concern_id', $activeConcernId);
            if ($user->role == 'SR') {
                $saleOrders->where('sr_id', $user->sr_id);
            }
            $saleOrders = $saleOrders->take(4)->latest()->get();   

            // --- Unified Target vs Achievement Logic ---
            $targetAmount = 0;
            $achievementAmount = 0;
            $branchPerformances = [];
            $srTasks = [];
            $currentMonthStart = Carbon::now()->startOfMonth()->format('Y-m-d');

            if ($user->role == 'Admin' && $isHeadOffice) {
                // Admin sees sum of all Area Manager targets
                $targetAmount = TaskAssignment::where('date', $currentMonthStart)
                    ->where('target_role', 'Area_Manager')
                    ->join('task_items', 'task_assignments.id', '=', 'task_items.task_assignment_id')
                    ->where('task_items.task_type_id', 1) // Sales Target
                    ->sum('task_items.target_value');
                
                $achievementAmount = SaleOrder::whereMonth('date', $businessDate->month)->whereYear('date', $businessDate->year)->sum('total');

                // Performance by Area Manager
                $areaManagers = \App\Models\Hrm\Employee::areaManagers()->where('status', 1)->get();
                foreach ($areaManagers as $am) {
                    $amTarget = TaskAssignment::where('employee_id', $am->id)
                        ->where('date', $currentMonthStart)
                        ->where('target_role', 'Area_Manager')
                        ->join('task_items', 'task_assignments.id', '=', 'task_items.task_assignment_id')
                        ->where('task_items.task_type_id', 1)
                        ->sum('task_items.target_value');

                    $amAchievement = SaleOrder::where('area_manager_id', $am->id)->whereMonth('date', $businessDate->month)->whereYear('date', $businessDate->year)->sum('total');

                    $branchPerformances[] = [
                        'name' => $am->name,
                        'target' => $amTarget,
                        'sales' => $amAchievement,
                        'percentage' => $amTarget > 0 ? ($amAchievement / $amTarget) * 100 : 0
                    ];
                }
            } elseif ($user->role == 'Area_Manager') {
                // Area Manager sees their own target assigned by Admin
                $targetAmount = TaskAssignment::where('employee_id', $user->employee_id)
                    ->where('date', $currentMonthStart)
                    ->where('target_role', 'Area_Manager')
                    ->join('task_items', 'task_assignments.id', '=', 'task_items.task_assignment_id')
                    ->where('task_items.task_type_id', 1)
                    ->sum('task_items.target_value');

                $achievementAmount = SaleOrder::where('area_manager_id', $user->employee_id)->whereMonth('date', $businessDate->month)->whereYear('date', $businessDate->year)->sum('total');

                // Breakdown by assigned branches
                $branches = SisterConcern::where('area_manager_id', $user->employee_id)->get();
                foreach ($branches as $branch) {
                    $bTarget = TaskAssignment::where('sister_concern_id', $branch->id)
                        ->where('date', $currentMonthStart)
                        ->where('target_role', 'Branch_Manager')
                        ->join('task_items', 'task_assignments.id', '=', 'task_items.task_assignment_id')
                        ->where('task_items.task_type_id', 1)
                        ->sum('task_items.target_value');

                    $bSales = SaleOrder::where('sister_concern_id', $branch->id)->whereMonth('date', $businessDate->month)->whereYear('date', $businessDate->year)->sum('total');

                    $branchPerformances[] = [
                        'name' => $branch->name,
                        'target' => $bTarget,
                        'sales' => $bSales,
                        'percentage' => $bTarget > 0 ? ($bSales / $bTarget) * 100 : 0
                    ];
                }
            } elseif ($user->role == 'SR') {
                // SR sees their own target assigned by Branch Manager
                $assignment = TaskAssignment::where('employee_id', $user->employee_id)
                    ->where('date', $currentMonthStart)
                    ->where('target_role', 'SR')
                    ->with('items')
                    ->first();

                if ($assignment) {
                    foreach ($assignment->items as $item) {
                        $achievement = 0;
                        if ($item->task_type_id == 1) { // Sales Target
                            $achievement = SaleOrder::where('sr_id', $user->employee_id)->whereMonth('date', $businessDate->month)->whereYear('date', $businessDate->year)->sum('total');
                            $targetAmount = $item->target_value;
                            $achievementAmount = $achievement;
                        } elseif ($item->task_type_id == 2) { // Visit Count
                            $achievement = SrVisit::where('sr_id', $user->employee_id)->whereMonth('date', $businessDate->month)->whereYear('date', $businessDate->year)->count();
                        } elseif ($item->task_type_id == 3) { // Due Payment Collection
                            $achievement = SalePayment::where('sr_id', $user->employee_id)->where('type', 2)->whereMonth('date', $businessDate->month)->whereYear('date', $businessDate->year)->sum('amount');
                        } elseif ($item->task_type_id == 4) { // Sales Order Count
                            $achievement = SaleOrder::where('sr_id', $user->employee_id)->whereMonth('date', Carbon::now()->month)->whereYear('date', Carbon::now()->year)->count();
                        }

                        $srTasks[] = [
                            'name' => ($item->task_type_id == 1 ? 'Sales' : ($item->task_type_id == 2 ? 'Visits' : ($item->task_type_id == 3 ? 'Collections' : 'Orders'))),
                            'target' => $item->target_value,
                            'achievement' => $achievement,
                            'percentage' => $item->target_value > 0 ? ($achievement / $item->target_value) * 100 : 0,
                            'type' => $item->task_type_id
                        ];
                    }
                }
            } else {
                // Branch Context
                $targetAmount = TaskAssignment::where('sister_concern_id', $activeConcernId)
                    ->where('date', $currentMonthStart)
                    ->where('target_role', 'Branch_Manager')
                    ->join('task_items', 'task_assignments.id', '=', 'task_items.task_assignment_id')
                    ->where('task_items.task_type_id', 1)
                    ->sum('task_items.target_value');

                $achievementAmount = SaleOrder::where('sister_concern_id', $activeConcernId)->whereMonth('date', $businessDate->month)->whereYear('date', $businessDate->year)->sum('total');
            }

            $achievementPercentage = $targetAmount > 0 ? ($achievementAmount / $targetAmount) * 100 : 0;

            // --- Monthly Sales Trend ---
            $salesTrendLabels = []; $salesTrendData = [];
            for ($i = 5; $i >= 0; $i--) {
                $monthDate = $businessDate->copy()->subMonths($i);
                $salesTrendLabels[] = $monthDate->format('M Y');
                $monthSales = SaleOrder::whereMonth('date', $monthDate->month)->whereYear('date', $monthDate->year);
                if ($user->role == 'SR') {
                    $monthSales->where('sr_id', $user->employee_id);
                } elseif (!$isHeadOffice) {
                    $monthSales->where('sister_concern_id', $activeConcernId);
                }
                $salesTrendData[] = $monthSales->sum('total');
            }

            // --- Inventory Insights ---
            $inventoryQuery = DB::table('inventories')->join('products', 'inventories.product_id', '=', 'products.id');
            if (!$isHeadOffice) { $inventoryQuery->where('inventories.sister_concern_id', $activeConcernId); }
            $totalStockValue = (clone $inventoryQuery)->sum(DB::raw('inventories.quantity * inventories.unit_price'));
            $lowStockProducts = (clone $inventoryQuery)->where('inventories.quantity', '<', 10)->select('products.name', 'inventories.quantity', 'products.image')->take(5)->get();

            // --- Actionable Stats ---
            $pendingOrdersCount = SaleOrder::where('is_delivered', 0);
            if ($user->role == 'SR') {
                $pendingOrdersCount->where('sr_id', $user->employee_id);
            } elseif (!$isHeadOffice) {
                $pendingOrdersCount->where('sister_concern_id', $activeConcernId);
            }
            $pendingOrdersCount = $pendingOrdersCount->count();

            // --- Daily Attendance Reminders ---
            $dailyReminders = collect();
            if ($user->employee_id) {
                // First resolve any pending reminders that are expired (like we do in the reminder service/report)
                \App\Models\Hrm\AttendanceReminderLog::where('employee_id', $user->employee_id)
                    ->where('status', 'pending')
                    ->where('window_closes_at', '<', Carbon::now())
                    ->update(['status' => 'missed']);

                $dailyReminders = \App\Models\Hrm\AttendanceReminderLog::where('employee_id', $user->employee_id)
                    ->whereDate('notified_at', Carbon::today())
                    ->orderBy('notified_at', 'asc')
                    ->get();
            }

            return view('dashboard', compact(
                'totalSales', 'totalDues', 'totalDiscounts', 'totalExpenses', 'totalDueCollection', 
                'totalCollection', 'paymentModes', 'products', 'customers', 'purchaseOrders', 'saleOrders', 
                'targetAmount', 'achievementAmount', 'achievementPercentage', 'branchPerformances', 'srTasks',
                'salesTrendLabels', 'salesTrendData', 'totalStockValue', 'lowStockProducts', 'pendingOrdersCount', 'businessDate', 'dailyReminders'
            ));
        }
        return view('blank_dashboard');
    }

    public function globalSearch(Request $request, ModularNavigation $navigation)
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $query = trim($validated['q'] ?? '');
        $user = $request->user();
        $results = $navigation->search($user, $query);

        if (mb_strlen($query) < 2) {
            return response()->json($results);
        }

        $branchId = $user->activeConcernId();
        $pattern = '%'.addcslashes($query, '\\%_').'%';

        $voucherPermissions = [
            VoucherType::$PAYMENT_VOUCHER => 'payment_voucher',
            VoucherType::$COLLECTION_VOUCHER => 'receipt_voucher',
            VoucherType::$CONTRA_VOUCHER => 'contra_voucher',
            VoucherType::$JOURNAL_VOUCHER => 'journal_voucher',
        ];
        $voucherTypes = array_keys(array_filter($voucherPermissions, fn (string $permission) => $user->can($permission)));

        if ($user->can('accounts') && $voucherTypes && $branchId !== null) {
            $vouchers = Voucher::where('sister_concern_id', $branchId)
                ->whereIn('voucher_type', $voucherTypes)
                ->where('voucher_no', 'LIKE', $pattern)
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'voucher_no', 'voucher_type', 'amount']);

            foreach ($vouchers as $voucher) {
                $results[] = [
                    'title' => "Voucher: {$voucher->voucher_no} (".number_format($voucher->amount, 2).')',
                    'url' => route('voucher.details', ['voucher' => $voucher->id, 'voucher_type' => $voucher->voucher_type]),
                    'category' => 'Vouchers',
                    'icon' => 'fas fa-file-invoice-dollar',
                ];
            }
        }

        if ($user->can('employee') && $branchId !== null) {
            $employees = Employee::where('sister_concern_id', $branchId)
                ->where(fn ($builder) => $builder->where('name', 'LIKE', $pattern)->orWhere('mobile_no', 'LIKE', $pattern))
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'mobile_no']);

            foreach ($employees as $employee) {
                $results[] = [
                    'title' => 'Employee: '.$employee->name.' ('.($employee->mobile_no ?? 'N/A').')',
                    'url' => route('employees.show', $employee->id),
                    'category' => 'HRM',
                    'icon' => 'fas fa-user',
                ];
            }
        }

        $partyTypes = [];
        if ($user->can('customer')) {
            $partyTypes[SupplierType::$CUSTOMER] = ['customer.show', 'Sales', 'fas fa-shopping-bag'];
        }
        if ($user->can('purchase') && $user->can('supplier')) {
            $partyTypes[SupplierType::$SUPPLIER] = ['supplier.show', 'Purchase', 'fas fa-shopping-cart'];
        }

        if ($partyTypes && $branchId !== null) {
            $parties = Supplier::where('origin_sister_concern_id', $branchId)
                ->whereIn('type', array_keys($partyTypes))
                ->where(fn ($builder) => $builder->where('name', 'LIKE', $pattern)->orWhere('mobile_no', 'LIKE', $pattern))
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'mobile_no', 'type']);

            foreach ($parties as $party) {
                [$route, $category, $icon] = $partyTypes[$party->type];
                $results[] = [
                    'title' => $party->type.': '.$party->name.' ('.($party->mobile_no ?? 'N/A').')',
                    'url' => route($route, $party->id),
                    'category' => $category,
                    'icon' => $icon,
                ];
            }
        }

        $canViewAccountHeads = $user->can('accounts') && $user->can('account_head');
        $canViewPaymentModes = $user->can('accounts') && $user->can('payment_modes');
        if ($canViewAccountHeads || $canViewPaymentModes) {
            $accountHeads = AccountHead::query()
                ->where(fn ($builder) => $builder->whereNull('sister_concern_id')->orWhere('sister_concern_id', $branchId))
                ->when(! $canViewPaymentModes, fn ($builder) => $builder->where('payment_mode', 0))
                ->when(! $canViewAccountHeads, fn ($builder) => $builder->where('payment_mode', '>', 0))
                ->where('name', 'LIKE', $pattern)
                ->orderBy('name')
                ->limit(5)
                ->get(['name', 'payment_mode']);

            foreach ($accountHeads as $head) {
                $results[] = [
                    'title' => "Account Head: {$head->name}",
                    'url' => route('account-head.index', [
                        'payment_mode' => $head->payment_mode > 0 ? 1 : 0,
                        'search' => $head->name,
                    ]),
                    'category' => 'Accounts',
                    'icon' => 'fas fa-calculator',
                ];
            }
        }

        return response()->json($results);
    }
}
