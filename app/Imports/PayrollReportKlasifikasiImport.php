<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToArray;

class PayrollReportKlasifikasiImport implements ToArray
{
    public Collection $parsedRows;

    public function array(array $rows): void
    {
        $headerRowIndex = $this->findHeaderRow($rows);

        if ($headerRowIndex === null || ! isset($rows[$headerRowIndex + 1])) {
            $this->parsedRows = collect();

            return;
        }

        $headerRow = $rows[$headerRowIndex];
        $subHeaderRow = $rows[$headerRowIndex + 1];
        $columnMap = $this->buildColumnMap($headerRow, $subHeaderRow);
        $parsed = collect();

        for ($i = $headerRowIndex + 2; $i < count($rows); $i++) {
            $row = $rows[$i];
            $classification = trim((string) ($row[0] ?? ''));

            if ($classification === '' || str_contains(strtoupper($classification), 'TOTAL')) {
                continue;
            }

            foreach ($columnMap as $colIndex => $projectCode) {
                $employeeCount = $this->parseInteger($row[$colIndex] ?? null);
                $nilai = $this->parseNumber($row[$colIndex + 1] ?? null);

                if ($employeeCount === 0 && $nilai === 0.0) {
                    continue;
                }

                $parsed->push([
                    'project_code' => $projectCode,
                    'classification' => $classification,
                    'employee_count' => $employeeCount > 0 ? $employeeCount : null,
                    'salary' => 0,
                    'compensation' => 0,
                    'tax' => 0,
                    'total' => $nilai,
                ]);
            }
        }

        $this->parsedRows = $parsed;
    }

    protected function findHeaderRow(array $rows): ?int
    {
        for ($i = 0; $i < count($rows); $i++) {
            $cell = strtolower(trim((string) ($rows[$i][0] ?? '')));

            if ($cell === 'klasifikasi' || $cell === 'uraian') {
                return $i;
            }
        }

        return null;
    }

    protected function buildColumnMap(array $headerRow, array $subHeaderRow): array
    {
        $map = [];
        $currentProject = null;

        for ($col = 1; $col < count($headerRow); $col++) {
            $headerCell = trim((string) ($headerRow[$col] ?? ''));
            $subHeaderCell = strtolower(trim((string) ($subHeaderRow[$col] ?? '')));

            if ($headerCell !== '') {
                $currentProject = strtolower($headerCell) === 'total' ? null : $headerCell;
            }

            if ($currentProject === null) {
                continue;
            }

            if ($subHeaderCell === 'jumlah karyawan' || $subHeaderCell === 'kary') {
                $map[$col] = $currentProject;
            }
        }

        return $map;
    }

    protected function parseInteger(mixed $value): int
    {
        if ($value === null || $value === '' || $value === '-') {
            return 0;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        $cleaned = preg_replace('/[^\d]/', '', (string) $value);

        return (int) ($cleaned ?: 0);
    }

    protected function parseNumber(mixed $value): float
    {
        if ($value === null || $value === '' || $value === '-') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $cleaned = preg_replace('/[^\d.-]/', '', (string) $value);

        return (float) ($cleaned ?: 0);
    }
}
