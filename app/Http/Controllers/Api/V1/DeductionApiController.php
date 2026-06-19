<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Deduction;
use App\Models\Employee;
use Illuminate\Http\Request;

class DeductionApiController extends Controller
{
    public function index(Request $request, string $nik)
    {
        $employee = Employee::where('nik', $nik)->firstOrFail();

        $deductions = $employee->deductions()
            ->with('category')
            ->when($request->month, fn ($q) => $q->where('period_month', $request->month))
            ->when($request->year, fn ($q) => $q->where('period_year', $request->year))
            ->when($request->type, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('type', $request->type)))
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $deductions,
            'meta' => [
                'nik' => $nik,
                'employee' => $employee->only(['nik', 'fullname', 'project_code']),
                'period' => [
                    'month' => $request->integer('month') ?: null,
                    'year' => $request->integer('year') ?: null,
                ],
            ],
        ]);
    }

    public function show(string $nik, Deduction $deduction)
    {
        $employee = Employee::where('nik', $nik)->firstOrFail();

        abort_unless($deduction->employee_id === $employee->id, 404);

        return response()->json([
            'status' => 'success',
            'data' => $deduction->load('category'),
        ]);
    }
}
