<?php

use App\Http\Controllers\Reports\ReportExportController;
use App\Http\Controllers\Scanner\ScannerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('filament.admin.auth.login'))->name('home');

Route::get('/admin/reports/export/{report}', ReportExportController::class)
    ->middleware('auth')
    ->name('reports.export');

Route::prefix('scanner')
    ->name('scanner.')
    ->controller(ScannerController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');

        Route::post('/pair', 'pair')
            ->middleware('throttle:scanner-pairing')
            ->name('pair');

        Route::post('/unpair', 'unpair')
            ->middleware('scanner.device')
            ->name('unpair');

        Route::post('/scan', 'scan')
            ->middleware(['scanner.device', 'throttle:scanner-scan'])
            ->name('scan');
    });
