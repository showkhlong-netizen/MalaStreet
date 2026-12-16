<?php

namespace App\Http\Middleware;

use App\Support\LoginLandingResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce strict Super Admin authorization for MyStore routes.
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next, string $scope = 'super_admin'): Response
    {
        $user = Auth::user();

        // Determine if the caller possesses a valid Central Primary authentication session.
        // Note: Do NOT punish Central Tab 1 (/mystore) just because another tab (Tab 2) logged into a cloned store!
        $primaryAuth = $request->hasSession() ? $request->session()->get('mystore_primary_auth') : null;
        $centralSupId = $request->hasSession() ? $request->session()->get('mystore_super_admin_central_user_id') : null;
        $hasPrimaryCentralAuth = (is_array($primaryAuth) && !empty($primaryAuth['user_id'])) || !empty($centralSupId);

        if ($request->hasSession() && !$hasPrimaryCentralAuth) {
            // Legacy/PHPUnit actingAs() without mystore_primary_auth is allowed ONLY if not in an isolated direct store fallback session
            $activeStoreId = $request->session()->get('mystore_active_store_id');
            if (!empty($activeStoreId) && is_numeric($activeStoreId)) {
                $storeAuth = $request->session()->get("mystore_auth_{$activeStoreId}");
                if (empty($storeAuth['via_mystore'])) {
                    $user = null;
                }
            }
        }

        // If the request explicitly originated from a standalone direct store tab (_sc=slug), block MyStore access from that tab
        $explicitTabSlug = strtolower(trim((string) ($request->query('_sc') ?: $request->input('_sc') ?: $request->header('X-MyStore-Slug', ''))));
        if ($explicitTabSlug !== '' && $explicitTabSlug !== 'primary' && $request->hasSession()) {
            $tabStore = \App\Models\MyStore::where('slug', $explicitTabSlug)->first();
            if ($tabStore && !$tabStore->is_primary) {
                $tabStoreAuth = $request->session()->get("mystore_auth_{$tabStore->id}");
                if (empty($tabStoreAuth['via_mystore'])) {
                    $user = null;
                }
            }
        }

        if ($user && $user->getConnectionName() === \App\Services\TenantDatabaseManager::TENANT_CONNECTION) {
            if ($hasPrimaryCentralAuth) {
                $centralUid = $primaryAuth['user_id'] ?? $centralSupId;
                $user = \App\Models\User::on(\App\Services\TenantDatabaseManager::centralConnectionName())->find($centralUid);
            } else {
                $user = null;
            }
        }

        // Verify user against Central DB only (never accept a tenant-local forged user)
        $centralUser = null;
        if ($user) {
            $centralUser = \App\Models\User::on(\App\Services\TenantDatabaseManager::centralConnectionName())
                ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $user->email))])
                ->first();
        }

        $isAllowed = $centralUser && (
            $scope === 'root'
                ? LoginLandingResolver::isRootSuperAdmin($centralUser)
                : LoginLandingResolver::isSuperAdmin($centralUser)
        );

        if (!$isAllowed) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $scope === 'root'
                        ? 'เฉพาะ Root Super Admin (salaemaemunib@gmail.com) เท่านั้นที่สามารถกำหนดสิทธิ์ Super Admin ได้'
                        : 'เฉพาะ Super Admin เท่านั้นที่สามารถเข้าถึงระบบ MyStore ได้',
                ], 403);
            }

            abort(403, $scope === 'root'
                ? 'เฉพาะ Root Super Admin เท่านั้นที่สามารถกำหนดสิทธิ์ Super Admin ได้'
                : 'เฉพาะ Super Admin เท่านั้นที่สามารถเข้าถึงระบบ MyStore ได้');
        }

        return $next($request);
    }
}
