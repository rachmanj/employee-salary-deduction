<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollReportPayment extends Model
{
    protected $fillable = [
        'payroll_report_id',
        'group',
        'label',
        'account_number',
        'amount',
        'is_total',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_total' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(PayrollReport::class, 'payroll_report_id');
    }
}
