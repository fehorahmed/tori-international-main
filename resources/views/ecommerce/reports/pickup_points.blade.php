@extends('layouts.app')
@section('title', 'Pickup Point Report')

@section('content')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="card">
        <form method="GET" action="{{ route('ecom_pickup_point_report') }}" class="card-body pb-2">
            <div class="form-row align-items-end">
                <div class="form-group col-md-4">
                    <label for="agent_id">Pickup Agent</label>
                    <select id="agent_id" name="agent_id" class="form-control">
                        <option value="">All agents</option>
                        @foreach($agents as $id => $point)
                            <option value="{{ $id }}" @selected((string) ($filters['agent_id'] ?? '') === (string) $id)>
                                {{ $point['name'] }} — {{ $point['address'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-sm-6 col-md-2">
                    <label for="start_date">Start date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="{{ $filters['start_date'] ?? '' }}">
                </div>
                <div class="form-group col-sm-6 col-md-2">
                    <label for="end_date">End date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="{{ $filters['end_date'] ?? '' }}">
                </div>
                <div class="form-group col-sm-6 col-md-2">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">All statuses</option>
                        @foreach($statuses as $code => $label)
                            <option value="{{ $code }}" @selected((string) ($filters['status'] ?? '') === (string) $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-sm-6 col-md-2">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="{{ route('ecom_pickup_point_report') }}" class="btn btn-link">Reset</a>
                </div>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-header"><h3 class="card-title">Summary by Pickup Agent</h3></div>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th scope="col">Pickup Agent</th>
                        <th scope="col" class="text-right">Orders</th>
                        <th scope="col" class="text-right">Pending</th>
                        <th scope="col" class="text-right">Processing</th>
                        <th scope="col" class="text-right text-nowrap">Ready for pickup</th>
                        <th scope="col" class="text-right">Collected</th>
                        <th scope="col" class="text-right">Cancelled</th>
                        <th scope="col" class="text-right text-nowrap">Total (Tk)</th>
                        <th scope="col" class="text-right text-nowrap">Paid (Tk)</th>
                        <th scope="col" class="text-right text-nowrap">Due (Tk)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($summary as $row)
                        <tr>
                            <th scope="row">{{ $agents[$row->point_id]['name'] ?? 'Pickup Agent #'.$row->point_id }}</th>
                            <td class="text-right">{{ $row->order_count }}</td>
                            <td class="text-right">{{ $row->pending }}</td>
                            <td class="text-right">{{ $row->processing }}</td>
                            <td class="text-right">{{ $row->ready }}</td>
                            <td class="text-right">{{ $row->collected }}</td>
                            <td class="text-right">{{ $row->cancelled }}</td>
                            <td class="text-right">{{ number_format((float) $row->total, 2) }}</td>
                            <td class="text-right">{{ number_format((float) $row->paid, 2) }}</td>
                            <td class="text-right">{{ number_format((float) $row->due, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted">No pickup orders match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($summary->isNotEmpty())
            <div class="card-footer small text-muted">Summary amounts exclude cancelled orders.</div>
        @endif
    </section>

    <section class="card">
        <div class="card-header"><h3 class="card-title">Pickup Orders</h3></div>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Pickup Point</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right text-nowrap">Total (Tk)</th>
                        <th scope="col" class="text-right text-nowrap">Paid (Tk)</th>
                        <th scope="col" class="text-right text-nowrap">Due (Tk)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php($point = $order->pickupPoint())
                        <tr>
                            <th scope="row">
                                <a href="{{ route('package-orders.show', $order) }}">{{ $order->order_no }}</a>
                                <div class="small text-muted font-weight-normal">{{ $order->date }}</div>
                            </th>
                            <td>{{ $order->billing['name'] }}</td>
                            <td>
                                {{ $point['name'] }}
                                <div class="small text-muted">{{ $point['address'] }}</div>
                            </td>
                            <td>{{ $statuses[$order->order_status] ?? '—' }}</td>
                            <td class="text-right">{{ number_format((float) $order->total, 2) }}</td>
                            <td class="text-right">{{ number_format((float) $order->paid, 2) }}</td>
                            <td class="text-right">{{ number_format((float) $order->due, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">No pickup orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="card-footer">{{ $orders->links('pagination::bootstrap-4') }}</div>
        @endif
    </section>
@endsection
