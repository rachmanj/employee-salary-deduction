<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollReportLine extends Model
{
    protected $fillable = [
        'payroll_report_id',
        'project_code',
        'classification',
        'employee_count',
        'salary',
        'compensation',
        'tax',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'employee_count' => 'integer',
            'salary' => 'decimal:2',
            'compensation' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(PayrollReport::class, 'payroll_report_id');
    }
}
