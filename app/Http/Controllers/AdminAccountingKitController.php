<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\MyStore;
use App\Models\Order;
use App\Models\RawMaterial;
use App\Models\Receipt;
use App\Models\Setting;
use App\Services\MyStoreTenantHydrator;
use App\Services\TenantDatabaseManager;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminAccountingKitController extends Controller
{
    public const CATEGORY_SETTING_KEY = 'accounting_kit_categories_v1';
    public const MANUAL_ENTRIES_KEY = 'accounting_kit_manual_entries_v1';
    public const DAILY_CASH_KEY = 'accounting_kit_daily_cash_v1';
    public const CASH_DEPOSITS_KEY = 'accounting_kit_cash_deposits_v1';
    public const DELETED_CASH_IDS_KEY = 'accounting_kit_deleted_cash_ids_v1';
    public const EXCLUDED_IDS_KEY = 'accounting_kit_excluded_ids_v1';

    public function index(): View
    {
        $store = $this->ensureTrustStore();

        return view('admin.accounting.index', [
            'store' => $store,
            'accountingBoot' => $this->buildTrustBootPayload($store),
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $version = $this->computeSyncVersion();

        if ($request->filled('version') && $request->query('version') === $version) {
            return response()->json([
                'unchanged' => true,
                'version' => $version,
                'serverTime' => Carbon::now('Asia/Bangkok')->format('H:i:s'),
            ]);
        }

        $boot = $this->buildTrustBootPayload($store, $version);

        return response()->json([
            'unchanged' => false,
            'version' => $version,
            'serverTime' => Carbon::now('Asia/Bangkok')->format('H:i:s'),
            'syncData' => $boot['syncData'],
            'categories' => $boot['categories'],
        ]);
    }

    public function saveManualEntries(Request $request): JsonResponse
    {
        $store = $this->ensureTrustStore();

        $validated = $request->validate([
            'action' => 'required|string|in:upsert,upsert_batch,delete,delete_batch,sync',
            'entry' => 'nullable|array',
            'entry_id' => 'nullable|string|max:140',
            'entries' => 'nullable|array',
            'entry_ids' => 'nullable|array',
            'entry_ids.*' => 'string|max:140',
        ]);

        $entries = $this->readJsonSettingArray(self::MANUAL_ENTRIES_KEY);
        $excluded = $this->readJsonSettingArray(self::EXCLUDED_IDS_KEY);
        $action = $validated['action'];

        if ($action === 'upsert' && is_array($validated['entry'] ?? null)) {
            $incoming = $this->normalizeManualEntry($validated['entry'], $store);
            if ($incoming !== null) {
                $entries = array_values(array_filter($entries, fn ($e) => ($e['id'] ?? '') !== $incoming['id']));
                array_unshift($entries, $incoming);
                $excluded = array_values(array_filter($excluded, fn ($id) => $id !== $incoming['id']));
            }
        } elseif ($action === 'upsert_batch' && is_array($validated['entries'] ?? null)) {
            foreach (array_reverse($validated['entries']) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $incoming = $this->normalizeManualEntry($row, $store);
                if ($incoming === null) {
                    continue;
                }
                $entries = array_values(array_filter($entries, fn ($e) => ($e['id'] ?? '') !== $incoming['id']));
                array_unshift($entries, $incoming);
                $excluded = array_values(array_filter($excluded, fn ($id) => $id !== $incoming['id']));
            }
        } elseif ($action === 'delete' && !empty($validated['entry_id'])) {
            $delId = (string) $validated['entry_id'];
            $entries = array_values(array_filter($entries, fn ($e) => ($e['id'] ?? '') !== $delId));
            if (!in_array($delId, $excluded, true) && !str_starts_with($delId, 'TX-TRUST-')) {
                $excluded[] = $delId;
            }
        } elseif ($action === 'delete_batch' && is_array($validated['entry_ids'] ?? null)) {
            $delIds = array_values(array_unique(array_filter(array_map('strval', $validated['entry_ids']))));
            $delMap = array_flip($delIds);
            $entries = array_values(array_filter($entries, fn ($e) => !isset($delMap[(string) ($e['id'] ?? '')])));
            foreach ($delIds as $delId) {
                if (!in_array($delId, $excluded, true) && !str_starts_with($delId, 'TX-TRUST-')) {
                    $excluded[] = $delId;
                }
            }
        } elseif ($action === 'sync' && is_array($validated['entries'] ?? null)) {
            $cleaned = [];
            foreach ($validated['entries'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $norm = $this->normalizeManualEntry($row, $store);
                if ($norm !== null) {
                    $cleaned[] = $norm;
                }
            }
            $entries = $cleaned;
        }

        if (Schema::hasTable('settings')) {
            Setting::set(self::MANUAL_ENTRIES_KEY, json_encode(array_slice(array_values($entries), 0, 1000), JSON_UNESCAPED_UNICODE), 'finance');
            Setting::set(self::EXCLUDED_IDS_KEY, json_encode(array_values(array_unique($excluded)), JSON_UNESCAPED_UNICODE), 'finance');
        }

        $version = $this->computeSyncVersion();

        return response()->json([
            'success' => true,
            'version' => $version,
            'syncData' => $this->buildLiveSyncPayload($store, $version),
        ]);
    }

    public function saveCashState(Request $request): JsonResponse
    {
        $store = $this->ensureTrustStore();

        $validated = $request->validate([
            'key' => 'required|string|in:pos_daily_cash_records,pos_cash_deposits,pos_deleted_cash_ids,pos_deleted_ids',
            'records' => 'present',
        ]);

        $key = (string) $validated['key'];
        $rawRecords = $validated['records'];

        if ($key === 'pos_deleted_cash_ids' || $key === 'pos_deleted_ids') {
            $existingDeleted = $this->readJsonSettingArray(self::DELETED_CASH_IDS_KEY);
            $incomingList = [];
            if (is_array($rawRecords)) {
                $candidate = array_key_exists('dailyCash', $rawRecords) && is_array($rawRecords['dailyCash'])
                    ? $rawRecords['dailyCash']
                    : $rawRecords;
                foreach ($candidate as $did) {
                    $s = trim((string) $did);
                    if ($s !== '') {
                        $incomingList[] = $s;
                    }
                }
            }
            $mergedDeleted = array_slice(array_values(array_unique(array_merge($existingDeleted, $incomingList))), -1000);
            $delMap = array_flip($mergedDeleted);

            $dailyCash = array_values(array_filter(
                $this->readJsonSettingArray(self::DAILY_CASH_KEY),
                fn ($r) => is_array($r) && !empty($r['id']) && !isset($delMap[(string) $r['id']])
            ));
            $cashDeposits = array_values(array_filter(
                $this->readJsonSettingArray(self::CASH_DEPOSITS_KEY),
                fn ($r) => is_array($r) && !empty($r['id']) && !isset($delMap[(string) $r['id']])
            ));

            if (Schema::hasTable('settings')) {
                Setting::set(self::DELETED_CASH_IDS_KEY, json_encode($mergedDeleted, JSON_UNESCAPED_UNICODE), 'finance');
                Setting::set(self::DAILY_CASH_KEY, json_encode($dailyCash, JSON_UNESCAPED_UNICODE), 'finance');
                Setting::set(self::CASH_DEPOSITS_KEY, json_encode($cashDeposits, JSON_UNESCAPED_UNICODE), 'finance');
            }
        } else {
            $deletedList = $this->readJsonSettingArray(self::DELETED_CASH_IDS_KEY);
            $delMap = array_flip(array_map('strval', $deletedList));
            $cleanRecords = [];
            if (is_array($rawRecords)) {
                foreach ($rawRecords as $rec) {
                    if (!is_array($rec)) {
                        continue;
                    }
                    $rid = (string) ($rec['id'] ?? '');
                    if ($rid !== '' && isset($delMap[$rid])) {
                        continue;
                    }
                    if (!empty($rec['deleted']) || ($rec['type'] ?? '') === 'deleted' || ($rec['status'] ?? '') === 'deleted') {
                        continue;
                    }
                    $cleanRecords[] = $rec;
                }
            }
            $settingKey = $key === 'pos_cash_deposits'
                ? self::CASH_DEPOSITS_KEY
                : self::DAILY_CASH_KEY;

            if (Schema::hasTable('settings')) {
                Setting::set($settingKey, json_encode(array_values($cleanRecords), JSON_UNESCAPED_UNICODE), 'finance');
            }
        }

        $version = $this->computeSyncVersion();

        return response()->json([
            'success' => true,
            'version' => $version,
            'dailyCash' => $this->readJsonSettingArray(self::DAILY_CASH_KEY),
            'cashDeposits' => $this->readJsonSettingArray(self::CASH_DEPOSITS_KEY),
            'deletedCashIds' => $this->readJsonSettingArray(self::DELETED_CASH_IDS_KEY),
        ]);
    }

    public function saveCategories(Request $request): JsonResponse
    {
        $store = $this->ensureTrustStore();

        $validated = $request->validate([
            'action' => 'nullable|string|in:sync,add,delete,reset',
            'name' => 'nullable|string|max:120',
            'dir' => 'nullable|string|in:in,out',
            'group' => 'nullable|string|in:income,ingredients,packaging,fixed_cost,other',
            'custom' => 'nullable|array',
            'custom.*.name' => 'required_with:custom|string|max:120',
            'custom.*.dir' => 'required_with:custom|string|in:in,out',
            'custom.*.group' => 'nullable|string|max:40',
            'hidden' => 'nullable|array',
            'hidden.*' => 'string|max:120',
        ]);

        $savedState = $this->readSavedCategoryState();
        $custom = $savedState['custom'];
        $hidden = $savedState['hidden'];
        $action = $validated['action'] ?? 'sync';

        if ($action === 'add' && !empty(trim((string) ($validated['name'] ?? '')))) {
            $itemName = trim((string) $validated['name']);
            $itemDir = ($validated['dir'] ?? 'out') === 'in' ? 'in' : 'out';
            $defaultGroup = $itemDir === 'in' ? 'income' : 'fixed_cost';
            $itemGroup = (string) ($validated['group'] ?? $defaultGroup);
            $normTarget = mb_strtolower($itemName);

            $hidden = array_values(array_filter($hidden, fn ($h) => mb_strtolower(trim((string) $h)) !== $normTarget));
            $custom = array_values(array_filter($custom, fn ($c) => mb_strtolower(trim((string) ($c['name'] ?? ''))) !== $normTarget));
            $custom[] = [
                'name' => $itemName,
                'dir' => $itemDir,
                'group' => $itemGroup,
                'groupLabel' => $this->resolveGroupLabel($itemGroup, $itemDir),
                'source' => 'custom',
            ];
        } elseif ($action === 'delete' && !empty(trim((string) ($validated['name'] ?? '')))) {
            $itemName = trim((string) $validated['name']);
            $normTarget = mb_strtolower($itemName);

            $custom = array_values(array_filter($custom, fn ($c) => mb_strtolower(trim((string) ($c['name'] ?? ''))) !== $normTarget));
            $existsHidden = collect($hidden)->contains(fn ($h) => mb_strtolower(trim((string) $h)) === $normTarget);
            if (!$existsHidden) {
                $hidden[] = $itemName;
            }
        } elseif ($action === 'reset') {
            $custom = [];
            $hidden = [];
        } else {
            if (array_key_exists('custom', $validated)) {
                $custom = [];
                $seenCustom = [];
                foreach ($validated['custom'] as $entry) {
                    $cName = trim((string) ($entry['name'] ?? ''));
                    if ($cName === '') {
                        continue;
                    }
                    $norm = mb_strtolower($cName);
                    if (isset($seenCustom[$norm])) {
                        continue;
                    }
                    $seenCustom[$norm] = true;
                    $cDir = ($entry['dir'] ?? 'out') === 'in' ? 'in' : 'out';
                    $cGroup = (string) ($entry['group'] ?? ($cDir === 'in' ? 'income' : 'fixed_cost'));
                    $custom[] = [
                        'name' => $cName,
                        'dir' => $cDir,
                        'group' => $cGroup,
                        'groupLabel' => $this->resolveGroupLabel($cGroup, $cDir),
                        'source' => 'custom',
                    ];
                }
            }
            if (array_key_exists('hidden', $validated)) {
                $hidden = [];
                $seenHidden = [];
                foreach ($validated['hidden'] as $hName) {
                    $cleanH = trim((string) $hName);
                    if ($cleanH === '') {
                        continue;
                    }
                    $norm = mb_strtolower($cleanH);
                    if (isset($seenHidden[$norm])) {
                        continue;
                    }
                    $seenHidden[$norm] = true;
                    $hidden[] = $cleanH;
                }
            }
        }

        if (Schema::hasTable('settings')) {
            Setting::set(
                self::CATEGORY_SETTING_KEY,
                json_encode([
                    'custom' => array_values($custom),
                    'hidden' => array_values($hidden),
                ], JSON_UNESCAPED_UNICODE),
                'finance'
            );
        }

        $boot = $this->buildTrustBootPayload($store);

        return response()->json([
            'success' => true,
            'categories' => $boot['categories'],
            'custom' => $boot['customCategories'],
            'hidden' => $boot['hiddenCategories'],
        ]);
    }

    protected function ensureTrustStore(): MyStore
    {
        $activeStore = TenantDatabaseManager::activeStore();
        $isTrust = $activeStore !== null
            && !$activeStore->is_primary
            && (new MyStoreTenantHydrator())->isTrustStoreModel($activeStore);

        if (!$isTrust) {
            abort(403, 'เมนูจัดการบัญชีเปิดใช้งานเฉพาะร้าน Trust เท่านั้น');
        }

        return $activeStore;
    }

    protected function readSavedCategoryState(): array
    {
        if (!Schema::hasTable('settings')) {
            return ['custom' => [], 'hidden' => []];
        }

        $raw = Setting::get(self::CATEGORY_SETTING_KEY);
        if (!$raw || !is_string($raw)) {
            return ['custom' => [], 'hidden' => []];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['custom' => [], 'hidden' => []];
        }

        $custom = [];
        foreach (($decoded['custom'] ?? []) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $dir = ($entry['dir'] ?? 'out') === 'in' ? 'in' : 'out';
            $group = (string) ($entry['group'] ?? ($dir === 'in' ? 'income' : 'fixed_cost'));
            $custom[] = [
                'name' => $name,
                'dir' => $dir,
                'group' => $group,
                'groupLabel' => $this->resolveGroupLabel($group, $dir),
                'source' => 'custom',
            ];
        }

        $hidden = [];
        foreach (($decoded['hidden'] ?? []) as $h) {
            $hClean = trim((string) $h);
            if ($hClean !== '') {
                $hidden[] = $hClean;
            }
        }

        return ['custom' => $custom, 'hidden' => $hidden];
    }

    protected function resolveGroupLabel(string $group, string $dir = 'out'): string
    {
        return match ($group) {
            'income' => 'รายรับร้านกาแฟ',
            'ingredients' => 'วัตถุดิบ',
            'packaging' => 'พาชนะ / บรรจุภัณฑ์',
            'fixed_cost' => 'ฟิกคอสทั่วไป',
            default => $dir === 'in' ? 'รายรับร้านกาแฟ' : 'รายจ่ายอื่นๆ',
        };
    }

    protected function buildTrustBootPayload(MyStore $store, ?string $syncVersion = null): array
    {
        $displayName = trim((string) ($store->short_name ?: $store->name ?: 'TRUST.'));
        $singleBranch = [
            'id' => (string) ($store->slug ?: 'trust'),
            'name' => $displayName,
            'shortName' => $displayName,
        ];

        $savedState = $this->readSavedCategoryState();
        $hiddenMap = [];
        foreach ($savedState['hidden'] as $h) {
            $hiddenMap[mb_strtolower(trim((string) $h))] = true;
        }

        $catalog = [];
        $seen = [];
        $pushCat = function (string $name, string $dir, string $group, string $source) use (&$catalog, &$seen, $hiddenMap) {
            $clean = trim($name);
            if ($clean === '') {
                return;
            }
            $norm = mb_strtolower($clean);
            if (isset($seen[$norm]) || isset($hiddenMap[$norm])) {
                return;
            }
            $seen[$norm] = true;
            $catalog[] = [
                'name' => $clean,
                'dir' => $dir === 'in' ? 'in' : 'out',
                'group' => $group,
                'groupLabel' => $this->resolveGroupLabel($group, $dir),
                'source' => $source,
            ];
        };

        // 1. รายรับสำหรับร้านกาแฟ (Practical Café Income)
        foreach ([
            'ยอดขายหน้าร้าน (POS)',
            'ยอดขายออนไลน์ (รับหน้าร้าน)',
            'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)',
            'ขายเครื่องดื่ม & เบเกอรี่',
            'ขายเมล็ดกาแฟ / สินค้าหน้าร้าน',
            'รับจัดเบรก / เหมาเครื่องดื่ม',
            'รายรับ-ทั่วไป',
            'เพิ่มทุน',
            'ดอกเบี้ยรับ / อื่นๆ',
        ] as $inName) {
            $pushCat($inName, 'in', 'income', 'default');
        }

        // 2. วัตถุดิบ (Raw Materials pulled from Trust DB + Café ingredient fallbacks)
        $pushCat('ซื้อวัตถุดิบ (รวม)', 'out', 'ingredients', 'default');
        $pulledIngredients = [];
        $pulledPackaging = [];

        if (Schema::hasTable('raw_materials')) {
            $selectCols = ['id', 'name'];
            $hasMaterialGroup = Schema::hasColumn('raw_materials', 'material_group');
            $hasCategorySlug = Schema::hasColumn('raw_materials', 'category_slug');
            if ($hasMaterialGroup) {
                $selectCols[] = 'material_group';
            }
            if ($hasCategorySlug) {
                $selectCols[] = 'category_slug';
            }

            $materials = RawMaterial::query()->select($selectCols)->orderBy('name')->get();
            foreach ($materials as $m) {
                $mName = trim((string) $m->name);
                if ($mName === '') {
                    continue;
                }
                $mGroup = $hasMaterialGroup ? (string) ($m->material_group ?? '') : '';
                $mSlug = $hasCategorySlug ? (string) ($m->category_slug ?? '') : '';
                $isContainer = $mGroup === 'containers'
                    || $mSlug === 'packaging'
                    || preg_match('/แก้ว|ฝา|หลอด|ถุง|กล่อง|ช้อน|ส้อม|กระดาษ|ทิชชู่|ภาชนะ|พาชนะ|บรรจุภัณฑ์|ปลอก|cup|lid|straw/u', mb_strtolower($mName));

                if ($isContainer) {
                    $pulledPackaging[] = $mName;
                } else {
                    $pulledIngredients[] = $mName;
                }
            }
        }

        foreach ($pulledIngredients as $ingName) {
            $pushCat($ingName, 'out', 'ingredients', 'stock');
        }
        foreach ([
            'เมล็ดกาแฟคั่ว',
            'นมสด / นมข้น / วิปครีม',
            'ผงชา / มัทฉะ / โกโก้',
            'ไซรัป / น้ำเชื่อม / น้ำผึ้ง',
            'วัตถุดิบเบเกอรี่ / โทสต์',
            'น้ำแข็ง / น้ำดื่ม',
            'วัตถุดิบอาหารสด',
        ] as $fallbackIng) {
            $pushCat($fallbackIng, 'out', 'ingredients', 'default');
        }

        // 3. พาชนะ / บรรจุภัณฑ์ (Containers / Packaging pulled from Trust DB + Café packaging fallbacks)
        $pushCat('ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)', 'out', 'packaging', 'default');
        foreach ($pulledPackaging as $pkgName) {
            $pushCat($pkgName, 'out', 'packaging', 'stock');
        }
        foreach ([
            'แก้วกาแฟ (ร้อน / เย็น)',
            'ฝาแก้ว / ปลอกสวมแก้ว',
            'หลอดดูด / ช้อนคน',
            'ถุงหิ้ว / ถุงกระดาษ / กล่องขนม',
            'กระดาษทิชชู่ / แพ็คเกจจิ้ง',
        ] as $fallbackPkg) {
            $pushCat($fallbackPkg, 'out', 'packaging', 'default');
        }

        // 4. ฟิกคอสทั่วไป & ค่าใช้จ่ายร้าน (Fixed costs pulled from Expense DB + Standard café fixed costs)
        if (Schema::hasTable('expenses')) {
            $expenses = Expense::query()
                ->select(['title', 'type', 'category'])
                ->orderByDesc('id')
                ->limit(80)
                ->get();

            foreach ($expenses as $exp) {
                $title = trim((string) ($exp->title ?? ''));
                if ($title === '') {
                    continue;
                }
                if ($exp->type === 'income') {
                    $pushCat($title, 'in', 'income', 'expense');
                } elseif ($exp->category === 'ingredients') {
                    $pushCat($title, 'out', 'ingredients', 'expense');
                } elseif ($exp->category === 'supplies') {
                    $pushCat($title, 'out', 'packaging', 'expense');
                } else {
                    $pushCat($title, 'out', 'fixed_cost', 'expense');
                }
            }
        }

        foreach ([
            'ค่าเช่าสถานที่',
            'ค่าไฟ',
            'ค่าน้ำ',
            'ค่าน้ำ-ไฟ (รวม)',
            'ค่าแก๊ส / เชื้อเพลิง',
            'ค่าอินเทอร์เน็ต / Wi-Fi',
            'ค่าโทรศัพท์',
            'เงินเดือนพนักงาน',
            'ค่าจ้างพาร์ทไทม์ / รายวัน',
            'OT',
            'โบนัส / ค่าคอมมิชชั่น',
            'ค่าสวัสดิการพนักงาน',
            'ค่าซ่อมบำรุงเครื่องชง / อุปกรณ์ร้าน',
            'ค่าวัสดุสิ้นเปลือง / ทำความสะอาด',
            'ค่าคอมมิชชั่นแอพเดลิเวอรี่ (GP)',
            'ค่าการตลาด / โปรโมท / ยิงแอด',
            'ค่าวัสดุสำนักงาน',
            'ภาษี / ค่าธรรมเนียม',
            'รายจ่าย-ทั่วไป',
        ] as $fixedName) {
            $pushCat($fixedName, 'out', 'fixed_cost', 'default');
        }

        // 5. รายการที่ผู้ใช้สร้างเพิ่มเอง (Custom Categories from Setting)
        foreach ($savedState['custom'] as $customCat) {
            $pushCat($customCat['name'], $customCat['dir'], $customCat['group'], 'custom');
        }

        $version = $syncVersion ?: $this->computeSyncVersion();

        return [
            'singleStore' => true,
            'storeName' => $displayName,
            'storeSlug' => (string) ($store->slug ?: 'trust'),
            'branches' => [$singleBranch],
            'categories' => $catalog,
            'customCategories' => $savedState['custom'],
            'hiddenCategories' => $savedState['hidden'],
            'syncVersion' => $version,
            'syncData' => $this->buildLiveSyncPayload($store, $version),
            'syncUrl' => route('admin.accounting.sync', ['_sc' => $store->slug]),
            'saveEntriesUrl' => route('admin.accounting.entries.save', ['_sc' => $store->slug]),
            'saveCashStateUrl' => route('admin.accounting.cash_state.save', ['_sc' => $store->slug]),
            'saveCategoriesUrl' => route('admin.accounting.categories.save', ['_sc' => $store->slug]),
            'csrfToken' => csrf_token(),
        ];
    }

    protected function computeSyncVersion(): string
    {
        $parts = [];
        if (Schema::hasTable('orders')) {
            $parts[] = 'o:' . Order::count()
                . ':' . Order::where('payment_status', 'paid')->count()
                . ':' . Order::where('payment_status', 'unpaid')->count()
                . ':' . Order::where('payment_status', 'refunded')->count()
                . ':' . Order::where('status', 'completed')->count()
                . ':' . Order::where('status', 'cancelled')->count()
                . ':' . ((string) (Order::max('updated_at') ?? ''));
        }
        if (Schema::hasTable('expenses')) {
            $parts[] = 'e:' . Expense::count() . ':' . ((string) (Expense::max('updated_at') ?? ''));
        }
        if (Schema::hasTable('receipts')) {
            $parts[] = 'r:' . Receipt::count() . ':' . ((string) (Receipt::max('updated_at') ?? ''));
        }
        if (Schema::hasTable('settings')) {
            $settingKeys = [
                self::CATEGORY_SETTING_KEY,
                self::MANUAL_ENTRIES_KEY,
                self::DAILY_CASH_KEY,
                self::CASH_DEPOSITS_KEY,
                self::DELETED_CASH_IDS_KEY,
                self::EXCLUDED_IDS_KEY,
            ];
            $settingTs = Setting::whereIn('key', $settingKeys)->max('updated_at');
            $settingHashes = [];
            foreach ($settingKeys as $sk) {
                $settingHashes[] = md5((string) Setting::get($sk, ''));
            }
            $parts[] = 's:' . ((string) ($settingTs ?? '')) . ':' . implode(',', $settingHashes);
        }

        return md5(implode('|', $parts));
    }

    protected function readJsonSettingArray(string $key): array
    {
        if (!Schema::hasTable('settings')) {
            return [];
        }
        $raw = Setting::get($key);
        if (!$raw || !is_string($raw)) {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    protected function normalizeManualEntry(array $raw, MyStore $store): ?array
    {
        $id = trim((string) ($raw['id'] ?? ''));
        if ($id === '') {
            return null;
        }
        $branchId = (string) ($store->slug ?: 'trust');
        $branchName = trim((string) ($store->short_name ?: $store->name ?: 'TRUST.'));
        $type = ($raw['type'] ?? (($raw['dir'] ?? 'out') === 'in' ? 'income' : 'expense')) === 'income' ? 'income' : 'expense';
        $amount = round(max(0, (float) ($raw['amount'] ?? 0)), 2);
        $method = (string) ($raw['method'] ?? 'transfer');
        $splitCash = round(max(0, (float) ($raw['splitCash'] ?? 0)), 2);
        $splitTransfer = round(max(0, (float) ($raw['splitTransfer'] ?? 0)), 2);

        return [
            'id' => $id,
            'orderId' => !empty($raw['orderId']) ? (string) $raw['orderId'] : null,
            'docNo' => (string) ($raw['docNo'] ?? ''),
            'date' => (string) ($raw['date'] ?? Carbon::today('Asia/Bangkok')->format('Y-m-d')),
            'type' => $type,
            'category' => (string) ($raw['category'] ?? ($type === 'income' ? 'รายรับ-ทั่วไป' : 'รายจ่าย-ทั่วไป')),
            'description' => (string) ($raw['description'] ?? $raw['item'] ?? ''),
            'amount' => $amount,
            'method' => $method,
            'splitCash' => $splitCash,
            'splitTransfer' => $splitTransfer,
            'branchId' => $branchId,
            'branchName' => $branchName,
            'customer' => (string) ($raw['customer'] ?? ''),
            'customerName' => (string) ($raw['customerName'] ?? $raw['customer'] ?? ''),
            'createdBy' => (string) ($raw['createdBy'] ?? $raw['employee'] ?? 'แอดมินร้าน'),
            'employee' => (string) ($raw['employee'] ?? $raw['createdBy'] ?? 'แอดมินร้าน'),
            'note' => (string) ($raw['note'] ?? ''),
            'createdAt' => (string) ($raw['createdAt'] ?? Carbon::now('Asia/Bangkok')->toIso8601String()),
            'timestamp' => (int) ($raw['timestamp'] ?? (Carbon::now('Asia/Bangkok')->getTimestamp() * 1000)),
            'isDeposit' => !empty($raw['isDeposit']),
            'isInternalTransfer' => !empty($raw['isInternalTransfer']),
        ];
    }

    protected function buildLiveSyncPayload(MyStore $store, ?string $syncVersion = null): array
    {
        $branchId = (string) ($store->slug ?: 'trust');
        $branchName = trim((string) ($store->short_name ?: $store->name ?: 'TRUST.'));
        $branch = [
            'id' => $branchId,
            'name' => $branchName,
            'shortName' => $branchName,
        ];

        $excludedList = $this->readJsonSettingArray(self::EXCLUDED_IDS_KEY);
        $excludedMap = array_flip(array_map('strval', $excludedList));

        $ordersPayload = [];
        $accountingPayload = [];
        $posCount = 0;
        $onlineCount = 0;
        $deliveryCount = 0;
        $paidTotal = 0.0;
        $unpaidPendingCount = 0;

        // 1. Live Orders: POS (POS + POS 2), Online Customer (/order), and External Delivery across ALL statuses
        if (Schema::hasTable('orders')) {
            $hasExternalPlatform = Schema::hasColumn('orders', 'external_platform');
            $orders = Order::with(['items.product.category'])
                ->orderByDesc('created_at')
                ->limit(800)
                ->get();

            foreach ($orders as $order) {
                $paymentStatus = strtolower(trim((string) ($order->payment_status ?? 'unpaid')));
                $orderStatus = strtolower(trim((string) ($order->status ?? 'pending')));
                $isCancelled = in_array($orderStatus, ['cancelled', 'rejected', 'cancelled_admin', 'cancelled_timeout'], true);
                $isRefunded = $paymentStatus === 'refunded';

                $orderNo = (string) ($order->order_no ?: ('ORD-' . $order->id));
                $orderType = strtolower(trim((string) ($order->order_type ?? 'pos')));
                $extPlatform = $hasExternalPlatform ? strtolower(trim((string) ($order->external_platform ?? ''))) : '';
                $pickupTime = trim((string) ($order->pickup_time ?? ''));
                $isOnline = $orderType === 'online';
                $isDeliveryApp = $extPlatform !== '' || in_array($orderType, ['app', 'grab', 'lineman', 'shopee', 'delivery_app'], true);

                $txPrefix = $isOnline ? 'TX-ONL-' : ($isDeliveryApp ? 'TX-DLV-' : 'TX-POS-');
                $txId = $txPrefix . $orderNo;

                if (isset($excludedMap[$orderNo]) || isset($excludedMap['ord_' . $orderNo]) || isset($excludedMap[$txId])) {
                    continue;
                }

                $totalAmount = round(max(0, (float) ($order->total_amount ?? 0)), 2);
                $isPaid = $paymentStatus === 'paid' && !$isCancelled && !$isRefunded;
                $isUnpaidPending = !$isPaid && !$isCancelled && !$isRefunded;
                $excludeFromTotals = !$isPaid;
                $dt = ($isPaid && $order->paid_at ? $order->paid_at : $order->created_at)?->copy()->timezone('Asia/Bangkok')
                    ?? Carbon::now('Asia/Bangkok');
                $ceDate = $dt->format('Y-m-d');
                $beDate = ((int) $dt->format('Y') + 543) . '-' . $dt->format('m-d');

                $orderStatusLabel = match ($orderStatus) {
                    'pending' => $isPaid ? 'รอร้านยืนยันออร์เดอร์' : 'รอชำระเงิน / รอรับออร์เดอร์',
                    'confirmed' => 'ร้านรับออร์เดอร์แล้ว',
                    'cooking' => 'กำลังชง / เตรียมเมนู',
                    'ready' => 'พร้อมเสิร์ฟ / พร้อมรับหน้าร้าน',
                    'completed' => 'ส่งมอบเรียบร้อยแล้ว',
                    'cancelled', 'rejected', 'cancelled_admin', 'cancelled_timeout' => 'ยกเลิกออร์เดอร์',
                    default => $orderStatus,
                };
                $paymentStatusLabel = match ($paymentStatus) {
                    'paid' => 'ชำระเงินแล้ว',
                    'refunded' => 'คืนเงินแล้ว',
                    default => 'ยังไม่ชำระ',
                };

                // Payment channel / split breakdown
                $paidCashRaw = (float) ($order->paid_cash_amount ?? 0);
                $paidTransferRaw = (float) ($order->paid_transfer_amount ?? 0);
                $changeAmt = max(0.0, (float) ($order->change_amount ?? 0));
                $payMethodRaw = strtolower(trim((string) ($order->payment_method ?? 'promptpay')));

                $method = 'transfer';
                $splitCash = 0.0;
                $splitTransfer = 0.0;
                if ($paidCashRaw > 0 && $paidTransferRaw > 0) {
                    $netCash = max(0.0, min($totalAmount, round($paidCashRaw - $changeAmt, 2)));
                    $netTransfer = max(0.0, min($totalAmount, round($paidTransferRaw, 2)));
                    if ($netCash > 0 && $netTransfer > 0) {
                        $method = 'split';
                        $splitCash = $netCash;
                        $splitTransfer = $netTransfer;
                    } elseif ($netCash > 0) {
                        $method = 'cash';
                        $splitCash = $totalAmount;
                    } else {
                        $method = 'transfer';
                        $splitTransfer = $totalAmount;
                    }
                } elseif ($payMethodRaw === 'cash') {
                    $method = 'cash';
                    $splitCash = $totalAmount;
                } else {
                    $method = 'transfer';
                    $splitTransfer = $totalAmount;
                }

                // Channel category & badge metadata
                if ($isDeliveryApp) {
                    $platformLabel = match ($extPlatform) {
                        'grabfood', 'grab' => 'GrabFood',
                        'shopeefood', 'shopee' => 'ShopeeFood',
                        'lineman' => 'LINE MAN',
                        default => ($extPlatform !== '' ? strtoupper($extPlatform) : 'เดลิเวอรี่'),
                    };
                    $category = 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)';
                    $sourceType = 'delivery_order';
                    $sourceLabel = $platformLabel;
                    $sourceBadgeCls = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    $sourceIcon = 'bi-bicycle';
                    $deliveryCount++;
                } elseif ($isOnline) {
                    $isOnlineDelivery = str_contains($pickupTime, 'เดลิเวอรี่');
                    $category = $isOnlineDelivery
                        ? 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)'
                        : 'ยอดขายออนไลน์ (รับหน้าร้าน)';
                    $sourceType = 'online_order';
                    $sourceLabel = $isOnlineDelivery
                        ? 'ออนไลน์ · เดลิเวอรี่'
                        : (str_contains($pickupTime, 'จอง') ? 'ออนไลน์ · จองคิว' : 'สั่งออนไลน์ (รับที่ร้าน)');
                    $sourceBadgeCls = 'bg-violet-50 text-violet-700 border-violet-200';
                    $sourceIcon = 'bi-phone';
                    $onlineCount++;
                } else {
                    if (str_contains($pickupTime, 'เดลิเวอรี่')) {
                        $category = 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)';
                        $sourceLabel = 'POS · เดลิเวอรี่';
                    } elseif (str_contains($pickupTime, 'รับที่ร้าน')) {
                        $category = 'ยอดขายหน้าร้าน (POS)';
                        $sourceLabel = 'POS · รับที่ร้าน';
                    } else {
                        $category = 'ยอดขายหน้าร้าน (POS)';
                        $sourceLabel = 'ขายหน้าร้าน POS';
                    }
                    $sourceType = 'pos_cashier';
                    $sourceBadgeCls = 'bg-sky-50 text-sky-700 border-sky-200';
                    $sourceIcon = 'bi-shop';
                    $posCount++;
                }

                if ($isPaid) {
                    $paidTotal += $totalAmount;
                } elseif ($isUnpaidPending) {
                    $unpaidPendingCount++;
                }

                $itemsSummary = $order->items->map(function ($it) {
                    $qty = max(1, (int) ($it->quantity_sticks ?? 1));
                    return trim((string) ($it->product_name ?? 'สินค้า') . ' x' . $qty);
                })->filter()->implode(', ');

                $queueTag = $order->queue_number ? "คิว {$order->queue_number}" : $orderNo;
                $actionPrefix = $isOnline ? 'สั่งออนไลน์' : ($isDeliveryApp ? $sourceLabel : 'ขายหน้าร้าน');
                $desc = $itemsSummary !== '' ? "{$actionPrefix} ({$queueTag}) — {$itemsSummary}" : "{$actionPrefix} ({$queueTag})";
                $custName = trim((string) ($order->customer_name ?? '')) ?: ($isOnline ? 'ลูกค้าออนไลน์' : 'ลูกค้าหน้าร้าน');
                $trackUrl = route('online.track', ['order_no' => $orderNo, '_sc' => $store->slug]);
                $kitchenUrl = route('pos.kitchen', ['_sc' => $store->slug, 'order' => $orderNo]);
                $completedAtTime = $order->completed_at
                    ? $order->completed_at->copy()->timezone('Asia/Bangkok')->format('H:i') . ' น.'
                    : ($order->paid_at ? $order->paid_at->copy()->timezone('Asia/Bangkok')->format('H:i') . ' น.' : '');

                $ordersPayload[] = [
                    'id' => $orderNo,
                    'orderDbId' => $order->id,
                    'queueNumber' => (string) ($order->queue_number ?? ''),
                    'branchId' => $branchId,
                    'branchName' => $branchName,
                    'customerId' => $order->customer_phone ?: 'walk-in',
                    'customerName' => $custName,
                    'customerPhone' => (string) ($order->customer_phone ?? ''),
                    'startDate' => $beDate,
                    'endDate' => $beDate,
                    'createdAt' => $dt->toIso8601String(),
                    'createdTimeLabel' => $dt->format('H:i') . ' น.',
                    'completedTimeLabel' => $completedAtTime,
                    'status' => $orderStatus,
                    'orderStatus' => $orderStatus,
                    'orderStatusLabel' => $orderStatusLabel,
                    'paymentStatus' => $paymentStatus,
                    'paymentStatusLabel' => $paymentStatusLabel,
                    'payMethod' => $method,
                    'paymentMethodRaw' => $payMethodRaw,
                    'pickupTime' => $pickupTime ?: ($isOnline ? 'รับที่ร้าน' : 'ขายหน้าร้าน POS'),
                    'deliveryAddress' => (string) ($order->delivery_address ?? ''),
                    'isCod' => (bool) ($order->is_cod ?? false),
                    'riderStatus' => (string) ($order->rider_status ?? ''),
                    'riderName' => (string) ($order->rider_name ?? ''),
                    'codHeldByRider' => ($order->status === 'completed'
                        && !empty($order->rider_delivered_at)
                        && empty($order->cod_remitted_at)
                        && (float) ($order->paid_cash_amount ?? 0) > 0),
                    'codRemittedAt' => $order->cod_remitted_at?->copy()->timezone('Asia/Bangkok')->format('d/m/Y H:i') ?? '',
                    'podPhotoUrl' => (string) ($order->pod_photo_url ?? ''),
                    'couponCode' => (string) ($order->coupon_code ?? ''),
                    'subtotal' => round((float) ($order->subtotal ?? $totalAmount), 2),
                    'discount' => round((float) ($order->discount ?? 0), 2),
                    'total' => $totalAmount,
                    'splitCash' => $splitCash,
                    'splitTransfer' => $splitTransfer,
                    'deposit' => 0,
                    'amountPaid' => $isPaid ? $totalAmount : 0,
                    'balance' => $isPaid ? 0 : ($isUnpaidPending ? $totalAmount : 0),
                    'source' => $isOnline ? 'online' : ($isDeliveryApp ? 'delivery' : 'pos'),
                    'sourceLabel' => $sourceLabel,
                    'createdBy' => $isOnline ? 'ลูกค้าสั่งออนไลน์' : 'แคชเชียร์ POS',
                    'notes' => trim((string) ($order->notes ?? $order->delivery_note ?? '')),
                    'excludeFromAccounting' => $excludeFromTotals,
                    'isUnpaidPending' => $isUnpaidPending,
                    'isCancelled' => $isCancelled,
                    'isRefunded' => $isRefunded,
                    'trackUrl' => $trackUrl,
                    'kitchenUrl' => $kitchenUrl,
                    'items' => $order->items->map(fn ($it) => [
                        'id' => $it->id,
                        'productId' => $it->product_id,
                        'equipmentId' => (string) ('prod-' . ($it->product_id ?? $it->id)),
                        'name' => (string) ($it->product_name ?? 'เมนูเครื่องดื่ม'),
                        'options' => (string) ($it->special_instructions ?? ''),
                        'category' => (string) ($it->product?->category?->name ?? $category),
                        'qty' => max(1, (int) ($it->quantity_sticks ?? 1)),
                        'price' => round((float) ($it->unit_price ?? 0), 2),
                        'unitPrice' => round((float) ($it->unit_price ?? 0), 2),
                        'pricePerDay' => round((float) ($it->unit_price ?? 0), 2),
                        'total' => round((float) ($it->subtotal ?? 0), 2),
                    ])->values()->all(),
                ];

                $accountingPayload[] = [
                    'id' => $txId,
                    'orderId' => $orderNo,
                    'docNo' => $orderNo,
                    'queueNumber' => (string) ($order->queue_number ?? ''),
                    'date' => $ceDate,
                    'type' => 'income',
                    'category' => $category,
                    'description' => $desc,
                    'amount' => $totalAmount,
                    'method' => $method,
                    'splitCash' => $splitCash,
                    'splitTransfer' => $splitTransfer,
                    'branchId' => $branchId,
                    'branchName' => $branchName,
                    'customer' => $custName,
                    'customerName' => $custName,
                    'createdBy' => $isOnline ? 'ลูกค้าสั่งออนไลน์' : 'แคชเชียร์ POS',
                    'employee' => $isOnline ? 'ระบบสั่งออนไลน์' : 'แคชเชียร์ POS',
                    'note' => trim((string) ($order->notes ?? $order->delivery_note ?? '')),
                    'createdAt' => $dt->toIso8601String(),
                    'timestamp' => $dt->getTimestamp() * 1000,
                    'sourceType' => $sourceType,
                    'sourceLabel' => $sourceLabel,
                    'sourceBadgeCls' => $sourceBadgeCls,
                    'sourceIcon' => $sourceIcon,
                    'orderStatus' => $orderStatus,
                    'orderStatusLabel' => $orderStatusLabel,
                    'paymentStatus' => $paymentStatus,
                    'paymentStatusLabel' => $paymentStatusLabel,
                    'trackUrl' => $trackUrl,
                    'kitchenUrl' => $kitchenUrl,
                    'isOnline' => $isOnline,
                    'isUnpaidPending' => $isUnpaidPending,
                    'isCancelledOrder' => ($isCancelled || $isRefunded),
                    'excludeFromTotals' => $excludeFromTotals,
                    'readonly' => true,
                ];
            }
        }

        // 2. Synced Shop Expenses / Fixed Costs (expenses table)
        if (Schema::hasTable('expenses')) {
            $expenses = Expense::orderByDesc('expense_date')->orderByDesc('id')->limit(400)->get();
            foreach ($expenses as $exp) {
                $expId = 'EXP-' . $exp->id;
                if (isset($excludedMap[$expId])) {
                    continue;
                }
                $expDate = $exp->expense_date
                    ? $exp->expense_date->format('Y-m-d')
                    : Carbon::today('Asia/Bangkok')->format('Y-m-d');
                $expTs = ($exp->created_at?->copy()->timezone('Asia/Bangkok') ?? Carbon::parse($expDate, 'Asia/Bangkok'));
                $isIncome = $exp->type === 'income';
                $fallbackCat = match ($exp->category) {
                    'ingredients' => 'ซื้อวัตถุดิบ (รวม)',
                    'supplies' => 'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)',
                    default => $isIncome ? 'รายรับ-ทั่วไป' : 'รายจ่าย-ทั่วไป',
                };
                $title = trim((string) ($exp->title ?? '')) ?: $fallbackCat;

                $accountingPayload[] = [
                    'id' => $expId,
                    'docNo' => $expId,
                    'date' => $expDate,
                    'type' => $isIncome ? 'income' : 'expense',
                    'category' => $title,
                    'description' => $exp->notes ? ($title . ' — ' . $exp->notes) : $title,
                    'amount' => round((float) $exp->amount, 2),
                    'method' => 'transfer',
                    'splitCash' => 0,
                    'splitTransfer' => round((float) $exp->amount, 2),
                    'branchId' => $branchId,
                    'branchName' => $branchName,
                    'createdBy' => 'ระบบฟิกคอส & รายจ่าย',
                    'employee' => 'แอดมินร้าน',
                    'note' => (string) ($exp->notes ?? ''),
                    'createdAt' => $expTs->toIso8601String(),
                    'timestamp' => $expTs->getTimestamp() * 1000,
                    'sourceType' => 'expense_db',
                    'sourceLabel' => $exp->type === 'fixed_cost' ? 'ฟิกคอส' : 'รายจ่ายร้าน',
                    'sourceBadgeCls' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'sourceIcon' => 'bi-receipt',
                    'readonly' => true,
                ];
            }
        }

        // 3. Synced Scanned Receipts (receipts table)
        if (Schema::hasTable('receipts')) {
            $receipts = Receipt::orderByDesc('purchase_date')->orderByDesc('id')->limit(300)->get();
            foreach ($receipts as $rec) {
                $rcpId = 'RCP-' . $rec->id;
                if (isset($excludedMap[$rcpId])) {
                    continue;
                }
                $rcpDate = $rec->purchase_date
                    ? Carbon::parse($rec->purchase_date)->format('Y-m-d')
                    : Carbon::today('Asia/Bangkok')->format('Y-m-d');
                $rcpTs = $rec->created_at?->copy()->timezone('Asia/Bangkok') ?? Carbon::parse($rcpDate, 'Asia/Bangkok');
                $vendor = trim((string) ($rec->vendor_name ?? 'ร้านค้า/ซัพพลายเออร์'));
                $rcpAmt = round((float) $rec->total_amount, 2);

                $accountingPayload[] = [
                    'id' => $rcpId,
                    'docNo' => (string) ($rec->receipt_no ?: $rcpId),
                    'date' => $rcpDate,
                    'type' => 'expense',
                    'category' => 'ซื้อวัตถุดิบ (รวม)',
                    'description' => "สแกนใบเสร็จ: {$vendor}",
                    'amount' => $rcpAmt,
                    'method' => 'cash',
                    'splitCash' => $rcpAmt,
                    'splitTransfer' => 0,
                    'branchId' => $branchId,
                    'branchName' => $branchName,
                    'createdBy' => 'ระบบสแกนใบเสร็จ',
                    'employee' => 'แอดมินร้าน',
                    'createdAt' => $rcpTs->toIso8601String(),
                    'timestamp' => $rcpTs->getTimestamp() * 1000,
                    'sourceType' => 'receipt_db',
                    'sourceLabel' => 'ใบเสร็จวัตถุดิบ',
                    'sourceBadgeCls' => 'bg-orange-50 text-orange-700 border-orange-200',
                    'sourceIcon' => 'bi-file-earmark-text',
                    'readonly' => true,
                ];
            }
        }

        // 4. Manual entries entered directly in Accounting Kit (persisted in DB Setting)
        $manualEntries = $this->readJsonSettingArray(self::MANUAL_ENTRIES_KEY);
        foreach ($manualEntries as $man) {
            if (!is_array($man) || empty($man['id'])) {
                continue;
            }
            $man['branchId'] = $branchId;
            $man['branchName'] = $branchName;
            $accountingPayload[] = $man;
        }

        usort($accountingPayload, fn ($a, $b) => ((int) ($b['timestamp'] ?? 0)) <=> ((int) ($a['timestamp'] ?? 0)));

        $posSettings = [$branchId => ['finePerDay' => 0, 'shares' => []]];

        $deletedCashIds = $this->readJsonSettingArray(self::DELETED_CASH_IDS_KEY);
        $deletedCashMap = array_flip(array_map('strval', $deletedCashIds));
        $dailyCash = array_values(array_filter(
            $this->readJsonSettingArray(self::DAILY_CASH_KEY),
            fn ($r) => is_array($r) && !empty($r['id']) && !isset($deletedCashMap[(string) $r['id']])
        ));
        $cashDeposits = array_values(array_filter(
            $this->readJsonSettingArray(self::CASH_DEPOSITS_KEY),
            fn ($r) => is_array($r) && !empty($r['id']) && !isset($deletedCashMap[(string) $r['id']])
        ));

        return [
            'version' => $syncVersion ?: $this->computeSyncVersion(),
            'branches' => [$branch],
            'equipment' => [],
            'orders' => $ordersPayload,
            'accounting' => $accountingPayload,
            'photoBookings' => [],
            'users' => [['id' => 'admin-1', 'name' => 'แอดมินร้าน', 'role' => 'admin', 'branchId' => $branchId]],
            'siteSettings' => ['posSettings' => $posSettings],
            'dailyCash' => $dailyCash,
            'cashDeposits' => $cashDeposits,
            'deletedCashIds' => $deletedCashIds,
            'syncSummary' => [
                'posCount' => $posCount,
                'onlineCount' => $onlineCount,
                'deliveryCount' => $deliveryCount,
                'unpaidPendingCount' => $unpaidPendingCount,
                'paidTotal' => round($paidTotal, 2),
                'syncedAt' => Carbon::now('Asia/Bangkok')->format('H:i:s'),
            ],
            '_trustSingleStoreV1' => true,
            '_fromLiveDbSync' => true,
        ];
    }
}

