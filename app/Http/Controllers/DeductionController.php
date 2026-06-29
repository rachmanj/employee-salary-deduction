<?php

namespace App\Http\Controllers;

use App\Exports\DeductionExport;
use App\Imports\DeductionImport as DeductionSpreadsheetImport;
use App\Models\Deduction;
use App\Models\DeductionCategory;
use App\Models\DeductionImport;
use App\Models\DeductionReport;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class DeductionController extends Controller
{
    public function index(Request $request)
    {
        $deductions = Deduction::query()
            ->with(['employee', 'category', 'creator'])
            ->when($request->nik, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('nik', 'like', '%'.$request->nik.'%')))
            ->when($request->search, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('fullname', 'like', '%'.$request->search.'%')))
            ->when($request->category_id, fn ($q) => $q->where('deduction_category_id', $request->category_id))
            ->when($request->type, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('type', $request->type)))
            ->when($request->month, fn ($q) => $q->where('period_month', $request->month))
            ->when($request->year, fn ($q) => $q->where('period_year', $request->year))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Deductions/Index', [
            'deductions' => $deductions,
            'categories' => DeductionCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'typeLabels' => DeductionCategory::typeLabels(),
            'filters' => $request->only(['nik', 'search', 'category_id', 'type', 'month', 'year']),
            'employees' => Employee::where('is_active', true)->orderBy('fullname')->get(['id', 'nik', 'fullname', 'project_code', 'department_name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'deduction_category_id' => 'required|exists:deduction_categories,id',
            'amount' => 'required|numeric|min:0',
            'total_installments' => 'required|integer|min:1',
            'paid_installments' => 'nullable|integer|min:0',
            'period_month' => 'required|integer|min:1|max:12',
            'period_year' => 'required|integer|min:2000|max:2100',
            'notes' => 'nullable|string',
        ]);

        Deduction::create([
            ...$validated,
            'paid_installments' => $validated['paid_installments'] ?? 0,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Deduction created.');
    }

    public function update(Request $request, Deduction $deduction)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'deduction_category_id' => 'required|exists:deduction_categories,id',
            'amount' => 'required|numeric|min:0',
            'total_installments' => 'required|integer|min:1',
            'paid_installments' => 'required|integer|min:0',
            'period_month' => 'required|integer|min:1|max:12',
            'period_year' => 'required|integer|min:2000|max:2100',
            'notes' => 'nullable|string',
        ]);

        $deduction->update($validated);

        return back()->with('success', 'Deduction updated.');
    }

    public function destroy(Deduction $deduction)
    {
        $deduction->delete();

        return back()->with('success', 'Deduction deleted.');
    }

    public function byEmployee(string $nik)
    {
        $employee = Employee::where('nik', $nik)->firstOrFail();

        $deductions = $employee->deductions()
            ->with('category')
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->get()
            ->groupBy(fn ($d) => $d->category->type);

        return Inertia::render('Deductions/Employee', [
            'employee' => $employee,
            'deductionsByType' => $deductions,
            'typeLabels' => DeductionCategory::typeLabels(),
        ]);
    }

    public function export(Request $request)
    {
        $filename = sprintf('deductions_%s_%s.xlsx', $request->year ?? 'all', $request->month ?? 'all');

        return Excel::download(
            new DeductionExport(
                $request->integer('month') ?: null,
                $request->integer('year') ?: null,
                $request->input('type'),
            ),
            $filename
        );
    }

    public function importForm()
    {
        return Inertia::render('Deductions/Import', [
            'categories' => DeductionCategory::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function importPreview(Request $request)
    {
        $validated = $this->validateImportRequest($request);
        $rows = $this->buildImportRows($validated['file']);

        return back()->with([
            'preview' => $rows->take(200)->values(),
            'previewMeta' => $this->buildPreviewMeta($validated, $rows),
        ]);
    }

    public function importStore(Request $request)
    {
        $validated = $this->validateImportRequest($request);
        $rows = $this->buildImportRows($validated['file']);
        $validRows = $rows->where('status', 'valid')->values();
        $skippedCount = $rows->where('status', 'invalid')->count();

        DB::transaction(function () use ($validated, $validRows, $skippedCount, $request) {
            $import = DeductionImport::create([
                'deduction_category_id' => $validated['deduction_category_id'],
                'period_month' => $validated['period_month'],
                'period_year' => $validated['period_year'],
                'original_filename' => $validated['file']->getClientOriginalName(),
                'row_count' => $validRows->count(),
                'skipped_count' => $skippedCount,
                'imported_by' => $request->user()->id,
            ]);

            foreach ($validRows as $row) {
                Deduction::create([
                    'employee_id' => $row['employee_id'],
                    'deduction_category_id' => $validated['deduction_category_id'],
                    'amount' => $row['amount'],
                    'total_installments' => 1,
                    'paid_installments' => 0,
                    'period_month' => $validated['period_month'],
                    'period_year' => $validated['period_year'],
                    'created_by' => $request->user()->id,
                    'deduction_import_id' => $import->id,
                ]);
            }
        });

        $importedCount = $validRows->count();

        return redirect()
            ->route('deductions.imports.index')
            ->with('success', sprintf('Imported %d deduction(s), %d skipped.', $importedCount, $skippedCount));
    }

    public function importsIndex()
    {
        return Inertia::render('Deductions/Imports', [
            'imports' => DeductionImport::query()
                ->with(['category', 'importer'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function undo(DeductionImport $deductionImport)
    {
        $lockedReport = DeductionReport::query()
            ->where('period_month', $deductionImport->period_month)
            ->where('period_year', $deductionImport->period_year)
            ->where('status', DeductionReport::STATUS_LOCKED)
            ->exists();

        if ($lockedReport) {
            return back()->with(
                'error',
                sprintf(
                    'Cannot undo import for %02d/%d because the deduction report for this period is locked. Unlock the report first.',
                    $deductionImport->period_month,
                    $deductionImport->period_year
                )
            );
        }

        DB::transaction(function () use ($deductionImport) {
            $deductionImport->deductions()->delete();
            $deductionImport->delete();
        });

        return back()->with('success', 'Import undone successfully.');
    }

    protected function validateImportRequest(Request $request): array
    {
        return $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
            'deduction_category_id' => 'required|exists:deduction_categories,id',
            'period_month' => 'required|integer|min:1|max:12',
            'period_year' => 'required|integer|min:2000|max:2100',
        ]);
    }

    protected function buildImportRows($file): Collection
    {
        $spreadsheetImport = new DeductionSpreadsheetImport;
        Excel::import($spreadsheetImport, $file);

        $employees = Employee::query()
            ->whereIn('nik', $spreadsheetImport->parsedRows->pluck('nik')->unique()->filter())
            ->get()
            ->keyBy('nik');

        return $spreadsheetImport->parsedRows->map(function (array $row) use ($employees) {
            $employee = $employees->get($row['nik']);

            if (! $employee) {
                return [
                    'nik' => $row['nik'],
                    'employee_name' => null,
                    'amount' => $row['amount'],
                    'status' => 'invalid',
                    'reason' => 'Employee not found',
                ];
            }

            if (! is_numeric($row['amount'])) {
                return [
                    'nik' => $row['nik'],
                    'employee_name' => $employee->fullname,
                    'amount' => $row['amount'],
                    'status' => 'invalid',
                    'reason' => 'Invalid amount',
                ];
            }

            $amount = (float) $row['amount'];

            if ($amount < 0) {
                return [
                    'nik' => $row['nik'],
                    'employee_name' => $employee->fullname,
                    'amount' => $row['amount'],
                    'status' => 'invalid',
                    'reason' => 'Amount must be zero or greater',
                ];
            }

            return [
                'nik' => $row['nik'],
                'employee_id' => $employee->id,
                'employee_name' => $employee->fullname,
                'amount' => $amount,
                'status' => 'valid',
                'reason' => null,
            ];
        });
    }

    protected function buildPreviewMeta(array $validated, Collection $rows): array
    {
        $category = DeductionCategory::find($validated['deduction_category_id']);

        return [
            'deduction_category_id' => $validated['deduction_category_id'],
            'category_name' => $category?->name,
            'period_month' => $validated['period_month'],
            'period_year' => $validated['period_year'],
            'filename' => $validated['file']->getClientOriginalName(),
            'valid_count' => $rows->where('status', 'valid')->count(),
            'skipped_count' => $rows->where('status', 'invalid')->count(),
            'total_count' => $rows->count(),
        ];
    }
}
