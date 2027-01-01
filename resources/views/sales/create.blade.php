@extends('layouts.app')
@section('title','Sales Create')
@section('style')
    <style>
        .table td, .table th {
            padding: 6px;
            vertical-align: middle;
        }

    </style>
@endsection
@section('content')

    <!-- form start -->
    <form enctype="multipart/form-data"
          action="{{ route('sales.store') }}"
          class="form-horizontal" method="post" id="sales-form">
        @csrf
        <input type="hidden" name="is_pos" value="0">
        <div class="row">
            <!-- left column -->
            <div class="col-md-12">
                <!-- jquery validation -->
                <div class="card card-default">
                    <div class="card-header">
                        <h3 class="card-title">Other Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('warehouse') ? 'has-error' :'' }}">
                                    <label for="warehouse">Warehouse <small>(products only)</small></label>
                                    <select class="form-control select2" id="warehouse" name="warehouse">
                                        @foreach($warehouses as $warehouse)
                                            <option
                                                {{ old('warehouse',request('warehouse')) == $warehouse->id ? 'selected' : ''  }} value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('warehouse')
                                    <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('date') ? 'has-error' :'' }}">
                                    <label for="date">Date <span
                                            class="text-danger">*</span></label>
                                    <input type="text" autocomplete="off"
                                           name="date" id="date" class="form-control date-picker" value="{{ old('date', date('d-m-Y')) }}"
                                           placeholder="Enter date" readonly>
                                    @error('date')
                                    <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                @php
                                    $isSr = auth()->user()->employee && auth()->user()->employee->isSR();
                                    $loggedSrId = $isSr ? auth()->user()->employee_id : null;
                                @endphp
                                <div class="form-group {{ $errors->has('sr') ? 'has-error' :'' }}">
                                    <label for="sr">SR</label>
                                    <select class="form-control select2" id="sr" name="sr" {{ $loggedSrId ? 'disabled' : '' }}>
                                        <option value="">Select SR</option>
                                        @foreach($srs as $sr)
                                            <option {{ old('sr', $loggedSrId) == $sr->id ? 'selected' : '' }} value="{{ $sr->id }}">{{ $sr->name }}</option>
                                        @endforeach
                                    </select>
                                    @if($loggedSrId)
                                        <input type="hidden" name="sr" value="{{ $loggedSrId }}">
                                    @endif
                                    @error('sr')
                                    <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('memo_no') ? 'has-error' :'' }}">
                                    <label for="memo_no">Memo No. <span class="text-danger">*</span></label>
                                    <input type="text" value="{{ old('memo_no') }}" name="memo_no" id="memo_no" class="form-control" placeholder="Enter Memo No." required>
                                    @error('memo_no')
                                    <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('customer') ? 'has-error' :'' }}">
                                    <label for="customer">Customer <span class="text-danger">*</span>
                                        <!-- <button type="button" id="add-new-customer" class="btn btn-info bg-gradient-info btn-sm"><i class="fa fa-plus"></i></button> -->
                                    </label>
                                    <select class="form-control select2" id="customer" name="customer">
                                        <option value="">Search Name of Customer</option>
                                        @if($selectedCustomer)
                                            <option value="{{ $selectedCustomer->id }}" selected>{{ $selectedCustomer->member_no ? $selectedCustomer->member_no . ' - ' : '' }}{{ $selectedCustomer->name }}</option>
                                        @endif
                                    </select>
                                    <small id="customer-previous-due" class="form-text text-warning font-weight-bold" role="status"></small>
                                    @error('customer')
                                    <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group @error('payment_method') has-error @enderror">
                                    <label for="payment_method">Payment Method <span id="payment-method-required" class="text-danger d-none">*</span></label>
                                    <select class="form-control select2" name="payment_method" id="payment_method">
                                        <option value="">Select Payment Method</option>
                                        @foreach($paymentModes as $paymentMode)
                                            <option value="{{ $paymentMode->id }}" @selected(old('payment_method') == $paymentMode->id)>{{ $paymentMode->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('payment_method')
                                    <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-9">
                                <div class="form-group {{ $errors->has('notes') ? 'has-error' :'' }}">
                                    <label for="notes">Notes</label>
                                    <input type="text" value="{{ old('notes') }}" name="notes" id="notes"
                                           class="form-control" placeholder="Enter Notes">
                                    @error('notes')
                                    <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-header">
                        <h3 class="card-title">Product Information </h3>
                    </div>
                    <div class="card-header">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="select_product">Product <span class="text-danger">*</span></label>
                                    <select class="form-control select2" id="select_product" name="select_product">
                                        <option value="">Search Name of Product</option>
                                        @foreach($products as $product)
                                            <option
                                                {{ old('product') == $product->id ? 'selected' : ''  }} value="{{ $product->id }}" data-product_code="{{ $product->code }}">
                                                {{ $product->name }} -
                                                @if($product->brand)
                                                    Brand: {{ $product->brand->name ?? '' }} -
                                                @endif
                                                @if($product->productCategory)
                                                    Category: {{ $product->productCategory->name ?? '' }} -
                                                @endif
                                                {{ $product->unit->name ?? '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="select_batch">Batch <span class="text-danger">*</span></label>
                                    <select class="form-control select2" id="select_batch" name="select_batch">
                                        <option value="">Select Batch</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="add_stoct">Stk <span class="text-danger">*</span></label>
                                    <input type="number" step="any" class="form-control" id="add_stock"
                                           placeholder="Stock" readonly>
                                    <input type="hidden" name="add_inventory_id" id="add_inventory_id">       
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="add_quantity">Qty <span class="text-danger">*</span></label>
                                    <input type="number" step="any" class="form-control" id="add_quantity"
                                           placeholder="Qty">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="add_unit_price">Unit Price <span
                                            class="text-danger">*</span></label>
                                    <input type="number" step="any" class="form-control" id="add_unit_price"
                                           placeholder="Unit Price">
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <button type="button" style="margin-top: 31px;" id="add_new_btn"
                                            class="btn btn-info bg-gradient-info btn-sm btn-block"><i
                                            class="fa fa-plus"></i> Add Item</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- /.card-header -->
                    <div class="card-body">
                        @include('sales.service_catalog._sale_lines')
                        <div class="row">
                            <div class="col-sm-12">
                                <table class="table table-bordered">
                                    <thead>
                                    <tr>
                                        <th class="text-center" width="5%">S/L</th>
                                        <th class="text-center">Item Details</th>
                                        <th class="text-center" width="10%">Batch</th>
                                        <th class="text-center text-warning" width="10%">Stock</th>
                                        <th class="text-center" width="15%">Qty</th>
                                        <th class="text-center" width="15%">Unit Price</th>
                                        <th class="text-center" width="15%">Total Price</th>
                                        <th class="text-center" width="5%"></th>
                                    </tr> 
                                    </thead>
                                    <tbody id="product-container">
                                    @if (old('product_id') != null && sizeof(old('product_id')) > 0)
                                        @foreach(old('product_id') as $key => $item)
                                            <tr class="product-item">
                                                <td class="text-center">
                                                    <span class="product_sl">{{ ++$key }}</span>
                                                </td>
                                                <td class="text-left {{ $errors->has('product_id.'.$loop->index) ? 'bg-gradient-danger' :'' }}">
                                                    <span
                                                        class="product_name">{{ old('product_name_val.'.$loop->index) }}</span>
                                                    <input type="hidden" name="product_name_val[]"
                                                           value="{{ old('product_name_val.'.$loop->index) }}"
                                                           class="product_name_val">
                                                    <input type="hidden" name="product_id[]"
                                                           value="{{ old('product_id.'.$loop->index) }}"
                                                           class="product_id">
                                                    <input type="hidden" name="product_code[]"
                                                           value="{{ old('product_code.'.$loop->index) }}"
                                                           class="product_code">
                                                    <input type="hidden" name="inventory_id[]"
                                                           value="{{ old('inventory_id.'.$loop->index) }}"
                                                           class="inventory_id">

                                                </td>
                                                <td class="text-left">
                                                    <span class="product_batch_name">{{ old('product_batch_name_val.'.$loop->index) }}</span>
                                                    <input type="hidden" name="product_batch_name_val[]"
                                                           value="{{ old('product_batch_name_val.'.$loop->index) }}"
                                                           class="product_batch_name_val">
                                                </td>
                                                <td class="text-right">
                                                    <div
                                                        class="form-group mb-0  {{ $errors->has('product_stock.'.$loop->index) ? 'has-error' :'' }}">
                                                        <input type="number" step="any"
                                                               value="{{ old('product_stock.'.$loop->index) }}"
                                                               class="form-control text-right product_stock"
                                                               name="product_stock[]">
                                                    </div>
                                                </td>
                                                <td class="text-right">
                                                    <div
                                                        class="form-group mb-0  {{ $errors->has('product_quantity.'.$loop->index) ? 'has-error' :'' }}">
                                                        <input type="number" step="any"
                                                               value="{{ old('product_quantity.'.$loop->index) }}"
                                                               class="form-control text-right product_quantity"
                                                               name="product_quantity[]">
                                                    </div>
                                                </td>
                                                <td class="text-right">
                                                    <div
                                                        class="form-group mb-0  {{ $errors->has('product_unit_price.'.$loop->index) ? 'has-error' :'' }}">
                                                        <input type="number" step="any"
                                                               value="{{ old('product_unit_price.'.$loop->index) }}"
                                                               class="form-control text-right product_unit_price"
                                                               name="product_unit_price[]">
                                                    </div>
                                                </td>
                                                <td class="text-right total-sale-cost"></td>
                                                <td class="text-center">
                                                    <button type="button"
                                                            class="btn btn-danger bg-gradient-danger btn-sm btn-remove">
                                                        <i class="fa fa-trash-alt"></i></button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                    </tbody>
                                    <tfoot>
                                    <tr class="footer_area">
                                        <th colspan="3"></th>
                                        <th class="text-right"></th>
                                        <th class="text-right" id="total_quantity"></th>
                                        <th class="text-right">Sub Total</th>
                                        <th class="text-right">
                                            <div class="form-group">
                                                <div
                                                    class="form-group mb-0  {{ $errors->has('sub_total') ? 'has-error' :'' }}">
                                                    <input type="number" step="any" readonly name="sub_total" id="sub_total"
                                                           class="form-control text-right">
                                                </div>
                                            </div>
                                        </th>
                                        <th></th>
                                    </tr>
                                    <tr class="footer_area">
                                        <th colspan="6" class="text-right">
                                            <div class="d-flex justify-content-end align-items-center">
                                                <span class="mr-2 font-weight-bold">Discount</span>
                                                <select name="discount_type" id="discount_type" class="form-control form-control-sm" style="width: 150px; display: inline-block;">
                                                    <option value="1" {{ old('discount_type', '1') == '1' ? 'selected' : '' }}>Flat (৳)</option>
                                                    <option value="2" {{ old('discount_type') == '2' ? 'selected' : '' }}>Percentage (%)</option>
                                                </select>
                                            </div>
                                        </th>
                                        <th class="text-right">
                                            <div
                                                class="form-group mb-0  {{ $errors->has('discount_percent') ? 'has-error' :'' }}">
                                                <input type="number" value="{{ old('discount_percent', 0) }}" step="any"
                                                       name="discount_percent"
                                                       id="discount_percent" class="form-control text-right">
                                                <input type="hidden" name="discount_amount" id="discount_amount" value="{{ old('discount_amount', 0) }}">
                                                <span id="total_discount" class="text-muted small"></span>
                                            </div>
                                        </th>
                                        <th></th>
                                    </tr>
                                    <input type="hidden" id="vat_amount" name="vat_amount">
                                    {{-- <tr class="footer_area">
                                        <th colspan="5" class="text-right">VAT(%)</th>
                                        <th class="text-right">
                                            <div
                                                class="form-group mb-0  {{ $errors->has('vat_percent') ? 'has-error' :'' }}">
                                                <input type="number" value="{{ old('vat_percent') }}" step="any"
                                                       id="vat_percent" name="vat_percent"
                                                       class="form-control text-right">
                                                <input type="hidden" id="vat_amount" name="vat_amount">
                                                <span id="total_vat"></span>
                                            </div>
                                        </th>
                                        <th></th>
                                    </tr> --}}

                                    <tr class="footer_area">
                                        <th colspan="6" class="text-right">Total Receivable</th>
                                        <th class="text-right">
                                            <div
                                                class="form-group mb-0 {{ $errors->has('total_amount') ? 'has-error' : '' }}">
                                                <input type="number" readonly step="any" id="total_receivable"
                                                       name="total_receivable" class="form-control text-right">
                                                <input type="hidden" name="total_amount" id="total_amount">
                                                @error('total_amount')
                                                <small class="text-danger">{{ $message }}</small>
                                                @enderror
                                            </div>
                                        </th>
                                        <th></th>
                                    </tr>

                                    <tr class="footer_area" id="advance_row" style="display: none;">
                                        <th colspan="6" class="text-right text-success">
                                            <label for="advance_amount" class="mb-0">Advance Used (Available: ৳<span id="advance_amount_text">0.00</span>)</label>
                                        </th>
                                        <th class="text-right">
                                            <input type="number" id="advance_amount" class="form-control text-right" readonly>
                                        </th>
                                        <th></th>
                                    </tr>

                                    <tr class="footer_area">
                                        <th colspan="6" class="text-right"><label for="paid_amount" class="mb-0">New Payment</label></th>
                                        <th class="text-right">
                                            <div
                                                class="form-group mb-0  {{ $errors->has('paid_amount') ? 'has-error' :'' }}">
                                                <input type="number" min="0" step="0.01" id="paid_amount"
                                                       name="paid_amount" value="{{ old('paid_amount', 0) }}" class="form-control text-right">
                                                @error('paid_amount')
                                                <small class="text-danger">{{ $message }}</small>
                                                @enderror
                                            </div>
                                        </th>
                                        <th></th>
                                    </tr>
                                    <tr class="footer_area" id="excess_advance_row" style="display: none;">
                                        <th colspan="6" class="text-right text-success">
                                            <label for="excess_advance" class="mb-0">Excess to Customer Advance</label>
                                        </th>
                                        <th><input type="number" id="excess_advance" class="form-control text-right" readonly></th>
                                        <th></th>
                                    </tr>
                                    <tr class="footer_area">
                                        <th colspan="6" class="text-right">Due</th>
                                        <th class="text-right">
                                            <div
                                                class="form-group mb-0  {{ $errors->has('due_amount') ? 'has-error' :'' }}">
                                                <input type="number" readonly step="any" id="due_amount"
                                                       name="due_amount" class="form-control text-right">
                                            </div>
                                        </th>
                                        <th></th>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        
                        @include('sales.installment_fields')
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">
                        <button type="button" id="btn-save-sale" class="btn btn-info bg-gradient-info btn-sm">Save</button>
                        <a href="{{ route('sales.index') }}"
                           class="btn btn-danger bg-gradient-danger btn-sm float-right">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Sale Overview Modal -->
    <div class="modal fade" id="modal-sale-overview" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header bg-gradient-info text-white">
                    <h5 class="modal-title"><i class="fa fa-shopping-cart"></i> Sale Order Summary & Overview</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <!-- Customer, SR, Warehouse, Date, Payment Method & Note Meta Info -->
                    <div class="row mb-3 p-3 bg-light rounded border text-sm" style="font-size: 14px;">
                        <div class="col-md-4 border-right">
                            <div class="mb-2">
                                <strong class="text-secondary"><i class="fa fa-user text-info mr-1"></i> Customer Name:</strong>
                                <span id="ov-customer" class="text-dark font-weight-bold ml-1">-</span>
                            </div>
                            <div>
                                <strong class="text-secondary"><i class="fa fa-map-marker-alt text-info mr-1"></i> Warehouse:</strong>
                                <span id="ov-warehouse" class="text-dark ml-1">-</span>
                            </div>
                        </div>
                        <div class="col-md-4 border-right pl-md-3">
                            <div class="mb-2">
                                <strong class="text-secondary"><i class="fa fa-user-tie text-info mr-1"></i> SR Name:</strong>
                                <span id="ov-sr" class="text-dark font-weight-bold ml-1">-</span>
                            </div>
                            <div class="mb-2">
                                <strong class="text-secondary"><i class="fa fa-calendar-alt text-info mr-1"></i> Date:</strong>
                                <span id="ov-date" class="text-dark ml-1">-</span>
                            </div>
                            <div>
                                <strong class="text-secondary"><i class="fa fa-credit-card text-info mr-1"></i> Payment Method:</strong>
                                <span id="ov-payment-method" class="text-dark ml-1">-</span>
                            </div>
                        </div>
                        <div class="col-md-4 pl-md-3">
                            <strong><i class="fa fa-sticky-note text-info mr-1"></i> Notes:</strong>
                            <div id="ov-notes" class="text-dark mt-1 p-2 bg-white rounded border" style="min-height: 50px; font-style: italic; font-size: 13px;">
                                -
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered text-center">
                            <thead>
                                <tr class="bg-light">
                                    <th>#</th>
                                    <th>Product Name</th>
                                    <th>Batch</th>
                                    <th>Qty</th>
                                    <th>Unit Price</th>
                                    <th>Total Price</th>
                                </tr>
                            </thead>
                            <tbody id="overview-items-body">
                                <!-- Dynamic Rows Go Here -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Financial Summary -->
                    <div class="row mt-4">
                        <div class="col-md-6 offset-md-6">
                            <table class="table table-sm table-bordered">
                                <tr>
                                    <th class="bg-light text-right">Sub Total:</th>
                                    <td class="text-right font-weight-bold" id="ov-sub-total">0.00</td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-right">Discount:</th>
                                    <td class="text-right text-danger font-weight-bold" id="ov-discount">0.00</td>
                                </tr>
                                <tr class="table-success">
                                    <th class="text-right font-weight-bold">Total Receivable:</th>
                                    <td class="text-right font-weight-bold" id="ov-receivable">0.00</td>
                                </tr>
                                <tr id="ov-advance-row" style="display: none;">
                                    <th class="bg-light text-right">Advance Adjusted:</th>
                                    <td class="text-right text-success font-weight-bold" id="ov-advance">0.00</td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-right">New Payment Applied to Invoice:</th>
                                    <td class="text-right text-success font-weight-bold" id="ov-paid">0.00</td>
                                </tr>
                                <tr id="ov-excess-row" style="display: none;">
                                    <th class="bg-light text-right">Excess to Customer Advance:</th>
                                    <td class="text-right text-success font-weight-bold" id="ov-excess">0.00</td>
                                </tr>
                                <tr class="table-danger">
                                    <th class="text-right font-weight-bold">Due Amount:</th>
                                    <td class="text-right font-weight-bold" id="ov-due">0.00</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="mt-3" id="installment-preview" hidden>
                        <h6>Installment Schedule</h6>
                        <p class="mb-2" id="installment-preview-summary"></p>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead><tr><th>#</th><th>Due Date</th><th class="text-right">Amount</th></tr></thead>
                                <tbody id="installment-preview-rows"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal"><i class="fa fa-edit"></i> Edit Form / Go Back</button>
                    <button type="button" id="btn-confirm-submit" class="btn btn-success btn-sm"><i class="fa fa-check-circle"></i> Confirm & Save / Approve</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="modal-customer" data-backdrop="static">
        <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Add Customer</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="modal-customer-form" action="{{ route('customer.store-direct') }}" method="post">
                        @csrf
                        <div class="form-group">
                            <label for="customer_name">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" id="customer_name" placeholder="Enter Customer Name" class="form-control" name="customer_name">
                            <span class="text-danger error-message" id="customer_name-error"></span>
                        </div>
                        <div class="form-group">
                            <label for="mobile_no">Mobile No.</label>
                            <input type="text" id="mobile_no" placeholder="Enter Mobile No." class="form-control" name="mobile_no">
                            <span class="text-danger error-message" id="mobile_no-error"></span>
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <input type="text" id="address" placeholder="Enter Address" class="form-control" name="address">
                            <span class="text-danger error-message" id="address-error"></span>
                        </div>
                    </form>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-danger bg-gradient-danger" data-dismiss="modal">Close</button>
                    <button type="button" id="btn-save-customer" class="btn btn-info bg-gradient-info">Save</button>
                </div>
            </div>
        </div>
    </div>

    <template id="template-product">
        <tr class="product-item">
            <td class="text-center">
                <span class="product_sl"></span>
            </td>
            <td class="text-left">
                <span class="product_name"></span>
                <input type="hidden" name="product_name_val[]" class="product_name_val">
                <input type="hidden" name="product_id[]" class="product_id">
                <input type="hidden" name="product_code[]" class="product_code">
                <input type="hidden" name="inventory_id[]" class="inventory_id">
            </td>
            <td class="text-left">
                <span class="product_batch_name"></span>
                <input type="hidden" name="product_batch_name_val[]" class="product_batch_name_val">
            </td>
            <td class="text-right">
                <div class="form-group mb-0">
                    <input type="number" step="any" class="form-control text-right product_stock" name="product_stock[]" readonly>
                </div>
            </td>
            <td class="text-right">
                <div class="form-group mb-0">
                    <input type="number" step="any" class="form-control text-right product_quantity" name="product_quantity[]">
                </div>
            </td>
            <td class="text-right">
                <div class="form-group mb-0">
                    <input type="number" step="any" class="form-control text-right product_unit_price"
                           name="product_unit_price[]">
                </div>
            </td>
            <td class="text-right total-sale-cost"></td>
            <td class="text-center">
                <button type="button" class="btn btn-danger bg-gradient-danger btn-sm btn-remove"><i
                        class="fa fa-trash-alt"></i></button>
            </td>
        </tr>
    </template>

@endsection
@section('script')
    @include('sales.service_catalog._sale_script')
    <script>
        $(function () {
            calculate();

            let selectedWarehouse = $('#warehouse').val();
            $('#warehouse').on('change', function () {
                if ($('#product-container .product-item').length) {
                    $(this).val(selectedWarehouse).trigger('change.select2');
                    Swal.fire('Warehouse unchanged', 'Remove the product lines before changing warehouse.', 'warning');
                    return;
                }
                selectedWarehouse = $(this).val();
                $('#select_product').trigger('change');
            });
            $('#customer').select2({
                ajax: {
                    url: "{{ route('party_json') }}",
                    type: "get",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            type:['Customer'],
                            searchTerm: params.term // search term
                        };
                    },
                    processResults: function (response) {
                        return {
                            results: response
                        };
                    },
                    cache: true
                }
            });
            $("#add-new-customer").click(function (){
                preloaderToggle(true);
                $("#modal-customer").modal('show');
                preloaderToggle(false);
            })
            $("#btn-save-customer").click(function (){
                $('.error-message').text('');
                preloaderToggle(true);
                $.ajax({
                    type: 'POST',
                    url: $('#modal-customer-form').attr('action'),
                    data: $('#modal-customer-form').serialize(),
                    success: function (response) {
                        preloaderToggle(false);
                        if (response.status) {
                            $("#modal-customer").modal('hide');
                            $('#customer').append(new Option(response.customer.customer_info, response.customer.id, true, true)).trigger('change');

                            ajaxSuccessMessage(response.message)
                        } else {
                            ajaxErrorMessage(response.message);
                        }
                    },
                    error: function (xhr) {
                        preloaderToggle(false);
                        // If the form submission encounters an error
                        // Display validation errors
                        if (xhr.status === 422) {
                            ajaxWarningMessage('Please fill up validate required fields.');
                            let errors = xhr.responseJSON.errors;
                            // Clear previous error messages
                            $('.error-message').text('');

                            // Update error messages for each field
                            $.each(errors, function (field, errorMessage) {
                                $('#' + field + '-error').text(errorMessage[0]);
                            });
                        }
                    }
                })
            })
            
            let customerValidationRequest;
            let balanceCustomer = $('#customer').val();
            let balanceVerified = false;
            const previousDue = $('#customer-previous-due');
            $('#customer').on('change', function () {
                const customerId = $(this).val();
                customerValidationRequest?.abort();

                balanceCustomer = customerId;
                balanceVerified = false;
                previousDue.text('');
                $('#advance_amount_text').text('0.00');
                window.availableAdvance = 0;
                calculate();
                
                if (customerId) {
                    preloaderToggle(true);
                    customerValidationRequest = $.ajax({
                        url: '{{ route("customer_validation_check") }}',
                        type: 'GET',
                        data: { customer_id: customerId, include_available_advance: 1 },
                        success: function(response) {
                            if(response.has_pending_preorder) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Action Blocked',
                                    text: 'This customer has an unresolved Pre-Order. Please deliver or cancel it first.',
                                    allowOutsideClick: false
                                }).then(() => {
                                    if ($('#customer').val() === customerId) {
                                        $('#customer').val(null).trigger('change');
                                    }
                                });
                                return;
                            }

                            balanceVerified = true;
                            const balance = Number(response.current_balance);
                            if (balance > 0) {
                                previousDue.text('Previous Due: ৳' + balance.toLocaleString('en-US', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                }));
                            }
                            window.availableAdvance = Number(response.available_advance) || 0;
                            $('#advance_amount_text').text(window.availableAdvance.toFixed(2));
                            calculate();
                        }
                    }).always(function () {
                        customerValidationRequest = null;
                        preloaderToggle(false);
                    });
                }
            });
            if (balanceCustomer) {
                $('#customer').trigger('change');
            }

            function validatePaymentSelection() {
                if (!$('#customer').val() || !balanceVerified) {
                    Swal.fire('Check customer', 'Select a customer and wait for the balance to load.', 'warning');
                    return false;
                }
                if (Number($('#paid_amount').val()) > 0 && !$('#payment_method').val()) {
                    Swal.fire('Payment method required', 'Select a payment method for the new payment.', 'warning');
                    return false;
                }
                const form = document.getElementById('sales-form');
                if (!form.reportValidity()) {
                    return false;
                }
                if ($('#installments').is(':checked')) {
                    const principal = Math.round(Number($('#due_amount').val()) * 100);
                    const advance = Number($('#advance_amount').val());
                    const available = window.availableAdvance || 0;
                    if (principal <= 0 || advance > available || Number($('#excess_advance').val()) > 0) {
                        Swal.fire('Check installment balance', 'Use no more than the available advance and leave a positive invoice balance.', 'warning');
                        return false;
                    }
                    if (installmentTotalMinor(principal) < Number($('#installment_count').val())) {
                        Swal.fire('Check installment count', 'Each installment must be at least 0.01.', 'warning');
                        return false;
                    }
                }
                return true;
            }

            var productIds = [];

            $(".product_id").each(function (index) {
                if ($(this).val() != '') {
                    productIds.push($(this).val());
                }
            });
            $('body').on('keypress', '#add_quantity,#add_selling_price,#add_unit_price', function (e) {
                if (e.keyCode == 13) {
                    return false; // prevent the button click from happening
                }
            });
            $('body').on('change', '#select_product', function (e) {
                let warehouseId = $('#warehouse').val();
                let selectProductId = $(this).val();
                $('#select_batch').html('<option value="">Select Batch</option>');
                $('#add_unit_price').val(' ');
                $('#add_stock').val(' ');
                $('#add_inventory_id').val(' ');
                if (selectProductId && warehouseId) {
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_product_batch') }}",
                        data: {id: selectProductId,warehouseId: warehouseId}
                    }).done(function (response) {
                        if ($('#warehouse').val() !== warehouseId || $('#select_product').val() !== selectProductId) {
                            return;
                        }
                        if (Array.isArray(response)) {
                            response.forEach(function (inventory) {
                                $('#select_batch').append(
                                    `<option value="${inventory.id}">Batch-${inventory.batch_no}</option>`
                                );
                            });
                        }
                    });
                }
            });
            $('body').on('change', '#select_batch', function (e) {
                let warehouseId = $('#warehouse').val();
                let productId = $('#select_product').val();
                let selectBatchId = $('#select_batch').val();
                $('#add_unit_price').val(' ');
                $('#add_stock').val(' ');
                $('#add_inventory_id').val(' ');
                if (selectBatchId != '') {
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_product_stock_details') }}",
                        data: { inventoryId: selectBatchId }
                    }).done(function (response) {
                        console.log(response);
                        $('#add_stock').val(response.inventory && response.inventory.quantity ? response.inventory.quantity : 0);
                        $('#add_inventory_id').val(response.inventory.id ?? 0);
                        $('#add_unit_price').val(response.inventory.selling_price ?? ' ');
                    });
                }
            });

            $('body').on('click', '#add_new_btn', function (e) {
                let selectProduct = $('#select_product').val();
                let selectBatch = $('#select_batch').val();
                let addStock = $('#add_stock').val();
                let addInventoryId = $('#add_inventory_id').val();
                let addQuantity = $('#add_quantity').val();
                let addUnitPrice = $('#add_unit_price').val();

                if (selectProduct == '') {
                    ajaxErrorMessage('Please, select product !');
                    return false;
                }
                if (selectBatch == '') {
                    ajaxErrorMessage('Please, select batch !');
                    return false;
                }
                if (addQuantity == '' || addQuantity <= 0) {
                    ajaxErrorMessage('Please, type valid product quantity !');
                    return false;
                }
                if (parseFloat(addQuantity) > parseFloat(addStock)) {
                    ajaxErrorMessage('Quantity cannot be greater than stock !');
                    return false;
                }
                if (addUnitPrice == '' || addUnitPrice <= 0) {
                    ajaxErrorMessage('Please, type valid product unit price !');
                    return false;
                }

                // Duplicate Batch Check
                let exists = false;
                $('.inventory_id').each(function() {
                    if ($(this).val() == addInventoryId) {
                        exists = true;
                    }
                });

                if (exists) {
                    ajaxErrorMessage('This batch is already added to the list.');
                    return false;
                }

                var html = $('#template-product').html();
                var itemHtml = $(html);
                $('#product-container').prepend(itemHtml);
                var item = $('.product-item').first();
                item.find('.product_name').text($("#select_product option:selected").text());
                item.find('.product_name_val').val($("#select_product option:selected").text());
                item.find('.product_id').val(selectProduct);
                item.find('.product_code').val($("#select_product option:selected").data('product_code'));
                item.find('.inventory_id').val(addInventoryId);
                item.find('.product_batch_name').text($("#select_batch option:selected").text());
                item.find('.product_batch_name_val').val($("#select_batch option:selected").text());
                item.find('.product_stock').val(addStock);
                item.find('.product_quantity').val(addQuantity);
                item.find('.product_unit_price').val(addUnitPrice);
                
                calculate();
                
                // Clear fields
                $('#select_product').val('').trigger('change');
                $('#select_batch').val('').trigger('change');
                $('#add_quantity').val('');
                $('#add_stock').val('');
                $('#add_unit_price').val('');
                $('#add_inventory_id').val('');
                
                return false; 
            });

            $('body').on('click', '.btn-remove', function () {
                var product_id = $(this).closest('tr').find('.product_id').val();

                var removeItem = document.getElementById("remove_sound");
                removeItem.play();

                $(this).closest('.product-item').remove();
                calculate();
                productIds = $.grep(productIds, function (value) {
                    return value != product_id;
                });
            });
            $('body').on('keyup change', 'input[type="number"]', function () {
                calculate();
            });
            $('body').on('change', '#discount_type', function () {
                calculate();
            });

            $('#installments, #apply_installment_advance').on('change', calculate);

            // Overview Modal Trigger
            $('#btn-save-sale').click(function(e) {
                e.preventDefault();
                
                let rows = $("#product-container .product-item");
                if (rows.length === 0 && !saleServiceRows().length) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning',
                        text: 'Please add at least one product or service before saving.',
                    });
                    return;
                }

                // Check form validity before showing overview
                if (!validatePaymentSelection()) {
                    return;
                }

                let html = '';
                let sl = 1;
                
                rows.each(function(index) {
                    let name = $(this).find('.product_name').first().text() || $(this).find('input.product_name_val').val();
                    let batch = $(this).find('.product_batch_name').first().text() || $(this).find('input.product_batch_name_val').val();
                    let qty = parseFloat($(this).find('.product_quantity').val()) || 0;
                    let price = parseFloat($(this).find('.product_unit_price').val()) || 0;
                    let total = qty * price;
                    
                    html += `
                        <tr>
                            <td>${sl++}</td>
                            <td class="text-left">${name}</td>
                            <td class="text-left">${batch}</td>
                            <td>${qty}</td>
                            <td class="text-right">${price.toFixed(2)}</td>
                            <td class="text-right">${total.toFixed(2)}</td>
                        </tr>
                    `;
                });

                $('#overview-items-body').html(html);
                saleServiceRows().forEach(function (service) {
                    const row = $('<tr>');
                    [sl++, service.name, 'Service', service.quantity, service.price.toFixed(2), service.total.toFixed(2)]
                        .forEach(value => row.append($('<td>').text(value)));
                    $('#overview-items-body').append(row);
                });

                // Populate Customer, SR, Warehouse & Date in the modal
                let customerText = $('#customer option:selected').val() ? $('#customer option:selected').text().trim() : 'N/A';
                let srText = $('#sr option:selected').val() ? $('#sr option:selected').text().trim() : 'N/A';
                let warehouseText = $('#warehouse option:selected').val() ? $('#warehouse option:selected').text().trim() : 'N/A';
                let dateText = $('#date').val() || 'N/A';
                let paymentMethodText = Number($('#paid_amount').val()) > 0 ? $('#payment_method option:selected').text().trim() : 'N/A';
                let notesText = $('#notes').val() ? $('#notes').val().trim() : 'No notes added';

                $('#ov-customer').text(customerText);
                $('#ov-sr').text(srText);
                $('#ov-warehouse').text(warehouseText);
                $('#ov-date').text(dateText);
                $('#ov-payment-method').text(paymentMethodText);
                $('#ov-notes').text(notesText);

                // Financial Overview Info
                $('#ov-sub-total').text(parseFloat($('#sub_total').val() || 0).toFixed(2));
                
                // Show discount formatted
                let discAmount = parseFloat($('#discount_amount').val() || 0);
                let discLabel = $('#total_discount').text();
                $('#ov-discount').text(discAmount.toFixed(2) + (discLabel ? ' ' + discLabel : ''));
                
                $('#ov-receivable').text(parseFloat($('#total_receivable').val() || 0).toFixed(2));
                
                let advanceAmountVal = parseFloat($('#advance_amount').val() || 0);
                if (advanceAmountVal > 0) {
                    $('#ov-advance').text(advanceAmountVal.toFixed(2));
                    $('#ov-advance-row').show();
                } else {
                    $('#ov-advance-row').hide();
                }

                const excess = Number($('#excess_advance').val());
                $('#ov-paid').text((Number($('#paid_amount').val()) - excess).toFixed(2));
                $('#ov-excess').text(excess.toFixed(2));
                $('#ov-excess-row').toggle(excess > 0);
                $('#ov-due').text(parseFloat($('#due_amount').val() || 0).toFixed(2));

                renderInstallmentPreview();
                $('#modal-sale-overview').modal('show');
            });

            $('#btn-confirm-submit').click(function() {
                if (validatePaymentSelection()) {
                    $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
                    $('#sales-form').submit();
                }
            });
        })

        function installmentTotalMinor(principal) {
            const rate = Math.round(Number($('#installment_charge_rate').val()) * 100);
            return principal + Math.floor((principal * rate + 5000) / 10000);
        }

        function renderInstallmentPreview() {
            const enabled = $('#installments').is(':checked');
            $('#installment-preview').prop('hidden', !enabled);
            if (!enabled) return;

            const principal = Math.round(Number($('#due_amount').val()) * 100);
            const total = installmentTotalMinor(principal);
            const count = Number($('#installment_count').val());
            const weekly = $('#installment_frequency').val() === 'weekly';
            const [year, month, day] = $('#installment_first_date').val().split('-').map(Number);
            const amount = Math.floor(total / count);
            $('#installment-preview-summary').text('One-time charge: ৳' + ((total - principal) / 100).toFixed(2)
                + ' · Total in installments: ৳' + (total / 100).toFixed(2));
            const rows = $('#installment-preview-rows').empty();
            for (let index = 0; index < count; index++) {
                const lastDay = new Date(Date.UTC(year, month + index, 0)).getUTCDate();
                const date = weekly ? new Date(Date.UTC(year, month - 1, day + 7 * index))
                    : new Date(Date.UTC(year, month - 1 + index, Math.min(day, lastDay)));
                const payment = amount + (index === count - 1 ? total % count : 0);
                $('<tr>').append(
                    $('<td>').text(index + 1),
                    $('<td>').text(date.toISOString().slice(0, 10)),
                    $('<td class="text-right">').text((payment / 100).toFixed(2))
                ).appendTo(rows);
            }
        }

        function calculate() {
            var productSl = 1;

            var rows = $("#product-container .product-item");
            rows.each(function () {
                let product_stock1 = parseFloat($('.product_stock:eq(' + (productSl-1) + ')').val());
                product_stock1 = (isNaN(product_stock1) || product_stock1 < 0) ? 0 : product_stock1;

                let product_quantity1 = parseFloat($('.product_quantity:eq(' + (productSl-1) + ')').val());
                product_quantity1 = (isNaN(product_quantity1) || product_quantity1 < 0) ? 0 : product_quantity1;

                if(product_stock1 < product_quantity1){
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: ' insufficient stock.',
                    });
                    // Play the notification sound
                    let notificationSound = document.getElementById('notification-error-audio');
                    if (notificationSound) {
                        notificationSound.play();
                    }

                    $('.product_quantity:eq(' + (productSl-1) + ')').val(1);
                }

                var productSlElement = $(this).find('.product_sl');
                productSlElement.text(productSl);
                productSl++;
            });

            var total_quantity = 0;
            var sub_total = 0;
            $('.product-item').each(function (i, obj) {

                let product_stock = parseFloat($('.product_stock:eq(' + i + ')').val());
                product_stock = (isNaN(product_stock) || product_stock < 0) ? 0 : product_stock;

                let product_quantity = parseFloat($('.product_quantity:eq(' + i + ')').val());
                product_quantity = (isNaN(product_quantity) || product_quantity < 0) ? 0 : product_quantity;

                let product_unit_price = parseFloat($('.product_unit_price:eq(' + i + ')').val());
                product_unit_price = (isNaN(product_unit_price) || product_unit_price < 0) ? 0 : product_unit_price;

                $('.total-sale-cost:eq(' + i + ')').text((product_quantity * product_unit_price).toFixed(2));
                total_quantity += product_quantity;
                sub_total += product_quantity * product_unit_price;

            });

            const services = saleServiceRows();
            sub_total += services.reduce((total, service) => total + service.total, 0);
            $('#total_quantity').text(total_quantity);
            $('#warehouse, #sr').prop('required', rows.length > 0);
            $('#sub_total').val(sub_total.toFixed(2));

            sub_total = Number(sub_total.toFixed(2));
            let discountType = $('#discount_type').val() || '1';
            let discountInput = parseFloat($('#discount_percent').val()) || 0;
            let discountAmount = 0;

            if (discountType == '2') {
                // Percentage (%)
                discountAmount = (sub_total * discountInput) / 100;
                $('#total_discount').text('(Amt: ' + discountAmount.toFixed(2) + ' ৳)');
            } else {
                // Flat BDT
                discountAmount = discountInput;
                $('#total_discount').text('');
            }

            let vat_percent = parseFloat($('#vat_percent').val());
            vat_percent = (isNaN(vat_percent) || vat_percent < 0) ? 0 : vat_percent;

            let tax_percent = parseFloat($('#tax_percent').val());
            tax_percent = (isNaN(tax_percent) || vat_percent < 0) ? 0 : tax_percent;

            discountAmount = Number(discountAmount.toFixed(2));
            let vatAmount = Number(((sub_total / 100) * vat_percent).toFixed(2));
            let taxAmount = (sub_total / 100) * tax_percent;

            let total_receivable = (sub_total - discountAmount) + (vatAmount + taxAmount);

            $('#discount_amount').val(discountAmount);
            $('#total_vat').text(vatAmount.toFixed(2));
            $('#vat_amount').val(vatAmount);
            $('#total_tax').text(taxAmount.toFixed(2));
            $('#tax_amount').val(taxAmount);
            $('#total_receivable').val(total_receivable.toFixed(2));
            $('#total_amount').val(total_receivable.toFixed(2));
            
            const availableAdvance = window.availableAdvance || 0;
            const paid = Number($('#paid_amount').val()) || 0;
            const balance = Number((total_receivable - paid).toFixed(2));
            const installments = $('#installments').is(':checked');
            const applyAdvance = installments && $('#apply_installment_advance').is(':checked');
            const advance = installments
                ? (applyAdvance ? Number($('#installment_advance').val()) || 0 : 0)
                : Math.min(availableAdvance, Math.max(0, balance));
            $('#installment-fields').prop({ hidden: !installments, disabled: !installments });
            $('#installment-advance-field').prop('hidden', !applyAdvance);
            $('#installment_advance').prop('disabled', !applyAdvance);
            const excess = total_receivable >= 0 ? Math.max(0, -balance) : 0;
            $('#payment-method-required').toggleClass('d-none', paid <= 0);
            $('#advance_amount').val(advance.toFixed(2));
            $('#excess_advance').val(excess.toFixed(2));
            $('#due_amount').val(Math.max(0, balance - advance).toFixed(2));

            const hasLines = rows.length > 0 || services.length > 0;
            $('.footer_area').toggle(hasLines);
            $('#advance_row').toggle(hasLines && availableAdvance > 0);
            $('#excess_advance_row').toggle(hasLines && excess > 0);
        }
    </script>
@endsection
