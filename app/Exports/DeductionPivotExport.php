<?php

namespace App\Exports;

use App\Models\DeductionCategory;
use App\Models\Employee;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DeductionPivotExport implements FromCollection, WithHeadings, WithMapping
{
    protected Collection $categories;

    public function __construct(
        protected int $month,
        protected int $year,
    ) {
        $this->categories = DeductionCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function collection(): Collection
    {
        return Employee::query()
            ->whereHas('deductions', fn ($q) => $q
                ->where('period_month', $this->month)
                ->where('period_year', $this->year))
            ->with(['deductions' => fn ($q) => $q
                ->where('period_month', $this->month)
                ->where('period_year', $this->year)
                ->with('category')])
            ->orderBy('nik')
            ->get();
    }

    public function headings(): array
    {
        return [
            'NIK',
            'Name',
            ...$this->categories->pluck('name')->all(),
            'Total ON-SLIP',
            'Total OFF-SLIP',
            'Total Cooperative',
            'Grand Total',
        ];
    }

    public function map(mixed $employee): array
    {
        $deductionsByCategory = $employee->deductions->groupBy('deduction_category_id');

        $categoryAmounts = $this->categories->map(
            fn ($category) => (float) ($deductionsByCategory->get($category->id)?->sum('amount') ?? 0)
        );

        $totalOnSlip = $this->sumByType($employee, DeductionCategory::TYPE_ON_SLIP);
        $totalOffSlip = $this->sumByTypes($employee, [
            DeductionCategory::TYPE_OFF_SLIP_PERSONAL,
            DeductionCategory::TYPE_OFF_SLIP_COOPERATIVE,
        ]);
        $totalCooperative = $this->sumByType($employee, DeductionCategory::TYPE_OFF_SLIP_COOPERATIVE);

        return [
            $employee->nik,
            $employee->fullname,
            ...$categoryAmounts->all(),
            $totalOnSlip,
            $totalOffSlip,
            $totalCooperative,
            $totalOnSlip + $totalOffSlip,
        ];
    }

    protected function sumByType(Employee $employee, string $type): float
    {
        return (float) $employee->deductions
            ->filter(fn ($deduction) => $deduction->category->type === $type)
            ->sum('amount');
    }

    protected function sumByTypes(Employee $employee, array $types): float
    {
        return (float) $employee->deductions
            ->filter(fn ($deduction) => in_array($deduction->category->type, $types, true))
            ->sum('amount');
    }
}
