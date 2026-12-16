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

        // If operating inside a cloned store session that logged in directly (/s/{slug}/login),
        // strictly block access to MyStore & cross-store exit bridges even if local email matches a Super Admin email.
        $activeStoreId = $request->hasSession() ? $request->session()->get('mystore_active_store_id') : null;
        if (!empty($activeStoreId) && is_numeric($activeStoreId)) {
            $storeAuth = $request->session()->get("mystore_auth_{$activeStoreId}");
            $centralSupId = $request->session()->get('mystore_super_admin_central_user_id');
            if (empty($storeAuth['via_mystore']) || empty($centralSupId)) {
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
