<?php

namespace App\Http\Controllers;

use App\Exports\DeductionExport;
use App\Models\Deduction;
use App\Models\DeductionCategory;
use App\Models\Employee;
use Illuminate\Http\Request;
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
}
