<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollReport extends Model
{
    protected $fillable = [
        'period_month',
        'period_year',
        'uploaded_by',
        'original_filename',
        'file_path',
        'uploaded_at',
        'report_format',
        'payment_total',
        'salary_total',
        'payment_difference',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'payment_total' => 'decimal:2',
            'salary_total' => 'decimal:2',
            'payment_difference' => 'decimal:2',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollReportLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PayrollReportPayment::class)->orderBy('sort_order');
    }
}
