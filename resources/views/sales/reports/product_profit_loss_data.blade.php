<div class="card card-default">
    <div class="card-header border-bottom-0 d-flex justify-content-between">
        <h3 class="card-title">Product Wise Profit / Loss Report</h3>
        @include('layouts.partial.__export_buttons', ['printAreaId' => 'printArea', 'fileName' => 'Product_Profit_Loss_' . date('d_m_Y')])
    </div>
    <div class="card-body">
        <div class="table-responsive" id="printArea">
            @include('layouts.partial.__report_header')
            <h4 class="text-center mb-3">Product / Service Profit &amp; Loss ({{ request('start_date') }} to {{ request('end_date') }})</h4>
            <p class="small text-muted">Posted revenue, discounts and costs are allocated using the recorded invoice lines. Returns, replacements and amounts without item allocation are shown separately.</p>
            @if($report['partial'])
                <p class="small text-warning">* Some invoices have incomplete or missing postings. Only known posted amounts are included.</p>
            @endif
            @php($money = fn ($minor) => number_format($minor / 100, 2))
            <table class="table table-bordered table-striped" id="reportDT">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product / Service</th>
                        <th class="text-center">Sold Qty</th>
                        <th class="text-right">Net Revenue</th>
                        <th class="text-right">Posted Cost</th>
                        <th class="text-right">Gross Profit / Loss</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item['name'] }}</td>
                            <td class="text-center">{{ $item['quantity'] ?? '—' }}</td>
                            <td class="text-right">{{ $money($item['net']) }}</td>
                            <td class="text-right">{{ $money($item['cost']) }}</td>
                            <td class="text-right font-weight-bold {{ $item['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $money($item['profit']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-weight-bold bg-light">
                        <td colspan="2" class="text-right">Total:</td>
                        <td></td>
                        <td class="text-right">{{ $money($items->sum('net')) }}</td>
                        <td class="text-right">{{ $money($items->sum('cost')) }}</td>
                        <td class="text-right">{{ $money($items->sum('profit')) }}{{ $report['partial'] ? ' *' : '' }}</td>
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
