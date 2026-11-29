<?php

use App\Http\Controllers\OfficeManagement\NoticeController;
use App\Http\Controllers\OfficeManagement\MeetingSummaryController;
use App\Http\Controllers\OfficeManagement\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['check_head_office','permission:office_management'])->group(function () {
    Route::get('office-management/dashboard', [DashboardController::class, 'index'])->name('office_management.dashboard');
    Route::resource('notices', NoticeController::class)->middleware('permission:notice_management')->middlewareFor('show','permission:notice_view')->middlewareFor(['create','store'],'permission:notice_create')->middlewareFor(['edit','update'],'permission:notice_edit')->middlewareFor('destroy','permission:notice_delete');
    Route::get('notices-datatable', [NoticeController::class, 'dataTable'])->name('notices.datatable')->middleware('permission:notice_management');

    Route::resource('meetings', MeetingSummaryController::class)->middleware('permission:meeting_management')->middlewareFor('show','permission:meeting_view')->middlewareFor(['create','store'],'permission:meeting_create')->middlewareFor(['edit','update'],'permission:meeting_edit')->middlewareFor('destroy','permission:meeting_delete');
    Route::get('meetings-datatable', [MeetingSummaryController::class, 'dataTable'])->name('meetings.datatable')->middleware('permission:meeting_management');
});
