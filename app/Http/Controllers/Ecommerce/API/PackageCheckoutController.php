<?php

namespace App\Http\Controllers\Ecommerce\API;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\Ecommerce\PickupPointService;
use App\Services\Packages\PackageOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PackageCheckoutController extends Controller
{
    public function pickupPoints(Request $request, PickupPointService $service)
    {
        $data = $request->validate(['upazila_id' => 'required|integer|exists:upazilas,id']);

        return response()->json($service->available((int) $data['upazila_id']));
    }

    public function store(Request $r, PackageOrderService $service)
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer instanceof Supplier, 403);
        $data = $r->validate([
            'delivery_method' => 'sometimes|required|in:courier,pickup',
            'pickup_point_id' => 'required_if:delivery_method,pickup|prohibited_unless:delivery_method,pickup|integer|min:1',
            'billing.name' => 'required|string|max:255',
            'billing.phone' => 'required|string|max:20',
            'billing.address' => 'required_unless:delivery_method,pickup|nullable|string|max:500',
            'payment_method' => 'required|in:cod,membership,points',
            'shipping_charge' => 'required|numeric|min:0|decimal:0,2',
            'location' => 'required|array',
            'coupon_code' => 'nullable|string|max:64',
            'request_key' => 'required_if:payment_method,membership,points|nullable|uuid',
            'items' => 'required|array|min:1|max:50',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
        ], [
            'pickup_point_id.required_if' => 'Select an agent point to place your order.',
            'pickup_point_id.prohibited_unless' => 'An agent point can only be selected with Agent Point delivery.',
        ], ['pickup_point_id' => 'agent point']);
        $data += $r->validate(['expected_total' => 'required_if:payment_method,membership,points|nullable|numeric|decimal:0,2|min:0.01']);
        $data += $r->validate(['point_value' => 'required_if:payment_method,points|nullable|numeric|decimal:0,2|min:0.01']);
        [$location, $charge] = app(\App\Services\Ecommerce\CheckoutLocationService::class)->resolve($r->input('location', []));
        if (\App\Services\Membership\CashoutService::minor((string) $data['shipping_charge']) !== \App\Services\Membership\CashoutService::minor($charge)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['shipping_charge' => 'Delivery charge has changed. Please refresh and try again.']);
        }
        $data['shipping_charge'] = $charge;
        if (($data['delivery_method'] ?? 'courier') === 'pickup') {
            $data['billing']['address'] = '';
        }
        $data['billing']['location'] = $location;
        $data['request_key'] ??= (string) \Illuminate\Support\Str::uuid();
        $checkout = $service->checkout($customer, $data);

        return response()->json(['success' => true, 'order_no' => $checkout->saleOrder->order_no, 'order' => $service->data($checkout)], 201);
    }
}
