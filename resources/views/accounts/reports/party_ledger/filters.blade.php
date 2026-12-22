@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="card card-outline card-primary">
    <div class="card-header"><h3 class="card-title">{{ $title }} — Data Filter</h3></div>
    <form id="party-ledger-filters" method="GET" action="{{ route($route) }}" target="_blank">

        <div class="card-body"><div class="row align-items-end">
            @include('layouts.partial.__report_branch_filter', ['inline' => true, 'columnClass' => 'col-12 col-md-6 col-xl-3', 'preserveField' => $field])
            <div class="col-md-4 form-group">
                <label for="{{ $field }}">{{ ucfirst($kind) }} <span class="text-danger">*</span></label>
                <select id="{{ $field }}" name="{{ $field }}" class="form-control select2" required>
                    <option value="">Select {{ ucfirst($kind) }}</option>
                    @foreach($parties as $party)<option value="{{ $party->id }}" @selected(old($field, request($field)) == $party->id)>{{ $party->name }} / {{ $party->member_no ?: $party->id }} / {{ $party->mobile_no }}</option>@endforeach
                </select>
                @error($field)<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            @foreach(['start_date' => 'From Date', 'end_date' => 'To Date'] as $name => $label)
            <div class="col-md-3 form-group"><label for="{{ $name }}">{{ $label }} <span class="text-danger">*</span> <small class="text-muted font-weight-normal">(Default Today)</small></label>
                <input type="text" id="{{ $name }}" name="{{ $name }}" class="form-control date-picker" autocomplete="off" value="{{ old($name, request($name, now()->format('d-m-Y'))) }}" required>
                @error($name)<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            @endforeach
        </div></div>
        <div class="card-footer"><button class="btn btn-primary" name="search" value="1">Generate Report</button> <a href="{{ route($route) }}" class="btn btn-secondary">Reset</a></div>
    </form>
</div>
<div class="card">
    <div class="card-body">
        <div id="party-ledger-status" class="mb-2" role="status"></div>
        <div class="table-responsive">
            <table id="party-ledger-table" class="table table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Voucher / Reference</th>
                        @if($kind === 'customer')<th>Account</th>@endif
                        <th>Narration</th>
                        <th class="text-right">Debit (Tk)</th>
                        <th class="text-right">Credit (Tk)</th>
                        <th class="text-right">Balance (Tk)</th>
                    </tr>
                </thead>
                <tbody></tbody>
                <tfoot>
                    <tr>
                        <th colspan="{{ $kind === 'customer' ? 6 : 5 }}">Opening Balance</th>
                        <td id="ledger-opening" class="text-right">—</td>
                    </tr>
                    <tr>
                        <th colspan="{{ $kind === 'customer' ? 4 : 3 }}">Period Total / Closing Balance</th>
                        <td id="ledger-debit" class="text-right">—</td>
                        <td id="ledger-credit" class="text-right">—</td>
                        <td id="ledger-closing" class="text-right">—</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    $(function () {
        const form = $('#party-ledger-filters');
        const party = form.find('[name="{{ $field }}"]');
        const dates = form.find('#start_date, #end_date');
        const status = $('#party-ledger-status');
        const text = $.fn.dataTable.render.text();
        const amount = new Intl.NumberFormat('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const money = cents => amount.format(cents / 100);
        const balance = cents => money(Math.abs(cents)) + (cents > 0 ? ' Dr' : cents < 0 ? ' Cr' : '');
        const table = $('#party-ledger-table').DataTable({
            // Running balances must remain in ledger order.
            ordering: false,
            columns: [
                { data: 'date', render: date => date.slice(0, 10).split('-').reverse().join('-') },
                { data: 'reference', render: text },
                @if($kind === 'customer')
                    { data: 'account', render: text },
                @endif
                { data: 'narration', render: text },
                { data: 'debit', className: 'text-right', render: money },
                { data: 'credit', className: 'text-right', render: money },
                { data: 'balance', className: 'text-right', render: balance },
            ],
            language: { emptyTable: 'No ledger entries to display.' },
        });
        let request;
        let reloadTimer;

        function loadLedger() {
            if (request) request.abort();
            table.clear().search('').draw();
            $('#ledger-opening, #ledger-debit, #ledger-credit, #ledger-closing').text('—');

            if (!party.val() || !dates[0].value || !dates[1].value) {
                status.text('Select a {{ $kind }} and date range to see ledger entries.');
                return;
            }

            status.text('Loading ledger…');
            request = $.getJSON(form.attr('action'), form.serialize() + '&view=table')
                .done(function (report) {
                    table.rows.add(report.rows).draw();
                    $('#ledger-opening').text(balance(report.opening));
                    $('#ledger-debit').text(money(report.debit));
                    $('#ledger-credit').text(money(report.credit));
                    $('#ledger-closing').text(balance(report.balance));
                    status.text(report.rows.length ? '' : 'No transactions in the selected period.');
                })
                .fail(function (response, reason) {
                    if (reason !== 'abort') {
                        status.text(response.status === 422
                            ? response.responseJSON?.message || 'Check the selected filters.'
                            : 'Unable to load the ledger. Please try again.');
                    }
                });
        }

        party.add(dates).on('change changeDate', function () {
            clearTimeout(reloadTimer);
            reloadTimer = setTimeout(loadLedger, 0);
        });
        loadLedger();
    });
</script>
@endsection
