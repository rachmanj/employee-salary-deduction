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
            if ($this->rowContainsSubstring($rows[$i], 'RINCIAN PEMBAYARAN')) {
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
        $bankDetailAmounts = [];
        $cashDetailAmounts = [];
        $foundTotalPembayaran = false;

        for ($i = $startIndex; $i < count($rows); $i++) {
            $row = $rows[$i];

            if ($this->rowContainsSubstring($row, 'Total Pembayaran')) {
                $foundTotalPembayaran = true;

                continue;
            }

            if ($foundTotalPembayaran) {
                if ($this->rowContainsSubstring($row, 'Selisih')) {
                    break;
                }

                continue;
            }

            if ($this->rowContainsSubstring($row, 'VIA BANK GAJI')) {
                $section = 'bank';

                continue;
            }

            if ($this->rowContainsSubstring($row, 'VIA CASH')) {
                $section = 'cash';

                continue;
            }

            if ($section === null) {
                continue;
            }

            $cells = $this->getNonEmptyCells($row);

            if ($cells === []) {
                continue;
            }

            if (count($cells) === 1 && stripos($cells[0], 'PROGRAM GAJI') !== false) {
                continue;
            }

            if (count($cells) === 1) {
                $amount = $section === 'bank'
                    ? array_sum($bankDetailAmounts)
                    : array_sum($cashDetailAmounts);

                $payments->push([
                    'group' => $section,
                    'label' => null,
                    'account_number' => null,
                    'amount' => $amount,
                    'is_total' => true,
                    'sort_order' => $sortOrder++,
                ]);

                continue;
            }

            $amount = $this->parsePaymentAmount($cells[count($cells) - 1]);
            $label = $cells[count($cells) - 2];

            $payments->push([
                'group' => $section,
                'label' => $label,
                'account_number' => null,
                'amount' => $amount,
                'is_total' => false,
                'sort_order' => $sortOrder++,
            ]);

            if ($section === 'bank') {
                $bankDetailAmounts[] = $amount;
            } else {
                $cashDetailAmounts[] = $amount;
            }
        }

        if ($foundTotalPembayaran) {
            $paymentTotal = array_sum($bankDetailAmounts) + array_sum($cashDetailAmounts);
            $salaryTotal = $this->parsedRows->sum('total');

            $this->parsedSummary = [
                'payment_total' => $paymentTotal,
                'salary_total' => $salaryTotal,
                'payment_difference' => $paymentTotal - $salaryTotal,
            ];
        }

        $this->parsedPayments = $payments;
    }

    protected function rowContainsSubstring(array $row, string $needle): bool
    {
        foreach ($row as $cell) {
            if (stripos(trim((string) $cell), $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    protected function getNonEmptyCells(array $row): array
    {
        $cells = [];

        foreach ($row as $cell) {
            $value = trim((string) $cell);

            if ($value !== '') {
                $cells[] = $value;
            }
        }

        return $cells;
    }

    protected function parsePaymentAmount(mixed $value): float
    {
        if (is_string($value) && str_starts_with(trim($value), '=')) {
            return 0.0;
        }

        return $this->parseNumber($value);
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
