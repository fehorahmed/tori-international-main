@extends('layouts.app')
@section('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
@endsection
@section('title', 'Ecommerce Sale Receipt')

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="row">
                        {{-- <div class="col-md-3">
                            <div class="form-group">
                                <label>Paid By</label>
                                <select class="form-control select2" id="paid_by" name="paid_by">
                                    <option value="">Select Option</option>
                                    <option value="1">Cash</option>
                                    <option value="2">Bank</option>
                                    <option value="3">Mobile Banking</option>
                                </select>
                            </div>
                        </div> --}}
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Start Date</label>
                                <input type="text" autocomplete="off" name="start_date" id="start_date"
                                    class="form-control date-picker">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>End Date</label>
                                <input type="text" autocomplete="off" name="end_date" id="end_date"
                                    class="form-control date-picker">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="order_status">Order Status</label>
                                <select class="form-control" id="order_status" name="order_status" @disabled(request('type') === 'cancel')>
                                    <option value="">All statuses</option>
                                    <option value="0">Pending</option>
                                    <option value="1">Processing / Confirmed</option>
                                    <option value="2">In-transit / Dispatched</option>
                                    <option value="3">Completed / Delivered</option>
                                    <option value="4" @selected(request('type') === 'cancel')>Cancelled</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group" style="margin-top: 30px;">
                                <button type="button" id="search-orders" class="btn btn-info">Search</button>
                                <button type="button" id="reset-orders" class="btn btn-secondary ml-1">Reset</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-header text-right">
                    <a href="{{ route('ecom_pickup_point_report') }}" class="btn btn-outline-primary">Pickup Point Report</a>
                    @if (request('type') == null)
                        <a href="{{ route('ecom_order',['type'=>'trash']) }}" class="btn btn-danger"><i class="fas fa-trash-alt"></i> Trash</a>
                        <a href="{{ route('ecom_order',['type'=>'cancel']) }}" class="btn btn-danger"><i class="fas fa-trash-alt"></i> Cancel List</a>
                    @else
                        <a href="{{ route('ecom_order') }}" class="btn btn-success"><i class="fas fa-list"></i> Order List</a>
                        <a href="{{ route('ecom_order',['type'=>'cancel']) }}" class="btn btn-danger"><i class="fas fa-trash-alt"></i> Cancel List</a>
                    @endif
                </div>
                <div class="card-body table-responsive">
                    <table id="table" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>S/N</th>
                                <th>Date</th>
                                <th>Order No</th>
                                <th>Customer Name</th>
                                <th>Mobile No</th>
                                <th>Total</th>
                                <th>Paid</th>
                                <th>Due</th>
                                <th>User</th>
                                @if (request('type') == null)
                                    <th>Paid By</th>
                                @else
                                    <th>Note</th>
                                @endif
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-pay">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Payment Information</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="modal-form" enctype="multipart/form-data" name="modal-form">
                        <input type="hidden" name="order" id="order-id">

                        <div class="form-group">
                            <label>Name</label>
                            <input class="form-control" id="modal-name" disabled>
                        </div>

                        <div class="form-group">
                            <label>Order No.</label>
                            <input class="form-control" id="modal-order-id" disabled>
                        </div>
                        <input type="hidden" name="due" id="due">
                        <div id="modal-order-info" style="background-color: lightgrey; padding: 10px; border-radius: 3px;">
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Payment Type</label>
                                    <select class="form-control" id="payment_type" name="payment_type">
                                        <option value="">Select Option</option>
                                        <option value="1">Cash</option>
                                        <option value="2">Bank</option>
                                        <option value="3">Mobile Banking</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" id="mobile-bank-info">
                                <div class="form-group">
                                    <label>Mobile Banking Account</label>
                                    <select class="form-control" id="mobile_banking" name="mobile_banking">
                                        <option value="">Select Account</option>
                                        @foreach ($mobileBankings as $mobileBanking)
                                            <option value="{{ $mobileBanking->id }}">
                                                {{ $mobileBanking->name }} ({{ $mobileBanking->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" id="bank-info">
                                <div class="form-group">
                                    <label>Account</label>
                                    <select class="form-control account" name="account">
                                        <option value="">Select Account</option>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->id }}">
                                                {{ $account->name }} ({{ $account->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Amount</label>
                                    <input class="form-control" name="amount" placeholder="Enter Amount" id="amount">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Payment Type (Additional)</label>
                                    <select class="form-control" id="payment_type_two" name="payment_type_two">
                                        <option value="">Select Option</option>
                                        <option value="1">Cash</option>
                                        <option value="2">Bank</option>
                                        <option value="3">Mobile Banking</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" id="mobile-bank-info-two">
                                <div class="form-group">
                                    <label>Mobile Banking Account</label>
                                    <select class="form-control" id="mobile_banking_two" name="mobile_banking_two">
                                        <option value="">Select Account</option>
                                        @foreach ($mobileBankings as $mobileBanking)
                                            <option value="{{ $mobileBanking->id }}">
                                                {{ $mobileBanking->name }} ({{ $mobileBanking->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" id="bank-info-two">
                                <div class="form-group">
                                    <label>Account</label>
                                    <select class="form-control account_two" name="account_two">
                                        <option value="">Select Account</option>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->id }}">
                                                {{ $account->name }} ({{ $account->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Amount</label>
                                    <input class="form-control" value="0" name="amount_two"
                                        placeholder="Enter Amount" id="amount_two">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Payment Type (Additional)</label>
                                    <select class="form-control" id="payment_type_three" name="payment_type_three">
                                        <option value="">Select Option</option>
                                        <option value="1">Cash</option>
                                        <option value="2">Bank</option>
                                        <option value="3">Mobile Banking</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" id="mobile-bank-info-three">
                                <div class="form-group">
                                    <label>Mobile Banking Account</label>
                                    <select class="form-control" id="mobile_banking_three" name="mobile_banking_three">
                                        <option value="">Select Account</option>
                                        @foreach ($mobileBankings as $mobileBanking)
                                            <option value="{{ $mobileBanking->id }}">
                                                {{ $mobileBanking->name }} ({{ $mobileBanking->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" id="bank-info-three">
                                <div class="form-group">
                                    <label>Account</label>
                                    <select class="form-control account_three" name="account_three">
                                        <option value="">Select Account</option>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->id }}">
                                                {{ $account->name }} ({{ $account->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Amount</label>
                                    <input class="form-control" value="0" name="amount_three"
                                        placeholder="Enter Amount" id="amount_three">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Date</label>
                            <div class="input-group date">
                                <div class="input-group-addon">
                                    <i class="fa fa-calendar"></i>
                                </div>
                                <input type="text" class="form-control date-picker" id="date" name="date"
                                    value="{{ date('Y-m-d') }}" autocomplete="off">
                            </div>
                            <!-- /.input group -->
                        </div>
                        <div class="form-group">
                            <label>Note</label>
                            <input class="form-control" name="note" placeholder="Enter Note">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="modal-btn-pay">Pay</button>
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>

    <div class="modal fade" id="modal-status">
        <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Status Information</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="modal-status-form" enctype="multipart/form-data" name="modal-form">
                        <input type="hidden" name="status_order" id="status-order-id">
                        <div class="form-group">
                            <label>Order Status</label>
                            <select class="form-control" id="modal-status-type" name="status">
                                <option value="0">Pending</option>
                                <option value="1">Processing</option>
                                <option value="2">In-transit</option>
                                <option value="3">Completed</option>
                                {{-- <option value="4">Cancelled</option> --}}
                            </select>
                        </div>


                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="modal-btn-status">Submit</button>
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
    <div class="modal fade" id="modal-cancel-status">
        <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Status Information</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="modal-cancel-status-form" enctype="multipart/form-data" name="modal-form">
                        <input type="hidden" name="status_order" id="cancel-status-order-id">
                        <div class="form-group">
                            <label>Order Status</label>
                            <select class="form-control" id="modal-cancel-status-type" name="status">
                                <option value="4" selected>Cancelled</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Note</label>
                            <input type="text" name="note" class="form-control" placeholder="Note">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="modal-cancel-btn-status">Submit</button>
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
    <!-- /.modal -->
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        var due;
        $(function() {
            var appliedFilters = {start_date: '', end_date: '', order_status: $('#order_status').val(), paid_by: ''};
            var table = $('#table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('ecom_order.datatable',['type'=>request('type')]) }}',
                    type: 'GET',
                    data: function(d) {
                        // const urlParams = new URLSearchParams(window.location.search);
                        // d.type = urlParams.get('type'); // Dynamically pass value from url
                        d.paid_by = appliedFilters.paid_by;
                        d.start_date = appliedFilters.start_date;
                        d.end_date = appliedFilters.end_date;
                        d.order_status = appliedFilters.order_status;
                    }
                },
                "pagingType": "full_numbers",
                "lengthMenu": [
                    [10, 25, 50, -1], 
                    [10, 25, 50, "All"]
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'date',
                        name: 'date'
                    },
                    {
                        data: 'order_no',
                        name: 'order_no'
                    },
                    {
                        data: 'customer_name',
                        name: 'customer.name'
                    },
                    {
                        data: 'customer_mobile_no',
                        name: 'customer.mobile_no'
                    },
                    {
                        data: 'total',
                        name: 'total'
                    },
                    {
                        data: 'paid',
                        name: 'paid'
                    },
                    {
                        data: 'due',
                        name: 'due'
                    },
                    // {data: 'next_payment', name: 'next_payment'},
                    {
                        data: 'user',
                        name: 'user.name'
                    },
                    @if (request('type') == null)
                        { data: 'paid_by',name: 'paid_by', orderable: false, searchable: false, defaultContent: '—'},
                    @else
                        { data: 'note',name: 'note'},
                    @endif
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false
                    },
                ],
                "dom": 'lBfrtip',
                "buttons": datatableButtons(),
                "responsive": true,
                "autoWidth": false,
                "colReorder": true,
                order: [
                    [0, "desc"]
                ],
            });

            //Date picker
            $('#date, #next-payment-date').datepicker({
                autoclose: true,
                format: 'yyyy-mm-dd'
            });

            $('#search-orders').on('click', function() {
                appliedFilters = {
                    start_date: $('#start_date').val(),
                    end_date: $('#end_date').val(),
                    order_status: $('#order_status').val(),
                    paid_by: $('#paid_by').val() || ''
                };
                table.ajax.reload();
            });
            $('#reset-orders').on('click', function() {
                $('#start_date, #end_date').datepicker('update', '');
                $('#order_status').val($('#order_status').prop('disabled') ? '4' : '');
                $('#paid_by').val('').trigger('change.select2');
                appliedFilters = {start_date: '', end_date: '', order_status: $('#order_status').val(), paid_by: ''};
                table.search('').columns().search('');
                table.ajax.reload();
            });

            $('body').on('click', '.btn-payment', function() {
                var orderId = $(this).data('id');

                $.ajax({
                    method: "GET",
                    url: "{{ route('get_order_details') }}",
                    data: {
                        orderId: orderId
                    }
                }).done(function(response) {
                    $('#modal-name').val(response.customer.name);
                    $('#modal-order-id').val(response.order_no);
                    $('#order-id').val(response.id);
                    due = parseFloat(response.due).toFixed(2);
                    $('#modal-order-info').html('<strong>Total: </strong>৳' + parseFloat(response
                        .total).toFixed(2) + ' <strong>Paid: </strong>৳' + parseFloat(
                        response.paid).toFixed(2) + ' <strong>Due: </strong>৳' + parseFloat(
                        response.due).toFixed(2));
                    $('#due').val(due);
                    $('#amount').val(due);
                    checkNextPayment();
                    $('#modal-pay').modal('show');
                });
            });

            $('body').on('click', '.btn-status', function() {
                var orderId = $(this).data('id');
                var orderStatus = $(this).data('status');
                if (orderId) {
                    $('#status-order-id').val(orderId);
                    $('#modal-status-type').val(orderStatus);

                    $('#modal-status').modal('show');
                }
            });

            $('body').on('click', '.btn-cancel-status', function() {
                var orderId = $(this).data('id');
                var orderStatus = $(this).data('status');
                if (orderId) {
                    $('#cancel-status-order-id').val(orderId);
                    // $('#modal-cancel-status-type').val(orderStatus);

                    $('#modal-cancel-status').modal('show');
                }
            });

            $('#payment_type').change(function() {
                if ($(this).val() == '1' || $(this).val() == '3') {
                    $('#bank-info').hide();
                    $('#mobile-bank-info').hide();
                    if ($(this).val() == '3') {
                        $('#mobile-bank-info').show();
                    }
                } else if ($(this).val() == '2') {
                    $('#bank-info').show();
                    $('#mobile-bank-info').hide();
                } else {
                    $('#bank-info').hide();
                    $('#mobile-bank-info').hide();
                }
            });
            $('#payment_type').trigger('change');

            $('#payment_type_two').change(function() {
                if ($(this).val() == '1' || $(this).val() == '3') {
                    $('#bank-info-two').hide();
                    $('#mobile-bank-info-two').hide();
                    if ($(this).val() == '3') {
                        $('#mobile-bank-info-two').show();
                    }
                } else if ($(this).val() == '2') {
                    $('#bank-info-two').show();
                    $('#mobile-bank-info-two').hide();
                } else {
                    $('#bank-info-two').hide();
                    $('#mobile-bank-info-two').hide();
                }
            });
            $('#payment_type_two').trigger('change');

            $('#payment_type_three').change(function() {
                if ($(this).val() == '1' || $(this).val() == '3') {
                    $('#bank-info-three').hide();
                    $('#mobile-bank-info-three').hide();
                    if ($(this).val() == '3') {
                        $('#mobile-bank-info-three').show();
                    }
                } else if ($(this).val() == '2') {
                    $('#bank-info-three').show();
                    $('#mobile-bank-info-three').hide();
                } else {
                    $('#bank-info-three').hide();
                    $('#mobile-bank-info-three').hide();
                }
            });
            $('#payment_type_three').trigger('change');

            $('body').on('keyup', '#amount', function() {
                let amount = $(this).val();
                let due = $('#due').val();
                let dueAmount = due - amount;
                if (dueAmount > 0) {
                    $('#amount_two').val(dueAmount.toFixed(2));
                }
            });

            $('body').on('keyup', '#amount_two', function() {
                let amount = $('#amount').val();
                let amountTwo = $(this).val();
                let due = $('#due').val();
                let dueAmount = due - amount - amountTwo;
                if (dueAmount > 0) {
                    $('#amount_three').val(dueAmount.toFixed(2));
                }
            });

            $('#modal-btn-status').click(function() {
                var formData = new FormData($('#modal-status-form')[0]);

                $.ajax({
                    type: "POST",
                    url: "{{ route('ecom_order.status_change') }}",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $('#modal-status').modal('hide');
                            Swal.fire(
                                'Changed!',
                                response.message,
                                'success'
                            ).then((result) => {
                                //location.reload();
                                // window.location.href = response.redirect_url;
                                table.ajax.reload();
                                $('#modal-status').modal('hide');
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Oops...',
                                text: response.message,
                            });
                        }
                    }
                });
            });

            $('#modal-cancel-btn-status').click(function() {
                var formData = new FormData($('#modal-cancel-status-form')[0]);

                $.ajax({
                    type: "POST",
                    url: "{{ route('ecom_order.status_change') }}",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $('#modal-status').modal('hide');
                            Swal.fire(
                                'Changed!',
                                response.message,
                                'success'
                            ).then((result) => {
                                //location.reload();
                                // window.location.href = response.redirect_url;
                                table.ajax.reload();
                                $('#modal-cancel-status').modal('hide');
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Oops...',
                                text: response.message,
                            });
                        }
                    }
                });
            });

            $('#modal-btn-pay').click(function() {
                var formData = new FormData($('#modal-form')[0]);

                $.ajax({
                    type: "POST",
                    url: "{{ route('sale_receipt.make_payment') }}",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $('#modal-pay').modal('hide');
                            Swal.fire(
                                'Paid!',
                                response.message,
                                'success'
                            ).then((result) => {
                                //location.reload();
                                window.location.href = response.redirect_url;
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Oops...',
                                text: response.message,
                            });
                        }
                    }
                });
            });

            checkNextPayment();
            $('#amount').keyup(function() {
                checkNextPayment();
            });

            $('body').on('click', '.btn-delete', function() {
                var orderId = $(this).data('id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: `You are about to delete the order This action cannot be undone.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('order_receipt_delete') }}",
                            type: "POST",
                            data: {
                                orderId: orderId
                            },
                            success: function(response) {
                                Swal.fire(
                                    'Deleted!',
                                    response.message,
                                    'success'
                                ).then(() => {
                                    location.reload();
                                });
                            },
                            error: function(xhr) {
                                Swal.fire(
                                    'Error!',
                                    'An error occurred while deleting the order.',
                                    'error'
                                );
                            }
                        });
                    }
                });
            });


        });

        function checkNextPayment() {
            var paid = $('#amount').val();

            if (paid == '' || paid < 0 || !$.isNumeric(paid))
                paid = 0;

            if (parseFloat(paid) >= due)
                $('#fg-next-payment-date').hide();
            else
                $('#fg-next-payment-date').show();
        }



    </script>
@endsection

