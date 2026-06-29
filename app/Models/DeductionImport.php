<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeductionImport extends Model
{
    protected $fillable = [
        'deduction_category_id',
        'period_month',
        'period_year',
        'original_filename',
        'row_count',
        'skipped_count',
        'imported_by',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(DeductionCategory::class, 'deduction_category_id');
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class);
    }
}
