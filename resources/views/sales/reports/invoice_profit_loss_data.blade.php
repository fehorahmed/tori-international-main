<div class="card card-default">
    <div class="card-header border-bottom-0 d-flex justify-content-between">
        <h3 class="card-title">Invoice Wise Profit / Loss Report</h3>
        @include('layouts.partial.__export_buttons', ['printAreaId' => 'printArea', 'fileName' => 'Invoice_Profit_Loss_' . date('d_m_Y')])
    </div>
    <div class="card-body">
        <div class="table-responsive" id="printArea">
            @include('layouts.partial.__report_header')
            <h4 class="text-center mb-3">Invoice Wise Profit / Loss ({{ request('start_date') }} to {{ request('end_date') }})</h4>
            <p class="small text-muted">Posted product and service revenue less discounts, returns and posted cost. Excludes VAT, collections and operating expenses.</p>
            @if($report['partial'])
                <p class="small text-warning">* Incomplete posting. The total includes known posted amounts only.</p>
            @endif
            @php($money = fn ($minor) => number_format($minor / 100, 2))
            <table class="table table-bordered table-striped" id="reportDT">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Posting Date</th>
                        <th>Invoice / Reference</th>
                        <th>Customer</th>
                        <th class="text-right">Product Revenue</th>
                        <th class="text-right">Service Revenue</th>
                        <th class="text-right">Discount / Return</th>
                        <th class="text-right">Net Revenue</th>
                        <th class="text-right">Posted Cost</th>
                        <th class="text-right">Gross Profit / Loss</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['entries'] as $entry)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ \Carbon\Carbon::parse($entry['date'])->format('d-m-Y') }}</td>
                            <td>
                                @if($entry['order'] && !$entry['order']->trashed() && auth()->user()->can('sales'))
                                    <a href="{{ route('sales.details', $entry['order']) }}" target="_blank" rel="noopener">{{ $entry['reference'] }}</a>
                                @else
                                    {{ $entry['reference'] }}
                                @endif
                            </td>
                            <td>{{ $entry['customer'] ?? '—' }}</td>
                            @foreach(['product_revenue', 'service_revenue', 'adjustment', 'net', 'cost'] as $field)
                                <td class="text-right">{{ $entry['profit'] === null ? '—' : $money($entry[$field]) }}</td>
                            @endforeach
                            <td class="text-right font-weight-bold {{ $entry['profit'] < 0 ? 'text-danger' : '' }}">
                                {{ $entry['profit'] === null ? 'Not posted' : $money($entry['profit']) }}{{ $entry['partial'] ? ' *' : '' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-weight-bold bg-light">
                        <td colspan="4" class="text-right">Total:</td>
                        @foreach(['product_revenue', 'service_revenue', 'adjustment', 'net', 'cost'] as $field)
                            <td class="text-right">{{ $money($report['entries']->sum($field)) }}</td>
                        @endforeach
                        <td class="text-right">{{ $money($report['profit']) }}{{ $report['partial'] ? ' *' : '' }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

@include('layouts.partial.__export_scripts')
<script>
    if (!$.fn.DataTable.isDataTable('#reportDT')) {
        $('#reportDT').DataTable({
            "paging": false,
            "lengthChange": false,
            "searching": true,
            "ordering": true,
            "info": false,
            "autoWidth": false,
            "responsive": true,
        });
    }
</script>
