<?php

use App\Http\Controllers\Api\V1\DeductionApiController;
use App\Http\Controllers\Api\V1\PayrollReportApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('auth.apikey')->group(function () {
    Route::get('/employees/{nik}/deductions', [DeductionApiController::class, 'index']);
    Route::get('/employees/{nik}/deductions/{deduction}', [DeductionApiController::class, 'show']);

    Route::get('/payroll-reports', [PayrollReportApiController::class, 'index']);
    Route::get('/payroll-reports/summary', [PayrollReportApiController::class, 'summary']);
    Route::get('/payroll-reports/{payrollReport}/lines', [PayrollReportApiController::class, 'lines']);
});
