@extends('layouts.app')
@section('title', 'Ecommerce Order')

@section('content')
@php
    $pickupPoint = $order['pickup_point'];
    $isCancelled = $checkout->status === 'Cancelled';
    $status = match ((int) $order['status']) {
        2 => $pickupPoint ? 'Ready for pickup' : 'Dispatched',
        3 => $pickupPoint ? 'Collected' : 'Delivered',
        default => $checkout->status,
    };
    $statusClass = match ((int) $order['status']) {
        0 => 'warning',
        3 => 'success',
        4 => 'danger',
        default => 'info',
    };
    $canConfirm = $checkout->status === 'Pending';
    $canCancel = in_array($checkout->status, ['Pending', 'Confirmed']) && $order['status'] < 2;
    $canUpdateStatus = $checkout->status === 'Confirmed' && $order['status'] < 3;
@endphp

@if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<div class="d-flex justify-content-between align-items-start flex-wrap mb-3">
    <div class="mb-2 mr-3" style="min-width: 0;">
        <span class="text-muted small">Order number</span>
        <h4 class="mb-1 text-break">{{ $order['order_no'] }}</h4>
        <span class="badge badge-{{ $statusClass }}">{{ $status }}</span>
    </div>
    <a href="{{ route('ecom_order') }}" class="btn btn-secondary mb-2">
        <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back to Orders
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <section class="card">
            <div class="card-header"><h3 class="card-title">Order details</h3></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <tbody>
                        <tr>
                            <th scope="row">Order date</th>
                            <td>{{ $order['date'] }}</td>
                        </tr>
                        <tr>
                            <th scope="row">Customer</th>
                            <td>{{ $order['billing_name'] }}</td>
                        </tr>
                        <tr>
                            <th scope="row">Mobile</th>
                            <td>{{ $order['billing_mobile_no'] }}</td>
                        </tr>
                        <tr>
                            <th scope="row">Delivery</th>
                            <td>
                                @if($pickupPoint)
                                    <strong>Pickup Point · {{ $pickupPoint['name'] }}</strong>
                                    <div class="text-break">{{ $pickupPoint['address'] }}</div>
                                @else
                                    <strong>Courier Delivery</strong>
                                    <div class="text-break">{{ $order['billing_address'] }}</div>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Payment</th>
                            <td>
                                @if($checkout->payment_method === 'points')
                                    <strong>Membership Points</strong> — {{ $isCancelled ? 'Refunded' : 'Paid at checkout' }}
                                    <div class="small text-muted">{{ $order['point_payment']->points }} points at Tk {{ $order['point_payment']->point_value }} per point.</div>
                                @elseif($checkout->payment_method === 'membership')
                                    <strong>Membership Account</strong> — {{ $isCancelled ? 'Refunded to savings account' : 'Paid at checkout' }}
                                @else
                                    <strong>{{ $pickupPoint ? 'Cash on Pickup' : 'Cash on Delivery' }}</strong>
                                    @unless($isCancelled)
                                        <div class="small text-muted">Record payment after collection.</div>
                                    @endunless
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3 class="card-title">Order items</h3></div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Contents per item</th>
                            <th scope="col" class="text-right">Qty</th>
                            <th scope="col" class="text-right text-nowrap">Unit price (Tk)</th>
                            <th scope="col" class="text-right text-nowrap">Discount (Tk)</th>
                            <th scope="col" class="text-right text-nowrap">Total (Tk)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order['products'] as $line)
                            <tr>
                                <td class="font-weight-bold">{{ $line['name'] }}</td>
                                <td>
                                    @foreach($line['components'] as $part)
                                        <div>{{ $part['name'] }} × {{ $part['quantity'] }}</div>
                                    @endforeach
                                </td>
                                <td class="text-right">{{ $line['quantity'] }}</td>
                                <td class="text-right">{{ $line['unit_price'] }}</td>
                                <td class="text-right">{{ $line['discount_total'] ?? '0.00' }}</td>
                                <td class="text-right font-weight-bold">{{ $line['line_total'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <aside class="col-lg-4">
        @can('ecommerce_order_confirm')
            @if($canConfirm || $canCancel || $canUpdateStatus)
                <section class="card">
                    <div class="card-header"><h3 class="card-title">Actions</h3></div>
                    <div class="card-body">
                        @if($canConfirm)
                            <form class="mb-2" method="POST" action="{{ route('package-orders.confirm', $checkout) }}"
                                  data-confirm-title="Confirm this order?" data-confirm-text="Stock will be deducted."
                                  data-confirm-button="Confirm order">
                                @csrf
                                <button class="btn btn-success btn-block" type="submit">Confirm order &amp; deduct stock</button>
                            </form>
                        @endif
                        @if($canUpdateStatus)
                            <form class="{{ $canCancel ? 'mb-2' : '' }}" method="POST" action="{{ route('package-orders.status', $checkout) }}"
                                  data-confirm-title="Update delivery status?" data-confirm-button="Update status">
                                @csrf
                                <div class="form-group">
                                    <label for="order-status">Delivery status</label>
                                    <select id="order-status" class="form-control" name="status">
                                        <option value="3">{{ $pickupPoint ? 'Collected' : 'Delivered' }}</option>
                                        @if($order['status'] < 2)
                                            <option value="2" @selected($pickupPoint)>{{ $pickupPoint ? 'Ready for pickup' : 'Dispatched' }}</option>
                                        @endif
                                    </select>
                                </div>
                                <button class="btn btn-primary btn-block" type="submit">Update delivery status</button>
                            </form>
                        @endif
                        @if($canCancel)
                            <form method="POST" action="{{ route('package-orders.cancel', $checkout) }}"
                                  data-confirm-title="Cancel this order?" data-confirm-text="Any account payment will be refunded and confirmed stock will be restored."
                                  data-confirm-button="Cancel order">
                                @csrf
                                <button class="btn btn-outline-danger btn-block" type="submit">Cancel order &amp; refund payment</button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif
        @endcan

        <section class="card">
            <div class="card-header"><h3 class="card-title">Order summary</h3></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <tbody>
                        @foreach(['Products subtotal' => 'sub_total', 'Discount' => 'discount', 'Delivery charge' => 'shipping_charge', 'Total' => 'total', 'Paid' => 'paid', 'Due' => 'due'] as $label => $key)
                            <tr @class(['font-weight-bold' => in_array($key, ['total', 'due'])])>
                                <th scope="row">{{ $label }}</th>
                                <td class="text-right text-nowrap">Tk {{ number_format((float) $order[$key], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </aside>
</div>
@endsection

@section('script')
<script>
    document.querySelectorAll('form[data-confirm-title]').forEach(form => {
        let confirming = false;

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (confirming) return;

            const { confirmTitle, confirmText, confirmButton } = form.dataset;
            const status = form.querySelector('select[name="status"]')?.selectedOptions[0]?.text;
            const text = status ? 'Set delivery status to ' + status + '.' : confirmText;
            confirming = true;
            let approved = false;

            try {
                if (window.Swal?.fire) {
                    const result = await Swal.fire({
                        title: confirmTitle,
                        text,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: confirmButton,
                        cancelButtonText: 'Go back',
                        focusCancel: true,
                    });
                    approved = result.isConfirmed ?? result.value === true;
                } else {
                    approved = window.confirm(confirmTitle + ' ' + text);
                }

                if (approved) form.submit();
            } finally {
                if (!approved) confirming = false;
            }
        });
    });
</script>
@endsection
