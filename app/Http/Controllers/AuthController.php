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
        $hasPrimaryAuth = $request->hasSession() && (
            !empty($request->session()->get('mystore_primary_auth.user_id'))
            || empty($request->session()->get('mystore_active_store_id'))
        );

        // If reason is timeout or logout, ensure only Primary auth is cleared without terminating cloned store tabs
        if ($reason === 'timeout' || $reason === 'logout') {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $keysToForget = ['mystore_primary_auth', 'mystore_profile_primary'];
                if (!$this->hasActiveViaMyStoreSessions($request)) {
                    $keysToForget[] = 'mystore_super_admin_central_user_id';
                }
                $request->session()->forget($keysToForget);
                if ($this->hasActiveClonedStoreSessions($request)) {
                    $request->session()->put('mystore_primary_logged_out', true);
                } else {
                    $request->session()->put('is_logged_out', true);
                }
            }
        } elseif (
            Auth::check()
            && !$request->has('force')
            && $hasPrimaryAuth
            && Auth::user()?->getConnectionName() !== \App\Services\TenantDatabaseManager::TENANT_CONNECTION
        ) {
            $user = Auth::user();
            $profile = LoginLandingResolver::resolveProfile($user, session('mystore_profile_primary') ?: session('auth_user_profile'));
            return redirect()->to(LoginLandingResolver::resolveLandingUrl($user, $profile));
        }

        return response()
            ->view('auth.login', ['reason' => $reason])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    protected function hasActiveClonedStoreSessions(Request $request, ?int $excludeStoreId = null): bool
    {
        if (!$request->hasSession()) {
            return false;
        }
        foreach (array_keys($request->session()->all()) as $sKey) {
            $keyStr = (string) $sKey;
            if (!str_starts_with($keyStr, 'mystore_auth_')) {
                continue;
            }
            if ($excludeStoreId !== null && $keyStr === "mystore_auth_{$excludeStoreId}") {
                continue;
            }
            if (!empty($request->session()->get($keyStr))) {
                return true;
            }
        }
        return false;
    }

    protected function hasActiveViaMyStoreSessions(Request $request, ?int $excludeStoreId = null): bool
    {
        if (!$request->hasSession()) {
            return false;
        }
        foreach (array_keys($request->session()->all()) as $sKey) {
            $keyStr = (string) $sKey;
            if (!str_starts_with($keyStr, 'mystore_auth_')) {
                continue;
            }
            if ($excludeStoreId !== null && $keyStr === "mystore_auth_{$excludeStoreId}") {
                continue;
            }
            $val = $request->session()->get($keyStr);
            if (is_array($val) && !empty($val['via_mystore'])) {
                return true;
            }
        }
        return false;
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
                // Only regenerate session ID / CSRF when NO other cloned store tab sessions are active
                if (!$this->hasActiveClonedStoreSessions($request)) {
                    $request->session()->regenerate();
                }
                $request->session()->forget([
                    'is_logged_out',
                    'mystore_primary_logged_out',
                    'url.intended',
                    'auth_user_profile',
                    'mystore_profile_primary',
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
                $request->session()->put('mystore_primary_auth', [
                    'user_id' => $authenticatedUser->id,
                    'email' => $email,
                    'name' => $authenticatedUser->name,
                    'is_super_admin' => LoginLandingResolver::isSuperAdmin($authenticatedUser),
                    'logged_in_at' => now()->toIso8601String(),
                ]);
            }

            // Strictly resolve user profile by authenticated user's email
            $profile = LoginLandingResolver::resolveProfile($authenticatedUser);
            if ($profile && $request->hasSession()) {
                $request->session()->put('mystore_profile_primary', $profile);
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
     * Handle logout scoped per active store tab so logging out of one store never terminates other open store tabs.
     */
    public function logout(Request $request): RedirectResponse
    {
        $reason = $request->input('reason', $request->query('reason', 'logout'));
        $explicitSlug = strtolower(trim((string) ($request->query('_sc') ?: $request->input('_sc') ?: $request->header('X-MyStore-Slug', ''))));

        $targetStore = null;
        if ($explicitSlug !== '' && $explicitSlug !== 'primary') {
            $candidate = \App\Models\MyStore::where('slug', $explicitSlug)->first();
            if ($candidate && !$candidate->is_primary) {
                $targetStore = $candidate;
            }
        } elseif ($explicitSlug === '' && $request->hasSession()) {
            $activeTenantId = $request->session()->get('mystore_active_store_id');
            if (!empty($activeTenantId) && is_numeric($activeTenantId)) {
                $candidate = \App\Models\MyStore::find((int) $activeTenantId);
                if ($candidate && !$candidate->is_primary) {
                    $targetStore = $candidate;
                }
            }
        }

        if ($targetStore) {
            AuditLog::record('auth', 'logout', $reason === 'timeout' ? 'ออกจากระบบอัตโนมัติ (Timeout)' : 'ออกจากระบบร้านแยก', Auth::user()?->name ?? 'ผู้ใช้งาน');

            if ($request->hasSession()) {
                $request->session()->forget(["mystore_auth_{$targetStore->id}", "mystore_profile_{$targetStore->id}"]);
                if ((int) $request->session()->get('mystore_active_store_id') === (int) $targetStore->id) {
                    $request->session()->forget(['mystore_active_store_id', 'mystore_active_store_slug']);
                }

                $hasPrimaryOrOther = !empty($request->session()->get('mystore_primary_auth.user_id'))
                    || $this->hasActiveClonedStoreSessions($request, $targetStore->id);

                if (!$hasPrimaryOrOther) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    $request->session()->put('is_logged_out', true);
                }
            }

            return redirect()->route('mystore.store.login', $targetStore->slug)
                ->with('info', 'ออกจากระบบร้านเรียบร้อยแล้ว');
        }

        AuditLog::record('auth', 'logout', $reason === 'timeout' ? 'ออกจากระบบอัตโนมัติ (Timeout)' : 'ออกจากระบบ', Auth::user()?->name ?? 'ผู้ใช้งาน');

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $primaryForgetKeys = [
                'mystore_primary_auth',
                'mystore_profile_primary',
                'mystore_active_store_id',
                'mystore_active_store_slug',
            ];
            if (!$this->hasActiveViaMyStoreSessions($request)) {
                $primaryForgetKeys[] = 'mystore_super_admin_central_user_id';
            }
            $request->session()->forget($primaryForgetKeys);

            if ($this->hasActiveClonedStoreSessions($request)) {
                $request->session()->put('mystore_primary_logged_out', true);
            } else {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->put('is_logged_out', true);
            }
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
                $hasPrimaryOrOther = !empty($request->session()->get('mystore_primary_auth.user_id'))
                    || $this->hasActiveClonedStoreSessions($request, $activeStore->id);
                if (!$hasPrimaryOrOther) {
                    $request->session()->regenerate();
                }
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
                $request->session()->put("mystore_profile_{$activeStore->id}", $targetUser);
            } else {
                Auth::login($userModel, true);
                if (!$this->hasActiveClonedStoreSessions($request)) {
                    $request->session()->regenerate();
                }
                $request->session()->put('mystore_primary_auth', [
                    'user_id' => $userModel->id,
                    'email' => $email,
                    'name' => $targetUser['name'] ?? $userModel->name,
                    'is_super_admin' => LoginLandingResolver::isSuperAdmin($userModel),
                    'logged_in_at' => now()->toIso8601String(),
                ]);
                $request->session()->put('mystore_profile_primary', $targetUser);
            }
            $request->session()->forget([
                'is_logged_out',
                'mystore_primary_logged_out',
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
