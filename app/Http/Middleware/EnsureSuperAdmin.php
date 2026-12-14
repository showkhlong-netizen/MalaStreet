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
        $isAllowed = $scope === 'root'
            ? LoginLandingResolver::isRootSuperAdmin($user)
            : LoginLandingResolver::isSuperAdmin($user);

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
