<?php

namespace App\Models;

use App\Services\TenantDatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MyStoreEmployee extends Model
{
    protected $guarded = [];

    public function getConnectionName(): ?string
    {
        return TenantDatabaseManager::centralConnectionName();
    }

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(MyStore::class, 'store_id');
    }

    public function decodeJsonColumn(string $column, array $default = []): array
    {
        $raw = $this->getAttribute($column);
        if (empty($raw)) {
            return $default;
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : $default;
    }
}
