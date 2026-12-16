<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\MyStore;
use App\Models\RawMaterial;
use App\Models\Setting;
use App\Services\MyStoreTenantHydrator;
use App\Services\TenantDatabaseManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminAccountingKitController extends Controller
{
    public const CATEGORY_SETTING_KEY = 'accounting_kit_categories_v1';

    public function index(): View
    {
        $store = $this->ensureTrustStore();

        return view('admin.accounting.index', [
            'store' => $store,
            'accountingBoot' => $this->buildTrustBootPayload($store),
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

    protected function buildTrustBootPayload(MyStore $store): array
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

        return [
            'singleStore' => true,
            'storeName' => $displayName,
            'branches' => [$singleBranch],
            'categories' => $catalog,
            'customCategories' => $savedState['custom'],
            'hiddenCategories' => $savedState['hidden'],
            'saveCategoriesUrl' => route('admin.accounting.categories.save'),
            'csrfToken' => csrf_token(),
        ];
    }
}

