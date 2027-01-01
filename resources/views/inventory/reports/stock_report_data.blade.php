<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stock Report</title>
    @include('layouts.partial.__styles')
    <style>
        .table-bordered thead td, .table-bordered thead th {
            vertical-align: middle;
            border: 1px solid #000!important;
            padding: 4px;
        }
        .table-bordered td, .table-bordered th {
            border: 1px solid #000000!important;
            vertical-align: middle;
            padding: 4px;
        }
        @page {
            margin: .3in .5in .5in .5in;
        }
        body {
            background-color: #f4f6f9;
        }
        .report-container {
            background: #fff;
            padding: 1.5rem;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            min-height: 100vh;
        }
        .category-heading th {
            background-color: #e9ecef !important;
            text-align: center;
            print-color-adjust: exact;
        }
        .category-heading {
            break-after: avoid;
        }
        
        @media print {
            .report-container {
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            .extra-remove {
                display: none !important;
            }
            body {
                background-color: #fff;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="report-container">
                    @include('layouts.partial.__export_buttons', ['printAreaId' => 'printArea', 'fileName' => 'Stock_Report_' . date('d_m_Y')])
                    <div class="table-responsive-md" id="printArea">
                        @include('layouts.partial.__report_header', ['report_title' => 'Stock Report'])
                        
                        <div class="row header-common-info">
                            <div class="col-12 text-center">
                                @if(isset($selectedWh))
                                    <h5 class="m-0">Warehouse: <b>{{ $selectedWh->name ?? '' }}</b></h5>
                                @endif
                                @if($asOf)
                                    <h5 class="m-0">Stock as of: <b>{{ \Carbon\Carbon::parse($asOf)->format('d-m-Y') }}</b></h5>
                                    <small class="text-muted">Stock quantities are historical; DP and MRP use current product prices.</small>
                                @endif
                            </div>
                        </div>

                        <table class="table table-bordered mt-3">
                            <thead>
                            <tr>
                                <th class="text-center">S/L</th>
                                <th class="text-center">Product</th>
                                <th class="text-center">Code</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">{{ $asOf ? 'Closing Stock' : 'Current Stock' }}</th>
                                <th class="text-center">DP Price</th>
                                <th class="text-center">MRP Price</th>
                                <th class="text-center">Total DP Value</th>
                                <th class="text-center">Total MRP Value</th>
                            </tr>
                            </thead>
                            <tbody>
                                @php
                                    $totalQty = 0;
                                    $totalDpVal = 0;
                                    $totalMrpVal = 0;
                                    $serial = 0;
                                    $formatQuantity = fn ($quantity) => rtrim(rtrim(number_format($quantity, 4), '0'), '.');
                                    $categoryGroups = $inventories->filter(fn ($inv) => $inv->product !== null)
                                        ->sortBy(fn ($inv) => mb_strtolower($inv->product->name))
                                        ->groupBy(fn ($inv) => $inv->product->category_id ?? 'uncategorized')
                                        ->sortBy(fn ($group) => mb_strtolower($group->first()->product->category->name ?? 'Uncategorized'));
                                @endphp
                                @forelse($categoryGroups as $categoryInventories)
                                    @php
                                        $categoryQty = 0;
                                        $categoryDpVal = 0;
                                        $categoryMrpVal = 0;
                                    @endphp
                                    <tr class="category-heading">
                                        <th colspan="9">{{ $categoryInventories->first()->product->category->name ?? 'Uncategorized' }}</th>
                                    </tr>
                                    @foreach($categoryInventories as $inv)
                                        @php
                                            $dpVal = $inv->total_quantity * ($inv->product->wholesale_price ?? 0);
                                            $mrpVal = $inv->total_quantity * ($inv->product->selling_price ?? 0);
                                            
                                            $totalQty += $inv->total_quantity;
                                            $totalDpVal += $dpVal;
                                            $totalMrpVal += $mrpVal;
                                            $categoryQty += $inv->total_quantity;
                                            $categoryDpVal += $dpVal;
                                            $categoryMrpVal += $mrpVal;
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ ++$serial }}</td>
                                            <td>{{ $inv->product->name ?? '' }}</td>
                                            <td class="text-center">{{ $inv->product->code ?? '' }}</td>
                                            <td class="text-center">{{ $inv->product->unit->name ?? '' }}</td>
                                            <td class="text-center"><strong>{{ $formatQuantity($inv->total_quantity) }}</strong></td>
                                            <td class="text-right">{{ number_format($inv->product->wholesale_price ?? 0, 2) }}</td>
                                            <td class="text-right">{{ number_format($inv->product->selling_price ?? 0, 2) }}</td>
                                            <td class="text-right">{{ number_format($dpVal, 2) }}</td>
                                            <td class="text-right">{{ number_format($mrpVal, 2) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <th colspan="4" class="text-right">Category Subtotal</th>
                                        <th class="text-center">{{ $formatQuantity($categoryQty) }}</th>
                                        <th colspan="2"></th>
                                        <th class="text-right">{{ number_format($categoryDpVal, 2) }}</th>
                                        <th class="text-right">{{ number_format($categoryMrpVal, 2) }}</th>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center">No Stock Found</td>
                                    </tr>
                                @endforelse
                                <tr>
                                    <th colspan="4" class="text-right">Grand Total</th>
                                    <th class="text-center">{{ $formatQuantity($totalQty) }}</th>
                                    <th colspan="2" class="text-right"></th>
                                    <th class="text-right">{{ number_format($totalDpVal, 2) }}</th>
                                    <th class="text-right">{{ number_format($totalMrpVal, 2) }}</th>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.__scripts')
    @include('layouts.partial.__export_scripts')
</body>
</html>
