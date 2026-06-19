<?php

namespace App\Http\Controllers;

use App\Exports\DeductionPivotExport;
use App\Models\Deduction;
use App\Models\DeductionInstallmentLog;
use App\Models\DeductionReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class DeductionReportController extends Controller
{
    public function index()
    {
        return Inertia::render('Deductions/Reports', [
            'reports' => DeductionReport::query()
                ->with(['generator', 'locker'])
                ->orderByDesc('period_year')
                ->orderByDesc('period_month')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'period_month' => 'required|integer|min:1|max:12',
            'period_year' => 'required|integer|min:2000|max:2100',
        ]);

        $existing = DeductionReport::query()
            ->where('period_month', $validated['period_month'])
            ->where('period_year', $validated['period_year'])
            ->first();

        if ($existing?->isLocked()) {
            abort(403, 'This report is locked and cannot be regenerated.');
        }

        $filePath = sprintf(
            'deduction-reports/%d-%02d.xlsx',
            $validated['period_year'],
            $validated['period_month']
        );

        if ($existing?->file_path && Storage::exists($existing->file_path)) {
            Storage::delete($existing->file_path);
        }

        Excel::store(
            new DeductionPivotExport($validated['period_month'], $validated['period_year']),
            $filePath
        );

        if ($existing) {
            $existing->update([
                'status' => DeductionReport::STATUS_DRAFT,
                'file_path' => $filePath,
                'generated_by' => $request->user()->id,
                'locked_by' => null,
                'locked_at' => null,
            ]);
        } else {
            DeductionReport::create([
                'period_month' => $validated['period_month'],
                'period_year' => $validated['period_year'],
                'status' => DeductionReport::STATUS_DRAFT,
                'file_path' => $filePath,
                'generated_by' => $request->user()->id,
            ]);
        }

        return back()->with('success', 'Deduction report generated.');
    }

    public function download(DeductionReport $deductionReport)
    {
        abort_unless($deductionReport->file_path && Storage::exists($deductionReport->file_path), 404);

        $filename = sprintf(
            'deductions_%d_%02d.xlsx',
            $deductionReport->period_year,
            $deductionReport->period_month
        );

        return Storage::download($deductionReport->file_path, $filename);
    }

    public function lock(Request $request, DeductionReport $deductionReport)
    {
        if ($deductionReport->isLocked()) {
            return back()->with('error', 'Report is already locked.');
        }

        DB::transaction(function () use ($deductionReport, $request) {
            $deductionReport->update([
                'status' => DeductionReport::STATUS_LOCKED,
                'locked_by' => $request->user()->id,
                'locked_at' => now(),
            ]);

            Deduction::query()
                ->where('period_month', $deductionReport->period_month)
                ->where('period_year', $deductionReport->period_year)
                ->whereColumn('paid_installments', '<', 'total_installments')
                ->each(function (Deduction $deduction) use ($deductionReport, $request) {
                    $before = $deduction->paid_installments;
                    $deduction->increment('paid_installments');

                    DeductionInstallmentLog::create([
                        'deduction_id' => $deduction->id,
                        'period_month' => $deductionReport->period_month,
                        'period_year' => $deductionReport->period_year,
                        'paid_before' => $before,
                        'paid_after' => $before + 1,
                        'locked_by' => $request->user()->id,
                        'created_at' => now(),
                    ]);
                });
        });

        return back()->with('success', 'Report locked.');
    }

    public function unlock(DeductionReport $deductionReport)
    {
        if (! $deductionReport->isLocked()) {
            return back()->with('error', 'Report is not locked.');
        }

        DB::transaction(function () use ($deductionReport) {
            $logs = DeductionInstallmentLog::query()
                ->where('period_month', $deductionReport->period_month)
                ->where('period_year', $deductionReport->period_year)
                ->with('deduction')
                ->get();

            foreach ($logs as $log) {
                $log->deduction->update(['paid_installments' => $log->paid_before]);
                $log->delete();
            }

            $deductionReport->update([
                'status' => DeductionReport::STATUS_DRAFT,
                'locked_by' => null,
                'locked_at' => null,
            ]);
        });

        return back()->with('success', 'Report unlocked and installments reversed.');
    }

    public function destroyFile(DeductionReport $deductionReport)
    {
        if ($deductionReport->isLocked()) {
            abort(403, 'Cannot delete the file of a locked report.');
        }

        if ($deductionReport->file_path && Storage::exists($deductionReport->file_path)) {
            Storage::delete($deductionReport->file_path);
        }

        $deductionReport->update(['file_path' => null]);

        return back()->with('success', 'Excel file deleted.');
    }

    public function destroy(DeductionReport $deductionReport)
    {
        if ($deductionReport->isLocked()) {
            abort(403, 'Locked reports cannot be deleted.');
        }

        if ($deductionReport->file_path && Storage::exists($deductionReport->file_path)) {
            Storage::delete($deductionReport->file_path);
        }

        $deductionReport->delete();

        return back()->with('success', 'Report deleted.');
    }
}
