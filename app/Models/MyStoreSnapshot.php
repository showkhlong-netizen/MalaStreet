<?php

namespace App\Models;

use App\Services\TenantDatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MyStoreSnapshot extends Model
{
    protected $guarded = [];

    public function getConnectionName(): ?string
    {
        return TenantDatabaseManager::centralConnectionName();
    }

    protected $casts = [
        'items_count' => 'integer',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(MyStore::class, 'store_id');
    }

    public function decodedPayload(): array
    {
        $decoded = json_decode((string) $this->payload_json, true);
        return is_array($decoded) ? $decoded : [];
    }
}
