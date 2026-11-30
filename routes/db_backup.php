<?php

use App\Http\Controllers\DatabaseBackupController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;


Route::resource('database-backups',DatabaseBackupController::class)->only(['index', 'create', 'destroy'])->middleware('role_check:Admin');
Route::get('database-backups-datatable', [DatabaseBackupController::class, 'dataTable'])->name('database-backups.datatable')->middleware('role_check:Admin');
