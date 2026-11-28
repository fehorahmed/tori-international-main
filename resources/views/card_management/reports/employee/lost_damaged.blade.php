@extends('layouts.app')
@section('title', $pageTitle ?? 'Lost/Damaged Employee Cards')

@section('style')
    <style>
        .table-bordered td, .table-bordered th {
            border: 1px solid #000 !important;
            vertical-align: middle;
            text-align: center;
            padding: 0.4rem !important;
        }
        .table-bordered td, .table-bordered th {
            font-size: 16px !important;
        }
        @media print{
            .table-bordered td, .table-bordered th {
                font-size: 18px !important;
            }
        }
    </style>
@endsection

@section('content')
    <div class="row">
        <!-- left column -->
        <div class="col-md-12">
            <!-- Data Filter -->
            <div class="card card-outline card-default">
                <div class="card-header">
                    <h3 class="card-title">Data Filter</h3>
                </div>
                <form action="{{ route('card-management.reports.employee.lost_damaged') }}">

                    <div class="card-body">
                        <div class="row align-items-end">
                            @include('layouts.partial.__report_branch_filter', ['inline' => true, 'columnClass' => 'col-12 col-md-6 col-xl-3'])
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="start_date">Start Date <small class="text-muted font-weight-normal">(Default Today)</small></label>
                                    <input required type="text" id="start_date" autocomplete="off"
                                           name="start_date" class="form-control date-picker"
                                           placeholder="Enter Start Date" value="{{ old('start_date', request('start_date', now()->format('d-m-Y'))) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="end_date">End Date <small class="text-muted font-weight-normal">(Default Today)</small></label>
                                    <input required type="text" id="end_date" autocomplete="off"
                                           name="end_date" class="form-control date-picker"
                                           placeholder="Enter End Date" value="{{ old('end_date', request('end_date', now()->format('d-m-Y'))) }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <input type="submit" name="search" class="btn btn-info bg-gradient-info form-control" value="Search">
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <!-- /.card -->
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card card-default">
                <div class="card-header">
                    <a href="#" onclick="getprint('printArea')" class="btn btn-info bg-gradient-info btn-sm "><i class="fa fa-print"></i> Print</a>
                </div>
                <!-- /.card-header -->
                <div class="card-body">
                    <div class="table-responsive" id="printArea">
                        @include('layouts.partial.__report_header')

                        <div class="row mb-3">
                            <div class="col-12">
                                <h3 class="text-center m-0 mb-2 mt-2 header-common-info" style="font-size: 19px !important;">
                                    <b>{{ $pageTitle }}</b>
                                    @if(request('start_date') && request('end_date'))
                                    <br>
                                    <span style="font-size: 14px;">Date: {{ request('start_date') }} to {{ request('end_date') }}</span>
                                    @endif
                                </h3>
                            </div>
                        </div>

                        <table class="table table-bordered table-striped" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Card No</th>
                                    <th>Holder Name</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Last Updated</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cards as $index => $card)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $card->card_number }}</td>
                                    <td>{{ $card->cardable ? $card->cardable->name : 'Deleted Record' }}</td>
                                    <td>{{ ($card->cardable && $card->cardable->department) ? $card->cardable->department->name : '-' }}</td>
                                    <td class="{{ $card->status === 'Lost' ? 'text-danger font-weight-bold' : 'text-warning font-weight-bold' }}">{{ $card->status }}</td>
                                    <td>{{ $card->updated_at ? $card->updated_at->format('d-m-Y h:i A') : '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">No Records Found</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        var APP_URL = '{!! url()->full()  !!}';
        function getprint(print) {
            $('.print-heading').css('display', 'block');
            $('.extra_column').remove();
            $('body').html($('#' + print).html());
            window.print();
            window.location.replace(APP_URL)
        }
    </script>
@endsection
