<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToArray;

class PayrollReportKlasifikasiImport implements ToArray
{
    public Collection $parsedRows;

    public Collection $parsedPayments;

    public ?array $parsedSummary = null;

    public function array(array $rows): void
    {
        $this->parsedPayments = collect();
        $this->parsedSummary = null;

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
        $this->parsePaymentDetails($rows);
    }

    protected function parsePaymentDetails(array $rows): void
    {
        $startIndex = null;

        for ($i = 0; $i < count($rows); $i++) {
            $col4 = trim((string) ($rows[$i][4] ?? ''));

            if (stripos($col4, 'RINCIAN PEMBAYARAN') !== false) {
                $startIndex = $i + 1;
                break;
            }
        }

        if ($startIndex === null) {
            return;
        }

        $section = null;
        $sortOrder = 0;
        $payments = collect();

        for ($i = $startIndex; $i < count($rows); $i++) {
            $row = $rows[$i];
            $col4 = trim((string) ($row[4] ?? ''));
            $col6 = $row[6] ?? null;
            $col6Blank = $col6 === null || trim((string) $col6) === '';

            if (stripos($col4, 'Total Pembayaran') !== false) {
                $summary = [
                    'payment_total' => $this->parseNumber($col6),
                    'salary_total' => null,
                    'payment_difference' => null,
                ];

                for ($j = $i + 1; $j < count($rows); $j++) {
                    $nextCol4 = trim((string) ($rows[$j][4] ?? ''));
                    $nextCol6 = $rows[$j][6] ?? null;

                    if (stripos($nextCol4, 'Total Salary') !== false) {
                        $summary['salary_total'] = $this->parseNumber($nextCol6);
                    }

                    if (stripos($nextCol4, 'Selisih') !== false) {
                        $summary['payment_difference'] = $this->parseNumber($nextCol6);
                        break;
                    }
                }

                $this->parsedSummary = $summary;
                break;
            }

            if ($this->isBankSectionHeader($col4)) {
                $section = 'bank';

                continue;
            }

            if ($this->isCashSectionHeader($col4)) {
                $section = 'cash';

                continue;
            }

            if ($section === null || $col6Blank) {
                continue;
            }

            if ($section === 'bank') {
                if ($col4 !== '') {
                    $payments->push([
                        'group' => 'bank',
                        'label' => $col4,
                        'account_number' => (string) $col6,
                        'amount' => null,
                        'is_total' => false,
                        'sort_order' => $sortOrder++,
                    ]);
                } else {
                    $payments->push([
                        'group' => 'bank',
                        'label' => null,
                        'account_number' => null,
                        'amount' => $this->parseNumber($col6),
                        'is_total' => true,
                        'sort_order' => $sortOrder++,
                    ]);
                }

                continue;
            }

            if ($col4 !== '') {
                $payments->push([
                    'group' => 'cash',
                    'label' => $col4,
                    'account_number' => null,
                    'amount' => $this->parseNumber($col6),
                    'is_total' => false,
                    'sort_order' => $sortOrder++,
                ]);
            } else {
                $payments->push([
                    'group' => 'cash',
                    'label' => null,
                    'account_number' => null,
                    'amount' => $this->parseNumber($col6),
                    'is_total' => true,
                    'sort_order' => $sortOrder++,
                ]);
            }
        }

        $this->parsedPayments = $payments;
    }

    protected function isBankSectionHeader(string $col4): bool
    {
        return stripos($col4, 'VIA BANK GAJI') !== false;
    }

    protected function isCashSectionHeader(string $col4): bool
    {
        return stripos($col4, 'VIA CASH') !== false;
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
