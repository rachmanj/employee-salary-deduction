<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deduction extends Model
{
    protected $fillable = [
        'employee_id',
        'deduction_category_id',
        'amount',
        'total_installments',
        'paid_installments',
        'period_month',
        'period_year',
        'notes',
        'created_by',
        'deduction_import_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DeductionCategory::class, 'deduction_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(DeductionImport::class, 'deduction_import_id');
    }

    public function installmentLogs(): HasMany
    {
        return $this->hasMany(DeductionInstallmentLog::class);
    }

    public function getRemainingInstallmentsAttribute(): int
    {
        return max(0, $this->total_installments - $this->paid_installments);
    }
}
