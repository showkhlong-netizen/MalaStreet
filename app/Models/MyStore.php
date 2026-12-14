<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class MyStore extends Model
{
    protected $guarded = [];

    protected $hidden = [
        'store_admin_password_hash',
        'db_url_encrypted',
        'render_deploy_hook_url',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'last_deployed_at' => 'datetime',
        'categories_count' => 'integer',
        'products_count' => 'integer',
        'materials_count' => 'integer',
        'employees_count' => 'integer',
        'orders_history_count' => 'integer',
        'attendance_history_count' => 'integer',
    ];

    public function parentStore(): BelongsTo
    {
        return $this->belongsTo(self::class, 'cloned_from_store_id');
    }

    public function childClones(): HasMany
    {
        return $this->hasMany(self::class, 'cloned_from_store_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(MyStoreSnapshot::class, 'store_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(MyStoreEmployee::class, 'store_id');
    }

    public function getCloneOptionsAttribute(): array
    {
        if (empty($this->clone_options_json)) {
            return [];
        }
        $decoded = json_decode((string) $this->clone_options_json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Mask database URL credentials cleanly so secrets never leak to UI responses.
     */
    public static function maskDatabaseUrl(?string $rawUrl): ?string
    {
        $url = trim((string) $rawUrl);
        if ($url === '') {
            return null;
        }
        return preg_replace('#(://[^:/\s]+):([^@/\s]+)@#', '$1:****@', $url) ?: $url;
    }

    public function setEncryptedDbUrl(?string $rawUrl): void
    {
        $clean = trim((string) $rawUrl);
        if ($clean === '') {
            $this->db_url_masked = null;
            $this->db_url_encrypted = null;
            return;
        }

        $this->db_url_masked = self::maskDatabaseUrl($clean);
        $this->db_url_encrypted = Crypt::encryptString($clean);
    }

    public function getSectionPayload(string $section, array $default = []): array
    {
        $snap = $this->snapshots()->where('section', $section)->first();
        if (!$snap || empty($snap->payload_json)) {
            return $default;
        }
        $decoded = json_decode((string) $snap->payload_json, true);
        return is_array($decoded) ? $decoded : $default;
    }
}
