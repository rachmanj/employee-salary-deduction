<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'hero_project_id',
        'project_code',
        'project_name',
        'project_status',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'project_status' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'project_code', 'project_code');
    }
}
