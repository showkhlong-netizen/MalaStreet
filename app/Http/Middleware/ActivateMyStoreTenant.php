<?php

namespace App\Http\Middleware;

use App\Models\MyStore;
use App\Models\MyStoreEmployee;
use App\Models\User;
use App\Services\MyStoreTenantHydrator;
use App\Services\TenantDatabaseManager;
use App\Support\LoginLandingResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Activates the isolated tenant database & runtime auth context whenever the session
 * (or public /order?store=slug storefront link) is operating inside a cloned MyStore.
 */
class ActivateMyStoreTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        TenantDatabaseManager::boot();

        // Central-only console & store entry/login routes ALWAYS execute on the Central database
        if ($this->isCentralOnlyPath($request)) {
            TenantDatabaseManager::useCentral();
            if ($this->isInIsolatedDirectStoreSession($request) && !$this->hasCentralPrimaryAuthInSession($request)) {
                // Standalone direct store session with NO Primary Central login must NEVER carry tenant Auth user across Central paths
                if (Auth::hasUser()) {
                    Auth::guard('web')->forgetUser();
                }
            } elseif ($request->is('mystore', 'mystore/*', 's/*/enter', 's/*/workspace')) {
                $this->restoreSuperAdminCentralAuthIfNeeded($request);
            } elseif (Auth::hasUser() && Auth::user()?->getConnectionName() === TenantDatabaseManager::TENANT_CONNECTION) {
                if ($this->hasCentralPrimaryAuthInSession($request)) {
                    $this->restoreSuperAdminCentralAuthIfNeeded($request);
                } else {
                    Auth::guard('web')->forgetUser();
                }
            }
            return $next($request);
        }

        $targetStore = $this->resolveTargetStore($request);

        if (!$targetStore || $targetStore->is_primary) {
            TenantDatabaseManager::useCentral();
            if (Auth::hasUser() && Auth::user()?->getConnectionName() === TenantDatabaseManager::TENANT_CONNECTION) {
                Auth::guard('web')->forgetUser();
            }
            $this->restoreSuperAdminCentralAuthIfNeeded($request);
            return $next($request);
        }

        // Check active status (Super Admin can still inspect suspended/maintenance stores)
        $isSuperAdminSession = $this->isSuperAdminInSession($request, $targetStore);
        $explicitTabSlug = $this->resolveExplicitTabSlug($request);
        $storeSessionAuth = $request->hasSession() ? $request->session()->get("mystore_auth_{$targetStore->id}") : null;

        // Require store-specific authentication when switching into a cloned store via explicit tab context
        if ($explicitTabSlug !== '' && $explicitTabSlug !== 'primary' && !$storeSessionAuth && !$isSuperAdminSession && !$request->is('order', 'order/*', 's/*/order', 'webhooks/*')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'กรุณาเข้าสู่ระบบสำหรับร้าน ' . $targetStore->name,
                ], 401);
            }

            return redirect()->route('mystore.store.login', $targetStore->slug);
        }
        if ($targetStore->status !== 'ACTIVE' && !$isSuperAdminSession) {
            if ($request->hasSession()) {
                $request->session()->forget([
                    'mystore_active_store_id',
                    'mystore_active_store_slug',
                    "mystore_auth_{$targetStore->id}",
                ]);
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'ระบบร้านนี้ถูกระงับหรือปิดปรับปรุงชั่วคราว',
                ], 403);
            }

            return redirect()->route('mystore.store.login', $targetStore->slug)
                ->withErrors(['email' => 'ระบบร้านนี้ถูกระงับหรือปิดปรับปรุงชั่วคราว']);
        }

        $hydrator = new MyStoreTenantHydrator();
        $hydrator->ensureTenantReadyForRuntime($targetStore);
        TenantDatabaseManager::activateTenant($targetStore);

        try {
            if ($hydrator->isTrustStoreModel($targetStore)) {
                $hydrator->ensureTrustCafeCategoriesAndMockMenuInCurrentTenant();
            }

            // Hydrate authenticated user cleanly inside the tenant DB
            $this->hydrateTenantAuth($request, $targetStore, $hydrator, $isSuperAdminSession);

            // Enforce composable per-tab enablement for this store
            $tabKey = self::resolveTabKeyForRequest($request);
            if ($tabKey !== null && !$targetStore->isTabEnabled($tabKey)) {
                $tabLabel = MyStore::SYSTEM_TABS[$tabKey]['label'] ?? $tabKey;
                $msg = "ร้าน {$targetStore->name} ไม่ได้เปิดใช้งานแท็บ [{$tabLabel}]";

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'access_denied' => true,
                        'message' => $msg,
                    ], 403);
                }

                $fallbackRoute = $targetStore->getFirstEnabledTabRoute();
                return redirect()->route($fallbackRoute)->with('access_denied_popup', [
                    'title' => 'ไม่ได้เปิดใช้งานแท็บนี้ในร้านนี้',
                    'user' => Auth::user()?->name ?? 'ผู้ใช้งาน',
                    'module' => $tabLabel,
                    'message' => $msg,
                ]);
            }

            return $next($request);
        } finally {
            // Always restore Central DB after response is rendered so subsequent requests/tests never leak connections
            TenantDatabaseManager::useCentral();
        }
    }

    protected function isCentralOnlyPath(Request $request): bool
    {
        return $request->is(
            'mystore',
            'mystore/*',
            's/*/login',
            's/*/logout',
            's/*/enter',
            's/*/workspace',
            'login',
            'register-request',
            'up'
        );
    }

    protected function resolveExplicitTabSlug(Request $request): string
    {
        $raw = $request->query('_sc')
            ?: $request->input('_sc')
            ?: $request->header('X-MyStore-Slug', '');

        return strtolower(trim((string) $raw));
    }

    protected function hasCentralPrimaryAuthInSession(Request $request): bool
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
            if (str_starts_with((string) $sKey, 'login_web_')) {
                return true;
            }
        }
        return false;
    }

    protected function resolveTargetStore(Request $request): ?MyStore
    {
        // Allow public /order?store=slug customer QR links and /webhooks/*?store=slug to resolve store cleanly
        $querySlug = trim((string) $request->query('store', ''));
        if ($querySlug !== '' && ($request->is('order', 'order/*') || $request->is('s/*/order') || $request->is('webhooks/*'))) {
            $bySlug = MyStore::where('slug', $querySlug)->first();
            if ($bySlug && !$bySlug->is_primary) {
                return $bySlug;
            }
        }

        // Per-tab isolated store context (_sc query/form param or X-MyStore-Slug fetch header)
        $explicitSlug = $this->resolveExplicitTabSlug($request);
        if ($explicitSlug === 'primary') {
            return null;
        }
        if ($explicitSlug !== '') {
            $byTab = MyStore::where('slug', $explicitSlug)->first();
            if ($byTab) {
                return $byTab->is_primary ? null : $byTab;
            }
        }

        if (!$request->hasSession()) {
            return null;
        }

        $activeId = $request->session()->get('mystore_active_store_id');
        if (empty($activeId) || !is_numeric($activeId)) {
            return null;
        }

        return MyStore::find((int) $activeId);
    }

    protected function isSuperAdminInSession(Request $request, MyStore $store): bool
    {
        if (!$request->hasSession()) {
            return false;
        }

        $storeAuth = $request->session()->get("mystore_auth_{$store->id}");
        if (is_array($storeAuth) && array_key_exists('via_mystore', $storeAuth) && !$storeAuth['via_mystore']) {
            // Direct /s/{slug}/login sessions NEVER escalate to MyStore Super Admin
            return false;
        }

        $centralUid = $request->session()->get('mystore_super_admin_central_user_id');
        if ($centralUid) {
            $centralUser = User::on(TenantDatabaseManager::centralConnectionName())->find($centralUid);
            if ($centralUser && LoginLandingResolver::isSuperAdmin($centralUser)) {
                return true;
            }
        }

        if ($storeAuth === null) {
            $current = Auth::user();
            return $current
                && $current->getConnectionName() !== TenantDatabaseManager::TENANT_CONNECTION
                && LoginLandingResolver::isSuperAdmin($current);
        }

        return false;
    }

    protected function isInIsolatedDirectStoreSession(Request $request): bool
    {
        if (!$request->hasSession()) {
            return false;
        }
        $activeId = $request->session()->get('mystore_active_store_id');
        if (empty($activeId) || !is_numeric($activeId)) {
            return false;
        }
        if (!empty($request->session()->get('mystore_super_admin_central_user_id'))) {
            return false;
        }
        $storeAuth = $request->session()->get("mystore_auth_{$activeId}");
        return is_array($storeAuth) && empty($storeAuth['via_mystore']);
    }

    protected function restoreSuperAdminCentralAuthIfNeeded(Request $request): void
    {
        if (!$request->hasSession()) {
            return;
        }
        $primaryAuth = $request->session()->get('mystore_primary_auth');
        $centralUid = (is_array($primaryAuth) && !empty($primaryAuth['user_id']))
            ? $primaryAuth['user_id']
            : $request->session()->get('mystore_super_admin_central_user_id');

        if (!$centralUid) {
            if (Auth::hasUser() && Auth::user()?->getConnectionName() === TenantDatabaseManager::TENANT_CONNECTION) {
                Auth::guard('web')->forgetUser();
            }
            return;
        }

        $centralUser = User::on(TenantDatabaseManager::centralConnectionName())->find($centralUid);
        if ($centralUser && (!Auth::check() || Auth::user()?->getConnectionName() === TenantDatabaseManager::TENANT_CONNECTION || (int) Auth::id() !== (int) $centralUser->id)) {
            Auth::guard('web')->setUser($centralUser);
        }
    }

    protected function hydrateTenantAuth(
        Request $request,
        MyStore $store,
        MyStoreTenantHydrator $hydrator,
        bool $isSuperAdminSession
    ): void {
        if (!$request->hasSession()) {
            return;
        }

        $storeAuth = $request->session()->get("mystore_auth_{$store->id}");
        $email = is_array($storeAuth) ? strtolower(trim((string) ($storeAuth['email'] ?? ''))) : '';
        $name = is_array($storeAuth) ? (string) ($storeAuth['name'] ?? '') : '';
        $role = is_array($storeAuth) ? (string) ($storeAuth['role'] ?? 'Admin') : 'Admin';
        $empId = is_array($storeAuth) && !empty($storeAuth['employee_id']) ? (int) $storeAuth['employee_id'] : null;

        if ($email === '' && $isSuperAdminSession) {
            $centralUid = $request->session()->get('mystore_super_admin_central_user_id');
            $centralUser = $centralUid ? User::on(TenantDatabaseManager::centralConnectionName())->find($centralUid) : null;
            if ($centralUser) {
                $email = strtolower((string) $centralUser->email);
                $name = (string) $centralUser->name;
                $role = 'Admin';
            }
        }

        if ($email === '') {
            return;
        }

        $storeEmp = $empId
            ? MyStoreEmployee::where('store_id', $store->id)->where('id', $empId)->first()
            : MyStoreEmployee::where('store_id', $store->id)->whereRaw('LOWER(email) = ?', [$email])->first();

        $isViaMyStoreSuperAdmin = $isSuperAdminSession
            && (!is_array($storeAuth) || !empty($storeAuth['via_mystore']));

        $tenantUser = $hydrator->ensureRuntimeUserInCurrentTenant(
            $store,
            $email,
            $name ?: null,
            $role,
            $isViaMyStoreSuperAdmin,
            $storeEmp
        );

        Auth::guard('web')->setUser($tenantUser);

        $storeProfile = [
            'id' => $storeEmp ? ('emp_t_' . $storeEmp->id) : ('usr_store_' . $tenantUser->id),
            'name' => $tenantUser->name,
            'full_name' => $storeEmp?->full_name ?: $tenantUser->name,
            'email' => $email,
            'role' => $isViaMyStoreSuperAdmin ? 'Admin' : ($storeEmp?->role ?: $role),
            'role_label' => is_array($storeAuth) && !empty($storeAuth['role_label'])
                ? $storeAuth['role_label']
                : ($isViaMyStoreSuperAdmin ? 'Super Admin' : ($storeEmp?->role_label ?: 'ผู้ดูแลร้าน')),
            'branch' => $store->short_name ?: $store->name,
            'initials' => mb_substr((string) $tenantUser->name, 0, 2),
            'color' => $storeEmp?->color ?: 'bg-amber-600',
        ];
        $request->session()->put("mystore_profile_{$store->id}", $storeProfile);
        $request->session()->put('auth_user_profile', $storeProfile);
    }

    public static function resolveTabKeyForRequest(Request $request): ?string
    {
        $routeName = (string) ($request->route()?->getName() ?? '');

        if ($routeName !== '') {
            if ($routeName === 'pos.index') return 'pos';
            if ($routeName === 'pos.pos2') return 'pos2';
            if ($routeName === 'pos.kitchen' || str_starts_with($routeName, 'pos.kitchen.') || str_starts_with($routeName, 'kitchen.chat')) {
                return 'kitchen';
            }
            if ($routeName === 'kitchen.omnichannel_chat' || str_starts_with($routeName, 'pos.omnichannel.') || str_starts_with($routeName, 'pos.external_delivery.')) {
                return 'chat';
            }
            if (str_starts_with($routeName, 'online.')) return 'customer_hub';
            if ($routeName === 'admin.dashboard' || str_starts_with($routeName, 'admin.expenses.')) return 'dashboard';
            if (str_starts_with($routeName, 'admin.receipts.') || str_starts_with($routeName, 'admin.inventory.')) return 'inventory';
            if (str_starts_with($routeName, 'admin.employees.')) return 'employees';
            if (str_starts_with($routeName, 'admin.users.')) return 'customer_hub';
            if (str_starts_with($routeName, 'admin.access.')) return 'access';
        }

        // Fallback path inspection if route name is absent
        if ($request->is('pos/2')) return 'pos2';
        if ($request->is('pos/kitchen', 'pos/kitchen/*', 'kitchen/chat*')) return 'kitchen';
        if ($request->is('pos/omnichannel-chat*', 'omnichannel-chat*')) return 'chat';
        if ($request->is('pos')) return 'pos';
        if ($request->is('order', 'order/*')) return 'customer_hub';
        if ($request->is('admin/dashboard', 'admin/expenses*')) return 'dashboard';
        if ($request->is('admin/receipts*', 'admin/price-tracker*', 'admin/inventory*')) return 'inventory';
        if ($request->is('admin/employees*')) return 'employees';
        if ($request->is('admin/users*')) return 'customer_hub';
        if ($request->is('admin/access*')) return 'access';

        return null;
    }
}
