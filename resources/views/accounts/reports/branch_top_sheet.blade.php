@extends('layouts.app')
@section('title', 'Branch Top Sheet')

@section('style')
    @include('layouts.partial.__tabular_report_styles')
@endsection

@section('content')
    <div class="card">
        <div class="card-header"><h1 class="card-title">Branch Top Sheet</h1></div>
        <div class="card-body">
            <form method="GET" action="{{ route('report.branch_top_sheet') }}" class="form-row align-items-end">
                @include('layouts.partial.__report_branch_filter', ['inline' => true, 'columnClass' => 'col-md-4'])
                <div class="form-group col-md-3">
                    <label for="start_date">From</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="{{ old('start_date', $from) }}" required>
                    @error('start_date')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group col-md-3">
                    <label for="end_date">To</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="{{ old('end_date', $to) }}" required>
                    @error('end_date')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group col-md-2">
                    <button type="submit" class="btn btn-primary btn-block">View Report</button>
                </div>
            </form>
            @include('layouts.partial.__tabular_report_pdf_button', ['reportId' => 'branch-top-sheet', 'fileName' => 'Branch_Top_Sheet_'.$from.'_'.$to])

            <div id="branch-top-sheet" class="tabular-report bg-white">
                @include('layouts.partial.__tabular_report_heading', ['title' => 'Branch Top Sheet'])
                <p class="small text-muted mb-2">
                    Principal uses recorded batch cost. MRP uses one rate per product as of the end date so the balances reconcile.
                    Gross Profit / Loss uses posted product revenue, sales discounts, returns and cost of goods sold; it excludes operating expenses.
                </p>
                @if($sheet['missingMrp'] || $sheet['fallbackMrp'] || $sheet['total']['profit_partial']
                    || $sheet['total']['cost']['in_partial'] || $sheet['total']['cost']['out_partial']
                    || $sheet['opening']['cost']['balance_partial'] || $sheet['total']['cost']['balance_partial'])
                    <div class="alert alert-warning py-2 small">
                        <strong>* Partial:</strong> where values are missing, only the known amount is shown. A dash in Profit / Loss means no amount is available or applicable.
                        @if($sheet['missingMrp']) {{ $sheet['missingMrp'] }} product(s) have no usable MRP for this valuation. @endif
                        @if($sheet['fallbackMrp']) {{ $sheet['fallbackMrp'] }} product(s) use current catalog MRP because price history is unavailable. @endif
                    </div>
                @endif
                @php
                    $dateColumns = $branchId === null ? 3 : 2;
                    $money = fn ($amount) => number_format($amount, 2);
                @endphp
                <div class="table-responsive">
                    <table class="table table-sm table-bordered text-nowrap">
                        <thead class="bg-light text-center">
                            <tr>
                                <th rowspan="2" scope="col">Date</th>
                                @if($branchId === null)<th rowspan="2" scope="col">Branch</th>@endif
                                <th rowspan="2" scope="col">Invoice / Reference</th>
                                <th colspan="3" scope="colgroup">Principal (Batch Cost)</th>
                                <th colspan="3" scope="colgroup">MRP</th>
                                <th rowspan="2" scope="col">Gross Profit / Loss</th>
                            </tr>
                            <tr>
                                @foreach(['cost', 'mrp'] as $basis)
                                    <th scope="col">Stock In</th><th scope="col">Stock Out</th><th scope="col">Balance</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="bg-light font-weight-bold">
                                <td colspan="{{ $dateColumns }}">Opening Balance</td>
                                @foreach($sheet['opening'] as $opening)
                                    <td colspan="2"></td>
                                    <td class="text-right">{{ $money($opening['balance']) }}{{ $opening['balance_partial'] ? ' *' : '' }}</td>
                                @endforeach
                                <td></td>
                            </tr>
                            @forelse($sheet['rows'] as $row)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($row['date'])->format('d-m-Y') }}</td>
                                    @if($branchId === null)<td>{{ $branches[$row['branch']]->code ?? $row['branch'] }}</td>@endif
                                    <td><strong>{{ $row['reference'] }}</strong><br><small class="text-muted">{{ $row['movement'] }}</small></td>
                                    @foreach(['cost', 'mrp'] as $basis)
                                        @foreach(['in', 'out', 'balance'] as $field)
                                            <td class="text-right">{{ $money($row[$basis][$field]) }}{{ $row[$basis][$field.'_partial'] ? ' *' : '' }}</td>
                                        @endforeach
                                    @endforeach
                                    <td class="text-right {{ $row['profit'] < 0 ? 'text-danger' : '' }}">{{ $row['profit'] === null ? '—' : $money($row['profit']) }}{{ $row['profit_partial'] ? ' *' : '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $dateColumns + 7 }}" class="text-center text-muted">No stock movements in this period.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <th colspan="{{ $dateColumns }}" scope="row">Period Totals / Closing Balance</th>
                                @foreach(['cost', 'mrp'] as $basis)
                                    @foreach(['in', 'out', 'balance'] as $field)
                                        <td class="text-right">{{ $money($sheet['total'][$basis][$field]) }}{{ $sheet['total'][$basis][$field.'_partial'] ? ' *' : '' }}</td>
                                    @endforeach
                                @endforeach
                                <td class="text-right">{{ $money($sheet['total']['profit']) }}{{ $sheet['total']['profit_partial'] ? ' *' : '' }}</td>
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
