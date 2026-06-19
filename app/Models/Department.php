<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = [
        'hero_department_id',
        'department_name',
        'department_status',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'department_status' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }
}
