<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SmsManagement\SmsDashboardController;
use App\Http\Controllers\SmsManagement\SmsGatewayController;
use App\Http\Controllers\SmsManagement\SmsTemplateController;
use App\Http\Controllers\SmsManagement\SmsLogController;
use App\Http\Controllers\SmsManagement\SmsCampaignController;

Route::middleware(['auth'])->prefix('sms-management')->name('sms_management.')->group(function () {
    
    // Dashboard
    Route::get('/', [SmsDashboardController::class, 'index'])->name('dashboard')->middleware('permission:sms_dashboard');

    // Gateways
    Route::get('/gateways', [SmsGatewayController::class, 'index'])->middleware('permission:sms_gateways')->name('gateways.index');
    Route::post('/gateways', [SmsGatewayController::class, 'store'])->middleware('permission:sms_gateways')->name('gateways.store');
    Route::put('/gateways/{gateway}', [SmsGatewayController::class, 'update'])->middleware('permission:sms_gateways')->name('gateways.update');
    Route::post('/gateways/{gateway}/make-active', [SmsGatewayController::class, 'makeActive'])->middleware('permission:sms_gateways')->name('gateways.make_active');
    
    // Templates
    Route::get('/templates', [SmsTemplateController::class, 'index'])->name('templates.index')->middleware('permission:sms_templates');
    Route::post('/templates', [SmsTemplateController::class, 'store'])->name('templates.store')->middleware('permission:sms_templates');
    Route::put('/templates/{template}', [SmsTemplateController::class, 'update'])->name('templates.update')->middleware('permission:sms_templates');
    Route::post('/templates/{template}/toggle-status', [SmsTemplateController::class, 'toggleStatus'])->name('templates.toggle_status')->middleware('permission:sms_templates');

    // Logs
    Route::get('/logs', [SmsLogController::class, 'index'])->name('logs.index')->middleware('permission:sms_logs');
    Route::get('/logs/data', [SmsLogController::class, 'dataTable'])->name('logs.data')->middleware('permission:sms_logs');

    // Campaign (Bulk SMS)
    Route::get('/campaign', [SmsCampaignController::class, 'index'])->name('campaign.index')->middleware('permission:sms_campaign');
    Route::post('/campaign/send', [SmsCampaignController::class, 'sendBulk'])->name('campaign.send')->middleware('permission:sms_campaign');

});
