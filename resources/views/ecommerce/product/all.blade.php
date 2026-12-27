@extends('layouts.app')
@section('title', 'Product')
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card card-default">
                <div class="card-header">
                    <h3 class="card-title">Filter Products</h3>
                </div>
                <div class="card-body">
                    <form id="product-filters">
                        <div class="row">
                            <div class="col-sm-6 col-md-3 form-group">
                                <label for="filter-category">Category</label>
                                <select id="filter-category" name="category_id" class="form-control">
                                    <option value="">All categories</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6 col-md-3 form-group">
                                <label for="filter-brand">Brand</label>
                                <select id="filter-brand" name="brand_id" class="form-control">
                                    <option value="">All brands</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6 col-md-3 form-group">
                                <label for="filter-visibility">Show in Ecommerce</label>
                                <select id="filter-visibility" name="is_show" class="form-control">
                                    <option value="">All</option>
                                    <option value="1">Show</option>
                                    <option value="0">Hide</option>
                                </select>
                            </div>
                            <div class="col-sm-6 col-md-3 form-group">
                                <label for="filter-status">Status</label>
                                <select id="filter-status" name="status" class="form-control">
                                    <option value="">All statuses</option>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                            @foreach([
                                'is_featured' => 'Featured',
                                'is_trending' => 'Trending',
                                'is_best_selling' => 'Best Selling',
                                'is_new_arrival' => 'New Arrival',
                            ] as $field => $label)
                                <div class="col-sm-6 col-md-3 form-group">
                                    <label for="filter-{{ $field }}">{{ $label }}</label>
                                    <select id="filter-{{ $field }}" name="{{ $field }}" class="form-control">
                                        <option value="">All</option>
                                        <option value="1">Yes</option>
                                        <option value="0">No</option>
                                    </select>
                                </div>
                            @endforeach
                        </div>
                        <button type="submit" class="btn btn-primary">Search</button>
                        <button type="reset" class="btn btn-secondary">Reset</button>
                    </form>
                </div>
            </div>
            <div class="card card-default">
                <div class="card-header text-right">
                    <a href="{{ route('ecom_product.add') }}" class="btn btn-primary bg-gradient-primary btn-sm">Product
                        Create <i class="fa fa-plus"></i></a>
                </div>
                <!-- /.card-header -->
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="table" class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>S/N</th>
                                    <th>Name</th>
                                    <th>Code</th>
                                    <th>Brand</th>
                                    <th>Category</th>
                                    <th>Unit</th>
                                    <th>Selling Price</th>
                                    <th>Discount(%)</th>
                                    <th>Alert</th>
                                    <th>Image</th>
                                    <th>Is Show</th>
                                    <th>Status</th>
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
        $(function() {
            $(document).on('click', '.zoom-gallery', function (e) {
                e.preventDefault();
                $(this).magnificPopup({
                    delegate: 'a',
                    type: 'image',
                    closeOnContentClick: false,
                    closeBtnInside: false,
                    mainClass: 'mfp-with-zoom mfp-img-mobile',
                    allowHTMLInTemplate: true,
                    image: {
                        verticalFit: true,
                        titleSrc: function(item) {
                            return item.el.attr('title') + ' &middot; <a class="image-source-link" href="'+item.el.attr('data-source')+'" target="_blank">image source</a>';
                        }
                    },
                    gallery: {
                        enabled: true
                    },
                    zoom: {
                        enabled: true,
                        duration: 300, // don't foget to change the duration also in CSS
                        opener: function(element) {
                            return element.find('img');
                        }
                    }
                }).magnificPopup('open');

            });
                        
            const filterForm = $('#product-filters');
            const offer = new URLSearchParams(window.location.search).get('offer');
            let filters = {};

            const table = $('#table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('ecom_product.datatable') }}',
                    type: 'GET',
                    data: function(d) {
                        Object.assign(d, filters, { offer });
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
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'code',
                        name: 'code'
                    },
                    {
                        data: 'brand',
                        name: 'brand'
                    },
                    {
                        data: 'category',
                        name: 'category'
                    },
                    {
                        data: 'unit',
                        name: 'unit'
                    },
                    {
                        data: 'old_selling_price',
                        name: 'old_selling_price'
                    },
                    {
                        data: 'discount_percent',
                        name: 'discount_percent'
                    },
                    {
                        data: 'alert_quantity',
                        name: 'alert_quantity'
                    },
                    {data: 'image', name: 'image'},
                    {
                        data: 'is_show',
                        name: 'is_show',
                    },
                    {
                        data: 'status',
                        name: 'status',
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
            });

            filterForm.on('submit', function (event) {
                event.preventDefault();
                filters = Object.fromEntries(new FormData(this));
                table.ajax.reload();
            });

            filterForm.on('reset', function () {
                filters = {};
                table.ajax.reload();
            });
        });
    </script>
@endsection

