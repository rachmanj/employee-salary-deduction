<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeductionCategory extends Model
{
    public const TYPE_ON_SLIP = 'on_slip';

    public const TYPE_OFF_SLIP_PERSONAL = 'off_slip_personal';

    public const TYPE_OFF_SLIP_COOPERATIVE = 'off_slip_cooperative';

    protected $fillable = [
        'name',
        'type',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class);
    }

    public static function typeLabels(): array
    {
        return [
            self::TYPE_ON_SLIP => 'ON-SLIP',
            self::TYPE_OFF_SLIP_PERSONAL => 'OFF-SLIP Personal',
            self::TYPE_OFF_SLIP_COOPERATIVE => 'OFF-SLIP Cooperative',
        ];
    }
}
