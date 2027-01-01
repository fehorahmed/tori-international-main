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
                            @foreach($merchandisingFlags as $field => $label)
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
                    @can('ecommerce_product_edit')
                        <form id="bulk-product-update" action="{{ route('ecom_product.bulk_update') }}" class="border rounded p-3 mb-3">
                            @csrf
                            <div class="form-row align-items-end">
                                <div class="col-md-3 form-group mb-md-0">
                                    <label for="bulk-product-field">Field to Update</label>
                                    <select id="bulk-product-field" name="field" class="form-control" required disabled>
                                        <option value="">Select a field</option>
                                        @foreach($merchandisingFlags as $field => $label)
                                            <option value="{{ $field }}">{{ $label }}</option>
                                        @endforeach
                                        <option value="is_show">Is Show</option>
                                    </select>
                                </div>
                                <div class="col-md-2 form-group mb-md-0">
                                    <label for="bulk-product-value">New Value</label>
                                    <select id="bulk-product-value" name="value" class="form-control" required disabled>
                                        <option value="">Select a value</option>
                                        <option value="1">Yes</option>
                                        <option value="0">No</option>
                                    </select>
                                </div>
                                <div class="col-md-auto">
                                    <button type="submit" class="btn btn-primary" disabled>Update</button>
                                    <button type="button" class="btn btn-outline-secondary" id="bulk-product-clear" disabled>Clear selection</button>
                                    <span id="bulk-product-count" class="ml-2" aria-live="polite">0 selected</span>
                                </div>
                            </div>
                            <div id="bulk-product-message" class="small mt-2" role="status" hidden></div>
                        </form>
                    @endcan
                    <div class="table-responsive">
                        <table id="table" class="table table-bordered">
                            <thead>
                                <tr>
                                    @can('ecommerce_product_edit')
                                        <th class="product-selection-column text-center">
                                            <input type="checkbox" id="select-page-products" aria-label="Select products on this page" title="Select products on this page">
                                        </th>
                                    @endcan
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
                                    <th>Product Highlights</th>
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
            const merchandisingFlags = Object.entries(@json($merchandisingFlags));
            const buttons = datatableButtons();

            @can('ecommerce_product_edit')
                const selectedProducts = new Set();
                const bulkForm = $('#bulk-product-update');
                const bulkField = $('#bulk-product-field');
                const bulkValue = $('#bulk-product-value');
                const pageCheckbox = $('#select-page-products');
                const clearSelection = $('#bulk-product-clear');
                const selectionCount = $('#bulk-product-count');
                const bulkMessage = $('#bulk-product-message');
                let updating = false;

                buttons.forEach(function (button) {
                    const columns = ':not(.product-selection-column)';
                    if (button.extend === 'colvis') {
                        button.columns = columns;
                    } else {
                        button.exportOptions = { columns };
                    }
                });
            @endcan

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
                order: [],
                columns: [
                    @can('ecommerce_product_edit')
                        {
                            data: 'id',
                            className: 'all text-center product-selection-column',
                            orderable: false,
                            searchable: false,
                            render: function (id, type) {
                                if (type !== 'display') return '';

                                const productId = Number(id);
                                return '<input type="checkbox" class="select-product" value="' + productId
                                    + '" aria-label="Select product ' + productId + '">';
                            }
                        },
                    @endcan
                    {
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'name',
                        name: 'name',
                        responsivePriority: 1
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
                        data: null,
                        orderable: false,
                        searchable: false,
                        responsivePriority: 2,
                        render: function (product, type) {
                            return merchandisingFlags.map(function ([field, label]) {
                                const enabled = Number(product[field]) === 1;
                                const status = label + ': ' + (enabled ? 'Yes' : 'No');
                                if (type !== 'display') {
                                    return status;
                                }

                                const badge = enabled ? 'badge-success' : 'badge-secondary';
                                return '<span class="badge ' + badge + ' mr-1 mb-1">' + status + '</span>';
                            }).join(type === 'display' ? ' ' : ', ');
                        }
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        responsivePriority: 1
                    },
                ],
                "dom": 'lBfrtip',
                "buttons": buttons,
                "responsive": true,
                "autoWidth": false,
                "colReorder": true,
            });

            @can('ecommerce_product_edit')
                function updateBulkValueLabels() {
                    const isVisibilityField = bulkField.val() === 'is_show';
                    bulkValue.find('option[value="1"]').text(isVisibilityField ? 'Show' : 'Yes');
                    bulkValue.find('option[value="0"]').text(isVisibilityField ? 'Hide' : 'No');
                }

                bulkField.on('change', function () {
                    bulkValue.val('');
                    updateBulkValueLabels();
                });

                function currentPageIds() {
                    return table.rows({ page: 'current' }).data().toArray().map(product => Number(product.id));
                }

                function updateSelectionControls() {
                    const ids = currentPageIds();
                    const checkedCount = ids.filter(id => selectedProducts.has(id)).length;
                    table.rows({ page: 'current' }).nodes().to$().find('.select-product').each(function () {
                        this.checked = selectedProducts.has(Number(this.value));
                        this.disabled = updating;
                    });
                    pageCheckbox.prop({
                        checked: ids.length > 0 && checkedCount === ids.length,
                        indeterminate: checkedCount > 0 && checkedCount < ids.length,
                        disabled: updating || ids.length === 0
                    });
                    selectionCount.text(selectedProducts.size + ' selected');
                    bulkForm.find('select, button').prop('disabled', updating || selectedProducts.size === 0);
                }

                table.on('draw.dt', updateSelectionControls);
                $('#table').on('change', '.select-product', function () {
                    const id = Number(this.value);
                    if (this.checked) {
                        selectedProducts.add(id);
                    } else {
                        selectedProducts.delete(id);
                    }
                    updateSelectionControls();
                });

                pageCheckbox.on('change', function () {
                    const checked = this.checked;
                    currentPageIds().forEach(function (id) {
                        if (checked) {
                            selectedProducts.add(id);
                        } else {
                            selectedProducts.delete(id);
                        }
                    });
                    updateSelectionControls();
                });

                clearSelection.on('click', function () {
                    selectedProducts.clear();
                    updateSelectionControls();
                });

                bulkForm.on('submit', function (event) {
                    event.preventDefault();
                    if (updating || selectedProducts.size === 0) return;

                    const payload = {
                        product_ids: Array.from(selectedProducts),
                        field: bulkField.val(),
                        value: Number(bulkValue.val())
                    };

                    updating = true;
                    bulkMessage.prop('hidden', true);
                    updateSelectionControls();

                    $.ajax({
                        url: this.action,
                        type: 'PATCH',
                        contentType: 'application/json',
                        dataType: 'json',
                        headers: { 'X-CSRF-TOKEN': bulkForm.find('[name="_token"]').val() },
                        data: JSON.stringify(payload)
                    }).done(function (response) {
                        selectedProducts.clear();
                        bulkForm[0].reset();
                        updateBulkValueLabels();
                        bulkMessage.removeClass('text-danger').addClass('text-success').text(response.message).prop('hidden', false);
                        table.ajax.reload(null, false);
                    }).fail(function (xhr) {
                        const message = xhr.responseJSON?.message || 'Could not update the selected products. Try again.';
                        bulkMessage.removeClass('text-success').addClass('text-danger').text(message).prop('hidden', false);
                    }).always(function () {
                        updating = false;
                        updateSelectionControls();
                    });
                });

                updateSelectionControls();
            @endcan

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

