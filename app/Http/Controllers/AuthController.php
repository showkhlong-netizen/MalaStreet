<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\LoginLandingResolver;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Show the lightweight, fast-loading login page.
     */
    public function showLogin(Request $request): Response|RedirectResponse
    {
        $reason = $request->query('reason');

        // If reason is timeout or logout, ensure session is logged out
        if ($reason === 'timeout' || $reason === 'logout') {
            Auth::logout();
            $request->session()->put('is_logged_out', true);
        } elseif (Auth::check() && !$request->has('force') && empty($request->session()->get('mystore_active_store_id'))) {
            $user = Auth::user();
            $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
            return redirect()->to(LoginLandingResolver::resolveLandingUrl($user, $profile));
        }

        return response()
            ->view('auth.login', ['reason' => $reason])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    /**
     * Handle login authentication with strict role & daily first-login routing.
     */
    public function login(Request $request): RedirectResponse
    {
        // Enforce Primary Store Central DB strictly on /login
        \App\Services\TenantDatabaseManager::useCentral();

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember', false);
        $email = strtolower(trim($credentials['email']));
        $password = $credentials['password'];

        // 0. Block accounts awaiting Admin approval in pending_register_requests
        $pendingRequests = json_decode(Setting::get('pending_register_requests', '[]'), true) ?: [];
        $isPendingApproval = collect($pendingRequests)->contains(function ($r) use ($email) {
            return strtolower(trim((string) ($r['email'] ?? ''))) === $email;
        });
        if ($isPendingApproval) {
            return back()->withErrors([
                'email' => 'บัญชีนี้อยู่ระหว่างรอแอดมินตรวจสอบและกำหนดสิทธิ์ กรุณารอแอดมินอนุมัติก่อนเข้าสู่ระบบ',
            ])->onlyInput('email');
        }

        $authenticatedUser = null;

        // 1. Attempt standard Laravel authentication
        if (Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            $authenticatedUser = Auth::user();
        } else {
            // 2. Fallback & employee_data password sync check
            $userModel = User::whereRaw('LOWER(email) = ?', [$email])->first();
            $savedUsers = json_decode(Setting::get('access_users_list', '[]'), true) ?: [];
            $matchedProfile = collect($savedUsers)->first(function ($u) use ($email) {
                return strtolower(trim((string) ($u['email'] ?? ''))) === $email;
            });
            $empId = $matchedProfile['id'] ?? ($email === 'arena@malastreet.com' ? 'usr_arena_employee' : ($email === 'admin@malastreet.com' ? 'usr_main_admin' : null));
            $savedEmpData = $empId ? (json_decode(Setting::get("employee_data_{$empId}", '{}'), true) ?: []) : [];
            $savedEmpPassword = isset($savedEmpData['profile']['password']) ? (string) $savedEmpData['profile']['password'] : '';
            $hasCustomPassword = strlen($savedEmpPassword) > 0;

            if ($hasCustomPassword) {
                if ($password === $savedEmpPassword) {
                    if (!$userModel) {
                        $userModel = User::create([
                            'name' => $matchedProfile['name'] ?? ($savedEmpData['profile']['name'] ?? 'พนักงาน'),
                            'email' => $email,
                            'password' => Hash::make($password),
                        ]);
                    } elseif (!Hash::check($password, $userModel->password)) {
                        $userModel->password = Hash::make($password);
                        $userModel->save();
                    }
                    Auth::login($userModel, $remember);
                    $authenticatedUser = $userModel;
                }
            } elseif ($userModel && Hash::check($password, $userModel->password)) {
                Auth::login($userModel, $remember);
                $authenticatedUser = $userModel;
            } elseif (!$userModel && $matchedProfile && !empty($matchedProfile['is_test']) && $password === 'password123') {
                $userModel = User::create([
                    'name' => $matchedProfile['name'] ?? 'พนักงาน',
                    'email' => $email,
                    'password' => Hash::make($password),
                ]);
                Auth::login($userModel, $remember);
                $authenticatedUser = $userModel;
            }
        }

        if ($authenticatedUser) {
            // Reject suspended/inactive staff profiles immediately
            $staffProfile = \Illuminate\Support\Facades\Schema::hasTable('staff_profiles')
                ? $authenticatedUser->staffProfile
                : null;
            if ($staffProfile && !$staffProfile->is_active) {
                Auth::logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return back()->withErrors([
                    'email' => 'บัญชีของคุณถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ',
                ])->onlyInput('email');
            }
            if ($request->hasSession()) {
                $request->session()->regenerate();
                $request->session()->forget([
                    'is_logged_out',
                    'url.intended',
                    'auth_user_profile',
                    'mystore_active_store_id',
                    'mystore_active_store_slug',
                    'mystore_super_admin_central_user_id',
                    'employee_check_in',
                    'employee_check_out',
                    'employee_check_in_photo',
                    'employee_check_out_photo',
                    'employee_check_in_location',
                    'employee_check_out_location',
                    'employee_status',
                    'employee_work_hours',
                    'employee_active_emp_id',
                ]);
                foreach (array_keys($request->session()->all()) as $sKey) {
                    if (str_starts_with((string) $sKey, 'mystore_auth_')) {
                        $request->session()->forget($sKey);
                    }
                }
            }

            // Strictly resolve user profile by authenticated user's email
            $profile = LoginLandingResolver::resolveProfile($authenticatedUser);
            if ($profile && $request->hasSession()) {
                $request->session()->put('auth_user_profile', $profile);
            }

            $isAdmin = LoginLandingResolver::isAdmin($authenticatedUser, $profile);
            $isEmployeeFirstToday = !$isAdmin && LoginLandingResolver::needsEmployeeDailyFirstLoginRedirect($authenticatedUser, $profile, false);

            AuditLog::record(
                'auth',
                'login',
                $isEmployeeFirstToday ? 'เข้าสู่ระบบครั้งแรกของวัน (พนักงาน)' : 'เข้าสู่ระบบ',
                $profile['name'] ?? $authenticatedUser->name,
                [
                    'email' => $email,
                    'role' => $profile['role'] ?? ($isAdmin ? 'Admin' : 'Employee'),
                    'first_login_today' => $isEmployeeFirstToday,
                ]
            );

            $redirectUrl = LoginLandingResolver::resolveLandingUrl(
                $authenticatedUser,
                $profile,
                $request->input('redirect'),
                true
            );

            $welcomeMsg = $isEmployeeFirstToday
                ? 'เข้าสู่ระบบครั้งแรกของวันสำเร็จ ยินดีต้อนรับ ' . ($profile['name'] ?? $authenticatedUser->name) . ' กรุณาสแกนหน้าเข้างานประจำวัน'
                : 'เข้าสู่ระบบสำเร็จ ยินดีต้อนรับ ' . ($profile['name'] ?? $authenticatedUser->name);

            return redirect()->to($redirectUrl)->with('success', $welcomeMsg);
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->with('error', 'อีเมลหรือรหัสผ่านไม่ถูกต้อง กรุณาตรวจสอบและลองใหม่อีกครั้ง');
    }

    /**
     * Handle logout.
     */
    public function logout(Request $request): RedirectResponse
    {
        $reason = $request->input('reason', $request->query('reason', 'logout'));
        $activeTenantSlug = $request->hasSession() ? $request->session()->get('mystore_active_store_slug') : null;
        $hasActiveTenant = $request->hasSession() && !empty($request->session()->get('mystore_active_store_id')) && !empty($activeTenantSlug);

        AuditLog::record('auth', 'logout', $reason === 'timeout' ? 'ออกจากระบบอัตโนมัติ (Timeout)' : 'ออกจากระบบ', Auth::user()?->name ?? 'ผู้ใช้งาน');

        Auth::logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('is_logged_out', true);
        }

        if ($hasActiveTenant) {
            return redirect()->route('mystore.store.login', $activeTenantSlug)
                ->with('info', 'ออกจากระบบร้านเรียบร้อยแล้ว');
        }

        if ($reason === 'timeout') {
            return redirect()->route('login', ['reason' => 'timeout'])
                ->with('timeout_alert', true);
        }

        return redirect()->route('login', ['reason' => 'logout'])
            ->with('info', 'ออกจากระบบเรียบร้อยแล้ว');
    }

    /**
     * Quick switch user (Admin or access.users.edit authorized only).
     */
    public function switchUser(Request $request, string $userId): RedirectResponse
    {
        $actor = Auth::user();
        $isAuthorized = $actor && (
            LoginLandingResolver::isAdmin($actor)
            || \App\Services\AccessControlService::userHasPermission($actor, 'access.users.edit')
            || \App\Services\AccessControlService::userHasPermission($actor, 'access.permissions.edit')
        );

        if (!$isAuthorized) {
            AuditLog::record('auth', 'switch_user_denied', 'พยายามสลับบัญชีโดยไม่มีสิทธิ์', $userId, [
                'actor_email' => $actor?->email,
            ]);
            abort(403, 'เฉพาะผู้ดูแลระบบหรือผู้มีสิทธิ์จัดการผู้ใช้เท่านั้นที่สามารถสลับบัญชีได้');
        }

        $savedUsers = json_decode(Setting::get('access_users_list', '[]'), true) ?: [];
        $targetUser = collect($savedUsers)->firstWhere('id', $userId);

        if ($targetUser) {
            $email = strtolower(trim((string) ($targetUser['email'] ?? ($userId . '@malastreet.com'))));
            $userModel = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if (!$userModel) {
                $userModel = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => $targetUser['name'] ?? 'พนักงาน',
                        'password' => Hash::make('password123'),
                    ]
                );
            }

            $activeStore = \App\Services\TenantDatabaseManager::activeStore();
            if ($activeStore && !$activeStore->is_primary) {
                $curStoreAuth = $request->session()->get("mystore_auth_{$activeStore->id}");
                if (LoginLandingResolver::isSuperAdminEmail($email) && empty($curStoreAuth['via_mystore'])) {
                    abort(403, 'ไม่สามารถสลับเป็นบัญชี Super Admin จากภายในร้านแยกได้');
                }
            } elseif (LoginLandingResolver::isSuperAdminEmail($email) && !LoginLandingResolver::isRootSuperAdmin($actor)) {
                abort(403, 'เฉพาะ Root Super Admin เท่านั้นที่สามารถสลับเข้าใช้งานบัญชี Super Admin ได้');
            }

            if (strtolower((string) ($targetUser['role'] ?? '')) === 'admin' && !LoginLandingResolver::isAdmin($actor)) {
                abort(403, 'เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่สามารถสลับเข้าใช้งานบัญชี Admin ได้');
            }

            if ($activeStore && !$activeStore->is_primary) {
                // Keep switched identity strictly scoped inside this cloned store's session without writing login_web_* central guard state
                $request->session()->regenerate();
                Auth::guard('web')->setUser($userModel);
                $request->session()->put("mystore_auth_{$activeStore->id}", [
                    'store_id' => $activeStore->id,
                    'store_slug' => $activeStore->slug,
                    'email' => $email,
                    'name' => $targetUser['name'] ?? $userModel->name,
                    'role' => $targetUser['role'] ?? 'Employee',
                    'role_label' => $targetUser['role_label'] ?? ($targetUser['role'] ?? 'พนักงานร้าน'),
                    'is_store_admin' => strtolower((string) ($targetUser['role'] ?? '')) === 'admin',
                    'employee_id' => null,
                    'via_mystore' => !empty(($curStoreAuth ?? [])['via_mystore']),
                    'logged_in_at' => now()->toIso8601String(),
                ]);
            } else {
                Auth::login($userModel, true);
                $request->session()->regenerate();
            }
            $request->session()->forget([
                'is_logged_out',
                'employee_check_in',
                'employee_check_out',
                'employee_check_in_photo',
                'employee_check_out_photo',
                'employee_check_in_location',
                'employee_check_out_location',
                'employee_status',
                'employee_work_hours',
                'employee_active_emp_id',
            ]);
            $request->session()->put('auth_user_profile', $targetUser);

            AuditLog::record('auth', 'switch_user', 'สลับบัญชีผู้ใช้งาน', $targetUser['name'] ?? $userModel->name, [
                'role' => $targetUser['role'] ?? 'Employee',
                'branch' => $targetUser['branch'] ?? 'สาขายะลา',
            ]);

            return back()->with('success', "สลับไปยังผู้ใช้งาน '{$targetUser['name']}' เรียบร้อยแล้ว");
        }

        return back()->with('error', 'ไม่พบบัญชีผู้ใช้งานที่ต้องการสลับ');
    }
}
