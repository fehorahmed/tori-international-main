@extends('layouts.app')
@section('title', $pageTitle)
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-default">
                <div class="card-header">
                    <h3 class="card-title">Data Filter</h3>
                </div>
                <!-- form start -->
                <form target="_blank" action="{{ route('microfinance.report.due-overdue') }}" method="GET">

                    <div class="card-body">
                        <div class="row align-items-end">
                            @include('layouts.partial.__report_branch_filter', ['inline' => true, 'columnClass' => 'col-12 col-md-6 col-xl-3'])
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="date">Date As Of <span class="text-danger">*</span></label>
                                    <input required type="text" id="date" autocomplete="off"
                                           name="date" class="form-control business-date-picker"
                                           placeholder="Enter Date" value="{{ request()->get('date') }}">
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
        </div>
    </div>
@endsection

