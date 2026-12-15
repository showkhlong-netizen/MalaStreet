<?php

namespace App\Models;

use App\Services\TenantDatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class MyStore extends Model
{
    public const SYSTEM_TABS = [
        'pos' => [
            'key' => 'pos',
            'label' => 'POS',
            'desc' => 'แคชเชียร์หลัก (เมนู, หมวดหมู่, คิดเงิน & พิมพ์ใบเสร็จ)',
            'route' => 'pos.index',
            'tier' => 'core',
        ],
        'pos2' => [
            'key' => 'pos2',
            'label' => 'POS 2',
            'desc' => 'แคชเชียร์รูปแบบที่ 2 (ซิงค์กับเมนูและออเดอร์)',
            'route' => 'pos.pos2',
            'tier' => 'core',
        ],
        'kitchen' => [
            'key' => 'kitchen',
            'label' => 'จอครัว (KDS)',
            'desc' => 'คิวออเดอร์ครัว ปิ้งย่าง/ต้ม และออเดอร์เดลิเวอรี่',
            'route' => 'pos.kitchen',
            'tier' => 'full',
        ],
        'chat' => [
            'key' => 'chat',
            'label' => 'Chat',
            'desc' => 'ศูนย์รวมตอบแชทลูกค้าทุกช่องทาง (Omnichannel Inbox)',
            'route' => 'kitchen.omnichannel_chat',
            'tier' => 'full',
        ],
        'customer_hub' => [
            'key' => 'customer_hub',
            'label' => 'หน้าลูกค้า 3 in 1',
            'desc' => 'สั่งออนไลน์ QR, แชทสดลูกค้า, สะสมแต้ม & แบนเนอร์หน้าร้าน',
            'route' => 'online.hub',
            'tier' => 'core',
        ],
        'dashboard' => [
            'key' => 'dashboard',
            'label' => 'ภาพรวมร้าน',
            'desc' => 'แดชบอร์ดยอดขาย รายรับ-รายจ่าย ฟิกคอส & กำไรสุทธิ',
            'route' => 'admin.dashboard',
            'tier' => 'full',
        ],
        'inventory' => [
            'key' => 'inventory',
            'label' => 'สต๊อกสินค้า',
            'desc' => 'วัตถุดิบ ราคาต้นทุน สแกนใบเสร็จ & สต็อกไม้คงเหลือ',
            'route' => 'admin.receipts.price_tracker',
            'tier' => 'core',
        ],
        'employees' => [
            'key' => 'employees',
            'label' => 'พนักงาน',
            'desc' => 'สแกนหน้าเข้างาน ตารางกะ เงินเดือน & OT',
            'route' => 'admin.employees.index',
            'tier' => 'core',
        ],
        'access' => [
            'key' => 'access',
            'label' => 'การเข้าถึง',
            'desc' => 'จัดการบัญชีผู้ใช้ สิทธิ์ RBAC กฎความปลอดภัย & รีเซ็ต',
            'route' => 'admin.access.index',
            'tier' => 'core',
        ],
    ];

    protected $guarded = [];

    public function getConnectionName(): ?string
    {
        return TenantDatabaseManager::centralConnectionName();
    }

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

    public function getDecryptedDbUrl(): ?string
    {
        if (empty($this->db_url_encrypted)) {
            return null;
        }
        try {
            return Crypt::decryptString((string) $this->db_url_encrypted);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Resolve normalized per-tab blueprint (enabled + source_store_id) for all 9 POS system tabs.
     */
    public function getTabBlueprintAttribute(): array
    {
        $opts = $this->clone_options;
        $rawBlueprint = is_array($opts['tab_blueprint'] ?? null) ? $opts['tab_blueprint'] : [];
        $fallbackSourceId = $this->cloned_from_store_id ? (int) $this->cloned_from_store_id : null;

        $hasExplicitBlueprint = is_array($opts['tab_blueprint'] ?? null) && !empty($opts['tab_blueprint']);

        $moduleFallbacks = [
            'pos' => $opts['module_pos_cashier'] ?? $opts['include_catalog_menu'] ?? true,
            'pos2' => $opts['module_pos_cashier'] ?? $opts['include_catalog_menu'] ?? true,
            'kitchen' => $opts['module_kitchen_kds'] ?? true,
            'chat' => true,
            'customer_hub' => $opts['module_online_qr'] ?? true,
            'dashboard' => true,
            'inventory' => $opts['module_inventory_materials'] ?? $opts['include_raw_materials'] ?? true,
            'employees' => $opts['module_employees_hr'] ?? $opts['include_employees'] ?? true,
            'access' => $opts['module_store_settings'] ?? $opts['include_store_settings'] ?? true,
        ];

        $result = [];
        foreach (self::SYSTEM_TABS as $tabKey => $meta) {
            if ($this->is_primary) {
                $result[$tabKey] = [
                    'enabled' => true,
                    'source_store_id' => $this->id,
                ];
                continue;
            }

            $cfg = $hasExplicitBlueprint && is_array($rawBlueprint[$tabKey] ?? null) ? $rawBlueprint[$tabKey] : [];
            $enabled = array_key_exists('enabled', $cfg)
                ? (bool) $cfg['enabled']
                : (bool) ($moduleFallbacks[$tabKey] ?? true);
            $sourceId = isset($cfg['source_store_id']) && $cfg['source_store_id'] !== '' && $cfg['source_store_id'] !== null
                ? (int) $cfg['source_store_id']
                : $fallbackSourceId;

            $result[$tabKey] = [
                'enabled' => $enabled,
                'source_store_id' => $sourceId,
            ];
        }

        return $result;
    }

    public function getEnabledTabKeys(): array
    {
        if ($this->is_primary) {
            return array_keys(self::SYSTEM_TABS);
        }

        $enabled = [];
        foreach ($this->tab_blueprint as $key => $cfg) {
            if (!empty($cfg['enabled'])) {
                $enabled[] = $key;
            }
        }

        return $enabled;
    }

    public function isTabEnabled(string $tabKey): bool
    {
        if ($this->is_primary) {
            return true;
        }

        $bp = $this->tab_blueprint;
        return !empty($bp[$tabKey]['enabled']);
    }

    public function getFirstEnabledTabRoute(?string $preferredTab = null): string
    {
        $enabled = $this->getEnabledTabKeys();
        if ($preferredTab && isset(self::SYSTEM_TABS[$preferredTab]) && in_array($preferredTab, $enabled, true)) {
            return self::SYSTEM_TABS[$preferredTab]['route'];
        }

        $priority = ['pos', 'pos2', 'dashboard', 'kitchen', 'chat', 'inventory', 'employees', 'access', 'customer_hub'];
        foreach ($priority as $tabKey) {
            if (in_array($tabKey, $enabled, true)) {
                return self::SYSTEM_TABS[$tabKey]['route'];
            }
        }

        return 'pos.index';
    }

    public function getSourceStoreIdsAttribute(): array
    {
        $opts = $this->clone_options;
        $ids = [];
        if (is_array($opts['source_store_ids'] ?? null)) {
            foreach ($opts['source_store_ids'] as $id) {
                if (is_numeric($id) && (int) $id > 0) {
                    $ids[] = (int) $id;
                }
            }
        }
        foreach ($this->tab_blueprint as $cfg) {
            if (!empty($cfg['enabled']) && !empty($cfg['source_store_id'])) {
                $ids[] = (int) $cfg['source_store_id'];
            }
        }
        if (empty($ids) && $this->cloned_from_store_id) {
            $ids[] = (int) $this->cloned_from_store_id;
        }

        return array_values(array_unique(array_filter($ids, fn ($id) => $id !== (int) $this->id)));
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
