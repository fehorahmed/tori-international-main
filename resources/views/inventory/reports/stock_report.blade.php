@extends('layouts.app')
@section('title','Stock Report')
@section('style')
    <style>
        .table-bordered thead td, .table-bordered thead th {
            vertical-align: middle;
            border: 1px solid #000!important;
            padding: 2px;
        }
        .table-bordered td, .table-bordered th {
            border: 1px solid #000000!important;
            vertical-align: middle;
        }
        @page{
            margin: .3in .5in .5in .5in;
        }
    </style>
@endsection
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card card-default">
                <div class="card-header">
                    <div class="card-title">Filter</div>
                </div>
                <div class="card-body">
                    <form action="{{ route('report.stock') }}" target="_blank">

                        <div class="row align-items-end">
                            @include('layouts.partial.__report_branch_filter', ['inline' => true, 'columnClass' => 'col-12 col-md-6 col-xl-3'])
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="warehouse">Warehouse</label>
                                    <select name="warehouse" id="warehouse" class="form-control select2">
                                        @foreach($warehouses as $warehouse)
                                            <option {{ request('warehouse', $warehouses->first()->id ?? '') == $warehouse->id ? 'selected' : '' }} value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="category">Category</label>
                                    <select name="category" id="category" class="form-control select2">
                                        <option value="">All Category</option>
                                        @foreach($categories as $category)
                                            <option {{ request('category') == $category->id ? 'selected' : '' }} value="{{ $category->id }}">{{ $category->name }} - {{ $category->code }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="product">Product / Item</label>
                                    <select name="product" id="product" class="form-control select2" data-placeholder="All Products">
                                        <option value="">All Products</option>
                                        @foreach($products as $product)
                                            <option {{ request('product') == $product->id ? 'selected' : '' }} value="{{ $product->id }}">{{ $product->name }}{{ $product->code ? ' — '.$product->code : '' }}</option>
                                        @endforeach
                                    </select>
                                    <div id="product-options-message" class="small text-muted" role="status" hidden></div>
                                    @error('product')<div class="text-danger">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="date">Stock as of</label>
                                    <input type="date" id="date" name="date" class="form-control"
                                           value="{{ old('date', request('date')) }}" max="{{ \App\Support\ApplicationDate::today() }}"
                                           aria-describedby="stock-date-hint">
                                    <small id="stock-date-hint" class="text-muted">Leave blank for current stock.</small>
                                    @error('date')<div class="text-danger">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <input style="margin-top: -1px;" type="submit" name="search"
                                           class="btn btn-info bg-gradient-info form-control" value="Search">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>


    </div>
@endsection

@section('script')
    @include('inventory.reports.partials.product_options')
@endsection
