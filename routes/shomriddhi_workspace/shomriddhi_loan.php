<?php

use App\Http\Controllers\ShomriddhiLoan\LoanAccountController;
use App\Http\Controllers\ShomriddhiLoan\LoanDashboardController;
use App\Http\Controllers\ShomriddhiLoan\LoanTransactionController;
use App\Http\Controllers\ShomriddhiLoan\ReportController;
use App\Http\Controllers\ShomriddhiLoan\LoanRescheduleController;
use App\Http\Controllers\ShomriddhiLoan\ProductLoanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'permission:shomriddhi_loan'])->prefix('admin/shomriddhi-loan')->name('shomriddhi-loan.')->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [LoanDashboardController::class, 'index'])->name('dashboard')->middleware('permission:shomriddhi_loan_dashboard');
    
    // Loan Accounts
    Route::get('accounts/datatable', [LoanAccountController::class, 'dataTable'])->name('accounts.datatable')->middleware('permission:shomriddhi_loan_accounts');
    // Only register implemented operations; edit/update/delete are not implemented.
    Route::resource('accounts', LoanAccountController::class)->only(['index', 'create', 'store', 'show'])
        ->middleware('permission:shomriddhi_loan_accounts')
        ->middlewareFor(['create', 'store'], 'permission:shomriddhi_loan_account_create')
        ->middlewareFor('show', 'permission:shomriddhi_loan_account_view');
    Route::post('accounts/{id}/approve', [LoanAccountController::class, 'approve'])->name('accounts.approve')->middleware('permission:shomriddhi_loan_accounts')->middleware('permission:shomriddhi_loan_account_approve');
    
    // Loan Collections / Transactions
    Route::get('collections/datatable', [LoanTransactionController::class, 'dataTable'])->name('collections.datatable')->middleware('permission:shomriddhi_loan_collections')->middleware('permission:shomriddhi_loan_collection_history');
    Route::get('collections/create/{account_id?}', [LoanTransactionController::class, 'create'])->name('collections.create')->middleware('permission:shomriddhi_loan_collections')->middleware('permission:shomriddhi_loan_collection_create');
    Route::post('collections/store', [LoanTransactionController::class, 'store'])->name('collections.store')->middleware('permission:shomriddhi_loan_collections')->middleware('permission:shomriddhi_loan_collection_create');
    Route::get('collections/history', [LoanTransactionController::class, 'index'])->name('collections.index')->middleware('permission:shomriddhi_loan_collections')->middleware('permission:shomriddhi_loan_collection_history');

    // Reports
    Route::get('reports/loan-ledger', [ReportController::class, 'loanLedger'])->name('reports.loan_ledger')->middleware('permission:shomriddhi_loan_reports')->middleware('permission:shomriddhi_loan_ledger_report');
    Route::get('reports/collection-summary', [ReportController::class, 'collectionSummary'])->name('reports.collection_summary')->middleware('permission:shomriddhi_loan_reports')->middleware('permission:shomriddhi_loan_collection_summary_report');
    Route::get('reports/overdue-installments', [ReportController::class, 'overdueInstallments'])->name('reports.overdue_installments')->middleware('permission:shomriddhi_loan_reports')->middleware('permission:shomriddhi_loan_overdue_report');

    // Reschedule / Holiday Shift
    Route::get('reschedule', [LoanRescheduleController::class, 'index'])->name('reschedule.index')->middleware('permission:shomriddhi_loan_reschedule');
    Route::post('reschedule/process', [LoanRescheduleController::class, 'process'])->name('reschedule.process')->middleware('permission:shomriddhi_loan_reschedule');

    // EMI Sales (Migrated from Sales) -> Now Product Loan
    Route::middleware('permission:product_loans')->group(function () {
        Route::get('product-loans/datatable', [ProductLoanController::class, 'dataTable'])->name('product-loans.datatable');
        Route::get('product-loans/{emi_sale}/print', [ProductLoanController::class, 'printInvoice'])->name('product-loans.print');
        Route::resource('product-loans', ProductLoanController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
            ->parameters(['product-loans' => 'emi_sale'])
            ->middlewareFor(['create', 'store'], 'permission:product_loans_create')
            ->middlewareFor(['edit', 'update'], 'permission:product_loans_edit');
    });

});
