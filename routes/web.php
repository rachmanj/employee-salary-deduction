<?php

use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\SyncController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeductionCategoryController;
use App\Http\Controllers\DeductionController;
use App\Http\Controllers\DeductionReportController;
use App\Http\Controllers\PayrollReportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/deductions/export', [DeductionController::class, 'export'])
        ->middleware('permission:deductions.view')
        ->name('deductions.export');

    Route::get('/deductions/import', [DeductionController::class, 'importForm'])
        ->middleware('permission:deductions.manage')
        ->name('deductions.import');

    Route::post('/deductions/import/preview', [DeductionController::class, 'importPreview'])
        ->middleware('permission:deductions.manage')
        ->name('deductions.import.preview');

    Route::post('/deductions/import', [DeductionController::class, 'importStore'])
        ->middleware('permission:deductions.manage')
        ->name('deductions.import.store');

    Route::get('/deductions/imports', [DeductionController::class, 'importsIndex'])
        ->middleware('permission:deductions.view')
        ->name('deductions.imports.index');

    Route::delete('/deductions/imports/{deductionImport}', [DeductionController::class, 'undo'])
        ->middleware('permission:deductions.manage')
        ->name('deductions.imports.undo');

    Route::get('/employees/{nik}/deductions', [DeductionController::class, 'byEmployee'])
        ->middleware('permission:deductions.view')
        ->name('employees.deductions');

    Route::get('/deductions', [DeductionController::class, 'index'])
        ->middleware('permission:deductions.view')
        ->name('deductions.index');

    Route::post('/deductions', [DeductionController::class, 'store'])
        ->middleware('permission:deductions.manage')
        ->name('deductions.store');

    Route::put('/deductions/{deduction}', [DeductionController::class, 'update'])
        ->middleware('permission:deductions.manage')
        ->name('deductions.update');

    Route::delete('/deductions/{deduction}', [DeductionController::class, 'destroy'])
        ->middleware('permission:deductions.manage')
        ->name('deductions.destroy');

    Route::prefix('deductions/categories')->name('deduction-categories.')->group(function () {
        Route::get('/', [DeductionCategoryController::class, 'index'])
            ->middleware('permission:deductions.view')
            ->name('index');
        Route::post('/', [DeductionCategoryController::class, 'store'])
            ->middleware('permission:deductions.manage')
            ->name('store');
        Route::put('/{deductionCategory}', [DeductionCategoryController::class, 'update'])
            ->middleware('permission:deductions.manage')
            ->name('update');
        Route::delete('/{deductionCategory}', [DeductionCategoryController::class, 'destroy'])
            ->middleware('permission:deductions.manage')
            ->name('destroy');
    });

    Route::get('/deduction-reports', [DeductionReportController::class, 'index'])
        ->middleware('permission:deductions.view')
        ->name('deduction-reports.index');

    Route::post('/deduction-reports', [DeductionReportController::class, 'store'])
        ->middleware('permission:deductions.manage')
        ->name('deduction-reports.store');

    Route::get('/deduction-reports/{deductionReport}/download', [DeductionReportController::class, 'download'])
        ->middleware('permission:deductions.view')
        ->name('deduction-reports.download');

    Route::post('/deduction-reports/{deductionReport}/lock', [DeductionReportController::class, 'lock'])
        ->middleware('permission:deductions.manage')
        ->name('deduction-reports.lock');

    Route::post('/deduction-reports/{deductionReport}/unlock', [DeductionReportController::class, 'unlock'])
        ->middleware('permission:deductions.manage')
        ->name('deduction-reports.unlock');

    Route::delete('/deduction-reports/{deductionReport}/file', [DeductionReportController::class, 'destroyFile'])
        ->middleware('permission:deductions.manage')
        ->name('deduction-reports.destroy-file');

    Route::delete('/deduction-reports/{deductionReport}', [DeductionReportController::class, 'destroy'])
        ->middleware('permission:deductions.manage')
        ->name('deduction-reports.destroy');

    Route::get('/payroll-reports', [PayrollReportController::class, 'index'])
        ->middleware('permission:payroll.view')
        ->name('payroll-reports.index');

    Route::get('/payroll-reports/upload', [PayrollReportController::class, 'create'])
        ->middleware('permission:payroll.manage')
        ->name('payroll-reports.create');

    Route::post('/payroll-reports/preview', [PayrollReportController::class, 'preview'])
        ->middleware('permission:payroll.manage')
        ->name('payroll-reports.preview');

    Route::post('/payroll-reports', [PayrollReportController::class, 'store'])
        ->middleware('permission:payroll.manage')
        ->name('payroll-reports.store');

    Route::get('/payroll-reports/{payrollReport}', [PayrollReportController::class, 'show'])
        ->middleware('permission:payroll.view')
        ->name('payroll-reports.show');

    Route::delete('/payroll-reports/{payrollReport}', [PayrollReportController::class, 'destroy'])
        ->middleware('permission:payroll.manage')
        ->name('payroll-reports.destroy');

    Route::middleware('permission:admin.sync')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/sync', [SyncController::class, 'index'])->name('sync.index');
        Route::post('/sync', [SyncController::class, 'store'])->name('sync.store');
    });

    Route::middleware('permission:admin.api-keys')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
        Route::post('/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
        Route::patch('/api-keys/{apiKey}', [ApiKeyController::class, 'update'])->name('api-keys.update');
        Route::delete('/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('api-keys.destroy');
    });

    Route::middleware('permission:admin.users')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
