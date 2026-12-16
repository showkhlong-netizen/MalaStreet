<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MyStore;
use App\Models\MyStoreEmployee;
use App\Models\User;
use App\Services\AccessControlService;
use App\Services\MyStoreProvisioner;
use App\Services\MyStoreTenantHydrator;
use App\Services\TenantDatabaseManager;
use App\Support\LoginLandingResolver;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MyStoreController extends Controller
{
    public function __construct(
        protected MyStoreProvisioner $provisioner
    ) {
    }

    /**
     * Render the MyStore Super Admin control dashboard.
     */
    public function index(Request $request): View
    {
        $primaryStore = $this->provisioner->ensurePrimaryStoreExists();
        $this->provisioner->refreshCachedStoreCounts($primaryStore);

        $stores = MyStore::with(['parentStore', 'employees' => fn ($q) => $q->orderBy('id')])
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get();

        foreach ($stores as $st) {
            if (!$st->is_primary && TenantDatabaseManager::isTenantProvisioned($st)) {
                $this->provisioner->refreshCachedStoreCounts($st);
                $st->refresh();
            }
        }

        $primaryPreview = $this->provisioner->buildSourcePreview($primaryStore);

        $storeEmployeesMap = [];
        $storesMetaMap = [];
        foreach ($stores as $st) {
            $storeEmployeesMap[$st->id] = $this->provisioner->listAvailableEmployeesForClone($st);
            $storesMetaMap[$st->id] = [
                'id' => $st->id,
                'code' => $st->code,
                'name' => $st->name,
                'slug' => $st->slug,
                'is_primary' => (bool) $st->is_primary,
                'categories' => (int) $st->categories_count,
                'products' => (int) $st->products_count,
                'materials' => (int) $st->materials_count,
                'employees' => (int) $st->employees_count,
                'orders' => (int) $st->orders_history_count,
                'attendance' => (int) $st->attendance_history_count,
            ];
        }

        $appointedSuperAdmins = LoginLandingResolver::getAppointedSuperAdminEmails();
        $savedUsers = LoginLandingResolver::getSavedUsersList(true);
        if (empty($savedUsers) && Schema::hasTable('users')) {
            $savedUsers = User::orderBy('id')->get()->map(function (User $u) {
                $isAdmin = LoginLandingResolver::isAdmin($u);
                return [
                    'id' => 'usr_' . $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $isAdmin ? 'Admin' : 'Employee',
                    'role_label' => $isAdmin ? 'ผู้ดูแลระบบ (Admin)' : 'พนักงานร้าน (Employee)',
                ];
            })->all();
        }

        // Merge any real DB users not present in access_users_list so Root Super Admin can see all assignable accounts
        $knownEmails = collect($savedUsers)->pluck('email')->map(fn ($e) => strtolower(trim((string) $e)))->all();
        if (Schema::hasTable('users')) {
            foreach (User::orderBy('id')->get() as $dbUser) {
                $em = strtolower(trim((string) $dbUser->email));
                if ($em !== '' && !in_array($em, $knownEmails, true)) {
                    $savedUsers[] = [
                        'id' => 'usr_' . $dbUser->id,
                        'name' => $dbUser->name,
                        'email' => $em,
                        'role' => LoginLandingResolver::isAdmin($dbUser) ? 'Admin' : 'Employee',
                        'role_label' => LoginLandingResolver::isAdmin($dbUser) ? 'ผู้ดูแลระบบ (Admin)' : 'พนักงานร้าน',
                    ];
                    $knownEmails[] = $em;
                }
            }
        }

        $stats = [
            'total_stores' => $stores->count(),
            'active_stores' => $stores->where('status', 'ACTIVE')->count(),
            'cloned_stores' => $stores->where('is_primary', false)->count(),
            'isolated_employees' => (int) $stores->sum('employees_count'),
            'appointed_super_admins' => count($appointedSuperAdmins),
        ];

        return view('mystore.index', [
            'stores' => $stores,
            'primaryStore' => $primaryStore,
            'primaryPreview' => $primaryPreview,
            'storeEmployeesMap' => $storeEmployeesMap,
            'storesMetaMap' => $storesMetaMap,
            'systemTabs' => MyStore::SYSTEM_TABS,
            'stats' => $stats,
            'appointedSuperAdmins' => $appointedSuperAdmins,
            'rootSuperAdminEmail' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'systemUsers' => $savedUsers,
        ]);
    }

    /**
     * Return JSON preview (counts + selectable employee list) for any source store.
     */
    public function sourcePreview(Request $request): JsonResponse
    {
        $storeId = (int) $request->query('store_id', 0);
        $sourceStore = $storeId > 0
            ? MyStore::findOrFail($storeId)
            : $this->provisioner->ensurePrimaryStoreExists();

        return response()->json([
            'success' => true,
            ...$this->provisioner->buildSourcePreview($sourceStore),
        ]);
    }

    /**
     * Provision / clone a brand-new independent store POS system.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:160',
            'short_name' => 'nullable|string|max:60',
            'code' => 'nullable|string|max:40',
            'slug' => 'nullable|string|max:80',
            'tagline' => 'nullable|string|max:220',
            'business_type' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'tax_id' => 'nullable|string|max:60',
            'theme_color' => 'nullable|string|max:24',
            'logo_icon' => 'nullable|string|max:40',
            'logo_url' => 'nullable|string|max:500',
            'watermark_logo_url' => 'nullable|string|max:500',
            'cover_image_url' => 'nullable|string|max:500',
            'logo_base64' => 'nullable|string|max:4194304',
            'watermark_logo_base64' => 'nullable|string|max:4194304',
            'cover_image_base64' => 'nullable|string|max:4194304',
            'clear_logo' => 'nullable|boolean',
            'clear_watermark_logo' => 'nullable|boolean',
            'clear_cover_image' => 'nullable|boolean',
            'login_title' => 'nullable|string|max:160',
            'login_subtitle' => 'nullable|string|max:240',
            'login_badge' => 'nullable|string|max:80',
            'source_store_id' => 'nullable|integer|exists:my_stores,id',
            'source_store_ids' => 'nullable|array',
            'source_store_ids.*' => 'integer|exists:my_stores,id',
            'tab_blueprint' => 'nullable|array',
            'tab_blueprint.*.enabled' => 'nullable|boolean',
            'tab_blueprint.*.source_store_id' => 'nullable|integer|exists:my_stores,id',
            'store_admin_name' => 'nullable|string|max:120',
            'store_admin_email' => 'required|email|max:160',
            'store_admin_password' => 'required|string|min:6|max:120',
            'deployment_mode' => 'nullable|in:integrated_isolated,dedicated_cloud',
            'app_url' => 'nullable|string|max:500',
            'git_repo_url' => 'nullable|string|max:500',
            'git_branch' => 'nullable|string|max:80',
            'render_service_id' => 'nullable|string|max:120',
            'render_deploy_hook_url' => 'nullable|url|max:500',
            'db_connection_type' => 'nullable|in:isolated_snapshot,dedicated_postgres',
            'db_host' => 'nullable|string|max:160',
            'db_name' => 'nullable|string|max:120',
            'db_url' => 'nullable|string|max:1000',
            'app_version' => 'nullable|string|max:40',
            'include_catalog_menu' => 'nullable|boolean',
            'include_raw_materials' => 'nullable|boolean',
            'include_store_settings' => 'nullable|boolean',
            'include_employees' => 'nullable|boolean',
            'module_pos_cashier' => 'nullable|boolean',
            'module_inventory_materials' => 'nullable|boolean',
            'module_store_settings' => 'nullable|boolean',
            'module_employees_hr' => 'nullable|boolean',
            'module_kitchen_kds' => 'nullable|boolean',
            'module_online_qr' => 'nullable|boolean',
            'module_omnichannel_chat' => 'nullable|boolean',
            'module_finance_accounting' => 'nullable|boolean',
            'emp_include_profile_permissions' => 'nullable|boolean',
            'emp_include_salary_payroll' => 'nullable|boolean',
            'emp_include_schedule_times' => 'nullable|boolean',
            'emp_include_attendance_history' => 'nullable|boolean',
            'include_history_orders' => 'nullable|boolean',
            'include_history_finance_inventory' => 'nullable|boolean',
            'include_history_omnichannel_chat' => 'nullable|boolean',
            'include_sync_credentials' => 'nullable|boolean',
            'selected_employees' => 'nullable|array',
            'selected_employees.*.key' => 'required_with:selected_employees|string|max:100',
            'selected_employees.*.mode' => 'nullable|in:copy,transfer',
            'selected_employees.*.source_store_id' => 'nullable|integer|exists:my_stores,id',
        ], [
            'name.required' => 'กรุณาระบุชื่อร้านใหม่',
            'store_admin_email.required' => 'กรุณาระบุอีเมลผู้ดูแลร้านใหม่ (ใช้เข้าสู่ระบบแยก)',
            'store_admin_email.email' => 'รูปแบบอีเมลผู้ดูแลร้านไม่ถูกต้อง',
            'store_admin_password.required' => 'กรุณากำหนดรหัสผ่านสำหรับเข้าสู่ระบบร้านใหม่',
            'store_admin_password.min' => 'รหัสผ่านร้านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร',
            'render_deploy_hook_url.url' => 'Render Deploy Hook URL ต้องเป็นลิงก์ URL ที่ถูกต้อง (https://...)',
        ]);

        $this->provisioner->ensurePrimaryStoreExists();

        $actor = Auth::user();
        $store = $this->provisioner->createOrCloneStore($validated, $actor);

        return response()->json([
            'success' => true,
            'message' => "สร้างและโคลนระบบ POS ร้าน {$store->name} ({$store->code}) เรียบร้อยแล้ว",
            'store' => $store->load('parentStore'),
            'login_url' => route('mystore.store.login', $store->slug),
            'workspace_url' => route('mystore.store.workspace', $store->slug),
        ], 201);
    }

    /**
     * Inspect a store's editable metadata, employees, snapshots summary, and deploy blueprint.
     */
    public function show(MyStore $store): JsonResponse
    {
        $this->provisioner->refreshCachedStoreCounts($store);
        $store->refresh()->load('parentStore');

        return response()->json([
            'success' => true,
            'store' => [
                ...$store->toArray(),
                'clone_options' => $store->clone_options,
                'tab_blueprint' => $store->tab_blueprint,
                'source_store_ids' => $store->source_store_ids,
                'render_deploy_hook_url' => $store->render_deploy_hook_url,
                'has_db_url' => !empty($store->db_url_encrypted),
                'login_url' => route('mystore.store.login', $store->slug),
                'enter_url' => route('mystore.store.enter', $store->slug),
                'workspace_url' => route('mystore.store.workspace', $store->slug),
            ],
            'employees' => $store->employees()->orderBy('id')->get(),
            'snapshots' => $store->snapshots()->get(['section', 'items_count', 'updated_at']),
            'blueprint' => $this->provisioner->buildStoreBlueprint($store),
        ]);
    }

    /**
     * Edit store configuration, branding, login credentials, independent Git/Render/DB, or pull more staff.
     */
    public function update(Request $request, MyStore $store): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:160',
            'short_name' => 'nullable|string|max:60',
            'tagline' => 'nullable|string|max:220',
            'business_type' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'tax_id' => 'nullable|string|max:60',
            'theme_color' => 'nullable|string|max:24',
            'logo_icon' => 'nullable|string|max:40',
            'logo_url' => 'nullable|string|max:500',
            'watermark_logo_url' => 'nullable|string|max:500',
            'cover_image_url' => 'nullable|string|max:500',
            'logo_base64' => 'nullable|string|max:4194304',
            'watermark_logo_base64' => 'nullable|string|max:4194304',
            'cover_image_base64' => 'nullable|string|max:4194304',
            'clear_logo' => 'nullable|boolean',
            'clear_watermark_logo' => 'nullable|boolean',
            'clear_cover_image' => 'nullable|boolean',
            'login_title' => 'nullable|string|max:160',
            'login_subtitle' => 'nullable|string|max:240',
            'login_badge' => 'nullable|string|max:80',
            'status' => 'nullable|in:ACTIVE,SUSPENDED,MAINTENANCE',
            'store_admin_name' => 'nullable|string|max:120',
            'store_admin_email' => 'nullable|email|max:160',
            'store_admin_password' => 'nullable|string|min:6|max:120',
            'deployment_mode' => 'nullable|in:integrated_isolated,dedicated_cloud',
            'app_url' => 'nullable|string|max:500',
            'git_repo_url' => 'nullable|string|max:500',
            'git_branch' => 'nullable|string|max:80',
            'render_service_id' => 'nullable|string|max:120',
            'render_deploy_hook_url' => 'nullable|url|max:500',
            'db_connection_type' => 'nullable|in:isolated_snapshot,dedicated_postgres',
            'db_host' => 'nullable|string|max:160',
            'db_name' => 'nullable|string|max:120',
            'db_url' => 'nullable|string|max:1000',
            'app_version' => 'nullable|string|max:40',
            'regenerate_sync_key' => 'nullable|boolean',
            'pull_source_store_id' => 'nullable|integer|exists:my_stores,id',
            'pull_employees' => 'nullable|array',
            'pull_employees.*.key' => 'required_with:pull_employees|string|max:100',
            'pull_employees.*.mode' => 'nullable|in:copy,transfer',
            'emp_include_profile_permissions' => 'nullable|boolean',
            'emp_include_salary_payroll' => 'nullable|boolean',
            'emp_include_schedule_times' => 'nullable|boolean',
            'emp_include_attendance_history' => 'nullable|boolean',
            'source_store_ids' => 'nullable|array',
            'source_store_ids.*' => 'integer|exists:my_stores,id',
            'tab_blueprint' => 'nullable|array',
            'tab_blueprint.*.enabled' => 'nullable|boolean',
            'tab_blueprint.*.source_store_id' => 'nullable|integer|exists:my_stores,id',
            'module_pos_cashier' => 'nullable|boolean',
            'module_inventory_materials' => 'nullable|boolean',
            'module_store_settings' => 'nullable|boolean',
            'module_employees_hr' => 'nullable|boolean',
            'module_kitchen_kds' => 'nullable|boolean',
            'module_online_qr' => 'nullable|boolean',
            'module_omnichannel_chat' => 'nullable|boolean',
            'module_finance_accounting' => 'nullable|boolean',
            'include_catalog_menu' => 'nullable|boolean',
            'include_raw_materials' => 'nullable|boolean',
            'include_store_settings' => 'nullable|boolean',
            'include_employees' => 'nullable|boolean',
            'include_history_orders' => 'nullable|boolean',
            'include_history_finance_inventory' => 'nullable|boolean',
            'include_history_omnichannel_chat' => 'nullable|boolean',
            'include_sync_credentials' => 'nullable|boolean',
        ], [
            'render_deploy_hook_url.url' => 'Render Deploy Hook URL ต้องเป็นลิงก์ URL ที่ถูกต้อง (https://...)',
            'store_admin_password.min' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร',
        ]);

        // Preserve empty password unless explicitly supplied
        if (!$request->filled('store_admin_password')) {
            unset($validated['store_admin_password']);
        }
        // Only update db_url when user actually sends a new raw connection string
        if (!$request->filled('db_url')) {
            unset($validated['db_url']);
        }

        $updated = $this->provisioner->updateStore($store, $validated, Auth::user());

        return response()->json([
            'success' => true,
            'message' => "อัปเดตข้อมูลและการตั้งค่าแยกส่วนของ {$updated->name} สำเร็จ",
            'store' => $updated->load('parentStore'),
        ]);
    }

    /**
     * Toggle ACTIVE / SUSPENDED status for a cloned store (Primary Store is protected).
     */
    public function toggleStatus(Request $request, MyStore $store): JsonResponse
    {
        if ($store->is_primary) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถระงับการใช้งานร้านต้นแบบหลักได้',
            ], 422);
        }

        $nextStatus = $request->input('status');
        if (!in_array($nextStatus, ['ACTIVE', 'SUSPENDED', 'MAINTENANCE'], true)) {
            $nextStatus = $store->status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE';
        }

        $store->status = $nextStatus;
        $store->save();

        AuditLog::record(
            'mystore',
            'store_status_changed',
            "เปลี่ยนสถานะร้าน {$store->name} ({$store->code}) เป็น {$nextStatus}",
            $store->slug,
            ['by' => Auth::user()?->email]
        );

        return response()->json([
            'success' => true,
            'status' => $store->status,
            'message' => "อัปเดตสถานะร้าน {$store->name} เป็น {$store->status} แล้ว",
        ]);
    }

    /**
     * Delete a non-primary store permanently after explicit 2-step confirmation & Super Admin password check.
     */
    public function destroy(Request $request, MyStore $store): JsonResponse
    {
        $actor = Auth::user();
        if (!$actor || !LoginLandingResolver::isSuperAdmin($actor)) {
            abort(403, 'เฉพาะ Super Admin เท่านั้นที่สามารถลบร้านได้');
        }

        if ($store->is_primary) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถลบร้านต้นแบบหลัก (' . $store->code . ') ออกจากระบบได้',
            ], 422);
        }

        $validated = $request->validate([
            'confirm_delete' => 'required|accepted',
            'super_admin_password' => 'required|string|max:120',
        ], [
            'confirm_delete.required' => 'กรุณากดยืนยันความต้องการลบร้านในขั้นตอนที่ 1 ก่อน',
            'confirm_delete.accepted' => 'กรุณากดยืนยันความต้องการลบร้านในขั้นตอนที่ 1 ก่อน',
            'super_admin_password.required' => 'กรุณากรอกรหัสผ่านของ Super Admin เพื่อยืนยันการลบร้าน',
        ]);

        if (!Hash::check((string) $validated['super_admin_password'], (string) $actor->password)) {
            AuditLog::record(
                'mystore',
                'store_delete_denied_bad_password',
                "ใส่รหัสผ่าน Super Admin ไม่ถูกต้องขณะพยายามลบร้าน {$store->name} ({$store->code})",
                $store->slug,
                ['by' => $actor->email]
            );

            return response()->json([
                'success' => false,
                'message' => 'รหัสผ่านของ Super Admin ไม่ถูกต้อง ไม่สามารถลบร้านได้',
            ], 422);
        }

        $deleted = $this->provisioner->deleteStore($store, $actor);
        $request->session()->forget("mystore_auth_{$deleted['id']}");

        return response()->json([
            'success' => true,
            'message' => "ลบร้าน {$deleted['name']} ({$deleted['code']}) เรียบร้อยแล้ว",
            'deleted' => $deleted,
        ]);
    }

    /**
     * Granular two-tier module clone & sync for an existing cloned store:
     * 'core' = sync essential core systems first;
     * 'full' = sync selected extended systems & full operational data;
     * 'staged_all' = run core first, then immediately run full sync.
     */
    public function syncModules(Request $request, MyStore $store): JsonResponse
    {
        $actor = Auth::user();
        if (!$actor || !LoginLandingResolver::isSuperAdmin($actor)) {
            abort(403, 'เฉพาะ Super Admin เท่านั้นที่สามารถซิงค์ระบบร้านได้');
        }

        if ($store->is_primary) {
            return response()->json([
                'success' => false,
                'message' => 'ร้านต้นแบบหลักเป็นข้อมูลจริงโดยตรง ไม่สามารถโคลนหรือซิงค์ทับจากร้านอื่นได้',
            ], 422);
        }

        $validated = $request->validate([
            'source_store_id' => 'nullable|integer|exists:my_stores,id',
            'source_store_ids' => 'nullable|array',
            'source_store_ids.*' => 'integer|exists:my_stores,id',
            'tab_blueprint' => 'nullable|array',
            'tab_blueprint.*.enabled' => 'nullable|boolean',
            'tab_blueprint.*.source_store_id' => 'nullable|integer|exists:my_stores,id',
            'sync_phase' => 'required|in:core,full,staged_all',
            'module_pos_cashier' => 'nullable|boolean',
            'module_inventory_materials' => 'nullable|boolean',
            'module_store_settings' => 'nullable|boolean',
            'module_employees_hr' => 'nullable|boolean',
            'module_kitchen_kds' => 'nullable|boolean',
            'module_online_qr' => 'nullable|boolean',
            'module_omnichannel_chat' => 'nullable|boolean',
            'module_finance_accounting' => 'nullable|boolean',
            'include_catalog_menu' => 'nullable|boolean',
            'include_raw_materials' => 'nullable|boolean',
            'include_store_settings' => 'nullable|boolean',
            'include_employees' => 'nullable|boolean',
            'include_history_orders' => 'nullable|boolean',
            'include_history_finance_inventory' => 'nullable|boolean',
            'include_history_omnichannel_chat' => 'nullable|boolean',
            'include_sync_credentials' => 'nullable|boolean',
        ]);

        $sourceStore = !empty($validated['source_store_id'])
            ? MyStore::find((int) $validated['source_store_id'])
            : $store->parentStore;

        $result = $this->provisioner->syncStoreModules(
            $store,
            $sourceStore,
            (string) $validated['sync_phase'],
            $validated,
            $actor
        );

        return response()->json($result, !empty($result['success']) ? 200 : 422);
    }

    /**
     * Trigger independent deployment / version sync for a single store without touching sibling stores.
     */
    public function deploy(Request $request, MyStore $store): JsonResponse
    {
        $validated = $request->validate([
            'app_version' => 'nullable|string|max:40',
            'git_branch' => 'nullable|string|max:80',
            'render_deploy_hook_url' => 'nullable|url|max:500',
        ]);

        $dirty = false;
        if (!empty($validated['app_version'])) {
            $store->app_version = trim((string) $validated['app_version']);
            $dirty = true;
        }
        if (!empty($validated['git_branch'])) {
            $store->git_branch = trim((string) $validated['git_branch']);
            $dirty = true;
        }
        if ($request->filled('render_deploy_hook_url')) {
            $store->render_deploy_hook_url = trim((string) $validated['render_deploy_hook_url']);
            $dirty = true;
        }
        if ($dirty) {
            $store->save();
        }

        $result = $this->provisioner->triggerIndependentDeploy($store, Auth::user());

        return response()->json([
            ...$result,
            'store' => $store->fresh(),
        ], $result['success'] ? 200 : 422);
    }

    /**
     * Download or inspect Render YAML + .env deployment blueprint for a cloned store.
     */
    public function blueprint(MyStore $store): JsonResponse
    {
        return response()->json([
            'success' => true,
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'code' => $store->code,
            ],
            ...$this->provisioner->buildStoreBlueprint($store),
        ]);
    }

    /**
     * Strictly ROOT-ONLY endpoint (salaemaemunib@gmail.com): grant/revoke Super Admin visibility for other users.
     */
    public function updateSuperAdmins(Request $request): JsonResponse
    {
        $actor = Auth::user();
        if (!LoginLandingResolver::isRootSuperAdmin($actor)) {
            return response()->json([
                'success' => false,
                'message' => 'เฉพาะ Root Super Admin (' . LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL . ') เท่านั้นที่สามารถกำหนดสิทธิ์ Super Admin ได้',
            ], 403);
        }

        $rawEmails = $request->input('emails', []);
        if (is_string($rawEmails)) {
            $rawEmails = preg_split('/[\s,;]+/', $rawEmails, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }

        if (!is_array($rawEmails)) {
            return response()->json([
                'success' => false,
                'message' => 'ข้อมูลรายชื่ออีเมลไม่ถูกต้อง',
            ], 422);
        }

        $saved = LoginLandingResolver::setAppointedSuperAdminEmails($rawEmails);

        AuditLog::record(
            'mystore',
            'super_admins_updated',
            'อัปเดตสิทธิ์ Super Admin สำหรับมองเห็นระบบ MyStore (' . count($saved) . ' บัญชี)',
            'super-admins',
            ['appointed' => $saved, 'by' => $actor->email]
        );

        return response()->json([
            'success' => true,
            'appointed_emails' => $saved,
            'message' => 'บันทึกสิทธิ์ Super Admin สำเร็จแล้ว',
        ]);
    }

    /**
     * Branded isolated Store Login page (`/s/{slug}/login`).
     */
    public function showStoreLogin(string $slug): View
    {
        $store = MyStore::where('slug', $slug)->firstOrFail();

        return view('mystore.store_login', [
            'store' => $store,
            'storeSession' => session("mystore_auth_{$store->id}"),
        ]);
    }

    /**
     * Authenticate against isolated store credentials (`store_admin_email` or store's `my_store_employees`).
     * Users from other stores who were NOT copied/transferred into this store are strictly rejected.
     */
    public function submitStoreLogin(Request $request, string $slug): RedirectResponse|JsonResponse
    {
        $store = MyStore::where('slug', $slug)->firstOrFail();

        $request->validate([
            'email' => 'required|email|max:160',
            'password' => 'required|string|max:120',
        ], [
            'email.required' => 'กรุณากรอกอีเมลผู้ใช้งานร้าน',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
        ]);

        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');
        $isPrimaryStore = (bool) $store->is_primary;

        if ($store->status !== 'ACTIVE') {
            return $this->storeLoginFailed($request, 'ระบบร้านนี้ถูกระงับหรือปิดปรับปรุงชั่วคราว กรุณาติดต่อผู้ดูแลหลัก');
        }

        $authenticatedIdentity = null;
        $storeAdminEmail = strtolower(trim((string) $store->store_admin_email));

        if ($isPrimaryStore) {
            // Primary store (/s/malastreet/login) strictly authenticates against Central Primary users ONLY
            $centralUser = User::on(\App\Services\TenantDatabaseManager::centralConnectionName())
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();
            if ($centralUser && Hash::check($password, (string) $centralUser->password)) {
                $staffProfile = \Illuminate\Support\Facades\Schema::connection(\App\Services\TenantDatabaseManager::centralConnectionName())->hasTable('staff_profiles')
                    ? $centralUser->staffProfile
                    : null;
                if ($staffProfile && !$staffProfile->is_active) {
                    return $this->storeLoginFailed($request, 'บัญชีของคุณถูกระงับการใช้งานในร้านหลัก');
                }
                $profile = LoginLandingResolver::resolveProfile($centralUser);
                $authenticatedIdentity = [
                    'store_id' => $store->id,
                    'store_slug' => $store->slug,
                    'email' => $email,
                    'name' => $profile['name'] ?? $centralUser->name,
                    'role' => $profile['role'] ?? 'Admin',
                    'role_label' => $profile['role_label'] ?? 'ผู้ดูแลระบบ',
                    'is_store_admin' => LoginLandingResolver::isAdmin($centralUser, $profile),
                    'employee_id' => null,
                    'via_mystore' => false,
                ];
            }
        } else {
            // Cloned isolated store: strictly verify ONLY against THIS store's own isolated credentials.
            // Never fall back to Primary/Central users even when sharing the same email address.
            if ($storeAdminEmail !== '' && $email === $storeAdminEmail && !empty($store->store_admin_password_hash)) {
                if (Hash::check($password, (string) $store->store_admin_password_hash)) {
                    $authenticatedIdentity = [
                        'store_id' => $store->id,
                        'store_slug' => $store->slug,
                        'email' => $email,
                        'name' => $store->store_admin_name ?: 'ผู้ดูแลร้าน',
                        'role' => 'Admin',
                        'role_label' => 'ผู้ดูแลร้านหลัก (Store Admin)',
                        'is_store_admin' => true,
                        'employee_id' => null,
                        'via_mystore' => false,
                    ];
                } else {
                    return $this->storeLoginFailed($request, 'รหัสผ่านไม่ตรงกับบัญชีร้าน ' . $store->name . ' (ไม่เชื่อมรหัสผ่านกับร้านอื่น)');
                }
            }

            // 2. Check active isolated MyStoreEmployee belonging strictly to THIS store
            if (!$authenticatedIdentity) {
                /** @var MyStoreEmployee|null $emp */
                $emp = $store->employees()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->where('is_active', true)
                    ->first();

                if ($emp && !empty($emp->password_hash) && Hash::check($password, (string) $emp->password_hash)) {
                    $authenticatedIdentity = [
                        'store_id' => $store->id,
                        'store_slug' => $store->slug,
                        'email' => $email,
                        'name' => $emp->name,
                        'role' => $emp->role,
                        'role_label' => $emp->role_label ?: $emp->role,
                        'is_store_admin' => strtolower((string) $emp->role) === 'admin',
                        'employee_id' => $emp->id,
                        'via_mystore' => false,
                    ];
                }
            }

            // 3. Check users created/updated strictly inside THIS store's own isolated tenant DB
            if (!$authenticatedIdentity && \App\Services\TenantDatabaseManager::isTenantProvisioned($store)) {
                $tenantAuthResult = \App\Services\TenantDatabaseManager::runOnStore($store, function () use ($store, $email, $password) {
                    if (!\Illuminate\Support\Facades\Schema::hasTable('users')) {
                        return null;
                    }
                    $tUser = User::whereRaw('LOWER(email) = ?', [$email])->first();
                    if (!$tUser || !Hash::check($password, (string) $tUser->password)) {
                        return null;
                    }
                    $tProfile = \Illuminate\Support\Facades\Schema::hasTable('staff_profiles') ? $tUser->staffProfile : null;
                    if ($tProfile && !$tProfile->is_active) {
                        return ['suspended' => true];
                    }
                    $isAdmin = str_contains(strtolower((string) ($tProfile?->position ?? '')), 'admin')
                        || str_contains((string) ($tProfile?->position ?? ''), 'ผู้ดูแล');
                    return [
                        'store_id' => $store->id,
                        'store_slug' => $store->slug,
                        'email' => $email,
                        'name' => $tUser->name,
                        'role' => $isAdmin ? 'Admin' : 'Employee',
                        'role_label' => $tProfile?->position ?: ($isAdmin ? 'ผู้ดูแลร้าน' : 'พนักงานร้าน'),
                        'is_store_admin' => $isAdmin,
                        'employee_id' => null,
                        'via_mystore' => false,
                    ];
                });

                if (is_array($tenantAuthResult) && !empty($tenantAuthResult['suspended'])) {
                    return $this->storeLoginFailed($request, 'บัญชีของคุณถูกระงับการใช้งานในร้าน ' . $store->name);
                }
                if (is_array($tenantAuthResult)) {
                    $authenticatedIdentity = $tenantAuthResult;
                }
            }
        }

        if (!$authenticatedIdentity) {
            return $this->storeLoginFailed($request, 'อีเมล รหัสผ่าน หรือสิทธิ์การใช้งานไม่ตรงกับร้าน ' . $store->name);
        }

        $authenticatedIdentity['logged_in_at'] = Carbon::now('Asia/Bangkok')->toIso8601String();

        // Preserve all other concurrent store sessions (Primary or other cloned stores) in other tabs:
        // do NOT invalidate CSRF / regenerate session ID when another store session is active.
        if ($request->hasSession()) {
            $hasOtherSessions = $this->hasOtherActiveSessions($request, $store->is_primary ? null : (int) $store->id);
            if (!$hasOtherSessions) {
                $request->session()->regenerate();
            }
            $request->session()->forget(['is_logged_out']);
        }

        $request->session()->put("mystore_auth_{$store->id}", $authenticatedIdentity);
        if (!$store->is_primary) {
            (new MyStoreTenantHydrator())->ensureTenantReadyForRuntime($store);
            $request->session()->put('mystore_active_store_id', $store->id);
            $request->session()->put('mystore_active_store_slug', $store->slug);
        } else {
            $request->session()->forget(['mystore_active_store_id', 'mystore_active_store_slug', 'mystore_primary_logged_out']);
            if (isset($centralUser)) {
                Auth::guard('web')->login($centralUser);
                $request->session()->put('mystore_primary_auth', [
                    'user_id' => $centralUser->id,
                    'email' => strtolower((string) $centralUser->email),
                    'name' => $centralUser->name,
                    'is_super_admin' => LoginLandingResolver::isSuperAdmin($centralUser),
                    'logged_in_at' => Carbon::now('Asia/Bangkok')->toIso8601String(),
                ]);
            }
        }

        $targetUrl = route('mystore.store.workspace', $store->slug);
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $targetUrl,
                'identity' => $authenticatedIdentity,
            ]);
        }

        return redirect($targetUrl);
    }

    /**
     * Logout from a specific isolated store session without clearing unrelated sessions.
     */
    public function logoutStore(Request $request, string $slug): RedirectResponse
    {
        $store = MyStore::where('slug', $slug)->firstOrFail();
        $request->session()->forget(["mystore_auth_{$store->id}", "mystore_profile_{$store->id}"]);
        if ((int) $request->session()->get('mystore_active_store_id') === (int) $store->id) {
            $request->session()->forget(['mystore_active_store_id', 'mystore_active_store_slug']);
        }

        return redirect()->route('mystore.store.login', $store->slug);
    }

    /**
     * Enter a store's live full POS runtime (`/s/{slug}/enter`), activating its isolated Tenant DB
     * and redirecting straight into its full live POS / KDS / Chat / Stock / Employees interface.
     */
    public function enterStoreRuntime(Request $request, string $slug): RedirectResponse
    {
        $store = MyStore::where('slug', $slug)->firstOrFail();
        $preferredTab = trim((string) $request->query('tab', '')) ?: null;

        $storeSession = $request->session()->get("mystore_auth_{$store->id}");
        $isDirectLaunch = $request->boolean('direct') && is_array($storeSession) && empty($storeSession['via_mystore']);
        $centralUser = $isDirectLaunch ? null : $this->resolveBridgedSuperAdmin($request);
        $isSuperAdmin = $centralUser && LoginLandingResolver::isSuperAdmin($centralUser);

        if (!$storeSession && !$isSuperAdmin) {
            return redirect()->route('mystore.store.login', $store->slug)
                ->withErrors(['email' => 'กรุณาเข้าสู่ระบบสำหรับร้าน ' . $store->name]);
        }

        if ($store->is_primary) {
            $request->session()->forget(['mystore_active_store_id', 'mystore_active_store_slug']);
            $targetRoute = $preferredTab && isset(MyStore::SYSTEM_TABS[$preferredTab])
                ? MyStore::SYSTEM_TABS[$preferredTab]['route']
                : 'pos.index';
            return redirect()->route($targetRoute);
        }

        // Provision & hydrate live tenant DB on-demand (upgrades pre-existing stores seamlessly!)
        (new MyStoreTenantHydrator())->ensureTenantReadyForRuntime($store);

        if ($isSuperAdmin && $centralUser && !$isDirectLaunch) {
            $request->session()->put('mystore_super_admin_central_user_id', $centralUser->id);
            $request->session()->put("mystore_auth_{$store->id}", [
                'store_id' => $store->id,
                'store_slug' => $store->slug,
                'email' => strtolower((string) $centralUser->email),
                'name' => $centralUser->name,
                'role' => 'SuperAdmin',
                'role_label' => 'Super Admin',
                'is_store_admin' => true,
                'employee_id' => null,
                'via_mystore' => true,
                'logged_in_at' => Carbon::now('Asia/Bangkok')->toIso8601String(),
            ]);
        }

        $request->session()->put('mystore_active_store_id', $store->id);
        $request->session()->put('mystore_active_store_slug', $store->slug);

        $targetRoute = $store->getFirstEnabledTabRoute($preferredTab);
        $params = $targetRoute === 'online.hub' ? ['store' => $store->slug] : [];

        return redirect()->route($targetRoute, $params);
    }

    /**
     * Exit active cloned store tenant context and return cleanly to Primary Store on Central DB.
     */
    public function exitTenant(Request $request): RedirectResponse
    {
        $request->session()->forget(['mystore_active_store_id', 'mystore_active_store_slug']);
        TenantDatabaseManager::useCentral();

        return redirect()->route('admin.dashboard');
    }

    /**
     * Public per-store customer online storefront shortcut (`/s/{slug}/order`).
     */
    public function redirectStoreOnlineOrder(Request $request, string $slug): RedirectResponse
    {
        $store = MyStore::where('slug', $slug)->firstOrFail();
        $route = $request->boolean('hub') ? 'online.hub' : 'online.index';
        return redirect()->route($route, ['store' => $store->slug]);
    }

    /**
     * Render the isolated Store Runtime Workspace (`/s/{slug}/workspace`).
     */
    public function storeWorkspace(Request $request, string $slug): View|RedirectResponse
    {
        $store = MyStore::where('slug', $slug)->firstOrFail();
        $storeSession = $request->session()->get("mystore_auth_{$store->id}");
        $centralUser = $this->resolveBridgedSuperAdmin($request);
        $globalSuperAdmin = $centralUser && LoginLandingResolver::isSuperAdmin($centralUser);

        if (!$storeSession && !$globalSuperAdmin) {
            return redirect()->route('mystore.store.login', $store->slug)
                ->withErrors(['email' => 'กรุณาเข้าสู่ระบบสำหรับร้าน ' . $store->name]);
        }

        if (!$storeSession && $globalSuperAdmin) {
            $u = $centralUser;
            $storeSession = [
                'store_id' => $store->id,
                'store_slug' => $store->slug,
                'email' => strtolower((string) $u->email),
                'name' => $u->name,
                'role' => 'SuperAdmin',
                'role_label' => 'เข้าดูโดย Super Admin',
                'is_store_admin' => true,
                'employee_id' => null,
                'via_mystore' => true,
            ];
        }

        if ($store->is_primary) {
            $this->provisioner->refreshCachedStoreCounts($store);
            $store->refresh();
        }

        $catalog = $store->getSectionPayload('catalog', [
            'categories' => [],
            'products' => [],
            'raw_materials' => [],
            'price_histories' => [],
        ]);
        $settings = $store->getSectionPayload('settings', []);
        $syncSettings = $store->getSectionPayload('sync_settings', []);
        $historyOrders = $store->getSectionPayload('history_orders', ['orders' => []]);
        $historyFinance = $store->getSectionPayload('history_finance', ['expenses' => [], 'inventory_dailies' => [], 'receipts' => []]);
        $historyOmnichannel = $store->getSectionPayload('history_omnichannel', ['conversations' => [], 'messages' => []]);

        $employees = $store->employees()->orderBy('id')->get();

        // Check if current logged-in store member has access to specific salary/history details
        $currentEmp = !empty($storeSession['employee_id'])
            ? $employees->firstWhere('id', (int) $storeSession['employee_id'])
            : null;
        $canViewPayroll = !empty($storeSession['is_store_admin'])
            || ($currentEmp && in_array('employees.view', $currentEmp->decodeJsonColumn('permissions_json', []), true));

        return view('mystore.store_workspace', [
            'store' => $store,
            'storeSession' => $storeSession,
            'catalog' => $catalog,
            'settings' => $settings,
            'syncSettings' => $syncSettings,
            'historyOrders' => $historyOrders,
            'historyFinance' => $historyFinance,
            'historyOmnichannel' => $historyOmnichannel,
            'employees' => $employees,
            'canViewPayroll' => $canViewPayroll,
            'isGlobalSuperAdmin' => $globalSuperAdmin,
            'allPermKeysCount' => count(AccessControlService::getAllPermissionKeys()),
        ]);
    }

    protected function hasOtherActiveSessions(Request $request, ?int $excludeStoreId = null): bool
    {
        if (!$request->hasSession()) {
            return false;
        }
        $primaryAuth = $request->session()->get('mystore_primary_auth');
        if (is_array($primaryAuth) && !empty($primaryAuth['user_id'])) {
            return true;
        }
        if (!empty($request->session()->get('mystore_super_admin_central_user_id'))) {
            return true;
        }
        foreach (array_keys($request->session()->all()) as $sKey) {
            $k = (string) $sKey;
            if (str_starts_with($k, 'login_web_') && $excludeStoreId !== null) {
                return true;
            }
            if (str_starts_with($k, 'mystore_auth_') && ($excludeStoreId === null || $k !== "mystore_auth_{$excludeStoreId}") && !empty($request->session()->get($k))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Resolve Central Super Admin ONLY when session genuinely holds Central Primary Auth (never leaked from a standalone direct store login).
     */
    protected function resolveBridgedSuperAdmin(Request $request): ?User
    {
        if (!$request->hasSession() || $request->boolean('direct')) {
            return null;
        }

        $primaryAuth = $request->session()->get('mystore_primary_auth');
        if (is_array($primaryAuth) && !empty($primaryAuth['user_id'])) {
            return User::on(TenantDatabaseManager::centralConnectionName())->find($primaryAuth['user_id']);
        }

        $centralUid = $request->session()->get('mystore_super_admin_central_user_id');
        if ($centralUid) {
            return User::on(TenantDatabaseManager::centralConnectionName())->find($centralUid);
        }

        $activeStoreId = $request->session()->get('mystore_active_store_id');
        $activeStoreAuth = $activeStoreId ? $request->session()->get("mystore_auth_{$activeStoreId}") : null;
        if (!empty($activeStoreId) && is_array($activeStoreAuth) && empty($activeStoreAuth['via_mystore'])) {
            return null;
        }

        if (Auth::check() && Auth::user()?->getConnectionName() !== TenantDatabaseManager::TENANT_CONNECTION) {
            return Auth::user();
        }

        return null;
    }

    protected function storeLoginFailed(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 422);
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
    }
}
