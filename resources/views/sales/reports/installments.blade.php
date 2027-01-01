@extends('layouts.app')
@section('title', 'Sales Installment Report')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Filter Installments</h3>
        </div>
        <div class="card-body">
            <form id="installment-report-filters" method="get" action="{{ route('report.sales_installments') }}">
                <div class="form-row">
                    <div class="form-group col-sm-6 col-lg-3">
                        <label for="filter-invoice-no">Invoice No</label>
                        <input id="filter-invoice-no" name="invoice_no" type="search" maxlength="255" class="form-control">
                    </div>
                    <div class="form-group col-sm-6 col-lg-3">
                        <label for="filter-customer-name">Customer Name</label>
                        <input id="filter-customer-name" name="customer_name" type="search" maxlength="255" class="form-control">
                    </div>
                    <div class="form-group col-sm-6 col-lg-3">
                        <label for="filter-date-from">Invoice Date From</label>
                        <input id="filter-date-from" name="date_from" type="date" class="form-control">
                    </div>
                    <div class="form-group col-sm-6 col-lg-3">
                        <label for="filter-date-to">Invoice Date To</label>
                        <input id="filter-date-to" name="date_to" type="date" class="form-control">
                    </div>
                    <div class="form-group col-sm-6 col-lg-3">
                        <label for="filter-frequency">Schedule</label>
                        <select id="filter-frequency" name="frequency" class="form-control">
                            <option value="">All schedules</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-6 col-lg-3">
                        <label for="filter-payment-status">Payment Status</label>
                        <select id="filter-payment-status" name="payment_status" class="form-control">
                            <option value="">All statuses</option>
                            <option value="outstanding">Outstanding</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-sm-6 col-lg">
                        <label for="division_id">Division</label>
                        <select id="division_id" name="division_id" class="form-control select2">
                            <option value="">All Divisions</option>
                            @foreach($divisions as $division)
                                <option value="{{ $division->id }}">{{ $division->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach([
                        'district_id' => ['District', 'All Districts'],
                        'upazila_id' => ['Upazila', 'All Upazilas'],
                        'union_id' => ['Pourashava/Union', 'All Unions'],
                        'village_id' => ['Village/Road', 'All Villages'],
                    ] as $field => [$label, $placeholder])
                        <div class="form-group col-sm-6 col-lg">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <select id="{{ $field }}" name="{{ $field }}" class="form-control select2">
                                <option value="">{{ $placeholder }}</option>
                            </select>
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
                <button type="reset" class="btn btn-secondary">Reset</button>
                <p id="installment-report-error" class="text-danger mt-2 mb-0" role="alert" hidden></p>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table id="installment-report-table" class="table table-bordered w-100">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Invoice No</th>
                            <th>Customer</th>
                            <th>Schedule</th>
                            <th>Next Due</th>
                            <th class="text-right">Charge</th>
                            <th class="text-right">Received</th>
                            <th class="text-right">Due This Week</th>
                            <th class="text-right">Overdue</th>
                            <th class="text-right">Outstanding</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @include('layouts.partial.__location_filter_js')
    <script>
        $(function () {
            const form = document.getElementById('installment-report-filters');
            const error = $('#installment-report-error');
            const dateFrom = form.elements.date_from;
            const dateTo = form.elements.date_to;
            const amountFormat = new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            let filters = {};

            function renderAmount(minor, type) {
                return type === 'display' ? amountFormat.format(minor / 100) : minor;
            }

            const table = $('#installment-report-table')
                .on('xhr.dt', function (event, settings, json, xhr) {
                    if (json && !json.error) {
                        error.prop('hidden', true);
                        return;
                    }

                    const message = xhr?.responseJSON?.message || 'Could not load the installment report.';
                    error.text(message).prop('hidden', false);
                    return true;
                })
                .DataTable({
                    processing: true,
                    serverSide: true,
                    searching: false,
                    pageLength: 25,
                    order: [[0, 'desc']],
                    ajax: {
                        url: form.action,
                        data: function (request) {
                            Object.assign(request, filters);
                        }
                    },
                    language: {
                        emptyTable: 'No installment invoices found.',
                        zeroRecords: 'No installment invoices match your filters.'
                    },
                    columns: [
                        { data: 'id', visible: false },
                        { data: 'invoice', orderable: false },
                        { data: 'customer', orderable: false },
                        { data: 'frequency' },
                        { data: 'due.next', defaultContent: '—', orderable: false },
                        { data: 'charge_minor', className: 'text-right', render: renderAmount },
                        { data: 'collected_minor', className: 'text-right', render: renderAmount },
                        { data: 'due.this_week', className: 'text-right', orderable: false, render: renderAmount },
                        { data: 'due.overdue', className: 'text-right', orderable: false, render: renderAmount },
                        { data: 'outstanding', className: 'text-right', render: renderAmount }
                    ]
                });

            $(dateFrom).on('change', function () {
                dateTo.min = dateFrom.value;
            });

            $(form).on('submit', function (event) {
                event.preventDefault();
                filters = Object.fromEntries(new FormData(form));
                table.ajax.reload();
            }).on('reset', function () {
                filters = {};
                dateTo.removeAttribute('min');
                $('#division_id').val('').trigger('change');
                table.ajax.reload();
            });
        });
    </script>
@endsection
