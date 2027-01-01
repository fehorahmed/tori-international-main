@extends('layouts.app')
@section('title', 'Day Wise Sales Report')

@section('style')
    @include('layouts.partial.__tabular_report_styles')
    <style>
        .day-wise-sales-table { font-size: .875rem; }
        .day-wise-sales-table th, .day-wise-sales-table td { vertical-align: middle; }
        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            .day-wise-sales-table { font-size: 9pt; }
            .day-wise-sales-table-wrap { overflow: visible; }
        }
    </style>
@endsection

@section('content')
    <div class="card">
        <div class="card-header"><h1 class="card-title">Day Wise Sales Report</h1></div>
        <div class="card-body">
            <form action="{{ route('report.day_wise_sales') }}" method="GET" class="form-row align-items-end">
                @include('layouts.partial.__report_branch_filter', ['inline' => true, 'columnClass' => 'col-lg-3 col-md-6', 'preserveField' => 'item'])
                <div class="form-group col-lg-3 col-md-6">
                    <label for="start_date">From</label>
                    <input name="start_date" id="start_date" type="date" class="form-control" value="{{ old('start_date', $from) }}" required>
                    @error('start_date')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label for="end_date">To</label>
                    <input name="end_date" id="end_date" type="date" class="form-control" value="{{ old('end_date', $to) }}" required>
                    @error('end_date')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label for="item">Product / Service</label>
                    <select class="form-control select2" id="item" name="item">
                        <option value="">All Products and Services</option>
                        <optgroup label="Products">
                            @foreach($products as $product)
                                <option value="product:{{ $product->id }}" @selected(request('item') === 'product:'.$product->id)>{{ $product->name }}{{ $product->code ? ' — '.$product->code : '' }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Services">
                            @foreach($services as $service)
                                <option value="service:{{ $service->id }}" @selected(request('item') === 'service:'.$service->id)>{{ $service->name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                    @error('item')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label for="brand">Brand</label>
                    <select id="brand" name="brand" class="form-control select2">
                        <option value="">All Brands</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((string) request('brand') === (string) $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                    @error('brand')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label for="group">Group</label>
                    <select id="group" name="group" class="form-control select2">
                        <option value="">All Groups</option>
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}" @selected((string) request('group') === (string) $group->id)>{{ $group->name }}</option>
                        @endforeach
                    </select>
                    @error('group')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <button type="submit" class="btn btn-primary btn-block">View Report</button>
                </div>
            </form>

            @include('layouts.partial.__tabular_report_pdf_button', ['reportId' => 'day-wise-sales', 'fileName' => 'Day_Wise_Sales_'.$from.'_'.$to])

            <div id="day-wise-sales" class="tabular-report bg-white">
                @include('layouts.partial.__tabular_report_heading', ['title' => 'Day Wise Sales Report'])
                <p class="small text-muted mb-2">
                    Invoice Payment is the recorded total paid per invoice, including any advance used and later collections.
                    Product totals cover the displayed lines only and exclude invoice-level VAT and charges.
                </p>
                @php
                    $money = fn ($minor) => number_format($minor / 100, 2);
                    $allInvoices = $days->flatten(1);
                    $allLines = $allInvoices->flatMap(fn ($invoice) => $invoice['lines']);
                    $serial = 0;
                @endphp
                <div class="table-responsive day-wise-sales-table-wrap">
                    <table class="table table-sm table-bordered day-wise-sales-table">
                        <thead class="bg-light">
                            <tr>
                                <th scope="col">SL</th>
                                <th scope="col">Customer Name</th>
                                <th scope="col">Phone</th>
                                <th scope="col">Customer Address</th>
                                <th scope="col">Invoice No</th>
                                <th scope="col">Invoice Date</th>
                                <th scope="col">Product / Service</th>
                                <th scope="col">Product Model / Code</th>
                                <th scope="col" class="text-right">Unit Price</th>
                                <th scope="col" class="text-right">Quantity</th>
                                <th scope="col" class="text-right">Total Price</th>
                                <th scope="col" class="text-right">Discount</th>
                                <th scope="col" class="text-right">Net Price</th>
                                <th scope="col" class="text-right">Invoice Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($days as $date => $invoices)
                                <tr class="bg-light"><th colspan="14">{{ \Carbon\Carbon::parse($date)->format('d-m-Y') }}</th></tr>
                                @foreach($invoices as $invoice)
                                    @php
                                        $order = $invoice['order'];
                                        $billing = $order->packageCheckout?->billing ?? [];
                                        $lineCount = $invoice['lines']->count();
                                    @endphp
                                    @foreach($invoice['lines'] as $line)
                                        <tr>
                                            <td>{{ ++$serial }}</td>
                                            @if($loop->first)
                                                <td rowspan="{{ $lineCount }}">{{ $billing['name'] ?? $order->customer?->name ?? 'Walk-in Customer' }}</td>
                                                <td rowspan="{{ $lineCount }}">{{ $billing['phone'] ?? $order->customer?->mobile_no ?? '—' }}</td>
                                                <td rowspan="{{ $lineCount }}">{{ $billing['address'] ?? $order->customer?->address ?? '—' }}</td>
                                                <td rowspan="{{ $lineCount }}">
                                                    {{ $order->order_no }}
                                                    @if($branchId === null)
                                                        <br><small class="text-muted">{{ $branchCodes[$order->sister_concern_id] ?? $order->sister_concern_id }}</small>
                                                    @endif
                                                </td>
                                                <td rowspan="{{ $lineCount }}" class="text-nowrap">{{ \Carbon\Carbon::parse($date)->format('d-m-Y') }}</td>
                                            @endif
                                            <td>{{ $line['name'] }}</td>
                                            <td>{{ $line['code'] ?? '—' }}</td>
                                            <td class="text-right text-nowrap">{{ $money($line['price']) }}</td>
                                            <td class="text-right">{{ number_format($line['quantity'], 2) }}</td>
                                            <td class="text-right text-nowrap">{{ $money($line['gross']) }}</td>
                                            <td class="text-right text-nowrap">{{ $money($line['discount']) }}</td>
                                            <td class="text-right text-nowrap">{{ $money($line['net']) }}</td>
                                            @if($loop->first)
                                                <td rowspan="{{ $lineCount }}" class="text-right text-nowrap">{{ number_format($order->paid, 2) }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endforeach
                            @empty
                                <tr><td colspan="14" class="text-center text-muted py-4">No sales matched these filters.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <th scope="row" colspan="9">Total</th>
                                <td class="text-right">{{ number_format($allLines->sum('quantity'), 2) }}</td>
                                @foreach(['gross', 'discount', 'net'] as $field)
                                    <td class="text-right text-nowrap">{{ $money($allLines->sum($field)) }}</td>
                                @endforeach
                                <td class="text-right text-nowrap">{{ number_format($allInvoices->sum(fn ($invoice) => $invoice['order']->paid), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @include('layouts.partial.__tabular_report_pdf_assets')
@endsection
