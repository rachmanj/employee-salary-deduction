<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = [
        'name',
        'key',
        'key_hash',
        'abilities',
        'last_used_at',
        'expires_at',
        'is_active',
        'created_by',
    ];

    protected $hidden = [
        'key_hash',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generate(string $name, ?int $createdBy = null): array
    {
        $plainKey = Str::random(48);

        $apiKey = static::create([
            'name' => $name,
            'key' => hash('sha256', $plainKey),
            'key_hash' => hash('sha256', $plainKey),
            'created_by' => $createdBy,
        ]);

        return ['model' => $apiKey, 'plain_key' => $plainKey];
    }

    public static function findByPlainKey(string $plainKey): ?self
    {
        $hash = hash('sha256', $plainKey);

        return static::query()
            ->where('key_hash', $hash)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();
    }
}
