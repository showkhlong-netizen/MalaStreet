<?php

namespace App\Services;

use App\Models\AttendancePhoto;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\Expense;
use App\Models\InventoryDaily;
use App\Models\MyStore;
use App\Models\MyStoreEmployee;
use App\Models\MyStoreSnapshot;
use App\Models\Order;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Receipt;
use App\Models\Setting;
use App\Models\SocialConversation;
use App\Models\StaffProfile;
use App\Models\UploadedMedia;
use App\Models\User;
use App\Support\LoginLandingResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MyStoreProvisioner
{
    public const PRIMARY_STORE_SLUG = 'malastreet';
    public const PRIMARY_STORE_CODE = 'MS-001';

    /**
     * Keys holding external credentials, webhooks, QR presets, or tokens that should only be cloned if explicitly checked.
     */
    protected const SYNC_CREDENTIAL_PREFIXES = [
        'omnichannel_',
        'meta_',
        'instagram_',
        'tiktok_',
        'line_',
        'webhook_',
        'promptpay_qr',
        'gemini_',
        'android_webhook',
    ];

    protected ?MyStoreTenantHydrator $tenantHydrator = null;

    protected function hydrator(): MyStoreTenantHydrator
    {
        if ($this->tenantHydrator === null) {
            $this->tenantHydrator = new MyStoreTenantHydrator();
        }
        return $this->tenantHydrator;
    }

    /**
     * Ensure the primary live Mala Street store record exists in `my_stores` and reflects live counts.
     */
    public function ensurePrimaryStoreExists(): MyStore
    {
        $store = MyStore::where('is_primary', true)->first()
            ?? MyStore::where('slug', self::PRIMARY_STORE_SLUG)->first();

        $appUrl = rtrim((string) config('app.url', 'https://malastreet.onrender.com'), '/');
        if ($appUrl === '' || str_contains($appUrl, 'localhost')) {
            $appUrl = 'https://malastreet.onrender.com';
        }

        $liveStats = $this->collectPrimaryLiveCounts();

        if (!$store) {
            $store = MyStore::create([
                'code' => self::PRIMARY_STORE_CODE,
                'slug' => self::PRIMARY_STORE_SLUG,
                'name' => 'หม่าล่าสตรีท (Mala Street)',
                'short_name' => 'Mala Street',
                'tagline' => 'ระบบ POS ร้านหม่าล่าสตรีท ต้นแบบหลัก',
                'business_type' => 'ร้านอาหาร / หม่าล่าสตรีท POS',
                'phone' => Setting::get('store_phone', ''),
                'address' => Setting::get('store_address', 'ยะลา - ปัตตานี'),
                'theme_color' => '#E50914',
                'logo_icon' => 'flame',
                'login_title' => 'เข้าสู่ระบบการทำงาน - หม่าล่าสตรีท',
                'login_subtitle' => 'Mala Street POS & Cloud Operating System',
                'login_badge' => 'PRIMARY STORE',
                'is_primary' => true,
                'status' => 'ACTIVE',
                'store_admin_name' => 'Munib Salaemae',
                'store_admin_email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
                'deployment_mode' => 'dedicated_cloud',
                'app_url' => $appUrl,
                'git_repo_url' => 'https://github.com/showkhlong-netizen/MalaStreet.git',
                'git_branch' => 'main',
                'render_service_id' => 'mala-street',
                'db_connection_type' => 'dedicated_postgres',
                'db_host' => 'ep-dawn-pond-azu0undh.c-3.ap-southeast-1.aws.neon.tech',
                'db_name' => 'neondb',
                'db_url_masked' => 'postgresql://neondb_owner:****@ep-dawn-pond-azu0undh.c-3.ap-southeast-1.aws.neon.tech/neondb?sslmode=require',
                'sync_isolation_key' => 'ms_primary_' . substr(md5($appUrl), 0, 24),
                'app_version' => 'v2.4.0',
                'last_deployed_at' => Carbon::now('Asia/Bangkok'),
                'last_deploy_status' => 'synced_live',
                'last_deploy_note' => 'ระบบหลักพร้อมใช้งานและเป็นต้นแบบสำหรับโคลน 100%',
                'created_by_email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
                ...$liveStats,
            ]);
        } else {
            $store->fill($liveStats);
            if ($store->isDirty()) {
                $store->save();
            }
        }

        return $store;
    }

    /**
     * Collect live entity counts from the primary Mala Street database.
     */
    public function collectPrimaryLiveCounts(): array
    {
        $users = $this->resolvePrimaryEmployeeRows();
        $attendanceKeysCount = Schema::hasTable('settings')
            ? Setting::where('key', 'like', 'attendance_today_%')->count()
            : 0;

        return [
            'categories_count' => Schema::hasTable('categories') ? Category::count() : 0,
            'products_count' => Schema::hasTable('products') ? Product::count() : 0,
            'materials_count' => Schema::hasTable('raw_materials') ? RawMaterial::count() : 0,
            'employees_count' => count($users),
            'orders_history_count' => Schema::hasTable('orders') ? Order::count() : 0,
            'attendance_history_count' => $attendanceKeysCount,
        ];
    }

    /**
     * Build rich preview (counts + full employee roster with salary/schedule/attendance stats) for any source store.
     */
    public function buildSourcePreview(?MyStore $sourceStore): array
    {
        if (!$sourceStore) {
            return [
                'store' => null,
                'counts' => [
                    'categories' => 0,
                    'products' => 0,
                    'materials' => 0,
                    'employees' => 0,
                    'orders' => 0,
                    'attendance' => 0,
                ],
                'employees' => [],
            ];
        }

        if ($sourceStore->is_primary) {
            $counts = $this->collectPrimaryLiveCounts();
            $employees = $this->listAvailableEmployeesForClone($sourceStore);
            return [
                'store' => $sourceStore->only(['id', 'code', 'slug', 'name', 'short_name', 'theme_color', 'is_primary']),
                'counts' => [
                    'categories' => $counts['categories_count'],
                    'products' => $counts['products_count'],
                    'materials' => $counts['materials_count'],
                    'employees' => $counts['employees_count'],
                    'orders' => $counts['orders_history_count'],
                    'attendance' => $counts['attendance_history_count'],
                ],
                'employees' => $employees,
            ];
        }

        $catalog = $sourceStore->getSectionPayload('catalog', []);
        $orders = $sourceStore->getSectionPayload('history_orders', []);
        $employees = $this->listAvailableEmployeesForClone($sourceStore);
        $attTotal = collect($employees)->sum('attendance_count');

        return [
            'store' => $sourceStore->only(['id', 'code', 'slug', 'name', 'short_name', 'theme_color', 'is_primary']),
            'counts' => [
                'categories' => count($catalog['categories'] ?? []),
                'products' => count($catalog['products'] ?? []),
                'materials' => count($catalog['raw_materials'] ?? []),
                'employees' => count($employees),
                'orders' => count($orders['orders'] ?? []),
                'attendance' => $attTotal,
            ],
            'employees' => $employees,
        ];
    }

    /**
     * Return full selectable employee roster (with salary, schedule & historical attendance counts) from a source store.
     */
    public function listAvailableEmployeesForClone(?MyStore $sourceStore): array
    {
        if (!$sourceStore || $sourceStore->is_primary) {
            return $this->resolvePrimaryEmployeeRows();
        }

        return $sourceStore->employees()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(function (MyStoreEmployee $emp) {
                $payroll = $emp->decodeJsonColumn('payroll_json', []);
                $schedule = $emp->decodeJsonColumn('schedule_json', []);
                $wage = $emp->decodeJsonColumn('wage_kpi_json', []);
                $attLogs = $emp->decodeJsonColumn('attendance_logs_json', []);

                return [
                    'key' => 'mse_' . $emp->id,
                    'source_id' => $emp->id,
                    'name' => $emp->name,
                    'full_name' => $emp->full_name ?: $emp->name,
                    'email' => $emp->email,
                    'phone' => $emp->phone ?? '',
                    'role' => $emp->role ?? 'Employee',
                    'role_label' => $emp->role_label ?: ($emp->role ?? 'พนักงาน'),
                    'branch' => $emp->branch ?: 'สาขาหลัก',
                    'position' => $emp->position ?: ($emp->role_label ?? 'พนักงาน'),
                    'initials' => $emp->initials ?: mb_substr($emp->name, 0, 2),
                    'color' => $emp->color ?: 'bg-blue-600',
                    'base_salary' => (float) ($payroll['base_salary'] ?? 0),
                    'daily_wage' => (float) ($wage['daily_wage'] ?? 0),
                    'ot_rate' => (float) ($payroll['ot_rate'] ?? ($wage['regular_ot_rate'] ?? 0)),
                    'work_days' => $schedule['days'] ?? ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัส', 'ศุกร์'],
                    'start_time' => $schedule['start_time'] ?? '09:00',
                    'end_time' => $schedule['end_time'] ?? '19:00',
                    'attendance_count' => count($attLogs),
                    'can_transfer' => strtolower(trim((string) $emp->email)) !== LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Resolve live employees from Primary Mala Street DB (`access_users_list` + `employee_data_*` + `attendance_today_*`).
     */
    protected function resolvePrimaryEmployeeRows(): array
    {
        $savedUsers = LoginLandingResolver::getSavedUsersList(true);
        if (empty($savedUsers) && Schema::hasTable('users')) {
            $savedUsers = User::orderBy('id')->get()->map(function (User $u) {
                $isAdmin = LoginLandingResolver::isAdmin($u);
                return [
                    'id' => 'usr_' . $u->id,
                    'name' => $u->name,
                    'full_name' => $u->name,
                    'email' => $u->email,
                    'phone' => '',
                    'role' => $isAdmin ? 'Admin' : 'Employee',
                    'role_label' => $isAdmin ? 'ผู้ดูแลระบบ (Admin)' : 'พนักงานร้าน (Employee)',
                    'initials' => mb_substr($u->name ?: 'พ', 0, 2),
                    'color' => $isAdmin ? 'bg-rose-600' : 'bg-blue-600',
                    'branch' => $isAdmin ? 'ทุกสาขา' : 'สาขาหลัก',
                ];
            })->all();
        }

        // Preload attendance settings in bulk so listing employees is O(1) queries
        $allAttSettings = Schema::hasTable('settings')
            ? Setting::where('key', 'like', 'attendance_today_%')->get(['key', 'value'])
            : collect();

        $out = [];
        foreach ($savedUsers as $u) {
            if (!is_array($u) || empty($u['email'])) {
                continue;
            }
            $empKey = (string) ($u['id'] ?? ('email_' . md5(strtolower((string) $u['email']))));
            $email = strtolower(trim((string) $u['email']));

            $empData = json_decode((string) Setting::get("employee_data_{$empKey}", '{}'), true);
            if (!is_array($empData)) {
                $empData = [];
            }

            $isAdmin = strtolower((string) ($u['role'] ?? '')) === 'admin';
            $schedule = is_array($empData['schedule'] ?? null) ? $empData['schedule'] : [
                'days' => ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัส', 'ศุกร์'],
                'week_filter' => 'all',
                'time_mode' => 'same',
                'start_time' => '09:00',
                'end_time' => '19:00',
            ];
            $payroll = is_array($empData['payroll'] ?? null) ? $empData['payroll'] : [
                'base_salary' => $isAdmin ? 0 : 15000,
                'ot_rate' => $isAdmin ? 0 : 60,
                'allowance' => $isAdmin ? 0 : 1000,
                'deduction' => $isAdmin ? 0 : 0,
            ];
            $wage = is_array($empData['wage_kpi'] ?? null) ? $empData['wage_kpi'] : [
                'wage_type' => 'daily',
                'daily_wage' => $isAdmin ? 0 : 250,
                'regular_ot_rate' => $isAdmin ? 0 : 50,
            ];

            $attPrefix = "attendance_today_{$empKey}_";
            $attMatches = $allAttSettings->filter(fn ($row) => str_starts_with((string) $row->key, $attPrefix));

            $out[] = [
                'key' => $empKey,
                'source_id' => $empKey,
                'name' => (string) ($u['name'] ?? 'พนักงาน'),
                'full_name' => (string) ($u['full_name'] ?? ($u['name'] ?? 'พนักงาน')),
                'email' => $email,
                'phone' => (string) ($u['phone'] ?? ($empData['profile']['phone'] ?? '')),
                'role' => (string) ($u['role'] ?? ($isAdmin ? 'Admin' : 'Employee')),
                'role_label' => (string) ($u['role_label'] ?? ($isAdmin ? 'ผู้ดูแลระบบ (Admin)' : 'พนักงานร้าน')),
                'branch' => (string) ($u['branch'] ?? ($empData['profile']['branch'] ?? 'ทุกสาขา')),
                'position' => (string) ($u['position'] ?? ($empData['profile']['position'] ?? ($u['role_label'] ?? 'พนักงาน'))),
                'initials' => (string) ($u['initials'] ?? mb_substr((string) ($u['name'] ?? 'พ'), 0, 2)),
                'color' => (string) ($u['color'] ?? ($isAdmin ? 'bg-rose-600' : 'bg-blue-600')),
                'base_salary' => (float) ($payroll['base_salary'] ?? 0),
                'daily_wage' => (float) ($wage['daily_wage'] ?? 0),
                'ot_rate' => (float) ($payroll['ot_rate'] ?? ($wage['regular_ot_rate'] ?? 0)),
                'work_days' => is_array($schedule['days'] ?? null) ? $schedule['days'] : ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัส', 'ศุกร์'],
                'start_time' => (string) ($schedule['start_time'] ?? '09:00'),
                'end_time' => (string) ($schedule['end_time'] ?? '19:00'),
                'attendance_count' => $attMatches->count(),
                'can_transfer' => $email !== LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            ];
        }

        return $out;
    }

    /**
     * Create a brand-new isolated POS store, supporting 1 or multiple source stores & per-tab mix-and-match cloning.
     */
    public function createOrCloneStore(array $input, User $actor): MyStore
    {
        $sourceIds = $this->extractSourceStoreIds($input);
        $sourceStore = !empty($sourceIds)
            ? MyStore::find((int) $sourceIds[0])
            : null;
        $cloneOpts = $this->normalizeCloneOptions($input, [], $sourceStore?->id);
        $tabSourceStores = $this->resolveTabSourceStores($cloneOpts, $sourceStore, null);
        $distinctSourceModels = collect($tabSourceStores)->filter()->unique('id')->values();
        $hasAnySource = $sourceStore !== null || $distinctSourceModels->isNotEmpty();

        $store = DB::transaction(function () use ($input, $actor, $sourceStore, $cloneOpts, $tabSourceStores, $distinctSourceModels, $hasAnySource) {
            $slug = $this->generateUniqueSlug((string) ($input['slug'] ?? $input['name'] ?? 'store'));
            $code = $this->generateUniqueCode((string) ($input['code'] ?? ''));

            $adminEmail = strtolower(trim((string) ($input['store_admin_email'] ?? '')));
            $adminPassword = (string) ($input['store_admin_password'] ?? '');

            $appUrl = trim((string) ($input['app_url'] ?? ''));
            if ($appUrl === '') {
                $appUrl = url('/s/' . $slug . '/login');
            }

            $brandingMedia = $this->resolveStoreBrandingMedia($input);

            $deployNote = 'สร้างระบบร้านใหม่พร้อมใช้งานแยกส่วนทันที';
            if ($distinctSourceModels->count() > 1) {
                $codes = $distinctSourceModels->pluck('code')->implode(', ');
                $deployNote = "โคลนแบบผสมจาก {$distinctSourceModels->count()} ร้าน ({$codes})";
            } elseif ($sourceStore) {
                $deployNote = "โคลนโครงสร้างจาก {$sourceStore->name} ({$sourceStore->code})";
            }

            $store = new MyStore([
                'code' => $code,
                'slug' => $slug,
                'name' => trim((string) $input['name']),
                'short_name' => trim((string) ($input['short_name'] ?? '')) ?: mb_substr(trim((string) $input['name']), 0, 28),
                'tagline' => trim((string) ($input['tagline'] ?? '')) ?: 'ระบบ POS และจัดการร้านครบวงจร',
                'business_type' => trim((string) ($input['business_type'] ?? 'ร้านอาหาร / หม่าล่า POS')),
                'phone' => trim((string) ($input['phone'] ?? '')),
                'address' => trim((string) ($input['address'] ?? '')),
                'tax_id' => trim((string) ($input['tax_id'] ?? '')),
                'theme_color' => $this->normalizeHexColor((string) ($input['theme_color'] ?? '#D97706')),
                'logo_icon' => trim((string) ($input['logo_icon'] ?? 'storefront')) ?: 'storefront',
                'logo_url' => $brandingMedia['logo_url'],
                'watermark_logo_url' => $brandingMedia['watermark_logo_url'],
                'cover_image_url' => $brandingMedia['cover_image_url'],
                'login_title' => trim((string) ($input['login_title'] ?? '')) ?: ('เข้าสู่ระบบ - ' . trim((string) $input['name'])),
                'login_subtitle' => trim((string) ($input['login_subtitle'] ?? '')) ?: 'ระบบจัดการขายหน้าร้าน ครัว และพนักงานแยกส่วน',
                'login_badge' => trim((string) ($input['login_badge'] ?? '')) ?: strtoupper($code),
                'cloned_from_store_id' => $sourceStore?->id ?? $distinctSourceModels->first()?->id,
                'is_primary' => false,
                'status' => trim((string) ($input['status'] ?? 'ACTIVE')) ?: 'ACTIVE',
                'store_admin_name' => trim((string) ($input['store_admin_name'] ?? '')) ?: ('ผู้ดูแล ' . trim((string) $input['name'])),
                'store_admin_email' => $adminEmail ?: null,
                'store_admin_password_hash' => $adminPassword !== '' ? Hash::make($adminPassword) : null,
                'deployment_mode' => in_array(($input['deployment_mode'] ?? ''), ['integrated_isolated', 'dedicated_cloud'], true)
                    ? $input['deployment_mode']
                    : 'integrated_isolated',
                'app_url' => $appUrl,
                'git_repo_url' => trim((string) ($input['git_repo_url'] ?? '')) ?: null,
                'git_branch' => trim((string) ($input['git_branch'] ?? 'main')) ?: 'main',
                'render_service_id' => trim((string) ($input['render_service_id'] ?? '')) ?: ('store-' . $slug),
                'render_deploy_hook_url' => trim((string) ($input['render_deploy_hook_url'] ?? '')) ?: null,
                'db_connection_type' => in_array(($input['db_connection_type'] ?? ''), ['isolated_snapshot', 'dedicated_postgres'], true)
                    ? $input['db_connection_type']
                    : 'isolated_snapshot',
                'db_host' => trim((string) ($input['db_host'] ?? '')) ?: null,
                'db_name' => trim((string) ($input['db_name'] ?? '')) ?: ('pos_' . str_replace('-', '_', $slug)),
                'sync_isolation_key' => 'ms_' . str_replace('-', '_', $slug) . '_' . strtolower(Str::random(18)),
                'app_version' => trim((string) ($input['app_version'] ?? 'v1.0.0')) ?: 'v1.0.0',
                'last_deployed_at' => Carbon::now('Asia/Bangkok'),
                'last_deploy_status' => 'provisioned_ready',
                'last_deploy_note' => $deployNote,
                'clone_options_json' => json_encode($cloneOpts, JSON_UNESCAPED_UNICODE),
                'created_by_email' => strtolower((string) $actor->email),
            ]);

            if (!empty($input['db_url'])) {
                $store->setEncryptedDbUrl((string) $input['db_url']);
            }

            $store->save();

            // Always create dedicated Store Admin entry in isolated roster if email given
            if ($adminEmail !== '') {
                MyStoreEmployee::create([
                    'store_id' => $store->id,
                    'source_employee_key' => null,
                    'transfer_mode' => 'created',
                    'name' => $store->store_admin_name ?: 'แอดมินร้าน',
                    'full_name' => $store->store_admin_name ?: 'แอดมินร้าน',
                    'email' => $adminEmail,
                    'phone' => $store->phone ?: '',
                    'role' => 'Admin',
                    'role_label' => 'ผู้ดูแลร้านหลัก (Store Admin)',
                    'branch' => $store->short_name ?: $store->name,
                    'position' => 'เจ้าของ / ผู้ดูแลร้าน',
                    'job_title' => 'Store Admin',
                    'initials' => mb_substr($store->store_admin_name ?: 'AD', 0, 2),
                    'color' => 'bg-amber-600',
                    'is_active' => true,
                    'password_hash' => $store->store_admin_password_hash,
                    'permissions_json' => json_encode(AccessControlService::getAllPermissionKeys(), JSON_UNESCAPED_UNICODE),
                    'profile_json' => json_encode([
                        'name' => $store->store_admin_name,
                        'full_name' => $store->store_admin_name,
                        'email' => $adminEmail,
                        'role' => 'Admin',
                        'branch' => $store->short_name ?: $store->name,
                    ], JSON_UNESCAPED_UNICODE),
                    'schedule_json' => json_encode([
                        'days' => ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัส', 'ศุกร์', 'เสาร์', 'อาทิตย์'],
                        'start_time' => '09:00',
                        'end_time' => '21:00',
                    ], JSON_UNESCAPED_UNICODE),
                    'payroll_json' => json_encode(['base_salary' => 0, 'ot_rate' => 0], JSON_UNESCAPED_UNICODE),
                    'leave_json' => json_encode([], JSON_UNESCAPED_UNICODE),
                    'wage_kpi_json' => json_encode([], JSON_UNESCAPED_UNICODE),
                    'attendance_logs_json' => json_encode([], JSON_UNESCAPED_UNICODE),
                ]);
            }

            // Clone selected data & employees from 1 or multiple per-tab source stores
            if ($hasAnySource) {
                $this->executeClonePayload(
                    $sourceStore ?? $distinctSourceModels->first(),
                    $store,
                    $cloneOpts,
                    $input['selected_employees'] ?? [],
                    $actor,
                    $tabSourceStores
                );
            } else {
                $this->seedEmptyStoreSnapshots($store);
            }

            $this->refreshCachedStoreCounts($store);

            AuditLog::record(
                'mystore',
                'store_created',
                "สร้างระบบร้านใหม่ {$store->name} ({$store->code})",
                $store->slug,
                [
                    'source_store_id' => $sourceStore?->id,
                    'source_store_ids' => $cloneOpts['source_store_ids'] ?? [],
                    'source_store_code' => $sourceStore?->code,
                    'clone_options' => $cloneOpts,
                ]
            );

            return $store->fresh();
        });

        // Provision & hydrate the store's real isolated Tenant DB outside the central transaction
        $this->hydrator()->hydrateTenantFromTabSources(
            $store,
            $cloneOpts,
            $hasAnySource ? $tabSourceStores : [],
            'full',
            false
        );
        $this->refreshCachedStoreCounts($store);

        return $store->fresh();
    }

    protected function extractSourceStoreIds(array $input, array $existing = []): array
    {
        $ids = [];
        if (array_key_exists('source_store_ids', $input) && is_array($input['source_store_ids'])) {
            foreach ($input['source_store_ids'] as $id) {
                if (is_numeric($id) && (int) $id > 0) {
                    $ids[] = (int) $id;
                }
            }
        }
        if (!empty($input['source_store_id']) && is_numeric($input['source_store_id'])) {
            array_unshift($ids, (int) $input['source_store_id']);
        }
        if (is_array($input['tab_blueprint'] ?? null)) {
            foreach ($input['tab_blueprint'] as $cfg) {
                if (is_array($cfg) && !empty($cfg['source_store_id']) && is_numeric($cfg['source_store_id'])) {
                    $ids[] = (int) $cfg['source_store_id'];
                }
            }
        }
        if (empty($ids) && !array_key_exists('source_store_id', $input) && !array_key_exists('source_store_ids', $input) && is_array($existing['source_store_ids'] ?? null)) {
            foreach ($existing['source_store_ids'] as $id) {
                if (is_numeric($id) && (int) $id > 0) {
                    $ids[] = (int) $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Resolve exact source MyStore model for each of the 9 POS system tabs.
     *
     * @return array<string, MyStore|null>
     */
    public function resolveTabSourceStores(array $opts, ?MyStore $defaultSource, ?MyStore $targetStore = null): array
    {
        $bp = is_array($opts['tab_blueprint'] ?? null) ? $opts['tab_blueprint'] : [];
        $candidateIds = [];
        if ($defaultSource) {
            $candidateIds[] = (int) $defaultSource->id;
        }
        foreach ($bp as $cfg) {
            if (is_array($cfg) && !empty($cfg['source_store_id']) && is_numeric($cfg['source_store_id'])) {
                $candidateIds[] = (int) $cfg['source_store_id'];
            }
        }

        $storesById = !empty($candidateIds)
            ? MyStore::whereIn('id', array_values(array_unique($candidateIds)))->get()->keyBy('id')
            : collect();

        $resolved = [];
        foreach (array_keys(MyStore::SYSTEM_TABS) as $tabKey) {
            $tabSrcId = isset($bp[$tabKey]['source_store_id']) && is_numeric($bp[$tabKey]['source_store_id'])
                ? (int) $bp[$tabKey]['source_store_id']
                : ($defaultSource?->id ? (int) $defaultSource->id : null);

            if ($tabSrcId && $targetStore && $tabSrcId === (int) $targetStore->id) {
                $tabSrcId = $defaultSource && (int) $defaultSource->id !== (int) $targetStore->id
                    ? (int) $defaultSource->id
                    : null;
            }

            $resolved[$tabKey] = ($tabSrcId && $storesById->has($tabSrcId))
                ? $storesById->get($tabSrcId)
                : ($defaultSource && (!$targetStore || (int) $defaultSource->id !== (int) $targetStore->id) ? $defaultSource : null);
        }

        return $resolved;
    }

    /**
     * Normalize system module, multi-source list, and 9-tab mix-and-match blueprint cleanly.
     */
    public function normalizeCloneOptions(array $input, array $existing = [], ?int $defaultSourceId = null): array
    {
        $boolVal = function (string $key, bool $default) use ($input, $existing): bool {
            if (array_key_exists($key, $input)) {
                return filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
            }
            if (array_key_exists($key, $existing)) {
                return (bool) $existing[$key];
            }
            return $default;
        };

        $sourceIds = $this->extractSourceStoreIds($input, $existing);
        $fallbackSrc = $defaultSourceId ?? ($sourceIds[0] ?? null);

        $rawBpInput = is_array($input['tab_blueprint'] ?? null) ? $input['tab_blueprint'] : null;
        $existingBp = is_array($existing['tab_blueprint'] ?? null) ? $existing['tab_blueprint'] : [];

        $modPos = $boolVal('module_pos_cashier', $boolVal('include_catalog_menu', true));
        $modMaterials = $boolVal('module_inventory_materials', $boolVal('include_raw_materials', true));
        $modSettings = $boolVal('module_store_settings', $boolVal('include_store_settings', true));
        $modEmployees = $boolVal('module_employees_hr', $boolVal('include_employees', true));
        $modKitchen = $boolVal('module_kitchen_kds', true);
        $modOnline = $boolVal('module_online_qr', true);
        $modChat = $boolVal('module_omnichannel_chat', true);
        $modFinance = $boolVal('module_finance_accounting', true);

        $tabDefaults = [
            'pos' => $modPos,
            'pos2' => $modPos,
            'kitchen' => $modKitchen,
            'chat' => $modChat,
            'customer_hub' => $modOnline,
            'dashboard' => $modFinance,
            'inventory' => $modMaterials,
            'employees' => $modEmployees,
            'access' => $modSettings,
        ];

        $tabLegacyInputKeys = [
            'pos' => ['module_pos_cashier', 'include_catalog_menu'],
            'pos2' => ['module_pos_cashier', 'include_catalog_menu'],
            'kitchen' => ['module_kitchen_kds'],
            'chat' => ['module_omnichannel_chat'],
            'customer_hub' => ['module_online_qr'],
            'dashboard' => ['module_finance_accounting'],
            'inventory' => ['module_inventory_materials', 'include_raw_materials'],
            'employees' => ['module_employees_hr', 'include_employees'],
            'access' => ['module_store_settings', 'include_store_settings'],
        ];

        $tabBlueprint = [];
        foreach (array_keys(MyStore::SYSTEM_TABS) as $tabKey) {
            $inTab = ($rawBpInput !== null && is_array($rawBpInput[$tabKey] ?? null)) ? $rawBpInput[$tabKey] : null;
            $exTab = is_array($existingBp[$tabKey] ?? null) ? $existingBp[$tabKey] : [];
            $hasExplicitLegacyKey = count(array_intersect($tabLegacyInputKeys[$tabKey] ?? [], array_keys($input))) > 0;

            if ($inTab !== null && array_key_exists('enabled', $inTab)) {
                $enabled = filter_var($inTab['enabled'], FILTER_VALIDATE_BOOLEAN);
            } elseif ($hasExplicitLegacyKey) {
                $enabled = (bool) $tabDefaults[$tabKey];
            } elseif (array_key_exists('enabled', $exTab)) {
                $enabled = (bool) $exTab['enabled'];
            } else {
                $enabled = (bool) $tabDefaults[$tabKey];
            }

            $tabSrc = $fallbackSrc;
            if ($inTab !== null && array_key_exists('source_store_id', $inTab)) {
                $tabSrc = is_numeric($inTab['source_store_id']) && (int) $inTab['source_store_id'] > 0
                    ? (int) $inTab['source_store_id']
                    : null;
            } elseif (!empty($input['source_store_id']) && is_numeric($input['source_store_id']) && empty($exTab['source_store_id'])) {
                $tabSrc = (int) $input['source_store_id'];
            } elseif (isset($exTab['source_store_id']) && is_numeric($exTab['source_store_id'])) {
                $tabSrc = (int) $exTab['source_store_id'];
            }

            $tabBlueprint[$tabKey] = [
                'enabled' => $enabled,
                'source_store_id' => $tabSrc,
            ];

            if ($tabSrc) {
                $sourceIds[] = $tabSrc;
            }
        }
        $sourceIds = array_values(array_unique(array_filter($sourceIds, fn ($v) => is_int($v) && $v > 0)));

        // Keep legacy module_* flags harmonized whenever tab_blueprint was explicitly supplied
        if ($rawBpInput !== null) {
            $modPos = !empty($tabBlueprint['pos']['enabled']) || !empty($tabBlueprint['pos2']['enabled']);
            $modMaterials = !empty($tabBlueprint['inventory']['enabled']);
            $modSettings = !empty($tabBlueprint['access']['enabled']);
            $modEmployees = !empty($tabBlueprint['employees']['enabled']);
            $modKitchen = !empty($tabBlueprint['kitchen']['enabled']);
            $modOnline = !empty($tabBlueprint['customer_hub']['enabled']);
            $modChat = !empty($tabBlueprint['chat']['enabled']);
            $modFinance = !empty($tabBlueprint['dashboard']['enabled']);
        }

        return [
            'source_store_ids' => $sourceIds,
            'tab_blueprint' => $tabBlueprint,

            // Selectable POS Subsystems (Tier 1 Core vs Tier 2 Extended)
            'module_pos_cashier' => $modPos,
            'module_inventory_materials' => $modMaterials,
            'module_store_settings' => $modSettings,
            'module_employees_hr' => $modEmployees,
            'module_kitchen_kds' => $modKitchen,
            'module_online_qr' => $modOnline,
            'module_omnichannel_chat' => $modChat,
            'module_finance_accounting' => $modFinance,

            // Snapshot data toggles
            'include_catalog_menu' => array_key_exists('include_catalog_menu', $input)
                ? filter_var($input['include_catalog_menu'], FILTER_VALIDATE_BOOLEAN)
                : $modPos,
            'include_raw_materials' => array_key_exists('include_raw_materials', $input)
                ? filter_var($input['include_raw_materials'], FILTER_VALIDATE_BOOLEAN)
                : $modMaterials,
            'include_store_settings' => array_key_exists('include_store_settings', $input)
                ? filter_var($input['include_store_settings'], FILTER_VALIDATE_BOOLEAN)
                : $modSettings,
            'include_employees' => array_key_exists('include_employees', $input)
                ? filter_var($input['include_employees'], FILTER_VALIDATE_BOOLEAN)
                : $modEmployees,
            'emp_include_profile_permissions' => $boolVal('emp_include_profile_permissions', true),
            'emp_include_salary_payroll' => $boolVal('emp_include_salary_payroll', true),
            'emp_include_schedule_times' => $boolVal('emp_include_schedule_times', true),
            'emp_include_attendance_history' => $boolVal('emp_include_attendance_history', false),
            'include_history_orders' => $boolVal('include_history_orders', false),
            'include_history_finance_inventory' => $boolVal('include_history_finance_inventory', false),
            'include_history_omnichannel_chat' => $boolVal('include_history_omnichannel_chat', false),
            'include_sync_credentials' => $boolVal('include_sync_credentials', false),
        ];
    }

    /**
     * Clone all selected data sections and employees from 1 or multiple per-tab source stores into `$targetStore`.
     */
    protected function executeClonePayload(
        MyStore $sourceStore,
        MyStore $targetStore,
        array $opts,
        array $selectedEmployees,
        User $actor,
        array $tabSourceStores = []
    ): void {
        if (empty($tabSourceStores)) {
            $tabSourceStores = $this->resolveTabSourceStores($opts, $sourceStore, $targetStore);
        }

        $posSrc = $tabSourceStores['pos'] ?? $tabSourceStores['pos2'] ?? $sourceStore;
        $invSrc = $tabSourceStores['inventory'] ?? $sourceStore;
        $accessSrc = $tabSourceStores['access'] ?? $sourceStore;
        $custSrc = $tabSourceStores['customer_hub'] ?? $sourceStore;
        $kitchenSrc = $tabSourceStores['kitchen'] ?? $sourceStore;
        $dashSrc = $tabSourceStores['dashboard'] ?? $sourceStore;
        $chatSrc = $tabSourceStores['chat'] ?? $sourceStore;
        $empSrc = $tabSourceStores['employees'] ?? $sourceStore;

        $this->syncCatalogSnapshot($posSrc, $targetStore, $opts, false, $invSrc);
        $this->syncSettingsSnapshots($accessSrc, $targetStore, $opts, false, $chatSrc);
        $this->syncOnlineStorefrontSnapshot($custSrc, $targetStore, $opts);
        $this->syncOrdersSnapshot($kitchenSrc, $targetStore, $opts, false);
        $this->syncFinanceSnapshot($dashSrc, $targetStore, $opts, false, $invSrc);
        $this->syncOmnichannelSnapshot($chatSrc, $targetStore, $opts, false);
        $this->syncEnabledModulesSnapshot($targetStore, $opts, 'provisioned');

        // 4. Employees + Salary + Schedule + Optional Attendance History (supports multi-source selected employees!)
        if (!empty($opts['include_employees']) && !empty($selectedEmployees)) {
            $groupedBySource = [];
            foreach ($selectedEmployees as $sel) {
                $srcId = !empty($sel['source_store_id']) && is_numeric($sel['source_store_id'])
                    ? (int) $sel['source_store_id']
                    : (int) $empSrc->id;
                $groupedBySource[$srcId][] = $sel;
            }

            foreach ($groupedBySource as $srcId => $batch) {
                $batchSource = ($srcId === (int) $empSrc->id) ? $empSrc : MyStore::find($srcId);
                if ($batchSource && $batchSource->id !== $targetStore->id) {
                    $this->pullEmployeesIntoStore($batchSource, $targetStore, $batch, $opts, $actor);
                }
            }
        }
    }

    /**
     * Perform granular two-tier module cloning/syncing into an existing cloned store
     * supporting 1 or multiple source stores & per-tab mix-and-match sources:
     * - 'core': Sync essential core systems first (POS, POS 2, Inventory, Customer Hub, Access/Settings).
     * - 'full': Sync selected extended systems & full operational data (KDS orders, Chat, Dashboard, Credentials).
     * - 'staged_all': Execute Core Sync first, immediately followed by Full System Sync in order.
     */
    public function syncStoreModules(
        MyStore $targetStore,
        ?MyStore $sourceStore,
        string $syncPhase,
        array $input,
        User $actor
    ): array {
        if ($targetStore->is_primary) {
            return [
                'success' => false,
                'message' => 'ร้านต้นแบบหลักเป็นแหล่งข้อมูลแม่โดยตรง ไม่สามารถซิงค์ทับจากร้านอื่นได้',
            ];
        }

        $sourceStore = ($sourceStore && $sourceStore->id !== $targetStore->id)
            ? $sourceStore
            : $this->ensurePrimaryStoreExists();

        $existingOpts = $targetStore->clone_options;
        $mergedOpts = $this->normalizeCloneOptions($input, $existingOpts, $sourceStore->id);
        $tabSourceStores = $this->resolveTabSourceStores($mergedOpts, $sourceStore, $targetStore);
        $distinctSources = collect($tabSourceStores)->filter()->unique('id')->values();
        $sourceLabel = $distinctSources->count() > 1
            ? ($distinctSources->count() . ' ร้าน (' . $distinctSources->pluck('code')->implode(', ') . ')')
            : $sourceStore->name;

        $result = DB::transaction(function () use ($targetStore, $sourceStore, $syncPhase, $mergedOpts, $tabSourceStores, $sourceLabel, $actor) {
            $syncedLabels = [];
            $phaseResults = [];

            $runCore = in_array($syncPhase, ['core', 'full', 'staged_all'], true);
            $runFull = in_array($syncPhase, ['full', 'staged_all'], true);

            if ($runCore) {
                $coreItems = $this->executeCoreSyncPhase($sourceStore, $targetStore, $mergedOpts, $tabSourceStores);
                $phaseResults[] = [
                    'phase' => 'core',
                    'label' => 'ขั้นที่ 1: ซิงค์ส่วนสำคัญหลัก',
                    'items' => $coreItems,
                ];
                $syncedLabels = array_merge($syncedLabels, $coreItems);
            }

            if ($runFull) {
                $fullItems = $this->executeFullSyncPhase($sourceStore, $targetStore, $mergedOpts, $tabSourceStores);
                $phaseResults[] = [
                    'phase' => 'full',
                    'label' => 'ขั้นที่ 2: ซิงค์เต็มระบบส่วนที่เลือก',
                    'items' => $fullItems,
                ];
                $syncedLabels = array_merge($syncedLabels, $fullItems);
            }

            $statusTag = $syncPhase === 'core' ? 'core_synced' : 'full_synced';
            $now = Carbon::now('Asia/Bangkok');

            $targetStore->clone_options_json = json_encode($mergedOpts, JSON_UNESCAPED_UNICODE);
            $targetStore->cloned_from_store_id = $targetStore->cloned_from_store_id ?: $sourceStore->id;
            $targetStore->last_deployed_at = $now;
            $targetStore->last_deploy_status = $statusTag;
            $summaryText = count($syncedLabels) > 0 ? implode(', ', $syncedLabels) : 'อัปเดตโครงสร้างโมดูลร้าน';
            $targetStore->last_deploy_note = ($syncPhase === 'core'
                ? "ซิงค์ส่วนสำคัญก่อนจาก {$sourceLabel}: "
                : "ซิงค์เต็มระบบจาก {$sourceLabel}: ") . $summaryText;
            $targetStore->save();

            $this->syncEnabledModulesSnapshot($targetStore, $mergedOpts, $statusTag);
            $this->refreshCachedStoreCounts($targetStore);

            AuditLog::record(
                'mystore',
                'store_modules_synced',
                $targetStore->last_deploy_note,
                $targetStore->slug,
                [
                    'by' => $actor->email,
                    'source_store_id' => $sourceStore->id,
                    'source_store_ids' => $mergedOpts['source_store_ids'] ?? [],
                    'sync_phase' => $syncPhase,
                    'modules' => $mergedOpts,
                    'synced_items' => $syncedLabels,
                ]
            );

            return [
                'success' => true,
                'sync_phase' => $syncPhase,
                'deploy_status' => $statusTag,
                'synced_items' => $syncedLabels,
                'phase_results' => $phaseResults,
                'message' => $targetStore->last_deploy_note,
                'store' => $targetStore->fresh(),
            ];
        });

        // Also update the store's live isolated Tenant Database outside the central transaction
        $this->hydrator()->hydrateTenantFromTabSources(
            $targetStore->fresh(),
            $mergedOpts,
            $tabSourceStores,
            $syncPhase,
            true
        );
        $this->refreshCachedStoreCounts($targetStore->fresh());
        $result['store'] = $targetStore->fresh();

        return $result;
    }

    protected function executeCoreSyncPhase(MyStore $sourceStore, MyStore $targetStore, array $opts, array $tabSourceStores = []): array
    {
        $items = [];
        $posSrc = $tabSourceStores['pos'] ?? $tabSourceStores['pos2'] ?? $sourceStore;
        $invSrc = $tabSourceStores['inventory'] ?? $sourceStore;
        $accessSrc = $tabSourceStores['access'] ?? $sourceStore;
        $custSrc = $tabSourceStores['customer_hub'] ?? $sourceStore;

        if (!empty($opts['module_pos_cashier']) || !empty($opts['module_inventory_materials'])
            || !empty($opts['include_catalog_menu']) || !empty($opts['include_raw_materials'])) {
            $catalogCounts = $this->syncCatalogSnapshot($posSrc, $targetStore, $opts, true, $invSrc);
            if (!empty($opts['module_pos_cashier']) || !empty($opts['include_catalog_menu'])) {
                $items[] = "POS 1/2 จาก {$posSrc->code} ({$catalogCounts['categories']} หมวด / {$catalogCounts['products']} เมนู)";
            }
            if (!empty($opts['module_inventory_materials']) || !empty($opts['include_raw_materials'])) {
                $items[] = "วัตถุดิบจาก {$invSrc->code} ({$catalogCounts['materials']} รายการ)";
            }
        }

        if (!empty($opts['module_store_settings']) || !empty($opts['include_store_settings'])) {
            $coreSettingsOpts = array_merge($opts, ['include_sync_credentials' => false]);
            $this->syncSettingsSnapshots($accessSrc, $targetStore, $coreSettingsOpts, true, $accessSrc);
            $items[] = "ตั้งค่าร้าน & การเข้าถึง ({$accessSrc->code})";
        }

        if (!empty($opts['module_online_qr'])) {
            $this->syncOnlineStorefrontSnapshot($custSrc, $targetStore, $opts);
            $items[] = "หน้าลูกค้า 3 in 1 ({$custSrc->code})";
        }

        return $items;
    }

    protected function executeFullSyncPhase(MyStore $sourceStore, MyStore $targetStore, array $opts, array $tabSourceStores = []): array
    {
        $items = [];
        $kitchenSrc = $tabSourceStores['kitchen'] ?? $sourceStore;
        $dashSrc = $tabSourceStores['dashboard'] ?? $sourceStore;
        $invSrc = $tabSourceStores['inventory'] ?? $sourceStore;
        $chatSrc = $tabSourceStores['chat'] ?? $sourceStore;

        if (!empty($opts['module_kitchen_kds']) || !empty($opts['include_history_orders'])) {
            $orderCount = $this->syncOrdersSnapshot($kitchenSrc, $targetStore, $opts, true);
            $items[] = !empty($opts['include_history_orders'])
                ? "จอครัว KDS จาก {$kitchenSrc->code} ({$orderCount} ออเดอร์)"
                : "จอครัว KDS ({$kitchenSrc->code})";
        }

        if (!empty($opts['module_finance_accounting']) || !empty($opts['include_history_finance_inventory'])) {
            $finCount = $this->syncFinanceSnapshot($dashSrc, $targetStore, $opts, true, $invSrc);
            $items[] = "ภาพรวม & การเงินจาก {$dashSrc->code} ({$finCount} รายการ)";
        }

        if (!empty($opts['module_omnichannel_chat']) || !empty($opts['include_history_omnichannel_chat'])) {
            $chatCount = $this->syncOmnichannelSnapshot($chatSrc, $targetStore, $opts, true);
            $items[] = !empty($opts['include_history_omnichannel_chat'])
                ? "Chat แชทจาก {$chatSrc->code} ({$chatCount} ห้องแชท)"
                : "Chat Omnichannel ({$chatSrc->code})";
        }

        if (!empty($opts['include_sync_credentials'])) {
            $credOpts = array_merge($opts, ['include_store_settings' => false]);
            $this->syncSettingsSnapshots($chatSrc, $targetStore, $credOpts, true, $chatSrc);
            $items[] = "Webhook & Credentials ({$chatSrc->code})";
        }

        return $items;
    }

    protected function syncCatalogSnapshot(
        MyStore $posSourceStore,
        MyStore $targetStore,
        array $opts,
        bool $preserveUnselected,
        ?MyStore $inventorySourceStore = null
    ): array {
        $inventorySourceStore = $inventorySourceStore ?? $posSourceStore;
        $existing = $preserveUnselected ? $targetStore->getSectionPayload('catalog', []) : [];
        $catalogData = [
            'categories' => $existing['categories'] ?? [],
            'products' => $existing['products'] ?? [],
            'raw_materials' => $existing['raw_materials'] ?? [],
            'price_histories' => $existing['price_histories'] ?? [],
        ];

        $syncMenu = !empty($opts['include_catalog_menu']) || !empty($opts['module_pos_cashier']);
        $syncMaterials = !empty($opts['include_raw_materials']) || !empty($opts['module_inventory_materials']);

        if ($syncMenu) {
            $livePos = $this->hydrator()->readLiveDataFromStore($posSourceStore, 'pos_catalog');
            $catalogData['categories'] = $livePos['categories'] ?? [];
            $catalogData['products'] = $livePos['products'] ?? [];
        }
        if ($syncMaterials) {
            $liveMat = $this->hydrator()->readLiveDataFromStore($inventorySourceStore, 'inventory_materials');
            $catalogData['raw_materials'] = $liveMat['raw_materials'] ?? [];
            $catalogData['price_histories'] = $liveMat['price_histories'] ?? [];
        }

        $this->upsertSnapshot(
            $targetStore->id,
            'catalog',
            $catalogData,
            count($catalogData['products']) + count($catalogData['raw_materials'])
        );

        return [
            'categories' => count($catalogData['categories']),
            'products' => count($catalogData['products']),
            'materials' => count($catalogData['raw_materials']),
        ];
    }

    protected function syncSettingsSnapshots(
        MyStore $accessSourceStore,
        MyStore $targetStore,
        array $opts,
        bool $preserveUnselected,
        ?MyStore $chatSourceStore = null
    ): void {
        $chatSourceStore = $chatSourceStore ?? $accessSourceStore;
        $existingSettings = $preserveUnselected ? $targetStore->getSectionPayload('settings', []) : [];
        $settingsData = array_merge($existingSettings, [
            'store_location_name' => $targetStore->name,
            'store_phone' => $targetStore->phone,
            'store_address' => $targetStore->address,
            'sync_isolation_key' => $targetStore->sync_isolation_key,
        ]);
        $syncData = $preserveUnselected ? $targetStore->getSectionPayload('sync_settings', []) : [];

        $wantSettings = !empty($opts['include_store_settings']) || !empty($opts['module_store_settings']);
        $wantCreds = !empty($opts['include_sync_credentials']);

        if ($wantSettings) {
            $allSettings = $this->hydrator()->readLiveDataFromStore($accessSourceStore, 'settings_all');
            foreach ($allSettings as $st) {
                $k = (string) ($st['key'] ?? '');
                if ($k === '' || $this->isSyncCredentialKey($k) || in_array($k, ['store_location_name', 'store_phone', 'store_address', 'sync_isolation_key'], true)) {
                    continue;
                }
                $settingsData[$k] = $st['value'] ?? null;
            }
        }

        if ($wantCreds) {
            $chatSettings = $this->hydrator()->readLiveDataFromStore($chatSourceStore, 'settings_all');
            foreach ($chatSettings as $st) {
                $k = (string) ($st['key'] ?? '');
                if ($k !== '' && $this->isSyncCredentialKey($k)) {
                    $syncData[$k] = $st['value'] ?? null;
                }
            }
        }

        if (!$preserveUnselected || $wantSettings) {
            $this->upsertSnapshot($targetStore->id, 'settings', $settingsData, count($settingsData));
        }
        if (!$preserveUnselected || $wantCreds) {
            $this->upsertSnapshot($targetStore->id, 'sync_settings', $syncData, count($syncData));
        }
    }

    protected function syncOnlineStorefrontSnapshot(MyStore $sourceStore, MyStore $targetStore, array $opts): void
    {
        if (empty($opts['module_online_qr'])) {
            return;
        }
        $payload = ['enabled' => true, 'settings' => []];
        $allSettings = $this->hydrator()->readLiveDataFromStore($sourceStore, 'settings_all');
        foreach ($allSettings as $row) {
            $k = (string) ($row['key'] ?? '');
            if (str_starts_with($k, 'online_') || str_starts_with($k, 'loyalty_') || $k === 'promo_banners_json') {
                $payload['settings'][$k] = $row['value'] ?? null;
            }
        }
        $this->upsertSnapshot($targetStore->id, 'online_storefront', $payload, count($payload['settings'] ?? []));
    }

    protected function syncOrdersSnapshot(MyStore $sourceStore, MyStore $targetStore, array $opts, bool $preserveUnselected): int
    {
        $wantOrders = !empty($opts['include_history_orders']);
        if ($preserveUnselected && empty($opts['module_kitchen_kds']) && !$wantOrders) {
            return count($targetStore->getSectionPayload('history_orders', ['orders' => []])['orders'] ?? []);
        }

        $ordersPayload = $preserveUnselected
            ? $targetStore->getSectionPayload('history_orders', ['orders' => []])
            : ['orders' => []];

        if ($wantOrders) {
            $ordersPayload = $this->hydrator()->readLiveDataFromStore($sourceStore, 'kitchen_orders');
        }
        $count = count($ordersPayload['orders'] ?? []);
        $this->upsertSnapshot($targetStore->id, 'history_orders', $ordersPayload, $count);
        return $count;
    }

    protected function syncFinanceSnapshot(
        MyStore $dashSourceStore,
        MyStore $targetStore,
        array $opts,
        bool $preserveUnselected,
        ?MyStore $inventorySourceStore = null
    ): int {
        $inventorySourceStore = $inventorySourceStore ?? $dashSourceStore;
        $wantFinance = !empty($opts['include_history_finance_inventory']);
        if ($preserveUnselected && empty($opts['module_finance_accounting']) && !$wantFinance) {
            $existing = $targetStore->getSectionPayload('history_finance', ['expenses' => [], 'receipts' => []]);
            return count($existing['expenses'] ?? []) + count($existing['receipts'] ?? []);
        }

        $financePayload = $preserveUnselected
            ? $targetStore->getSectionPayload('history_finance', ['expenses' => [], 'inventory_dailies' => [], 'receipts' => []])
            : ['expenses' => [], 'inventory_dailies' => [], 'receipts' => []];

        if ($wantFinance || (!empty($opts['module_finance_accounting']) && $preserveUnselected)) {
            $dashLive = $this->hydrator()->readLiveDataFromStore($dashSourceStore, 'dashboard_finance');
            $invLive = $this->hydrator()->readLiveDataFromStore($inventorySourceStore, 'inventory_receipts');
            $financePayload['expenses'] = $dashLive['expenses'] ?? [];
            $financePayload['inventory_dailies'] = $invLive['inventory_dailies'] ?? [];
            $financePayload['receipts'] = $invLive['receipts'] ?? [];
        }
        $count = count($financePayload['expenses'] ?? []) + count($financePayload['receipts'] ?? []);
        $this->upsertSnapshot($targetStore->id, 'history_finance', $financePayload, $count);
        return $count;
    }

    protected function syncOmnichannelSnapshot(MyStore $sourceStore, MyStore $targetStore, array $opts, bool $preserveUnselected): int
    {
        $wantChat = !empty($opts['include_history_omnichannel_chat']);
        if ($preserveUnselected && empty($opts['module_omnichannel_chat']) && !$wantChat) {
            $existing = $targetStore->getSectionPayload('history_omnichannel', ['conversations' => []]);
            return count($existing['conversations'] ?? []);
        }

        $chatPayload = $preserveUnselected
            ? $targetStore->getSectionPayload('history_omnichannel', ['conversations' => [], 'messages' => []])
            : ['conversations' => [], 'messages' => []];

        if ($wantChat) {
            $chatPayload = $this->hydrator()->readLiveDataFromStore($sourceStore, 'omnichannel_chat');
        }
        $count = count($chatPayload['conversations'] ?? []);
        $this->upsertSnapshot($targetStore->id, 'history_omnichannel', $chatPayload, $count);
        return $count;
    }

    protected function syncEnabledModulesSnapshot(MyStore $store, array $opts, string $syncStage): void
    {
        $enabledKeys = array_values(array_filter([
            !empty($opts['module_pos_cashier']) ? 'pos_cashier' : null,
            !empty($opts['module_inventory_materials']) ? 'inventory_materials' : null,
            !empty($opts['module_store_settings']) ? 'store_settings' : null,
            !empty($opts['module_employees_hr']) ? 'employees_hr' : null,
            !empty($opts['module_kitchen_kds']) ? 'kitchen_kds' : null,
            !empty($opts['module_online_qr']) ? 'online_qr' : null,
            !empty($opts['module_omnichannel_chat']) ? 'omnichannel_chat' : null,
            !empty($opts['module_finance_accounting']) ? 'finance_accounting' : null,
        ]));

        $this->upsertSnapshot($store->id, 'enabled_modules', [
            'sync_stage' => $syncStage,
            'modules' => $enabledKeys,
            'options' => $opts,
            'synced_at' => Carbon::now('Asia/Bangkok')->toIso8601String(),
        ], count($enabledKeys));
    }

    /**
     * Pull selected employees (with exact chosen sub-modules & copy vs transfer action) into `$targetStore`.
     */
    public function pullEmployeesIntoStore(
        MyStore $sourceStore,
        MyStore $targetStore,
        array $selectedEmployees,
        array $opts,
        User $actor
    ): int {
        $imported = 0;
        $incProfilePerms = (bool) ($opts['emp_include_profile_permissions'] ?? true);
        $incSalaryPayroll = (bool) ($opts['emp_include_salary_payroll'] ?? true);
        $incScheduleTimes = (bool) ($opts['emp_include_schedule_times'] ?? true);
        $incAttHistory = (bool) ($opts['emp_include_attendance_history'] ?? false);

        if ($sourceStore->is_primary) {
            $savedUsers = LoginLandingResolver::getSavedUsersList(true);
            $allAttSettings = Schema::hasTable('settings')
                ? Setting::where('key', 'like', 'attendance_today_%')->get()
                : collect();
            $primaryUpdated = false;

            foreach ($selectedEmployees as $sel) {
                $empKey = trim((string) ($sel['key'] ?? ''));
                $mode = ($sel['mode'] ?? 'copy') === 'transfer' ? 'transfer' : 'copy';
                if ($empKey === '') {
                    continue;
                }

                $idx = collect($savedUsers)->search(fn ($u) => (string) ($u['id'] ?? '') === $empKey);
                $userRow = $idx !== false ? $savedUsers[$idx] : null;
                if (!$userRow || empty($userRow['email'])) {
                    continue;
                }

                $email = strtolower(trim((string) $userRow['email']));
                if ($email === LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL) {
                    $mode = 'copy'; // Protect Root Super Admin from ever being transferred out of Primary Store
                }

                $userModel = User::whereRaw('LOWER(email) = ?', [$email])->first();
                $empData = json_decode((string) Setting::get("employee_data_{$empKey}", '{}'), true);
                if (!is_array($empData)) {
                    $empData = [];
                }

                $permissions = [];
                if ($incProfilePerms && $userModel) {
                    $permissions = AccessControlService::getEffectivePermissions($userModel);
                }

                $profileJson = $incProfilePerms
                    ? (is_array($empData['profile'] ?? null) ? $empData['profile'] : $userRow)
                    : ['name' => $userRow['name'], 'email' => $email];

                $scheduleJson = $incScheduleTimes && is_array($empData['schedule'] ?? null)
                    ? $empData['schedule']
                    : ['days' => ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัส', 'ศุกร์'], 'start_time' => '09:00', 'end_time' => '19:00'];

                $payrollJson = $incSalaryPayroll && is_array($empData['payroll'] ?? null)
                    ? $empData['payroll']
                    : [];
                $leaveJson = $incSalaryPayroll && is_array($empData['leave'] ?? null)
                    ? $empData['leave']
                    : [];
                $wageKpiJson = $incSalaryPayroll && is_array($empData['wage_kpi'] ?? null)
                    ? $empData['wage_kpi']
                    : [];

                $attLogs = [];
                if ($incAttHistory) {
                    $attPrefix = "attendance_today_{$empKey}_";
                    foreach ($allAttSettings as $stRow) {
                        if (str_starts_with((string) $stRow->key, $attPrefix)) {
                            $decodedAtt = json_decode((string) $stRow->value, true);
                            if (is_array($decodedAtt)) {
                                $attLogs[] = [
                                    'date_key' => substr((string) $stRow->key, strlen($attPrefix)),
                                    ...$decodedAtt,
                                ];
                            }
                        }
                    }

                    if (Schema::hasTable('attendance_photos')) {
                        $photos = AttendancePhoto::where(function ($q) use ($empKey, $email) {
                            $q->where('employee_id', $empKey)->orWhere('employee_id', $email);
                        })->orderByDesc('id')->limit(60)->get(['filename', 'action_type', 'created_at'])->toArray();
                        if (!empty($photos)) {
                            $attLogs['photos_meta'] = $photos;
                        }
                    }
                }

                $rawEmpPassword = (string) ($empData['profile']['password'] ?? '');
                $targetAdminEmail = strtolower(trim((string) $targetStore->store_admin_email));
                if ($targetAdminEmail !== '' && $email === $targetAdminEmail && !empty($targetStore->store_admin_password_hash)) {
                    // Never overwrite this store's dedicated Store Admin password with Primary's password hash
                    $passwordHash = (string) $targetStore->store_admin_password_hash;
                } else {
                    $passwordHash = $userModel?->password ?: ($rawEmpPassword !== '' ? Hash::make($rawEmpPassword) : Hash::make('password123'));
                }

                MyStoreEmployee::updateOrCreate(
                    ['store_id' => $targetStore->id, 'email' => $email],
                    [
                        'source_employee_key' => $empKey,
                        'transfer_mode' => $mode,
                        'name' => (string) ($userRow['name'] ?? 'พนักงาน'),
                        'full_name' => (string) ($userRow['full_name'] ?? ($userRow['name'] ?? 'พนักงาน')),
                        'phone' => (string) ($userRow['phone'] ?? ($empData['profile']['phone'] ?? '')),
                        'role' => $incProfilePerms ? (string) ($userRow['role'] ?? 'Employee') : 'Employee',
                        'role_label' => $incProfilePerms ? (string) ($userRow['role_label'] ?? 'พนักงานร้าน') : 'พนักงานร้าน',
                        'branch' => $targetStore->short_name ?: $targetStore->name,
                        'position' => $incProfilePerms ? (string) ($userRow['position'] ?? ($empData['profile']['position'] ?? 'พนักงาน')) : 'พนักงาน',
                        'job_title' => $incProfilePerms ? (string) ($empData['profile']['job_title'] ?? 'พนักงานร้าน') : 'พนักงานร้าน',
                        'initials' => (string) ($userRow['initials'] ?? mb_substr((string) ($userRow['name'] ?? 'พ'), 0, 2)),
                        'color' => (string) ($userRow['color'] ?? 'bg-blue-600'),
                        'is_active' => true,
                        'password_hash' => $passwordHash,
                        'permissions_json' => json_encode($permissions, JSON_UNESCAPED_UNICODE),
                        'profile_json' => json_encode($profileJson, JSON_UNESCAPED_UNICODE),
                        'schedule_json' => json_encode($scheduleJson, JSON_UNESCAPED_UNICODE),
                        'payroll_json' => json_encode($payrollJson, JSON_UNESCAPED_UNICODE),
                        'leave_json' => json_encode($leaveJson, JSON_UNESCAPED_UNICODE),
                        'wage_kpi_json' => json_encode($wageKpiJson, JSON_UNESCAPED_UNICODE),
                        'attendance_logs_json' => json_encode($attLogs, JSON_UNESCAPED_UNICODE),
                    ]
                );

                // If transfer ('ย้ายขาด'): deactivate/remove employee from Primary Store
                if ($mode === 'transfer') {
                    if ($idx !== false) {
                        unset($savedUsers[$idx]);
                        $primaryUpdated = true;
                    }
                    if ($userModel && Schema::hasTable('staff_profiles')) {
                        StaffProfile::where('user_id', $userModel->id)->update(['is_active' => false]);
                    }
                    AuditLog::record(
                        'mystore',
                        'employee_transferred',
                        "ย้ายพนักงาน {$userRow['name']} จาก {$sourceStore->name} ไปยัง {$targetStore->name}",
                        $email,
                        ['from_store_id' => $sourceStore->id, 'to_store_id' => $targetStore->id, 'by' => $actor->email]
                    );
                }

                $imported++;
            }

            if ($primaryUpdated) {
                Setting::set('access_users_list', json_encode(array_values($savedUsers), JSON_UNESCAPED_UNICODE), 'access');
            }
        } else {
            // Pull from another cloned MyStore
            foreach ($selectedEmployees as $sel) {
                $empKey = trim((string) ($sel['key'] ?? ''));
                $mode = ($sel['mode'] ?? 'copy') === 'transfer' ? 'transfer' : 'copy';
                if (!str_starts_with($empKey, 'mse_')) {
                    continue;
                }
                $srcId = (int) substr($empKey, 4);
                $srcEmp = $sourceStore->employees()->where('id', $srcId)->first();
                if (!$srcEmp) {
                    continue;
                }
                if (strtolower($srcEmp->email) === LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL) {
                    $mode = 'copy';
                }

                $targetAdminEmail = strtolower(trim((string) $targetStore->store_admin_email));
                $clonedPwdHash = ($targetAdminEmail !== '' && strtolower((string) $srcEmp->email) === $targetAdminEmail && !empty($targetStore->store_admin_password_hash))
                    ? (string) $targetStore->store_admin_password_hash
                    : $srcEmp->password_hash;

                MyStoreEmployee::updateOrCreate(
                    ['store_id' => $targetStore->id, 'email' => $srcEmp->email],
                    [
                        'source_employee_key' => $empKey,
                        'transfer_mode' => $mode,
                        'name' => $srcEmp->name,
                        'full_name' => $srcEmp->full_name,
                        'phone' => $srcEmp->phone,
                        'role' => $incProfilePerms ? $srcEmp->role : 'Employee',
                        'role_label' => $incProfilePerms ? $srcEmp->role_label : 'พนักงานร้าน',
                        'branch' => $targetStore->short_name ?: $targetStore->name,
                        'position' => $incProfilePerms ? $srcEmp->position : 'พนักงาน',
                        'job_title' => $incProfilePerms ? $srcEmp->job_title : 'พนักงานร้าน',
                        'initials' => $srcEmp->initials,
                        'color' => $srcEmp->color,
                        'is_active' => true,
                        'password_hash' => $clonedPwdHash,
                        'permissions_json' => $incProfilePerms ? $srcEmp->permissions_json : json_encode([]),
                        'profile_json' => $incProfilePerms ? $srcEmp->profile_json : json_encode(['name' => $srcEmp->name, 'email' => $srcEmp->email]),
                        'schedule_json' => $incScheduleTimes ? $srcEmp->schedule_json : json_encode(['days' => ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัส', 'ศุกร์'], 'start_time' => '09:00', 'end_time' => '19:00']),
                        'payroll_json' => $incSalaryPayroll ? $srcEmp->payroll_json : json_encode([]),
                        'leave_json' => $incSalaryPayroll ? $srcEmp->leave_json : json_encode([]),
                        'wage_kpi_json' => $incSalaryPayroll ? $srcEmp->wage_kpi_json : json_encode([]),
                        'attendance_logs_json' => $incAttHistory ? $srcEmp->attendance_logs_json : json_encode([]),
                    ]
                );

                if ($mode === 'transfer') {
                    $srcEmp->delete();
                }

                $imported++;
            }

            $this->refreshCachedStoreCounts($sourceStore);
        }

        $this->refreshCachedStoreCounts($targetStore);

        return $imported;
    }

    /**
     * Update an existing store's settings, branding, login credentials, deployment hooks, and optionally pull additional staff.
     */
    public function updateStore(MyStore $store, array $input, User $actor): MyStore
    {
        $updated = DB::transaction(function () use ($store, $input, $actor) {
            $brandingMedia = $this->resolveStoreBrandingMedia($input, $store);

            $store->fill([
                'name' => trim((string) ($input['name'] ?? $store->name)),
                'short_name' => trim((string) ($input['short_name'] ?? $store->short_name)),
                'tagline' => trim((string) ($input['tagline'] ?? $store->tagline)),
                'business_type' => trim((string) ($input['business_type'] ?? $store->business_type)),
                'phone' => trim((string) ($input['phone'] ?? $store->phone)),
                'address' => trim((string) ($input['address'] ?? $store->address)),
                'tax_id' => trim((string) ($input['tax_id'] ?? $store->tax_id)),
                'theme_color' => $this->normalizeHexColor((string) ($input['theme_color'] ?? $store->theme_color)),
                'logo_icon' => trim((string) ($input['logo_icon'] ?? $store->logo_icon)),
                'logo_url' => $brandingMedia['logo_url'],
                'watermark_logo_url' => $brandingMedia['watermark_logo_url'],
                'cover_image_url' => $brandingMedia['cover_image_url'],
                'login_title' => trim((string) ($input['login_title'] ?? $store->login_title)),
                'login_subtitle' => trim((string) ($input['login_subtitle'] ?? $store->login_subtitle)),
                'login_badge' => trim((string) ($input['login_badge'] ?? $store->login_badge)),
                'store_admin_name' => trim((string) ($input['store_admin_name'] ?? $store->store_admin_name)),
                'store_admin_email' => array_key_exists('store_admin_email', $input)
                    ? (strtolower(trim((string) $input['store_admin_email'])) ?: null)
                    : $store->store_admin_email,
                'status' => $store->is_primary ? 'ACTIVE' : (trim((string) ($input['status'] ?? $store->status)) ?: 'ACTIVE'),
                'deployment_mode' => in_array(($input['deployment_mode'] ?? ''), ['integrated_isolated', 'dedicated_cloud'], true)
                    ? $input['deployment_mode']
                    : $store->deployment_mode,
                'app_url' => trim((string) ($input['app_url'] ?? $store->app_url)) ?: $store->app_url,
                'git_repo_url' => trim((string) ($input['git_repo_url'] ?? '')) ?: $store->git_repo_url,
                'git_branch' => trim((string) ($input['git_branch'] ?? $store->git_branch)) ?: 'main',
                'render_service_id' => trim((string) ($input['render_service_id'] ?? '')) ?: $store->render_service_id,
                'render_deploy_hook_url' => array_key_exists('render_deploy_hook_url', $input)
                    ? (trim((string) $input['render_deploy_hook_url']) ?: $store->render_deploy_hook_url)
                    : $store->render_deploy_hook_url,
                'db_connection_type' => in_array(($input['db_connection_type'] ?? ''), ['isolated_snapshot', 'dedicated_postgres'], true)
                    ? $input['db_connection_type']
                    : $store->db_connection_type,
                'db_host' => trim((string) ($input['db_host'] ?? '')) ?: $store->db_host,
                'db_name' => trim((string) ($input['db_name'] ?? '')) ?: $store->db_name,
                'app_version' => trim((string) ($input['app_version'] ?? $store->app_version)) ?: $store->app_version,
            ]);

            $moduleKeys = [
                'source_store_ids', 'tab_blueprint',
                'module_pos_cashier', 'module_inventory_materials', 'module_store_settings', 'module_employees_hr',
                'module_kitchen_kds', 'module_online_qr', 'module_omnichannel_chat', 'module_finance_accounting',
                'include_catalog_menu', 'include_raw_materials', 'include_store_settings', 'include_employees',
                'include_history_orders', 'include_history_finance_inventory', 'include_history_omnichannel_chat',
                'include_sync_credentials',
            ];
            $hasModuleInput = count(array_intersect($moduleKeys, array_keys($input))) > 0;
            if ($hasModuleInput && !$store->is_primary) {
                $mergedOpts = $this->normalizeCloneOptions($input, $store->clone_options, $store->cloned_from_store_id);
                $store->clone_options_json = json_encode($mergedOpts, JSON_UNESCAPED_UNICODE);
                $this->syncEnabledModulesSnapshot($store, $mergedOpts, (string) ($store->last_deploy_status ?: 'updated'));
            }

            if (!empty($input['store_admin_password'])) {
                $newHash = Hash::make((string) $input['store_admin_password']);
                $store->store_admin_password_hash = $newHash;

                if (!empty($store->store_admin_email)) {
                    MyStoreEmployee::where('store_id', $store->id)
                        ->whereRaw('LOWER(email) = ?', [strtolower((string) $store->store_admin_email)])
                        ->update(['password_hash' => $newHash]);

                    // Keep isolated tenant DB user password in sync when already provisioned
                    if (!$store->is_primary && \App\Services\TenantDatabaseManager::isTenantProvisioned($store)) {
                        \App\Services\TenantDatabaseManager::runOnStore($store, function () use ($store, $newHash) {
                            $tenantAdmin = User::whereRaw('LOWER(email) = ?', [strtolower((string) $store->store_admin_email)])->first();
                            if ($tenantAdmin) {
                                $tenantAdmin->password = $newHash;
                                $tenantAdmin->save();
                            }
                        });
                    }
                }
            }

            if (!empty($input['db_url'])) {
                $store->setEncryptedDbUrl((string) $input['db_url']);
            }

            if (!empty($input['regenerate_sync_key'])) {
                $store->sync_isolation_key = 'ms_' . str_replace('-', '_', $store->slug) . '_' . strtolower(Str::random(18));
            }

            $store->save();

            // Optionally pull additional employees into this store later
            if (!$store->is_primary && !empty($input['pull_employees']) && is_array($input['pull_employees'])) {
                $pullSource = !empty($input['pull_source_store_id'])
                    ? MyStore::find((int) $input['pull_source_store_id'])
                    : $this->ensurePrimaryStoreExists();
                if ($pullSource && $pullSource->id !== $store->id) {
                    $this->pullEmployeesIntoStore($pullSource, $store, $input['pull_employees'], [
                        'emp_include_profile_permissions' => (bool) ($input['emp_include_profile_permissions'] ?? true),
                        'emp_include_salary_payroll' => (bool) ($input['emp_include_salary_payroll'] ?? true),
                        'emp_include_schedule_times' => (bool) ($input['emp_include_schedule_times'] ?? true),
                        'emp_include_attendance_history' => (bool) ($input['emp_include_attendance_history'] ?? false),
                    ], $actor);
                }
            }

            $this->refreshCachedStoreCounts($store);

            AuditLog::record(
                'mystore',
                'store_updated',
                "อัปเดตข้อมูลร้าน {$store->name} ({$store->code})",
                $store->slug,
                ['by' => $actor->email]
            );

            return $store->fresh();
        });

        // Keep live tenant identity & employees synced when the cloned store's tenant DB already exists
        if (!$updated->is_primary) {
            $this->hydrator()->syncEmployeesIntoTenant($updated);
        }

        return $updated->fresh();
    }

    /**
     * Trigger independent deploy/update for a single store without affecting sibling stores.
     */
    public function triggerIndependentDeploy(MyStore $store, User $actor): array
    {
        $now = Carbon::now('Asia/Bangkok');
        $hookUrl = trim((string) $store->render_deploy_hook_url);

        if ($hookUrl !== '' && preg_match('#^https://#i', $hookUrl)) {
            try {
                $res = Http::timeout(10)->post($hookUrl);
                if ($res->successful()) {
                    $store->last_deployed_at = $now;
                    $store->last_deploy_status = 'hook_triggered';
                    $store->last_deploy_note = "สั่ง Deploy แยกผ่าน Render Hook สำเร็จ (HTTP {$res->status()})";
                    $store->save();

                    AuditLog::record('mystore', 'store_deploy', $store->last_deploy_note, $store->slug, ['by' => $actor->email]);

                    return [
                        'success' => true,
                        'mode' => 'render_hook',
                        'message' => $store->last_deploy_note,
                    ];
                }

                $store->last_deploy_status = 'hook_failed';
                $store->last_deploy_note = "Render Deploy Hook ตอบกลับ HTTP {$res->status()}";
                $store->save();

                return [
                    'success' => false,
                    'mode' => 'render_hook',
                    'message' => $store->last_deploy_note,
                ];
            } catch (\Throwable $e) {
                $store->last_deploy_status = 'hook_failed';
                $store->last_deploy_note = 'ไม่สามารถเชื่อมต่อ Deploy Hook: ' . $e->getMessage();
                $store->save();

                return [
                    'success' => false,
                    'mode' => 'render_hook',
                    'message' => $store->last_deploy_note,
                ];
            }
        }

        // Internal isolated runtime version refresh
        $store->last_deployed_at = $now;
        $store->last_deploy_status = 'synced_isolated';
        $store->last_deploy_note = "ซิงค์เวอร์ชันและรีเฟรชข้อมูลร้านแยก ({$store->app_version}) สำเร็จโดยไม่กระทบร้านอื่น";
        $store->save();

        AuditLog::record('mystore', 'store_deploy', $store->last_deploy_note, $store->slug, ['by' => $actor->email]);

        return [
            'success' => true,
            'mode' => 'isolated_sync',
            'message' => $store->last_deploy_note,
        ];
    }

    /**
     * Build standalone Render + Env deployment blueprint for exporting a store onto independent cloud infrastructure.
     */
    public function buildStoreBlueprint(MyStore $store): array
    {
        $serviceName = $store->render_service_id ?: ('pos-' . $store->slug);
        $branch = $store->git_branch ?: 'main';
        $dbName = $store->db_name ?: ('pos_' . str_replace('-', '_', $store->slug));
        $appKey = 'base64:' . base64_encode(random_bytes(32));

        $renderYaml = <<<YAML
services:
  - type: web
    name: {$serviceName}
    runtime: docker
    plan: free
    region: singapore
    branch: {$branch}
    dockerfilePath: Dockerfile
    autoDeploy: true
    envVars:
      - key: APP_NAME
        value: "{$store->name}"
      - key: APP_ENV
        value: production
      - key: APP_DEBUG
        value: "false"
      - key: APP_TIMEZONE
        value: Asia/Bangkok
      - key: TZ
        value: Asia/Bangkok
      - key: APP_KEY
        value: {$appKey}
      - key: DB_CONNECTION
        value: pgsql
      - key: DB_URL
        value: "postgresql://<DB_USER>:<DB_PASSWORD>@<NEON_HOST>/{$dbName}?sslmode=require"
      - key: STORE_ISOLATION_CODE
        value: "{$store->code}"
      - key: STORE_SYNC_KEY
        value: "{$store->sync_isolation_key}"
YAML;

        $envTemplate = <<<ENV
APP_NAME="{$store->name}"
APP_URL={$store->app_url}
STORE_CODE={$store->code}
STORE_SLUG={$store->slug}
STORE_SYNC_ISOLATION_KEY={$store->sync_isolation_key}
DB_CONNECTION=pgsql
DB_HOST={$store->db_host}
DB_DATABASE={$dbName}
ENV;

        return [
            'render_yaml' => $renderYaml,
            'env_template' => $envTemplate,
        ];
    }

    /**
     * Refresh cached counts on a store row after mutations (reads real live counts from tenant DB when provisioned).
     */
    public function refreshCachedStoreCounts(MyStore $store): void
    {
        if ($store->is_primary) {
            $store->fill($this->collectPrimaryLiveCounts())->save();
            return;
        }

        $liveTenantCounts = $this->hydrator()->collectLiveTenantCounts($store);
        if (is_array($liveTenantCounts)) {
            $store->fill($liveTenantCounts)->save();
            return;
        }

        $catalog = $store->getSectionPayload('catalog', []);
        $orders = $store->getSectionPayload('history_orders', []);
        $emps = $store->employees()->where('is_active', true)->get();
        $attCount = $emps->sum(fn (MyStoreEmployee $e) => count($e->decodeJsonColumn('attendance_logs_json', [])));

        $store->fill([
            'categories_count' => count($catalog['categories'] ?? []),
            'products_count' => count($catalog['products'] ?? []),
            'materials_count' => count($catalog['raw_materials'] ?? []),
            'employees_count' => $emps->count(),
            'orders_history_count' => count($orders['orders'] ?? []),
            'attendance_history_count' => $attCount,
        ])->save();
    }

    protected function seedEmptyStoreSnapshots(MyStore $store): void
    {
        $this->upsertSnapshot($store->id, 'catalog', ['categories' => [], 'products' => [], 'raw_materials' => [], 'price_histories' => []], 0);
        $this->upsertSnapshot($store->id, 'settings', ['store_location_name' => $store->name, 'sync_isolation_key' => $store->sync_isolation_key], 2);
        $this->upsertSnapshot($store->id, 'sync_settings', [], 0);
        $this->upsertSnapshot($store->id, 'online_storefront', ['enabled' => false, 'settings' => []], 0);
        $this->upsertSnapshot($store->id, 'history_orders', ['orders' => []], 0);
        $this->upsertSnapshot($store->id, 'history_finance', ['expenses' => [], 'inventory_dailies' => [], 'receipts' => []], 0);
        $this->upsertSnapshot($store->id, 'history_omnichannel', ['conversations' => [], 'messages' => []], 0);
        $this->syncEnabledModulesSnapshot($store, $store->clone_options, 'empty_ready');
    }

    protected function upsertSnapshot(int $storeId, string $section, array $payload, int $count): void
    {
        MyStoreSnapshot::updateOrCreate(
            ['store_id' => $storeId, 'section' => $section],
            [
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'items_count' => $count,
            ]
        );
    }

    protected function isSyncCredentialKey(string $key): bool
    {
        $lower = strtolower($key);
        foreach (self::SYNC_CREDENTIAL_PREFIXES as $prefix) {
            if (str_starts_with($lower, $prefix)) {
                return true;
            }
        }
        return false;
    }

    protected function generateUniqueSlug(string $base): string
    {
        $slug = Str::slug($base);
        if ($slug === '') {
            $slug = 'store-' . strtolower(Str::random(6));
        }
        $candidate = $slug;
        $i = 2;
        while (MyStore::where('slug', $candidate)->exists()) {
            $candidate = $slug . '-' . $i;
            $i++;
        }
        return $candidate;
    }

    protected function generateUniqueCode(string $requestedCode): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9_-]/i', '', $requestedCode));
        if ($clean !== '' && !MyStore::where('code', $clean)->exists()) {
            return substr($clean, 0, 40);
        }

        $nextNum = (int) MyStore::count() + 1;
        do {
            $candidate = 'ST-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            $nextNum++;
        } while (MyStore::where('code', $candidate)->exists());

        return $candidate;
    }

    protected function normalizeHexColor(string $raw): string
    {
        $trimmed = trim($raw);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $trimmed)) {
            return strtoupper($trimmed);
        }
        return '#D97706';
    }

    /**
     * Resolve optional solid logo, watermark logo, and 1:2.5 cover image URLs,
     * persisting uploaded base64 payloads cleanly into PostgreSQL-backed UploadedMedia.
     */
    protected function resolveStoreBrandingMedia(array $input, ?MyStore $existing = null): array
    {
        $specs = [
            [
                'col' => 'logo_url',
                'b64' => 'logo_base64',
                'clear' => 'clear_logo',
                'prefix' => 'store_logo',
            ],
            [
                'col' => 'watermark_logo_url',
                'b64' => 'watermark_logo_base64',
                'clear' => 'clear_watermark_logo',
                'prefix' => 'store_watermark',
            ],
            [
                'col' => 'cover_image_url',
                'b64' => 'cover_image_base64',
                'clear' => 'clear_cover_image',
                'prefix' => 'store_cover',
            ],
        ];

        $result = [];
        foreach ($specs as $spec) {
            $col = $spec['col'];
            $clearFlag = !empty($input[$spec['clear']]);
            if ($clearFlag) {
                $result[$col] = null;
                continue;
            }

            $rawBase64 = trim((string) ($input[$spec['b64']] ?? ''));
            $rawUrl = array_key_exists($col, $input) ? trim((string) $input[$col]) : null;

            if ($rawBase64 === '' && $rawUrl !== null && str_starts_with($rawUrl, 'data:image/')) {
                $rawBase64 = $rawUrl;
                $rawUrl = null;
            }

            if ($rawBase64 !== '') {
                $stored = UploadedMedia::storeBase64('mystore', $rawBase64, $spec['prefix']);
                $result[$col] = $stored ?: ($existing?->{$col});
                continue;
            }

            if ($rawUrl !== null) {
                $result[$col] = $rawUrl !== '' ? $rawUrl : null;
                continue;
            }

            $result[$col] = $existing?->{$col};
        }

        return $result;
    }

    /**
     * Permanently delete a cloned/secondary store and its isolated snapshots/employees/orphan media.
     */
    public function deleteStore(MyStore $store, User $actor): array
    {
        if ($store->is_primary) {
            throw new \InvalidArgumentException('ไม่สามารถลบร้านต้นแบบหลักได้');
        }

        $storeSnapshot = clone $store;

        $deleted = DB::transaction(function () use ($store, $actor) {
            $storeId = $store->id;
            $storeName = $store->name;
            $storeCode = $store->code;
            $storeSlug = $store->slug;

            $mediaUrls = array_values(array_unique(array_filter([
                $store->logo_url,
                $store->watermark_logo_url,
                $store->cover_image_url,
            ], fn ($u) => is_string($u) && str_starts_with($u, '/media/mystore/'))));

            MyStore::where('cloned_from_store_id', $storeId)
                ->update(['cloned_from_store_id' => null]);

            $store->snapshots()->delete();
            $store->employees()->delete();
            $store->delete();

            foreach ($mediaUrls as $url) {
                $stillReferenced = MyStore::where('logo_url', $url)
                    ->orWhere('watermark_logo_url', $url)
                    ->orWhere('cover_image_url', $url)
                    ->exists();
                if (!$stillReferenced) {
                    $mediaKey = ltrim(preg_replace('#^/media/#', '', $url), '/');
                    UploadedMedia::where('media_key', $mediaKey)->delete();
                    $cachePath = storage_path('app/media_cache/' . $mediaKey);
                    if (is_file($cachePath)) {
                        @unlink($cachePath);
                    }
                }
            }

            AuditLog::record(
                'mystore',
                'store_deleted',
                "ลบร้าน {$storeName} ({$storeCode}) ออกจากระบบ MyStore ถาวร",
                $storeSlug,
                ['deleted_store_id' => $storeId, 'by' => $actor->email]
            );

            return [
                'id' => $storeId,
                'name' => $storeName,
                'code' => $storeCode,
                'slug' => $storeSlug,
            ];
        });

        TenantDatabaseManager::dropTenantStorage($storeSnapshot);

        return $deleted;
    }
}
