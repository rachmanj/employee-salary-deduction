<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class DeductionImport implements ToCollection
{
    public Collection $parsedRows;

    public function collection(Collection $rows): void
    {
        $this->parsedRows = $rows
            ->map(fn ($row) => $this->parseRow($row))
            ->filter(fn ($row) => $row !== null)
            ->values();
    }

    protected function parseRow($row): ?array
    {
        $values = $row instanceof Collection ? $row->values()->all() : array_values((array) $row);

        if ($this->isEmptyRow($values)) {
            return null;
        }

        $nik = trim((string) ($values[0] ?? ''));
        $amountRaw = $values[1] ?? null;

        if ($this->isHeaderRow($nik)) {
            return null;
        }

        if ($nik === '') {
            return null;
        }

        return [
            'nik' => $nik,
            'amount' => $amountRaw,
        ];
    }

    protected function isEmptyRow(array $values): bool
    {
        return collect($values)->every(fn ($value) => $value === null || trim((string) $value) === '');
    }

    protected function isHeaderRow(string $firstCell): bool
    {
        return in_array(strtolower($firstCell), ['nik', 'no', 'no.', 'employee nik'], true);
    }
}
