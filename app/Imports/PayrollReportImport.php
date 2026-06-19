<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class PayrollReportImport implements ToCollection, WithHeadingRow
{
    public Collection $parsedRows;

    public function collection(Collection $rows): void
    {
        $this->parsedRows = $rows->map(function ($row) {
            $project = $this->getValue($row, ['project', 'proyek']);
            $classification = $this->getValue($row, ['klasifikasi', 'classification', 'clasifikasi']);
            $isSubtotal = str_contains(strtoupper((string) $classification), 'TOTAL')
                || str_contains(strtoupper((string) $project), 'TOTAL');

            if ($isSubtotal) {
                return null;
            }

            $salary = $this->parseNumber($this->getValue($row, ['gaji', 'salary']));
            $compensation = $this->parseNumber($this->getValue($row, ['kompensasi', 'compensation']));
            $tax = $this->parseNumber($this->getValue($row, ['pajak', 'tax']));
            $totalFromColumn = $this->parseNumber($this->getValue($row, ['total']));

            return [
                'project_code' => trim((string) $project),
                'classification' => trim((string) $classification),
                'salary' => $salary,
                'compensation' => $compensation,
                'tax' => $tax,
                'total' => $totalFromColumn ?: ($salary + $compensation + $tax),
            ];
        })->filter(fn ($row) => $row !== null && ($row['project_code'] !== '' || $row['classification'] !== ''));
    }

    protected function getValue($row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && $row[$key] !== null && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return null;
    }

    protected function parseNumber(mixed $value): float
    {
        if ($value === null || $value === '' || $value === '-') {
            return 0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $cleaned = preg_replace('/[^\d.-]/', '', (string) $value);

        return (float) ($cleaned ?: 0);
    }
}
