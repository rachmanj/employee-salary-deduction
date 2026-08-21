<?php

namespace App\Exports;

use App\Models\Deduction;
use App\Models\DeductionCategory;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DeductionExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        protected ?int $month = null,
        protected ?int $year = null,
        protected ?string $type = null,
    ) {}

    public function collection(): Collection
    {
        return Deduction::query()
            ->with(['employee', 'category'])
            ->when($this->month, fn ($q) => $q->where('period_month', $this->month))
            ->when($this->year, fn ($q) => $q->where('period_year', $this->year))
            ->when($this->type, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('type', $this->type)))
            ->orderBy('period_year', 'desc')
            ->orderBy('period_month', 'desc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'NIK',
            'Name',
            'Category',
            'Type',
            'Amount',
            'Total Installments',
            'Paid',
            'Remaining',
            'Period',
        ];
    }

    public function map(mixed $deduction): array
    {
        return [
            $deduction->employee->nik,
            $deduction->employee->fullname,
            $deduction->category->name,
            DeductionCategory::typeLabels()[$deduction->category->type] ?? $deduction->category->type,
            $deduction->amount,
            $deduction->total_installments,
            $deduction->paid_installments,
            $deduction->remaining_installments,
            sprintf('%02d/%d', $deduction->period_month, $deduction->period_year),
        ];
    }
}
