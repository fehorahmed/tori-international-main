<?php


use App\Http\Controllers\Payroll\SalaryProcessController;
use App\Http\Controllers\Payroll\SalaryReportController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;



Route::middleware(['permission:payroll'])->group(function () {
    Route::get('payroll-dashboard', [\App\Http\Controllers\Payroll\DashboardController::class, 'index'])->name('payroll.dashboard');

    Route::post('salary-processes/preview', [SalaryProcessController::class, 'preview'])->name('salary-processes.preview')->middleware('permission:salary_process');
    Route::post('salary-processes/disburse', [SalaryProcessController::class, 'disburseSelected'])->name('salary-processes.disburse')->middleware('permission:salary_process_item_edit');
    Route::resource('salary-processes', SalaryProcessController::class)->only(['index','create','store','destroy'])
        ->middlewareFor('index', 'permission:salary_process_lists')
        ->middlewareFor(['create','store'], 'permission:salary_process')
        ->middlewareFor('destroy', 'permission:salary_process_delete');

    // Salary Structures
    Route::get('salary-structures/datatable', [\App\Http\Controllers\Payroll\SalaryStructureController::class, 'dataTable'])->name('salary-structures.datatable')->middleware('permission:salary_structures');
    Route::post('salary-structures/status/{salary_structure}', [\App\Http\Controllers\Payroll\SalaryStructureController::class, 'status'])->name('salary-structures.status')->middleware('permission:salary_structures')->middleware('permission:salary_structure_edit');
    Route::resource('salary-structures', \App\Http\Controllers\Payroll\SalaryStructureController::class)->only(['index','create','store','edit','update'])->middleware('permission:salary_structures')->middlewareFor(['create','store'],'permission:salary_structure_create')->middlewareFor(['edit','update'],'permission:salary_structure_edit');

    // Employee Advance Summary
    Route::get('employee-advances/datatable', [\App\Http\Controllers\Payroll\EmployeeAdvanceController::class, 'dataTable'])->name('employee-advances.datatable')->middleware('permission:employee_advances');
    
    // Employee Advance Requests
    Route::get('employee-advances/requests', [\App\Http\Controllers\Payroll\EmployeeAdvanceController::class, 'requests'])->name('employee-advances.requests')->middleware('permission:employee_advances');
    Route::get('employee-advances/requests-datatable', [\App\Http\Controllers\Payroll\EmployeeAdvanceController::class, 'requestsDataTable'])->name('employee-advances.requests-datatable')->middleware('permission:employee_advances');
    
    Route::post('employee-advances/{employee_advance}/approve', [\App\Http\Controllers\Payroll\EmployeeAdvanceController::class, 'approve'])->name('employee-advances.approve')->middleware('permission:employee_advances')->middleware('permission:employee_advance_approve');
    Route::post('employee-advances/{employee_advance}/reject', [\App\Http\Controllers\Payroll\EmployeeAdvanceController::class, 'reject'])->name('employee-advances.reject')->middleware('permission:employee_advances')->middleware('permission:employee_advance_reject');
    Route::delete('employee-advances/{employee_advance}', [\App\Http\Controllers\Payroll\EmployeeAdvanceController::class, 'destroy'])->name('employee-advances.destroy')->middleware(['permission:employee_advances', 'permission:employee_advance_delete']);
    Route::resource('employee-advances', \App\Http\Controllers\Payroll\EmployeeAdvanceController::class)->only(['index','create','store'])->middleware('permission:employee_advances')->middlewareFor(['create','store'],'permission:employee_advance_create');

    Route::get('salary-processes/item-edit/{salary_process_item}', [SalaryProcessController::class, 'salaryItemEdit'])->name('salary-processes.item_edit')->middleware('permission:salary_process_item_edit');
    Route::get('salary-processes/item-view/{salary_process_item}', [SalaryProcessController::class, 'salaryItemView'])->name('salary-processes.item_view')->middleware('permission:salary_process_items');
    Route::get('salary-processes/item-history/{salary_process_item}', [SalaryProcessController::class, 'salaryItemHistory'])->name('salary-processes.item_history')->middleware('permission:salary_process_items');
    Route::post('salary-processes/item-update/{salary_process_item}', [SalaryProcessController::class, 'salaryItemUpdate'])->name('salary-processes.item_update')->middleware('permission:salary_process_item_edit');

    Route::get('salary-processes-datatable', [SalaryProcessController::class, 'dataTable'])->name('salary-processes.datatable')->middleware('permission:salary_process_lists');
    Route::get('salary-processes-details/{salary_process?}', [SalaryProcessController::class, 'details'])->name('salary-processes.details')->middleware('permission:salary_process_items');
    Route::get('salary-processes-details-datatable/{salary_process?}', [SalaryProcessController::class, 'detailsDataTable'])->name('salary-processes.details.datatable')->middleware('permission:salary_process_items');
    Route::delete('salary-processes-details-destroy/{salary_process_item}', [SalaryProcessController::class, 'detailsItemDestroy'])->name('salary-processes.details.destroy')->middleware('permission:salary_process_item_delete');

    Route::middleware(['permission:payroll_reports'])->group(function () {
        Route::get('report/salary-sheet', [SalaryReportController::class, 'salarySheet'])->name('report.salary-sheet')->middleware('permission:salary_sheet');
        Route::get('report/employee-advance', [SalaryReportController::class, 'employeeAdvanceReport'])->name('report.employee-advance')->middleware('permission:employee_advances');
    });
});
