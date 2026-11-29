<?php

use App\Http\Controllers\ReturnsManagement\SalesReturnController;
use App\Http\Controllers\ReturnsManagement\PurchaseReturnController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReturnsManagement\DashboardController;
use App\Http\Controllers\ReturnsManagement\ReportController;
use App\Http\Controllers\ReturnsManagement\DefectStockController;

Route::prefix('returns-management')->name('returns-management.')->middleware('permission:returns_management')->group(function () {
    // Dashboard
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Sales Returns
    Route::get('sales-returns/get-customer-invoices', [SalesReturnController::class, 'getCustomerInvoices'])->name('sales-returns.get-customer-invoices')->middleware('permission:sales_return')->middleware('permission:sales_return_create')->middleware('permission:sales_return_approve');
    Route::get('sales-returns/get-invoice-items', [SalesReturnController::class, 'getInvoiceItems'])->name('sales-returns.get-invoice-items')->middleware('permission:sales_return')->middleware('permission:sales_return_create')->middleware('permission:sales_return_approve');
    Route::get('sales-returns/datatable', [SalesReturnController::class, 'dataTable'])->name('sales-returns.datatable')->middleware('permission:sales_return');
    Route::resource('sales-returns', SalesReturnController::class)->only(['index', 'create', 'store', 'show', 'destroy'])->middleware('permission:sales_return')->middlewareFor(['create', 'store'], ['permission:sales_return_create', 'permission:sales_return_approve'])->middlewareFor('destroy', 'permission:sales_return_delete');

    // Purchase Returns 
    Route::get('purchase-returns/get-supplier-orders', [PurchaseReturnController::class, 'getSupplierOrders'])->name('getSupplierOrders')->middleware('permission:purchase_return')->middleware('permission:purchase_return_create')->middleware('permission:purchase_return_approve');
    Route::get('purchase-returns/get-order-items', [PurchaseReturnController::class, 'getOrderItems'])->name('getOrderItems')->middleware('permission:purchase_return')->middleware('permission:purchase_return_create')->middleware('permission:purchase_return_approve');
    Route::get('purchase-returns/datatable', [PurchaseReturnController::class, 'dataTable'])->name('purchase-returns.datatable')->middleware('permission:purchase_return');
    Route::resource('purchase-returns', PurchaseReturnController::class)->only(['index', 'create', 'store', 'show', 'destroy'])->middleware('permission:purchase_return')->middlewareFor(['create', 'store'], ['permission:purchase_return_create', 'permission:purchase_return_approve'])->middlewareFor('destroy', 'permission:purchase_return_delete');

    // Defect Stock
    Route::get('defect-stock/datatable', [DefectStockController::class, 'dataTable'])->name('defect-stock.datatable')->middleware('permission:sales_return')->middleware('permission:purchase_return');
    Route::get('defect-stock/details', [DefectStockController::class, 'details'])->name('defect-stock.details')->middleware('permission:sales_return')->middleware('permission:purchase_return');
    Route::get('defect-stock', [DefectStockController::class, 'index'])->name('defect-stock.index')->middleware('permission:sales_return')->middleware('permission:purchase_return');

    // Reports
    Route::get('reports/sales-returns', [ReportController::class, 'salesReturnReport'])->name('report.sales_returns')->middleware('permission:sales_return');
    Route::get('reports/purchase-returns', [ReportController::class, 'purchaseReturnReport'])->name('report.purchase_returns')->middleware('permission:purchase_return');
    Route::get('reports/defect-stock', [ReportController::class, 'defectStockReport'])->name('report.defect_stock')->middleware('permission:sales_return')->middleware('permission:purchase_return');
    Route::get('reports/return-summary', [ReportController::class, 'returnSummaryReport'])->name('report.return_summary')->middleware('permission:sales_return')->middleware('permission:purchase_return');
});
