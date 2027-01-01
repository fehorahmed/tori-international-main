<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\SaleOrder;
use App\Models\Sales\SalesInstallmentPlan;
use App\Support\ApplicationDate;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $sisterConcernId = auth()->user()->activeConcernId();
        $collectionDate = ApplicationDate::today();
        $installmentCollection = $this->dailyInstallmentCollection($sisterConcernId, $collectionDate);

        // Total Sales Count
        $totalSalesCount = SaleOrder::where('sister_concern_id', $sisterConcernId)->count();

        // Total Sales Amount
        $totalSalesAmount = SaleOrder::where('sister_concern_id', $sisterConcernId)->sum('total');

        // Total Paid Amount
        $totalPaidAmount = SaleOrder::where('sister_concern_id', $sisterConcernId)->sum('paid');

        // Total Due Amount
        $totalDueAmount = SaleOrder::where('sister_concern_id', $sisterConcernId)->sum('due');

        // Recent Sales
        $recentSales = SaleOrder::with('customer')
            ->where('sister_concern_id', $sisterConcernId)
            ->whereDate('date', auth()->user()->business_date)
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        return view('sales.dashboard', compact(
            'totalSalesCount',
            'totalSalesAmount',
            'totalPaidAmount',
            'totalDueAmount',
            'recentSales',
            'collectionDate',
            'installmentCollection'
        ));
    }

    private function dailyInstallmentCollection(?int $sisterConcernId, string $date): array
    {
        $receiptsToday = fn ($receipts) => $receipts->whereHas('voucher', fn ($voucher) => $voucher->whereDate('date', $date));
        $plans = SalesInstallmentPlan::query()
            ->whereHas('saleOrder', fn ($sales) => $sales->where('sister_concern_id', $sisterConcernId))
            ->where(function ($plans) use ($date, $receiptsToday) {
                $plans->where(fn ($due) => $due->where('first_due_date', '<=', $date)
                    ->whereRaw('collected_minor < principal_minor + charge_minor'))
                    ->orWhereHas('receipts', $receiptsToday);
            })
            ->withSum(['receipts as received_today_minor' => $receiptsToday], DB::raw('principal_minor + charge_minor'));

        $summary = ['target' => 0, 'collected' => 0, 'remaining' => 0, 'early' => 0];
        foreach ($plans->lazyById() as $plan) {
            $receivedToday = (int) $plan->received_today_minor;
            $dueThroughToday = 0;
            foreach ($plan->schedule() as $installment) {
                if ($installment['date']->toDateString() > $date) {
                    break;
                }
                $dueThroughToday += $installment['amount'];
            }

            // Apply receipts per invoice so early payments cannot offset another invoice's due.
            $receivedBeforeToday = $plan->collected_minor - $receivedToday;
            $target = max(0, $dueThroughToday - $receivedBeforeToday);
            $summary['target'] += $target;
            $summary['collected'] += $receivedToday;
            $summary['remaining'] += max(0, $target - $receivedToday);
            $summary['early'] += max(0, $receivedToday - $target);
        }

        return $summary;
    }
}
