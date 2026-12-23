<?php

namespace App\Http\Controllers\Ecommerce;

use App\Enumeration\SaleType;
use App\Http\Controllers\Controller;
use App\Models\Ecommerce\PackageOrderCheckout;
use Illuminate\Http\Request;

class PickupPointReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'agent_id' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', ...($request->filled('start_date') ? ['after_or_equal:start_date'] : [])],
            'status' => 'nullable|integer|in:0,1,2,3,4',
        ]);
        $statuses = [0 => 'Pending', 1 => 'Processing', 2 => 'Ready for pickup', 3 => 'Collected', 4 => 'Cancelled'];
        $pointId = 'package_order_checkouts.billing->pickup_point->id';
        $pickupOrders = PackageOrderCheckout::query()
            ->join('sale_orders as orders', 'orders.id', '=', 'package_order_checkouts.sale_order_id')
            ->where('orders.sister_concern_id', $request->user()->activeConcernId())
            ->where('orders.type', SaleType::$ECOMMERCE)
            ->whereNull('orders.deleted_at')
            ->whereNotNull($pointId);

        // Use the saved point snapshot, including agents that are no longer active.
        $agentSnapshots = (clone $pickupOrders)->select($pointId.' as point_id')
            ->selectRaw('MAX(package_order_checkouts.id) as checkout_id')->groupBy('point_id')->get();
        $checkouts = PackageOrderCheckout::whereKey($agentSnapshots->pluck('checkout_id'))->get(['id', 'billing'])->keyBy('id');
        $agents = $agentSnapshots->mapWithKeys(fn ($row) => [$row->point_id => $checkouts[$row->checkout_id]->pickupPoint()])
            ->sortBy('name');

        $filtered = (clone $pickupOrders)
            ->when($request->filled('agent_id'), fn ($query) => $query->where($pointId, $filters['agent_id']))
            ->when($request->filled('start_date'), fn ($query) => $query->where('orders.date', '>=', $filters['start_date']))
            ->when($request->filled('end_date'), fn ($query) => $query->where('orders.date', '<=', $filters['end_date']))
            ->when($request->filled('status'), fn ($query) => $query->where('orders.status', $filters['status']));

        $summary = (clone $filtered)->select($pointId.' as point_id')
            ->selectRaw('COUNT(*) as order_count,
                SUM(CASE WHEN orders.status = 0 THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN orders.status = 1 THEN 1 ELSE 0 END) as processing,
                SUM(CASE WHEN orders.status = 2 THEN 1 ELSE 0 END) as ready,
                SUM(CASE WHEN orders.status = 3 THEN 1 ELSE 0 END) as collected,
                SUM(CASE WHEN orders.status = 4 THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN orders.status <> 4 THEN orders.total ELSE 0 END) as total,
                SUM(CASE WHEN orders.status <> 4 THEN orders.paid ELSE 0 END) as paid,
                SUM(CASE WHEN orders.status <> 4 THEN orders.due ELSE 0 END) as due')
            ->groupBy('point_id')->get()->sortBy(fn ($row) => $agents[$row->point_id]['name'] ?? '');

        $orders = $filtered->select('package_order_checkouts.id', 'package_order_checkouts.billing',
            'orders.date', 'orders.order_no', 'orders.status as order_status', 'orders.total', 'orders.paid', 'orders.due')
            ->latest('orders.date')->latest('orders.id')->paginate(25)->withQueryString();

        return view('ecommerce.reports.pickup_points', compact('filters', 'statuses', 'agents', 'summary', 'orders'));
    }
}
