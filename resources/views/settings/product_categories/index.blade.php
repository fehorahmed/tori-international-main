@extends('layouts.app')
@section('title',$pageTitle)
@section('content')
    <div class="row">
        <div class="col-12">
            @if(request()->routeIs('ecom_product_categories.*'))
                <div class="card card-default">
                    <div class="card-header">
                        <h3 class="card-title">Filter Product Categories</h3>
                    </div>
                    <div class="card-body">
                        <form id="product-category-filters">
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <label for="ecommerce-visibility-filter">Show in Ecommerce</label>
                                    <select id="ecommerce-visibility-filter" name="show_in_ecommerce" class="form-control">
                                        <option value="">All</option>
                                        <option value="1">On</option>
                                        <option value="0">Off</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Search</button>
                            <button type="reset" class="btn btn-secondary">Reset</button>
                        </form>
                    </div>
                </div>
            @endif
            <div class="card card-default">
                <div class="card-header {{ request()->routeIs('ecom_product_categories.*') ? 'text-right' : '' }}">
                    @if(auth()->user()->can($permissionCreate))
                        <a href="{{ route($categoryRoutes.'.create') }}" class="btn btn-info bg-gradient-info btn-sm">
                            Create {{ $pageTitle }} <i class="fa fa-plus"></i>
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="table" class="table table-bordered">
                            <thead>
                            <tr>
                                <th>S/L</th>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Image</th>
                                <th>Status</th>
                                @if(request()->routeIs('ecom_product_categories.*'))
                                    <th>Show in Ecommerce</th>
                                @endif
                                <th>Action</th>
                            </tr>
                            </thead>
                        </table>
                    </div>
                </div>
                <!-- /.card-body -->
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        $(function () {
            @if(request()->routeIs('ecom_product_categories.*'))
                const filterForm = $('#product-category-filters');
                const visibilityFilter = $('#ecommerce-visibility-filter');
                let appliedVisibility = visibilityFilter.val();
            @endif

            const table = $('#table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route($categoryRoutes.'.datatable') }}",
                    data: function (d) {
                        d.product_type = '{{ request('product_type') }}';
                        @if(request()->routeIs('ecom_product_categories.*'))
                            d.show_in_ecommerce = appliedVisibility;
                        @endif
                    }
                },
                "pagingType": "full_numbers",
                "lengthMenu": [[10, 25, 50, -1],[10, 25, 50, "All"]
                ],
                columns: [
                    {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                    {data: 'code', name: 'code'},
                    {data: 'name', name: 'name'},
                    {data: 'image', name: 'image'},
                    {data: 'status', name: 'status'},
                    @if(request()->routeIs('ecom_product_categories.*'))
                        {data: 'show_in_ecommerce', name: 'show_in_ecommerce', searchable: false,
                            render: shown => shown ? '<span class="badge badge-success">On</span>' : '<span class="badge badge-secondary">Off</span>'},
                    @endif
                    {data: 'action', name: 'action', orderable: false},
                ],
                "dom": 'lBfrtip',
                "buttons": datatableButtons(),
                "responsive": true, "autoWidth": false,"colReorder": true,
            });
            @if(request()->routeIs('ecom_product_categories.*'))
                filterForm.on('submit', function (event) {
                    event.preventDefault();
                    appliedVisibility = visibilityFilter.val();
                    table.ajax.reload();
                });

                filterForm.on('reset', function (event) {
                    event.preventDefault();
                    visibilityFilter.val('');
                    appliedVisibility = '';
                    table.ajax.reload();
                });
            @else
            $('body').on('click', '.btn-delete', function () {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, Delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        preloaderToggle(true);
                        $.ajax({
                            method: "DELETE",
                            url: "{{ route('product-categories.destroy', ['product_category' => 'REPLACE_WITH_ID_HERE']) }}".replace('REPLACE_WITH_ID_HERE', id),
                            data: { id: id }
                        }).done(function( response ) {
                            preloaderToggle(false);
                            if (response.success) {
                                Swal.fire(
                                    'Deleted!',
                                    response.message,
                                    'success'
                                ).then((result) => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Oops...',
                                    text: response.message,
                                });
                            }
                        });

                    }
                })

            });
            @endif
        });
    </script>
@endsection
