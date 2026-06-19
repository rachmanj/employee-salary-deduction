<?php

namespace App\Http\Controllers;

use App\Models\PayrollReport;
use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $month = $request->input('month') ? (int) $request->input('month') : null;
        $projectCodes = $request->input('projects', []);

        $reports = PayrollReport::query()
            ->where('period_year', $year)
            ->with('lines')
            ->orderBy('period_month')
            ->get();

        $monthlyByMonth = $reports->mapWithKeys(function ($report) {
            $total = $report->lines->sum('total');

            return [
                $report->period_month => [
                    'month' => $report->period_month,
                    'label' => date('M', mktime(0, 0, 0, $report->period_month, 1)),
                    'total' => (float) $total,
                ],
            ];
        });

        $monthlyTotals = collect(range(1, 12))->map(function (int $monthNumber) use ($monthlyByMonth) {
            return $monthlyByMonth->get($monthNumber, [
                'month' => $monthNumber,
                'label' => date('M', mktime(0, 0, 0, $monthNumber, 1)),
                'total' => 0.0,
            ]);
        });

        $trackedProjectCodes = $reports
            ->flatMap(fn ($report) => $report->lines->pluck('project_code'))
            ->unique()
            ->sort()
            ->values();

        if (! empty($projectCodes)) {
            $trackedProjectCodes = $trackedProjectCodes->intersect($projectCodes)->values();
        }

        $projectMonthlyTotals = collect(range(1, 12))->map(function (int $monthNumber) use ($reports, $trackedProjectCodes, $monthlyByMonth) {
            $report = $reports->firstWhere('period_month', $monthNumber);
            $row = $monthlyByMonth->get($monthNumber, [
                'month' => $monthNumber,
                'label' => date('M', mktime(0, 0, 0, $monthNumber, 1)),
                'total' => 0.0,
            ]);

            foreach ($trackedProjectCodes as $projectCode) {
                $row[$projectCode] = $report
                    ? (float) $report->lines->where('project_code', $projectCode)->sum('total')
                    : 0.0;
            }

            return $row;
        });

        $projectMonthlyEmployeeCounts = collect(range(1, 12))->map(function (int $monthNumber) use ($reports, $trackedProjectCodes) {
            $report = $reports->firstWhere('period_month', $monthNumber);
            $row = [
                'month' => $monthNumber,
                'label' => date('M', mktime(0, 0, 0, $monthNumber, 1)),
                'total' => $report ? (int) $report->lines->sum('employee_count') : 0,
            ];

            foreach ($trackedProjectCodes as $projectCode) {
                $row[$projectCode] = $report
                    ? (int) $report->lines->where('project_code', $projectCode)->sum('employee_count')
                    : 0;
            }

            return $row;
        });

        $selectedReport = $month
            ? $reports->firstWhere('period_month', $month)
            : $reports->sortByDesc('period_month')->first();

        $projectBreakdown = collect();
        if ($selectedReport) {
            $lines = $selectedReport->lines;
            if (! empty($projectCodes)) {
                $lines = $lines->whereIn('project_code', $projectCodes);
            }
            $projectBreakdown = $lines->groupBy('project_code')->map(function ($items, $code) {
                $salarySum = (float) $items->sum('salary');
                $totalSum = (float) $items->sum('total');

                return [
                    'project_code' => $code,
                    'total' => $totalSum,
                    'salary' => $salarySum ?: $totalSum,
                    'employee_count' => (int) $items->sum('employee_count'),
                ];
            })->values();
        }

        $selectedMonthNumber = $month ?? ($selectedReport?->period_month);
        $selectedMonthEmployeeCount = $selectedMonthNumber
            ? (int) ($projectMonthlyEmployeeCounts->firstWhere('month', $selectedMonthNumber)['total'] ?? 0)
            : 0;
        $selectedMonthTotal = $selectedMonthNumber
            ? (float) ($monthlyTotals->firstWhere('month', $selectedMonthNumber)['total'] ?? 0)
            : 0;

        $ytdTotal = $monthlyTotals->sum('total');

        return Inertia::render('Dashboard', [
            'year' => $year,
            'month' => $month ?? ($selectedReport?->period_month),
            'monthlyTotals' => $monthlyTotals,
            'projectMonthlyTotals' => $projectMonthlyTotals,
            'projectMonthlyEmployeeCounts' => $projectMonthlyEmployeeCounts,
            'trackedProjectCodes' => $trackedProjectCodes,
            'projectBreakdown' => $projectBreakdown,
            'projects' => Project::orderBy('project_code')->get(['project_code', 'project_name']),
            'stats' => [
                'selectedMonthTotal' => $selectedMonthTotal,
                'ytdTotal' => $ytdTotal,
                'selectedMonthEmployeeCount' => $selectedMonthEmployeeCount,
                'projectCount' => Project::count(),
                'reportCount' => $reports->count(),
            ],
            'selectedReport' => $selectedReport ? [
                'id' => $selectedReport->id,
                'period_month' => $selectedReport->period_month,
                'period_year' => $selectedReport->period_year,
                'lines' => $selectedReport->lines->values(),
            ] : null,
        ]);
    }
}
