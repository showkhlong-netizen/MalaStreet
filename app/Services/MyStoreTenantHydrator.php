<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\Expense;
use App\Models\InventoryDaily;
use App\Models\MasterSummary;
use App\Models\MyStore;
use App\Models\MyStoreEmployee;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\Setting;
use App\Models\SocialConversation;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\LoginLandingResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Hydrates and synchronizes isolated per-store tenant databases from one or multiple source stores
 * (per-tab mix-and-match cloning) or from legacy snapshots for pre-existing cloned stores.
 */
class MyStoreTenantHydrator
{
    /** @var array<string, array<int, string>> */
    protected array $columnCache = [];

    /**
     * Read live operational records from ANY source store (Primary = Central DB, Cloned = Tenant DB or Snapshot fallback).
     */
    public function readLiveDataFromStore(MyStore $sourceStore, string $section): array
    {
        if (!$sourceStore->is_primary && !TenantDatabaseManager::isTenantProvisioned($sourceStore)) {
            return $this->readSnapshotFallback($sourceStore, $section);
        }

        return TenantDatabaseManager::runOnStore($sourceStore, function () use ($section): array {
            return match ($section) {
                'pos_catalog' => [
                    'categories' => Schema::hasTable('categories')
                        ? Category::orderBy('sort_order')->orderBy('id')->get()->toArray()
                        : [],
                    'products' => Schema::hasTable('products')
                        ? Product::orderBy('sort_order')->orderBy('id')->get()->toArray()
                        : [],
                ],
                'inventory_materials' => [
                    'raw_materials' => Schema::hasTable('raw_materials')
                        ? RawMaterial::orderBy('id')->get()->toArray()
                        : [],
                    'price_histories' => Schema::hasTable('price_histories')
                        ? PriceHistory::orderByDesc('recorded_at')->limit(500)->get()->toArray()
                        : [],
                ],
                'inventory_receipts' => [
                    'receipts' => Schema::hasTable('receipts')
                        ? Receipt::with('items')->orderByDesc('id')->limit(300)->get()->toArray()
                        : [],
                    'inventory_dailies' => Schema::hasTable('inventory_dailies')
                        ? InventoryDaily::orderByDesc('id')->limit(500)->get()->toArray()
                        : [],
                ],
                'dashboard_finance' => [
                    'expenses' => Schema::hasTable('expenses')
                        ? Expense::orderByDesc('id')->limit(500)->get()->toArray()
                        : [],
                    'master_summaries' => Schema::hasTable('master_summaries')
                        ? MasterSummary::orderByDesc('id')->limit(200)->get()->toArray()
                        : [],
                ],
                'kitchen_orders' => [
                    'orders' => Schema::hasTable('orders')
                        ? Order::with('items')->orderByDesc('created_at')->limit(500)->get()->toArray()
                        : [],
                ],
                'omnichannel_chat' => [
                    'conversations' => Schema::hasTable('social_conversations')
                        ? SocialConversation::orderByDesc('last_message_at')->limit(300)->get()->toArray()
                        : [],
                    'messages' => Schema::hasTable('chat_messages')
                        ? ChatMessage::orderByDesc('created_at')->limit(1000)->get()->toArray()
                        : [],
                ],
                'settings_all' => Schema::hasTable('settings')
                    ? Setting::where('key', 'not like', 'employee_data_%')
                        ->where('key', 'not like', 'attendance_today_%')
                        ->where('key', 'not like', 'emp_first_login_%')
                        ->where('key', 'not like', 'mystore_%')
                        ->where('key', '!=', 'access_users_list')
                        ->where('key', '!=', 'pending_register_requests')
                        ->get()
                        ->map(fn ($s) => ['key' => $s->key, 'value' => $s->value, 'group' => $s->group ?? 'general'])
                        ->toArray()
                    : [],
                default => [],
            };
        });
    }

    /**
     * Ensure a cloned store's tenant database exists, is migrated, and is hydrated (auto-migrates legacy stores like TRUST.).
     */
    public function ensureTenantReadyForRuntime(MyStore $store): void
    {
        if ($store->is_primary) {
            return;
        }

        if (TenantDatabaseManager::isTenantProvisioned($store)) {
            return;
        }

        TenantDatabaseManager::ensureTenantMigrated($store);

        // Auto-hydrate pre-existing cloned stores seamlessly from their existing snapshots + employee roster
        $catalogSnap = $store->getSectionPayload('catalog', []);
        $settingsSnap = $store->getSectionPayload('settings', []);
        $syncSnap = $store->getSectionPayload('sync_settings', []);
        $onlineSnap = $store->getSectionPayload('online_storefront', []);
        $ordersSnap = $store->getSectionPayload('history_orders', ['orders' => []]);
        $financeSnap = $store->getSectionPayload('history_finance', ['expenses' => [], 'inventory_dailies' => [], 'receipts' => []]);
        $chatSnap = $store->getSectionPayload('history_omnichannel', ['conversations' => [], 'messages' => []]);

        TenantDatabaseManager::runOnStore($store, function () use (
            $store,
            $catalogSnap,
            $settingsSnap,
            $syncSnap,
            $onlineSnap,
            $ordersSnap,
            $financeSnap,
            $chatSnap
        ) {
            $matIdMap = $this->writeMaterialsIntoCurrentTenant(
                $catalogSnap['raw_materials'] ?? [],
                $catalogSnap['price_histories'] ?? []
            );
            $this->writeCatalogIntoCurrentTenant(
                $catalogSnap['categories'] ?? [],
                $catalogSnap['products'] ?? [],
                $matIdMap
            );
            $this->writeSettingsMapIntoCurrentTenant($settingsSnap, $store);
            if (!empty($onlineSnap['settings']) && is_array($onlineSnap['settings'])) {
                $this->writeSettingsMapIntoCurrentTenant($onlineSnap['settings'], $store, false);
            }
            if (!empty($syncSnap)) {
                $this->writeSettingsMapIntoCurrentTenant($syncSnap, $store, false);
            }
            if (!empty($ordersSnap['orders'])) {
                $this->writeOrdersIntoCurrentTenant($ordersSnap['orders']);
            }
            if (!empty($financeSnap['expenses'])) {
                $this->writeExpensesIntoCurrentTenant($financeSnap['expenses']);
            }
            if (!empty($financeSnap['receipts']) || !empty($financeSnap['inventory_dailies'])) {
                $this->writeReceiptsAndDailiesIntoCurrentTenant(
                    $financeSnap['receipts'] ?? [],
                    $financeSnap['inventory_dailies'] ?? []
                );
            }
            if (!empty($chatSnap['conversations']) || !empty($chatSnap['messages'])) {
                $this->writeOmnichannelIntoCurrentTenant(
                    $chatSnap['conversations'] ?? [],
                    $chatSnap['messages'] ?? []
                );
            }
            $this->syncStoreIdentitySettingsInCurrentTenant($store);
            $this->syncEmployeesRosterIntoCurrentTenant($store);
            if ($this->isTrustStoreModel($store)) {
                $this->seedTrustCafeMenuInCurrentTenant();
            }
        });
    }

    /**
     * Hydrate or selectively re-sync a target cloned store's live tenant DB from per-tab source stores.
     * Supports multi-source mix-and-match cloning (e.g. POS from Cafe Store, Chat from Mala Store).
     */
    public function hydrateTenantFromTabSources(
        MyStore $targetStore,
        array $opts,
        array $tabSourceStores,
        string $phase = 'full',
        bool $preserveUnselected = false
    ): array {
        if ($targetStore->is_primary) {
            return [];
        }

        TenantDatabaseManager::ensureTenantMigrated($targetStore);

        $runCore = in_array($phase, ['core', 'full', 'staged_all'], true);
        $runFull = in_array($phase, ['full', 'staged_all'], true);
        $bp = is_array($opts['tab_blueprint'] ?? null) ? $opts['tab_blueprint'] : $targetStore->tab_blueprint;

        // Pre-fetch source data outside target write session (cleanly reading each tab's chosen source store!)
        $posSource = $tabSourceStores['pos'] ?? $tabSourceStores['pos2'] ?? null;
        $invSource = $tabSourceStores['inventory'] ?? null;
        $custSource = $tabSourceStores['customer_hub'] ?? null;
        $accessSource = $tabSourceStores['access'] ?? null;
        $kitchenSource = $tabSourceStores['kitchen'] ?? null;
        $chatSource = $tabSourceStores['chat'] ?? null;
        $dashSource = $tabSourceStores['dashboard'] ?? null;

        $wantPos = $runCore && (!empty($bp['pos']['enabled']) || !empty($bp['pos2']['enabled']))
            && (!empty($opts['include_catalog_menu']) || !empty($opts['module_pos_cashier']));
        $wantMaterials = $runCore && !empty($bp['inventory']['enabled'])
            && (!empty($opts['include_raw_materials']) || !empty($opts['module_inventory_materials']));
        $wantAccessSettings = $runCore && (!empty($opts['include_store_settings']) || !empty($opts['module_store_settings']));
        $wantOnline = $runCore && !empty($bp['customer_hub']['enabled']) && !empty($opts['module_online_qr']);

        $wantKitchenOrders = $runFull && !empty($bp['kitchen']['enabled']) && !empty($opts['include_history_orders']);
        $wantFinance = $runFull && (!empty($bp['dashboard']['enabled']) || !empty($bp['inventory']['enabled']))
            && !empty($opts['include_history_finance_inventory']);
        $wantChatHistory = $runFull && !empty($bp['chat']['enabled']) && !empty($opts['include_history_omnichannel_chat']);
        $wantChatSettings = $runFull && !empty($bp['chat']['enabled']);
        $wantSyncCreds = $runFull && !empty($opts['include_sync_credentials']);

        $posData = ($wantPos && $posSource) ? $this->readLiveDataFromStore($posSource, 'pos_catalog') : null;
        $matData = ($wantMaterials && $invSource) ? $this->readLiveDataFromStore($invSource, 'inventory_materials') : null;
        $accessSettingsRaw = ($wantAccessSettings && $accessSource) ? $this->readLiveDataFromStore($accessSource, 'settings_all') : [];
        $onlineSettingsRaw = ($wantOnline && $custSource) ? $this->readLiveDataFromStore($custSource, 'settings_all') : [];
        $ordersData = ($wantKitchenOrders && $kitchenSource) ? $this->readLiveDataFromStore($kitchenSource, 'kitchen_orders') : null;
        $financeData = ($wantFinance && $dashSource) ? $this->readLiveDataFromStore($dashSource, 'dashboard_finance') : null;
        $receiptData = ($wantFinance && $invSource) ? $this->readLiveDataFromStore($invSource, 'inventory_receipts') : null;
        $chatData = ($wantChatHistory && $chatSource) ? $this->readLiveDataFromStore($chatSource, 'omnichannel_chat') : null;
        $chatSettingsRaw = (($wantChatSettings || $wantSyncCreds) && $chatSource) ? $this->readLiveDataFromStore($chatSource, 'settings_all') : [];

        $syncedCounts = [
            'categories' => 0,
            'products' => 0,
            'materials' => 0,
            'orders' => 0,
            'conversations' => 0,
            'expenses' => 0,
            'receipts' => 0,
        ];

        TenantDatabaseManager::runOnStore($targetStore, function () use (
            $targetStore,
            $preserveUnselected,
            $posData,
            $matData,
            $accessSettingsRaw,
            $onlineSettingsRaw,
            $ordersData,
            $financeData,
            $receiptData,
            $chatData,
            $chatSettingsRaw,
            $wantSyncCreds,
            &$syncedCounts
        ) {
            // 1 & 2. Raw Materials first (to get new raw_material_id map) + POS Catalog (Categories & Products)
            $matIdMap = [];
            if ($matData !== null) {
                $matIdMap = $this->writeMaterialsIntoCurrentTenant($matData['raw_materials'] ?? [], $matData['price_histories'] ?? []);
                $syncedCounts['materials'] = count($matData['raw_materials'] ?? []);
            } elseif (!$preserveUnselected) {
                $this->writeMaterialsIntoCurrentTenant([], []);
            }

            if ($posData !== null) {
                $this->writeCatalogIntoCurrentTenant($posData['categories'] ?? [], $posData['products'] ?? [], $matIdMap);
                $syncedCounts['categories'] = count($posData['categories'] ?? []);
                $syncedCounts['products'] = count($posData['products'] ?? []);
            } elseif (!$preserveUnselected) {
                $this->writeCatalogIntoCurrentTenant([], [], $matIdMap);
            }

            // 3. General Store / Access Settings (excluding secrets & store identity)
            if (!empty($accessSettingsRaw)) {
                $generalMap = [];
                foreach ($accessSettingsRaw as $row) {
                    $k = (string) ($row['key'] ?? '');
                    if ($k === '' || $this->isCredentialKey($k) || in_array($k, ['store_location_name', 'store_phone', 'store_address', 'sync_isolation_key'], true)) {
                        continue;
                    }
                    $generalMap[$k] = $row['value'] ?? null;
                }
                $this->writeSettingsMapIntoCurrentTenant($generalMap, $targetStore, false);
            }

            // 4. Online Customer Hub 3-in-1 Settings
            if (!empty($onlineSettingsRaw)) {
                $onlineMap = [];
                foreach ($onlineSettingsRaw as $row) {
                    $k = (string) ($row['key'] ?? '');
                    if (str_starts_with($k, 'online_') || str_starts_with($k, 'loyalty_') || $k === 'promo_banners_json') {
                        $onlineMap[$k] = $row['value'] ?? null;
                    }
                }
                $this->writeSettingsMapIntoCurrentTenant($onlineMap, $targetStore, false);
            }

            // 5. Chat Non-secret Settings + Optional Sync Credentials
            if (!empty($chatSettingsRaw)) {
                $chatMap = [];
                foreach ($chatSettingsRaw as $row) {
                    $k = (string) ($row['key'] ?? '');
                    if ($k === '') {
                        continue;
                    }
                    if ($this->isCredentialKey($k)) {
                        if ($wantSyncCreds) {
                            $chatMap[$k] = $row['value'] ?? null;
                        }
                    } elseif (str_starts_with($k, 'chat_') || str_starts_with($k, 'ai_')) {
                        $chatMap[$k] = $row['value'] ?? null;
                    }
                }
                $this->writeSettingsMapIntoCurrentTenant($chatMap, $targetStore, false);
            }

            // 6. Kitchen Orders (when Full + history enabled)
            if ($ordersData !== null) {
                $this->writeOrdersIntoCurrentTenant($ordersData['orders'] ?? []);
                $syncedCounts['orders'] = count($ordersData['orders'] ?? []);
            }

            // 7. Finance & Receipts (when Full + history enabled)
            if ($financeData !== null) {
                $this->writeExpensesIntoCurrentTenant($financeData['expenses'] ?? [], $financeData['master_summaries'] ?? []);
                $syncedCounts['expenses'] = count($financeData['expenses'] ?? []);
            }
            if ($receiptData !== null) {
                $this->writeReceiptsAndDailiesIntoCurrentTenant(
                    $receiptData['receipts'] ?? [],
                    $receiptData['inventory_dailies'] ?? []
                );
                $syncedCounts['receipts'] = count($receiptData['receipts'] ?? []);
            }

            // 8. Omnichannel Chat History (when Full + history enabled)
            if ($chatData !== null) {
                $this->writeOmnichannelIntoCurrentTenant(
                    $chatData['conversations'] ?? [],
                    $chatData['messages'] ?? []
                );
                $syncedCounts['conversations'] = count($chatData['conversations'] ?? []);
            }

            // 9. Always stamp target store's own identity & hydrate target store's employees/admin roster
            $this->syncStoreIdentitySettingsInCurrentTenant($targetStore);
            $this->syncEmployeesRosterIntoCurrentTenant($targetStore);
            if ($this->isTrustStoreModel($targetStore)) {
                $this->seedTrustCafeMenuInCurrentTenant();
            }
        });

        return $syncedCounts;
    }

    public function isTrustStoreModel(?MyStore $store): bool
    {
        if (!$store || $store->is_primary) {
            return false;
        }
        $name = mb_strtolower((string) $store->name);
        $shortName = mb_strtolower((string) $store->short_name);
        $slug = strtolower((string) $store->slug);
        return str_contains($name, 'trust') || str_contains($shortName, 'trust') || str_starts_with($slug, 'trust');
    }

    /**
     * Ensure an existing or newly cloned Trust store uses the 6 cafe/bistro categories
     * and 12 mock menu items (2 per category with images), running strictly once so manual edits persist.
     */
    public function ensureTrustCafeCategoriesAndMockMenuInCurrentTenant(): void
    {
        if (!Schema::hasTable('categories') || !Schema::hasTable('products') || !Schema::hasTable('settings')) {
            return;
        }
        if (Setting::get('trust_cafe_menu_v1_seeded') === '1') {
            return;
        }

        $this->seedTrustCafeMenuInCurrentTenant();
    }

    public function seedTrustCafeMenuInCurrentTenant(): void
    {
        if (!Schema::hasTable('categories') || !Schema::hasTable('products') || !Schema::hasTable('settings')) {
            return;
        }

        $categoriesSpec = [
            [
                'slug' => 'trust-coffee',
                'name' => 'เมนูกาแฟ',
                'icon' => 'assets/trust/coffee-espresso.jpg',
                'sort_order' => 1,
                'items' => [
                    [
                        'name' => 'เอสเปรสโซ่เย็น (Iced Espresso TRUST)',
                        'description' => 'กาแฟคั่วกลาง-เข้ม รสเข้มข้นหอมมัน สไตล์ TRUST',
                        'price_per_stick' => 65,
                        'stock_sticks' => 120,
                        'image_url' => 'assets/trust/coffee-espresso.jpg',
                    ],
                    [
                        'name' => 'ลาเต้เย็น (Iced Latte TRUST)',
                        'description' => 'ช็อตเอสเปรสโซ่ผสมนมสดเย็นเนื้อนุ่ม กลมกล่อม',
                        'price_per_stick' => 70,
                        'stock_sticks' => 120,
                        'image_url' => 'assets/trust/coffee-latte.svg',
                    ],
                ],
            ],
            [
                'slug' => 'trust-non-coffee',
                'name' => 'เมนูนอนกาแฟ',
                'icon' => 'assets/trust/noncoffee-matcha.jpg',
                'sort_order' => 2,
                'items' => [
                    [
                        'name' => 'มัทฉะลาเต้เย็น (Iced Matcha Latte)',
                        'description' => 'ผงมัทฉะแท้พรีเมียมชงสดกับนมสดเย็น หวานน้อยหอมละมุน',
                        'price_per_stick' => 75,
                        'stock_sticks' => 100,
                        'image_url' => 'assets/trust/noncoffee-matcha.jpg',
                    ],
                    [
                        'name' => 'โกโก้เย็นซิกเนเจอร์ (Signature Iced Cocoa)',
                        'description' => 'โกโก้เข้มข้นพรีเมียม ผสานนมสดเย็นเนื้อเนียน',
                        'price_per_stick' => 65,
                        'stock_sticks' => 100,
                        'image_url' => 'assets/trust/noncoffee-cocoa.svg',
                    ],
                ],
            ],
            [
                'slug' => 'trust-soda',
                'name' => 'เมนู Soda',
                'icon' => 'assets/trust/soda-strawberry.jpg',
                'sort_order' => 3,
                'items' => [
                    [
                        'name' => 'อิตาเลียนโซดาสตรอว์เบอร์รี่',
                        'description' => 'สตรอว์เบอร์รี่ซอสฉ่ำ ซ่าสดชื่นตัดเลี่ยน',
                        'price_per_stick' => 60,
                        'stock_sticks' => 100,
                        'image_url' => 'assets/trust/soda-strawberry.jpg',
                    ],
                    [
                        'name' => 'ยูซุน้ำผึ้งโซดา (Yuzu Honey Soda)',
                        'description' => 'ส้มยูซุญี่ปุ่นหอมสดชื่นผสมน้ำผึ้งและโซดาซ่า',
                        'price_per_stick' => 65,
                        'stock_sticks' => 100,
                        'image_url' => 'assets/trust/soda-yuzu.jpg',
                    ],
                ],
            ],
            [
                'slug' => 'trust-tea',
                'name' => 'เมนู ชา',
                'icon' => 'assets/trust/tea-thai.jpg',
                'sort_order' => 4,
                'items' => [
                    [
                        'name' => 'ชาไทยเย็น (Iced Thai Tea)',
                        'description' => 'ใบชาไทยสูตรโบราณ ชงเข้มข้น หอมมัน',
                        'price_per_stick' => 60,
                        'stock_sticks' => 110,
                        'image_url' => 'assets/trust/tea-thai.jpg',
                    ],
                    [
                        'name' => 'ชามะนาวเย็น (Iced Lemon Tea)',
                        'description' => 'ชาแดงคัดพิเศษคั้นมะนาวสด เย็นชื่นใจ',
                        'price_per_stick' => 55,
                        'stock_sticks' => 110,
                        'image_url' => 'assets/trust/tea-lemon.jpg',
                    ],
                ],
            ],
            [
                'slug' => 'trust-dessert-toast',
                'name' => 'เมนู ขนม/โทสต์',
                'icon' => 'assets/trust/toast-honey.jpg',
                'sort_order' => 5,
                'items' => [
                    [
                        'name' => 'ฮันนี่โทสต์คาราเมลไอศกรีม',
                        'description' => 'ขนมปังโทสต์อบเนยกรอบนอกนุ่มใน เสิร์ฟคู่ไอศกรีมวานิลลาและน้ำผึ้ง',
                        'price_per_stick' => 129,
                        'stock_sticks' => 40,
                        'image_url' => 'assets/trust/toast-honey.jpg',
                    ],
                    [
                        'name' => 'โทสต์เนยน้ำตาลอบกรอบ',
                        'description' => 'ขนมปังแผ่นหนาชุ่มเนยสด โรยน้ำตาลคาราเมลกรอบหอม',
                        'price_per_stick' => 79,
                        'stock_sticks' => 60,
                        'image_url' => 'assets/trust/toast-butter.jpg',
                    ],
                ],
            ],
            [
                'slug' => 'trust-food',
                'name' => 'เมนูอาหาร',
                'icon' => 'assets/trust/food-basil.jpg',
                'sort_order' => 6,
                'items' => [
                    [
                        'name' => 'ข้าวกะเพราหมูสับไข่ดาว',
                        'description' => 'กะเพราผัดแห้งหอมพริกกระเทียม เสิร์ฟคู่ข้าวหอมมะลิและไข่ดาวกรอบ',
                        'price_per_stick' => 89,
                        'stock_sticks' => 50,
                        'image_url' => 'assets/trust/food-basil.jpg',
                    ],
                    [
                        'name' => 'สปาเก็ตตี้ขี้เมาไก่',
                        'description' => 'เส้นสปาเก็ตตี้ผัดขี้เมารสจัดจ้าน พริกไทยอ่อนและใบโหระพา',
                        'price_per_stick' => 109,
                        'stock_sticks' => 50,
                        'image_url' => 'assets/trust/food-spaghetti.jpg',
                    ],
                ],
            ],
        ];

        // Clear old Mala-inherited categories & products cleanly before seeding Trust's 6 categories & 12 items
        DB::table('products')->delete();
        DB::table('categories')->delete();

        $prodSort = 1;
        foreach ($categoriesSpec as $catSpec) {
            $cat = Category::create([
                'name' => $catSpec['name'],
                'slug' => $catSpec['slug'],
                'icon' => $catSpec['icon'],
                'sort_order' => $catSpec['sort_order'],
                'is_active' => true,
            ]);

            foreach ($catSpec['items'] as $item) {
                $payload = [
                    'category_id' => $cat->id,
                    'raw_material_id' => null,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price_per_stick' => $item['price_per_stick'],
                    'image_url' => $item['image_url'],
                    'stock_sticks' => $item['stock_sticks'],
                    'is_available' => true,
                    'supports_grill' => false,
                    'supports_soup' => false,
                    'sort_order' => $prodSort++,
                ];
                if (Schema::hasColumn('products', 'options_json')) {
                    $payload['options_json'] = Product::defaultTrustOptionsForCategory($catSpec['slug'], $item['name']);
                }
                Product::create($payload);
            }
        }

        Setting::set('trust_cafe_menu_v1_seeded', '1', 'store');
    }

    /**
     * Sync target store's central `my_store_employees` + store admin into its live tenant `users`, `staff_profiles`, and `settings`.
     */
    public function syncEmployeesIntoTenant(MyStore $store): void
    {
        if ($store->is_primary || !TenantDatabaseManager::isTenantProvisioned($store)) {
            return;
        }

        TenantDatabaseManager::runOnStore($store, function () use ($store) {
            $this->syncStoreIdentitySettingsInCurrentTenant($store);
            $this->syncEmployeesRosterIntoCurrentTenant($store);
            if ($this->isTrustStoreModel($store)) {
                $this->seedTrustCafeMenuInCurrentTenant();
            }
        });
    }

    /**
     * Ensure an authenticated runtime User exists inside the active tenant DB and return it for Auth::setUser().
     */
    public function ensureRuntimeUserInCurrentTenant(
        MyStore $store,
        string $email,
        ?string $name = null,
        ?string $role = null,
        bool $isSuperAdmin = false,
        ?MyStoreEmployee $storeEmp = null
    ): User {
        $cleanEmail = strtolower(trim($email));
        $user = User::whereRaw('LOWER(email) = ?', [$cleanEmail])->first();

        if (!$user) {
            $pwdHash = $storeEmp?->password_hash
                ?: ($cleanEmail === strtolower((string) $store->store_admin_email) ? $store->store_admin_password_hash : null)
                ?: Hash::make(Str::random(32));

            $user = User::create([
                'name' => $name ?: ($storeEmp?->name ?: ($store->store_admin_name ?: 'ผู้ดูแลร้าน')),
                'email' => $cleanEmail,
                'password' => $pwdHash,
            ]);
        }

        if (Schema::hasTable('staff_profiles')) {
            $isAdminRole = $isSuperAdmin
                || strtolower((string) ($role ?: $storeEmp?->role ?: 'Admin')) === 'admin'
                || $cleanEmail === strtolower((string) $store->store_admin_email);

            $perms = $isAdminRole
                ? AccessControlService::getAllPermissionKeys()
                : ($storeEmp ? $storeEmp->decodeJsonColumn('permissions_json', []) : []);

            StaffProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'staff_code' => 'ST-' . str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
                    'position' => $storeEmp?->position ?: ($isSuperAdmin ? 'Super Admin' : ($isAdminRole ? 'ผู้ดูแลร้านหลัก' : 'พนักงาน')),
                    'is_active' => $storeEmp ? (bool) $storeEmp->is_active : true,
                    'permissions_override' => !empty($perms) ? $perms : null,
                ]
            );
        }

        return $user;
    }

    /**
     * Collect real live record counts from a provisioned cloned store's tenant DB.
     */
    public function collectLiveTenantCounts(MyStore $store): ?array
    {
        if ($store->is_primary || !TenantDatabaseManager::isTenantProvisioned($store)) {
            return null;
        }

        return TenantDatabaseManager::runOnStore($store, function () use ($store): array {
            $emps = $store->employees()->where('is_active', true)->get();
            $attCount = $emps->sum(fn (MyStoreEmployee $e) => count($e->decodeJsonColumn('attendance_logs_json', [])));

            return [
                'categories_count' => Schema::hasTable('categories') ? Category::count() : 0,
                'products_count' => Schema::hasTable('products') ? Product::count() : 0,
                'materials_count' => Schema::hasTable('raw_materials') ? RawMaterial::count() : 0,
                'employees_count' => $emps->count(),
                'orders_history_count' => Schema::hasTable('orders') ? Order::count() : 0,
                'attendance_history_count' => $attCount,
            ];
        });
    }

    protected function writeCatalogIntoCurrentTenant(array $categories, array $products, array $matIdMap = []): void
    {
        if (!Schema::hasTable('categories') || !Schema::hasTable('products')) {
            return;
        }

        DB::table('products')->delete();
        DB::table('categories')->delete();

        $catIdMap = [];
        foreach ($categories as $idx => $cat) {
            $oldId = $cat['id'] ?? null;
            $row = $this->filterColumns('categories', $cat);
            unset($row['id']);
            if (empty($row['slug'])) {
                $row['slug'] = Str::slug((string) ($row['name'] ?? 'cat-' . ($idx + 1))) ?: ('cat-' . ($idx + 1));
            }
            $row['created_at'] = $row['created_at'] ?? now();
            $row['updated_at'] = $row['updated_at'] ?? now();
            $newId = DB::table('categories')->insertGetId($row);
            if ($oldId !== null) {
                $catIdMap[(int) $oldId] = (int) $newId;
            }
        }

        $firstCatId = !empty($catIdMap) ? reset($catIdMap) : null;
        foreach ($products as $prod) {
            $row = $this->filterColumns('products', $prod);
            unset($row['id']);
            $oldCatId = isset($prod['category_id']) ? (int) $prod['category_id'] : null;
            if ($oldCatId !== null && isset($catIdMap[$oldCatId])) {
                $row['category_id'] = $catIdMap[$oldCatId];
            } elseif ($firstCatId !== null) {
                $row['category_id'] = $firstCatId;
            }
            $oldMatId = isset($prod['raw_material_id']) && is_numeric($prod['raw_material_id'])
                ? (int) $prod['raw_material_id']
                : null;
            if ($oldMatId !== null) {
                $row['raw_material_id'] = $matIdMap[$oldMatId] ?? null;
            }
            $row['created_at'] = $row['created_at'] ?? now();
            $row['updated_at'] = $row['updated_at'] ?? now();
            DB::table('products')->insert($row);
        }
    }

    /**
     * @return array<int, int> Map of source raw_material_id => tenant raw_material_id
     */
    protected function writeMaterialsIntoCurrentTenant(array $materials, array $priceHistories): array
    {
        if (!Schema::hasTable('raw_materials')) {
            return [];
        }

        if (Schema::hasTable('price_histories')) {
            DB::table('price_histories')->delete();
        }
        DB::table('raw_materials')->delete();

        $matIdMap = [];
        foreach ($materials as $mat) {
            $oldId = $mat['id'] ?? null;
            $row = $this->filterColumns('raw_materials', $mat);
            unset($row['id']);
            $row['created_at'] = $row['created_at'] ?? now();
            $row['updated_at'] = $row['updated_at'] ?? now();
            $newId = DB::table('raw_materials')->insertGetId($row);
            if ($oldId !== null) {
                $matIdMap[(int) $oldId] = (int) $newId;
            }
        }

        if (Schema::hasTable('price_histories')) {
            foreach ($priceHistories as $ph) {
                $oldMatId = isset($ph['raw_material_id']) ? (int) $ph['raw_material_id'] : null;
                if ($oldMatId === null || !isset($matIdMap[$oldMatId])) {
                    continue;
                }
                $row = $this->filterColumns('price_histories', $ph);
                unset($row['id']);
                $row['raw_material_id'] = $matIdMap[$oldMatId];
                $row['created_at'] = $row['created_at'] ?? now();
                $row['updated_at'] = $row['updated_at'] ?? now();
                DB::table('price_histories')->insert($row);
            }
        }

        return $matIdMap;
    }

    protected function writeOrdersIntoCurrentTenant(array $orders): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        if (Schema::hasTable('order_items')) {
            DB::table('order_items')->delete();
        }
        DB::table('orders')->delete();

        $productByName = Schema::hasTable('products')
            ? DB::table('products')->pluck('id', 'name')->toArray()
            : [];

        foreach ($orders as $ord) {
            $items = is_array($ord['items'] ?? null) ? $ord['items'] : [];
            $row = $this->filterColumns('orders', $ord);
            unset($row['id']);
            $row['created_at'] = $row['created_at'] ?? now();
            $row['updated_at'] = $row['updated_at'] ?? now();
            $newOrderId = DB::table('orders')->insertGetId($row);

            if (Schema::hasTable('order_items')) {
                foreach ($items as $item) {
                    $itemRow = $this->filterColumns('order_items', $item);
                    unset($itemRow['id']);
                    $itemRow['order_id'] = $newOrderId;
                    if (!empty($item['product_name']) && isset($productByName[$item['product_name']])) {
                        $itemRow['product_id'] = $productByName[$item['product_name']];
                    }
                    $itemRow['created_at'] = $itemRow['created_at'] ?? now();
                    $itemRow['updated_at'] = $itemRow['updated_at'] ?? now();
                    try {
                        DB::table('order_items')->insert($itemRow);
                    } catch (\Throwable $e) {
                        // Skip item if source product_id does not exist in mixed-catalog tenant
                    }
                }
            }
        }
    }

    protected function writeExpensesIntoCurrentTenant(array $expenses, array $summaries = []): void
    {
        if (Schema::hasTable('expenses')) {
            DB::table('expenses')->delete();
            foreach ($expenses as $exp) {
                $row = $this->filterColumns('expenses', $exp);
                unset($row['id']);
                $row['created_at'] = $row['created_at'] ?? now();
                $row['updated_at'] = $row['updated_at'] ?? now();
                DB::table('expenses')->insert($row);
            }
        }

        if (!empty($summaries) && Schema::hasTable('master_summaries')) {
            DB::table('master_summaries')->delete();
            foreach ($summaries as $ms) {
                $row = $this->filterColumns('master_summaries', $ms);
                unset($row['id']);
                $row['created_at'] = $row['created_at'] ?? now();
                $row['updated_at'] = $row['updated_at'] ?? now();
                DB::table('master_summaries')->insert($row);
            }
        }
    }

    protected function writeReceiptsAndDailiesIntoCurrentTenant(array $receipts, array $dailies): void
    {
        if (Schema::hasTable('receipts')) {
            if (Schema::hasTable('receipt_items')) {
                DB::table('receipt_items')->delete();
            }
            DB::table('receipts')->delete();

            foreach ($receipts as $rec) {
                $items = is_array($rec['items'] ?? null) ? $rec['items'] : [];
                $row = $this->filterColumns('receipts', $rec);
                unset($row['id']);
                $row['created_at'] = $row['created_at'] ?? now();
                $row['updated_at'] = $row['updated_at'] ?? now();
                $newRecId = DB::table('receipts')->insertGetId($row);

                if (Schema::hasTable('receipt_items')) {
                    foreach ($items as $item) {
                        $itemRow = $this->filterColumns('receipt_items', $item);
                        unset($itemRow['id']);
                        $itemRow['receipt_id'] = $newRecId;
                        $itemRow['created_at'] = $itemRow['created_at'] ?? now();
                        $itemRow['updated_at'] = $itemRow['updated_at'] ?? now();
                        try {
                            DB::table('receipt_items')->insert($itemRow);
                        } catch (\Throwable $e) {
                        }
                    }
                }
            }
        }

        if (Schema::hasTable('inventory_dailies')) {
            DB::table('inventory_dailies')->delete();
            foreach ($dailies as $daily) {
                $row = $this->filterColumns('inventory_dailies', $daily);
                unset($row['id']);
                $row['created_at'] = $row['created_at'] ?? now();
                $row['updated_at'] = $row['updated_at'] ?? now();
                try {
                    DB::table('inventory_dailies')->insert($row);
                } catch (\Throwable $e) {
                }
            }
        }
    }

    protected function writeOmnichannelIntoCurrentTenant(array $conversations, array $messages): void
    {
        if (Schema::hasTable('social_conversations')) {
            DB::table('social_conversations')->delete();
            foreach ($conversations as $conv) {
                $row = $this->filterColumns('social_conversations', $conv);
                unset($row['id']);
                if (isset($row['metadata']) && is_array($row['metadata'])) {
                    $row['metadata'] = json_encode($row['metadata'], JSON_UNESCAPED_UNICODE);
                }
                $row['created_at'] = $row['created_at'] ?? now();
                $row['updated_at'] = $row['updated_at'] ?? now();
                try {
                    DB::table('social_conversations')->insert($row);
                } catch (\Throwable $e) {
                }
            }
        }

        if (Schema::hasTable('chat_messages')) {
            DB::table('chat_messages')->delete();
            foreach ($messages as $msg) {
                $row = $this->filterColumns('chat_messages', $msg);
                unset($row['id']);
                $row['created_at'] = $row['created_at'] ?? now();
                $row['updated_at'] = $row['updated_at'] ?? now();
                try {
                    DB::table('chat_messages')->insert($row);
                } catch (\Throwable $e) {
                }
            }
        }
    }

    protected function writeSettingsMapIntoCurrentTenant(array $settingsMap, MyStore $store, bool $overrideIdentity = false): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        foreach ($settingsMap as $key => $val) {
            if (!is_string($key) || $key === '') {
                continue;
            }
            if (!$overrideIdentity && in_array($key, ['store_location_name', 'store_phone', 'store_address', 'sync_isolation_key'], true)) {
                continue;
            }
            $strVal = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : $val;
            Setting::set($key, $strVal, 'store');
        }
    }

    protected function syncStoreIdentitySettingsInCurrentTenant(MyStore $store): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        Setting::set('store_location_name', $store->name, 'store');
        Setting::set('store_phone', $store->phone ?: '', 'store');
        Setting::set('store_address', $store->address ?: '', 'store');
        Setting::set('sync_isolation_key', $store->sync_isolation_key, 'store');
        Setting::set('store_slug', $store->slug, 'store');
        Setting::set('store_code', $store->code, 'store');
    }

    protected function syncEmployeesRosterIntoCurrentTenant(MyStore $store): void
    {
        if (!Schema::hasTable('users') || !Schema::hasTable('settings')) {
            return;
        }

        $storeEmps = $store->employees()->orderBy('id')->get();
        $accessUsersList = [];

        foreach ($storeEmps as $emp) {
            $email = strtolower(trim((string) $emp->email));
            if ($email === '') {
                continue;
            }

            $user = $this->ensureRuntimeUserInCurrentTenant(
                $store,
                $email,
                $emp->name,
                $emp->role,
                LoginLandingResolver::isSuperAdminEmail($email),
                $emp
            );

            $empKey = 'emp_t_' . $emp->id;
            $accessUsersList[] = [
                'id' => $empKey,
                'user_id' => $user->id,
                'name' => $emp->name,
                'full_name' => $emp->full_name ?: $emp->name,
                'email' => $email,
                'phone' => $emp->phone ?: '',
                'role' => $emp->role ?: 'Employee',
                'role_label' => $emp->role_label ?: ($emp->role ?: 'พนักงาน'),
                'branch' => $emp->branch ?: ($store->short_name ?: $store->name),
                'position' => $emp->position ?: '',
                'job_title' => $emp->job_title ?: '',
                'initials' => $emp->initials ?: mb_substr((string) $emp->name, 0, 2),
                'color' => $emp->color ?: 'bg-amber-600',
                'status' => $emp->is_active ? 'active' : 'suspended',
            ];

            $empPayload = [
                'profile' => $emp->decodeJsonColumn('profile_json', []),
                'schedule' => $emp->decodeJsonColumn('schedule_json', []),
                'payroll' => $emp->decodeJsonColumn('payroll_json', []),
                'leave' => $emp->decodeJsonColumn('leave_json', []),
                'wage_kpi' => $emp->decodeJsonColumn('wage_kpi_json', []),
            ];
            Setting::set("employee_data_{$empKey}", json_encode($empPayload, JSON_UNESCAPED_UNICODE), 'employee');

            $attRaw = $emp->decodeJsonColumn('attendance_logs_json', []);
            foreach ($attRaw as $item) {
                if (is_array($item) && !empty($item['date_key'])) {
                    Setting::set("attendance_today_{$empKey}_{$item['date_key']}", json_encode($item['data'] ?? $item, JSON_UNESCAPED_UNICODE), 'attendance');
                }
            }
        }

        // Also ensure Root Super Admin has a tenant account so entering from MyStore always has full access
        $rootEmail = LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL;
        $hasRootInList = collect($accessUsersList)->contains(fn ($u) => strtolower((string) ($u['email'] ?? '')) === $rootEmail);
        if (!$hasRootInList) {
            $rootUser = $this->ensureRuntimeUserInCurrentTenant($store, $rootEmail, 'Munib Salaemae', 'Admin', true);
            $accessUsersList[] = [
                'id' => 'usr_root',
                'user_id' => $rootUser->id,
                'name' => $rootUser->name,
                'full_name' => $rootUser->name,
                'email' => $rootEmail,
                'role' => 'Admin',
                'role_label' => 'Super Admin',
                'branch' => $store->short_name ?: $store->name,
                'initials' => 'MS',
                'color' => 'bg-slate-900',
                'status' => 'active',
            ];
        }

        Setting::set('access_users_list', json_encode($accessUsersList, JSON_UNESCAPED_UNICODE), 'access');
    }

    protected function readSnapshotFallback(MyStore $sourceStore, string $section): array
    {
        return match ($section) {
            'pos_catalog' => [
                'categories' => $sourceStore->getSectionPayload('catalog', [])['categories'] ?? [],
                'products' => $sourceStore->getSectionPayload('catalog', [])['products'] ?? [],
            ],
            'inventory_materials' => [
                'raw_materials' => $sourceStore->getSectionPayload('catalog', [])['raw_materials'] ?? [],
                'price_histories' => $sourceStore->getSectionPayload('catalog', [])['price_histories'] ?? [],
            ],
            'inventory_receipts' => [
                'receipts' => $sourceStore->getSectionPayload('history_finance', [])['receipts'] ?? [],
                'inventory_dailies' => $sourceStore->getSectionPayload('history_finance', [])['inventory_dailies'] ?? [],
            ],
            'dashboard_finance' => [
                'expenses' => $sourceStore->getSectionPayload('history_finance', [])['expenses'] ?? [],
                'master_summaries' => [],
            ],
            'kitchen_orders' => [
                'orders' => $sourceStore->getSectionPayload('history_orders', [])['orders'] ?? [],
            ],
            'omnichannel_chat' => [
                'conversations' => $sourceStore->getSectionPayload('history_omnichannel', [])['conversations'] ?? [],
                'messages' => $sourceStore->getSectionPayload('history_omnichannel', [])['messages'] ?? [],
            ],
            'settings_all' => collect(array_merge(
                $sourceStore->getSectionPayload('settings', []),
                $sourceStore->getSectionPayload('sync_settings', []),
                $sourceStore->getSectionPayload('online_storefront', [])['settings'] ?? []
            ))->map(fn ($v, $k) => ['key' => $k, 'value' => $v, 'group' => 'store'])->values()->toArray(),
            default => [],
        };
    }

    protected function filterColumns(string $table, array $row): array
    {
        $connName = DB::getDefaultConnection();
        $cacheKey = $connName . ':' . $table;
        if (!isset($this->columnCache[$cacheKey])) {
            $this->columnCache[$cacheKey] = Schema::getColumnListing($table);
        }

        $filtered = array_intersect_key($row, array_flip($this->columnCache[$cacheKey]));
        foreach ($filtered as $k => $v) {
            if (is_array($v)) {
                $filtered[$k] = json_encode($v, JSON_UNESCAPED_UNICODE);
            }
        }

        return $filtered;
    }

    protected function isCredentialKey(string $key): bool
    {
        foreach ([
            'omnichannel_', 'meta_', 'instagram_', 'tiktok_', 'line_',
            'webhook_', 'promptpay_qr', 'gemini_', 'android_webhook',
        ] as $prefix) {
            if (str_starts_with(strtolower($key), $prefix)) {
                return true;
            }
        }
        return false;
    }
}
