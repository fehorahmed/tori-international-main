<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShomriddhiDps\DpsDashboardController;
use App\Http\Controllers\ShomriddhiDps\DpsSchemeController;
use App\Http\Controllers\ShomriddhiDps\DpsAccountController;
use App\Http\Controllers\ShomriddhiDps\DpsTransactionController;
use App\Http\Controllers\ShomriddhiDps\ReportController;

Route::prefix('shomriddhi-dps')->name('shomriddhi-dps.')->middleware('permission:shomriddhi_dps')->group(function () {

    Route::middleware('permission:shomriddhi_dps_dashboard')->group(function () {
        Route::get('/', [DpsDashboardController::class, 'index'])->name('dashboard');
    });

    // Scheme Management
    Route::middleware('permission:shomriddhi_dps_schemes')->group(function () {
        Route::get('schemes/datatable', [DpsSchemeController::class, 'dataTable'])->name('schemes.datatable');
        Route::resource('schemes', DpsSchemeController::class)->except(['show'])
            ->middlewareFor(['create', 'store'], 'permission:shomriddhi_dps_scheme_create')
            ->middlewareFor(['edit', 'update'], 'permission:shomriddhi_dps_scheme_edit')
            ->middlewareFor('destroy', 'permission:shomriddhi_dps_scheme_delete');
        Route::post('schemes/{scheme}/toggle-status', [DpsSchemeController::class, 'toggleStatus'])->name('schemes.toggle_status')->middleware('permission:shomriddhi_dps_scheme_edit');
    });

    // Accounts Management
    Route::middleware('permission:shomriddhi_dps_accounts')->group(function () {
        Route::get('accounts/datatable', [DpsAccountController::class, 'dataTable'])->name('accounts.datatable');
        Route::resource('accounts', DpsAccountController::class)
            ->middlewareFor('show', 'permission:shomriddhi_dps_account_view')
            ->middlewareFor(['create', 'store'], 'permission:shomriddhi_dps_account_create')
            ->middlewareFor(['edit', 'update'], 'permission:shomriddhi_dps_account_edit')
            ->middlewareFor('destroy', 'permission:shomriddhi_dps_account_delete');
        Route::post('accounts/{account}/approve', [DpsAccountController::class, 'approve'])->name('accounts.approve')->middleware('permission:shomriddhi_dps_account_approve');
        Route::get('accounts/{account}/installment-data', [DpsAccountController::class, 'installmentData'])->name('accounts.installment_data')->middleware('permission:shomriddhi_dps_account_pay_installment');
        Route::get('accounts/{account}/encash-data', [DpsAccountController::class, 'encashData'])->name('accounts.encash_data')->middleware('permission:shomriddhi_dps_account_encash');
        Route::post('accounts/{account}/encash', [DpsAccountController::class, 'encash'])->name('accounts.encash')->middleware('permission:shomriddhi_dps_account_encash');
    });

    // Installment Payment / Transactions
    // (We will use accounts permission for paying installment, but ideally a transaction permission)
    Route::middleware('permission:shomriddhi_dps_accounts')->group(function () {
        Route::get('transactions/datatable', [DpsTransactionController::class, 'dataTable'])->name('transactions.datatable');
        Route::get('transactions', [DpsTransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/collect', [DpsTransactionController::class, 'create'])->name('transactions.create')->middleware('permission:shomriddhi_dps_account_pay_installment');
        Route::post('transactions/{transaction}/approve', [DpsTransactionController::class, 'approve'])->name('transactions.approve')->middleware('permission:shomriddhi_dps_account_approve');
        Route::get('transactions/{transaction}/print-voucher', [DpsTransactionController::class, 'printVoucher'])->name('transactions.print_voucher');
        Route::post('accounts/{account}/pay-installment', [DpsTransactionController::class, 'payInstallment'])->name('accounts.pay_installment')->middleware('permission:shomriddhi_dps_account_pay_installment');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->middleware('permission:shomriddhi_dps_reports')->group(function () {
        Route::get('active-accounts', [ReportController::class, 'activeAccounts'])->name('active-accounts')->middleware('permission:shomriddhi_dps_active_accounts_report');
        Route::get('matured-accounts', [ReportController::class, 'maturedAccounts'])->name('matured-accounts')->middleware('permission:shomriddhi_dps_matured_accounts_report');
        Route::get('closed-accounts', [ReportController::class, 'closedAccounts'])->name('closed-accounts')->middleware('permission:shomriddhi_dps_closed_accounts_report');
        Route::get('defaulted-accounts', [ReportController::class, 'defaultedAccounts'])->name('defaulted-accounts')->middleware('permission:shomriddhi_dps_defaulted_accounts_report');
        Route::get('transaction', [ReportController::class, 'transaction'])->name('transaction')->middleware('permission:shomriddhi_dps_transaction_report');
        Route::get('ledger', [ReportController::class, 'ledger'])->name('ledger')->middleware('permission:shomriddhi_dps_ledger_report');
        Route::get('scheme-summary', [ReportController::class, 'schemeSummary'])->name('scheme-summary')->middleware('permission:shomriddhi_dps_scheme_summary_report');
    });
});
