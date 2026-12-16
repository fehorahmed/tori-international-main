<?php
use App\Http\Controllers\NotificationController;

use App\Http\Controllers\Settings\DashboardController;
use App\Http\Controllers\Settings\BrandController;
use App\Http\Controllers\Settings\ProductCategoryController;
use App\Http\Controllers\Settings\ImageCompressionController;
use App\Http\Controllers\Settings\ProductController;
use App\Http\Controllers\Settings\SubCategoryController;
use App\Http\Controllers\Settings\UnitController;
use App\Http\Controllers\Settings\PriceBookController;
use App\Http\Controllers\Settings\ReportController;

use App\Http\Controllers\Settings\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['check_head_office','permission:settings'])->group(function () {
    Route::get('settings-dashboard', [DashboardController::class, 'index'])->name('settings.dashboard');

    Route::resource('warehouses', WarehouseController::class)->middleware('permission:warehouse')->except(['show','destroy'])->middlewareFor(['create','store'],'permission:warehouse_create')->middlewareFor(['edit','update'],'permission:warehouse_edit');
    Route::get('warehouses-datatable', [WarehouseController::class, 'dataTable'])->name('warehouses.datatable')->middleware('permission:warehouse');

    // Unit
    Route::resource('unit', UnitController::class)->middleware('permission:product_unit')->except('show')->middlewareFor(['create','store'],'permission:product_unit_create')->middlewareFor(['edit','update'],'permission:product_unit_edit')->middlewareFor('destroy','permission:product_unit_delete');
    Route::get('unit-datatable', [UnitController::class, 'dataTable'])->name('unit.datatable')->middleware('permission:product_unit');

    // Brand
    Route::resource('brand', BrandController::class)->middleware('permission:brand')->except('show')->middlewareFor(['create','store'],'permission:brand_create')->middlewareFor(['edit','update'],'permission:brand_edit')->middlewareFor('destroy','permission:brand_delete');
    Route::get('brand-datatable', [BrandController::class, 'dataTable'])->name('brand.datatable')->middleware('permission:brand');

    // Product Category
    Route::match(['get', 'post'], 'product-categories/compress-images', [ImageCompressionController::class, 'categories'])
        ->name('product-categories.compress-images')
        ->middleware(['permission:product_category', 'permission:product_category_edit']);
    Route::resource('product-categories', ProductCategoryController::class)->middleware('permission:product_category')->except('show')->middlewareFor(['create','store'],'permission:product_category_create')->middlewareFor(['edit','update'],'permission:product_category_edit')->middlewareFor('destroy','permission:product_category_delete');
    Route::get('product-categories-datatable', [ProductCategoryController::class, 'dataTable'])->name('product-categories.datatable')->middleware('permission:product_category');
    Route::get('product-categories/toggle-status/{product_category}', [ProductCategoryController::class, 'toggleStatus'])->name('product-categories.toggle_status')->middleware(['permission:product_category','permission:product_category_edit']);
    Route::get('product-categories/add-edit-filter/{product_category}', [ProductCategoryController::class, 'addEditFilter'])->name('product-categories.add_edit_filter')->middleware(['permission:product_category','permission:product_category_edit']);
    Route::post('product-categories/add-edit-filter/{product_category}', [ProductCategoryController::class, 'addEditFilterPost'])->middleware(['permission:product_category','permission:product_category_edit']);

    // Product Sub Category
    Route::resource('sub-category', SubCategoryController::class)->middleware('permission:product_category')->except('show')->middlewareFor(['create','store'],'permission:product_category_create')->middlewareFor(['edit','update'],'permission:product_category_edit')->middlewareFor('destroy','permission:product_category_delete');
    Route::get('sub-category-datatable', [SubCategoryController::class, 'dataTable'])->name('sub-category.datatable')->middleware('permission:product_category');
    Route::get('sub-category/toggle-status/{sub_category}', [SubCategoryController::class, 'toggleStatus'])->name('sub-category.toggle_status')->middleware(['permission:product_category','permission:product_category_edit']);

    // Product
    Route::match(['get', 'post'], 'product/compress-images', [ImageCompressionController::class, 'products'])
        ->name('product.compress-images')
        ->middleware(['permission:product', 'permission:product_edit']);
    Route::get('product/{product}/branches', [ProductController::class, 'branches'])->name('product.branches')->middleware(['permission:product','permission:product_edit']);
    Route::put('product/{product}/branches', [ProductController::class, 'updateBranches'])->name('product.branches.update')->middleware(['permission:product','permission:product_edit']);
    Route::resource('product', ProductController::class)->middleware('permission:product')->except('show')->middlewareFor(['create','store'],'permission:product_create')->middlewareFor(['edit','update'],'permission:product_edit')->middlewareFor('destroy','permission:product_delete');
    Route::get('product-datatable', [ProductController::class, 'dataTable'])->name('product.datatable')->middleware('permission:product');
    Route::get('product-by-category', [ProductController::class, 'getProductsByCategory'])->name('product.by_category')->middleware('permission:product');

    // Price Book
    Route::get('price-book', [PriceBookController::class, 'index'])->name('price_book.index')->middleware('permission:price_book');
    Route::get('price-book-datatable', [PriceBookController::class, 'dataTable'])->name('price_book.datatable')->middleware('permission:price_book');
    Route::post('price-book-update', [PriceBookController::class, 'update'])->name('price_book.update')->middleware(['permission:price_book','permission:price_book_edit']);

    // Settings Reports
    Route::middleware('permission:settings_report')->group(function () {
        Route::get('report/brand', [ReportController::class, 'brandReport'])->name('report.brand')->middleware('permission:report_brand');
        Route::get('report/category', [ReportController::class, 'categoryReport'])->name('report.category')->middleware('permission:report_category');
        Route::get('report/sub-category', [ReportController::class, 'subCategoryReport'])->name('report.sub_category')->middleware('permission:report_sub_category');
        Route::get('report/product', [ReportController::class, 'productReport'])->name('report.product')->middleware('permission:report_product');
        Route::get('report/price-book', [ReportController::class, 'priceBookReport'])->name('report.price_book')->middleware('permission:report_price_book_history');
        Route::post('report/price-book/print', [ReportController::class, 'priceBookPrint'])->name('report.price_book.print')->middleware('permission:report_price_book_history');
        Route::get('report/price-book-history', [ReportController::class, 'priceBookHistoryReport'])->name('report.price_book_history')->middleware('permission:report_price_book_history');
    });
});





Route::get('notification', [NotificationController::class,'notification'])->name('notification');
Route::get('notification-datatable', [NotificationController::class,'datatable'])->name('notification.datatable');
Route::get('notification/mark-read', [NotificationController::class,'markRead'])->name('notification_mark_read');
Route::get('notification/{id}/read', [NotificationController::class,'readAndRedirect'])->name('notification.read');
Route::get('notification/scroll-data', [NotificationController::class,'scrollData'])->name('notification_scroll_data');

// Location Settings (Dynamic CRUD for Divisions, Districts, Upazilas, Pourashavas, Unions, Villages)
Route::group(['prefix' => 'locations/{type}', 'as' => 'locations.', 'controller' => \App\Http\Controllers\Settings\LocationController::class, 'middleware' => ['permission:settings', 'permission:location_setup']], function() {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'dataTable')->name('datatable');
    Route::get('/create', 'create')->name('create')->middleware('permission:location_setup_create');
    Route::post('/', 'store')->name('store')->middleware('permission:location_setup_create');
    Route::get('/{id}/edit', 'edit')->name('edit')->middleware('permission:location_setup_edit');
    Route::put('/{id}', 'update')->name('update')->middleware('permission:location_setup_edit');
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware('permission:location_setup_delete');
});

// AJAX helper — fetch unions by upazila (for dynamic filter in Villages)
Route::get('locations-unions-by-upazila', [\App\Http\Controllers\Settings\LocationController::class, 'unionsByUpazila'])->name('locations.unions_by_upazila')->middleware(['permission:settings','permission:location_setup']);
