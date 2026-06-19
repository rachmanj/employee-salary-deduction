<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PayrollReport;
use Illuminate\Http\Request;

class PayrollReportApiController extends Controller
{
    public function index(Request $request)
    {
        $reports = PayrollReport::query()
            ->when($request->year, fn ($q) => $q->where('period_year', $request->year))
            ->when($request->month, fn ($q) => $q->where('period_month', $request->month))
            ->latest('uploaded_at')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $reports,
            'meta' => [
                'year' => $request->integer('year') ?: null,
                'month' => $request->integer('month') ?: null,
            ],
        ]);
    }

    public function lines(PayrollReport $payrollReport)
    {
        return response()->json([
            'status' => 'success',
            'data' => $payrollReport->lines,
            'meta' => [
                'report_id' => $payrollReport->id,
                'period_month' => $payrollReport->period_month,
                'period_year' => $payrollReport->period_year,
            ],
        ]);
    }

    public function summary(Request $request)
    {
        $year = (int) $request->input('year', now()->year);

        $reports = PayrollReport::query()
            ->where('period_year', $year)
            ->with('lines')
            ->get();

        $monthly = $reports->map(function ($report) {
            return [
                'month' => $report->period_month,
                'total' => (float) $report->lines->sum('total'),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => [
                'year' => $year,
                'monthly' => $monthly,
                'ytd_total' => $monthly->sum('total'),
            ],
        ]);
    }
}
