<?php

namespace App\Http\Controllers;

use App\Imports\PayrollReportImport;
use App\Imports\PayrollReportKlasifikasiImport;
use App\Models\PayrollReport;
use App\Models\PayrollReportLine;
use App\Models\PayrollReportPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;

class PayrollReportController extends Controller
{
    public function index()
    {
        return Inertia::render('PayrollReports/Index', [
            'reports' => PayrollReport::with('uploader')->latest('uploaded_at')->paginate(15),
        ]);
    }

    public function create()
    {
        return Inertia::render('PayrollReports/Upload');
    }

    public function preview(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
            'period_month' => 'required|integer|min:1|max:12',
            'period_year' => 'required|integer|min:2000|max:2100',
        ]);

        ['import' => $import, 'format' => $reportFormat] = $this->importPayrollFile($validated['file']);

        $previewPayments = $import instanceof PayrollReportKlasifikasiImport
            ? $import->parsedPayments->take(30)->values()
            : collect();
        $previewSummary = $import instanceof PayrollReportKlasifikasiImport
            ? $import->parsedSummary
            : null;

        return back()->with([
            'preview' => $import->parsedRows->values()->take(100),
            'previewPayments' => $previewPayments,
            'previewSummary' => $previewSummary,
            'previewMeta' => [
                'period_month' => $validated['period_month'],
                'period_year' => $validated['period_year'],
                'filename' => $validated['file']->getClientOriginalName(),
                'report_format' => $reportFormat,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
            'period_month' => 'required|integer|min:1|max:12',
            'period_year' => 'required|integer|min:2000|max:2100',
        ]);

        ['import' => $import, 'format' => $reportFormat] = $this->importPayrollFile($validated['file']);

        $path = $validated['file']->store(
            sprintf('payroll-reports/%d-%02d', $validated['period_year'], $validated['period_month'])
        );

        DB::transaction(function () use ($validated, $path, $import, $request, $reportFormat) {
            PayrollReport::where('period_year', $validated['period_year'])
                ->where('period_month', $validated['period_month'])
                ->delete();

            $parsedSummary = $import instanceof PayrollReportKlasifikasiImport
                ? $import->parsedSummary
                : null;

            $report = PayrollReport::create([
                'period_month' => $validated['period_month'],
                'period_year' => $validated['period_year'],
                'uploaded_by' => $request->user()->id,
                'original_filename' => $validated['file']->getClientOriginalName(),
                'file_path' => $path,
                'uploaded_at' => now(),
                'report_format' => $reportFormat,
                'payment_total' => $parsedSummary['payment_total'] ?? null,
                'salary_total' => $parsedSummary['salary_total'] ?? null,
                'payment_difference' => $parsedSummary['payment_difference'] ?? null,
            ]);

            foreach ($import->parsedRows as $row) {
                PayrollReportLine::create([
                    'payroll_report_id' => $report->id,
                    ...$row,
                ]);
            }

            if ($import instanceof PayrollReportKlasifikasiImport) {
                foreach ($import->parsedPayments as $payment) {
                    PayrollReportPayment::create([
                        'payroll_report_id' => $report->id,
                        ...$payment,
                    ]);
                }
            }
        });

        return redirect()->route('payroll-reports.index')->with('success', 'Payroll report uploaded.');
    }

    public function show(PayrollReport $payrollReport)
    {
        return Inertia::render('PayrollReports/Show', [
            'report' => $payrollReport->load(['lines', 'uploader', 'payments']),
        ]);
    }

    public function destroy(PayrollReport $payrollReport)
    {
        Storage::delete($payrollReport->file_path);
        $payrollReport->delete();

        return redirect()->route('payroll-reports.index')->with('success', 'Payroll report deleted.');
    }

    protected function detectReportFormat($file): string
    {
        $raw = Excel::toArray(new class implements ToArray
        {
            public function array(array $array): void
            {
                // Excel::toArray() returns the raw sheet arrays directly;
                // this callback is not invoked in that flow.
            }
        }, $file);

        $sheet = $raw[0] ?? [];
        $firstCell = strtolower(trim((string) ($sheet[0][0] ?? '')));
        $secondRowValues = array_map(
            fn ($value) => strtolower(trim((string) $value)),
            array_filter($sheet[1] ?? [], fn ($value) => $value !== null && $value !== '')
        );

        if ($firstCell === 'klasifikasi' && in_array('jumlah karyawan', $secondRowValues, true)) {
            return 'klasifikasi_by_project';
        }

        for ($i = 0; $i < count($sheet) - 1; $i++) {
            $cell = strtolower(trim((string) ($sheet[$i][0] ?? '')));

            if ($cell !== 'uraian') {
                continue;
            }

            $nextRowValues = array_map(
                fn ($value) => strtolower(trim((string) $value)),
                array_filter($sheet[$i + 1] ?? [], fn ($value) => $value !== null && $value !== '')
            );

            if (in_array('kary', $nextRowValues, true)) {
                return 'klasifikasi_by_project';
            }
        }

        return 'project_by_klasifikasi';
    }

    protected function importPayrollFile($file): array
    {
        $format = $this->detectReportFormat($file);

        if ($format === 'klasifikasi_by_project') {
            $import = new PayrollReportKlasifikasiImport;
            Excel::import($import, $file);
        } else {
            $import = new PayrollReportImport;
            Excel::import($import, $file);
        }

        return ['import' => $import, 'format' => $format];
    }
}
