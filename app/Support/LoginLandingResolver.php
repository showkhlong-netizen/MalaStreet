<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;
use App\Services\TenantDatabaseManager;
use Carbon\Carbon;

class LoginLandingResolver
{
    public const ROOT_SUPER_ADMIN_EMAIL = 'salaemaemunib@gmail.com';
    public const SUPER_ADMIN_SETTING_KEY = 'mystore_super_admin_emails';

    /**
     * In-memory per-request cache for access_users_list to avoid repeated DB queries.
     */
    protected static ?array $cachedUsersList = null;

    /**
     * Strictly verify whether an authenticated user is the sole Root Super Admin
     * (ONLY salaemaemunib@gmail.com has authority to appoint/revoke Super Admins).
     */
    public static function isRootSuperAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        return strtolower(trim((string) $user->email)) === self::ROOT_SUPER_ADMIN_EMAIL;
    }

    /**
     * Return lowercase list of additional Super Admin emails explicitly granted by Root Super Admin.
     */
    public static function getAppointedSuperAdminEmails(): array
    {
        try {
            $centralConn = TenantDatabaseManager::centralConnectionName();
            $row = Setting::on($centralConn)->where('key', self::SUPER_ADMIN_SETTING_KEY)->first();
            $raw = $row ? $row->value : '[]';
            $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
            if (!is_array($decoded)) {
                return [];
            }

            return array_values(array_unique(array_filter(array_map(
                fn ($e) => strtolower(trim((string) $e)),
                $decoded
            ))));
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function isSuperAdminEmail(?string $email): bool
    {
        $clean = strtolower(trim((string) $email));
        if ($clean === '') {
            return false;
        }
        if ($clean === self::ROOT_SUPER_ADMIN_EMAIL) {
            return true;
        }

        return in_array($clean, self::getAppointedSuperAdminEmails(), true);
    }

    /**
     * Determine whether an authenticated user holds Super Admin privileges (sees MyStore).
     */
    public static function isSuperAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return self::isSuperAdminEmail((string) $user->email);
    }

    /**
     * Update appointed Super Admin emails (strictly called only by Root Super Admin).
     */
    public static function setAppointedSuperAdminEmails(array $emails): array
    {
        $clean = array_values(array_unique(array_filter(array_map(
            fn ($e) => strtolower(trim((string) $e)),
            $emails
        ), fn ($e) => $e !== '' && $e !== self::ROOT_SUPER_ADMIN_EMAIL && filter_var($e, FILTER_VALIDATE_EMAIL))));

        Setting::on(TenantDatabaseManager::centralConnectionName())->updateOrCreate(
            ['key' => self::SUPER_ADMIN_SETTING_KEY],
            ['value' => json_encode($clean), 'group' => 'mystore']
        );

        return $clean;
    }

    public static function getSavedUsersList(bool $fresh = false): array
    {
        if ($fresh || static::$cachedUsersList === null) {
            static::$cachedUsersList = json_decode(Setting::get('access_users_list', '[]'), true) ?: [];
        }

        return static::$cachedUsersList;
    }

    public static function flushCache(): void
    {
        static::$cachedUsersList = null;
    }

    /**
     * Resolve the authoritative profile from Access Control list or fallback User model.
     */
    public static function resolveProfile(?User $user, ?array $sessionProfile = null): ?array
    {
        if (!$user) {
            return null;
        }

        $savedUsers = static::getSavedUsersList();
        $userEmail = strtolower(trim((string) $user->email));

        // 1. Match by authenticated user's email first (case-insensitive)
        $matched = collect($savedUsers)->first(function ($u) use ($userEmail) {
            return strtolower(trim((string) ($u['email'] ?? ''))) === $userEmail;
        });

        // 2. If sessionProfile was switched via switchUser inside the app, validate against savedUsers
        if ($sessionProfile && is_array($sessionProfile) && !empty($sessionProfile['id'])) {
            $switchedMatch = collect($savedUsers)->firstWhere('id', $sessionProfile['id']);
            if ($switchedMatch) {
                $matched = $switchedMatch;
            }
        }

        if ($matched && is_array($matched)) {
            return $matched;
        }

        // 3. Strict fallback when user is not in access_users_list
        $isRootAdmin = in_array($userEmail, ['salaemaemunib@gmail.com', 'admin@malastreet.com'], true)
            || ((int) $user->id === 1);

        return [
            'id' => 'usr_' . $user->id,
            'name' => $user->name,
            'full_name' => $user->name,
            'email' => $user->email,
            'role' => $isRootAdmin ? 'Admin' : 'Employee',
            'role_label' => $isRootAdmin ? 'ผู้ดูแลระบบ (Admin)' : 'พนักงานร้าน (Employee)',
            'initials' => mb_substr($user->name, 0, 2),
            'color' => $isRootAdmin ? 'bg-rose-600' : 'bg-blue-600',
            'avatar' => null,
            'status' => 'online',
            'status_label' => 'ใช้งานอยู่',
            'branch' => $isRootAdmin ? 'ทุกสาขา' : 'สาขายะลา',
        ];
    }

    /**
     * Strictly determine whether a user/profile is an Admin.
     */
    public static function isAdmin(?User $user, ?array $profile = null): bool
    {
        if (!$user) {
            return false;
        }

        $profile = $profile ?: static::resolveProfile($user, session('auth_user_profile'));
        $role = strtolower(trim((string) ($profile['role'] ?? '')));
        $roleLabel = strtolower(trim((string) ($profile['role_label'] ?? '')));

        if ($role === 'admin') {
            return true;
        }

        if (in_array($role, ['employee', 'staff', 'customer'], true)) {
            return false;
        }

        return str_contains($roleLabel, 'admin') || str_contains($roleLabel, 'ผู้ดูแลระบบ');
    }

    /**
     * Deterministic per-account identifier key for daily first-login tracking.
     */
    public static function accountKey(User $user, ?array $profile = null): string
    {
        $profile = $profile ?: static::resolveProfile($user, session('auth_user_profile'));
        $email = strtolower(trim((string) ($profile['email'] ?? $user->email)));
        $id = (string) ($profile['id'] ?? ('usr_' . $user->id));

        return md5($id . '|' . $email);
    }

    /**
     * Current authoritative date string in Thailand timezone (Asia/Bangkok).
     */
    public static function todayThaiDate(): string
    {
        return Carbon::now('Asia/Bangkok')->format('Y-m-d');
    }

    /**
     * Check whether an Employee needs their first-login-of-the-day redirect to /admin/employees.
     */
    public static function needsEmployeeDailyFirstLoginRedirect(User $user, ?array $profile = null, bool $useSessionCache = true): bool
    {
        if (static::isAdmin($user, $profile)) {
            return false;
        }

        $today = static::todayThaiDate();
        $acctKey = static::accountKey($user, $profile);
        $sessionKey = 'emp_first_login_date_' . $acctKey;

        if ($useSessionCache && session($sessionKey) === $today) {
            return false;
        }

        $settingKey = 'emp_first_login_' . $acctKey;
        $lastLoginDate = (string) Setting::get($settingKey, '');

        if ($lastLoginDate === $today) {
            session([$sessionKey => $today]);
            return false;
        }

        return true;
    }

    /**
     * Mark that this Employee account has completed its first-login-of-day redirect today.
     */
    public static function markEmployeeDailyFirstLoginDone(User $user, ?array $profile = null): void
    {
        $today = static::todayThaiDate();
        $acctKey = static::accountKey($user, $profile);

        Setting::set('emp_first_login_' . $acctKey, $today, 'auth_daily');
        session(['emp_first_login_date_' . $acctKey => $today]);
    }

    /**
     * Determine the authoritative landing URL for an authenticated user:
     * - Admin: Store Overview (/admin -> route('admin.dashboard')) by default.
     * - Employee (first login of account today): Face-Scan Clock-In (/admin/employees).
     * - Employee (subsequent login same day): POS Cashier (/pos).
     */
    public static function resolveLandingUrl(
        User $user,
        ?array $profile = null,
        ?string $explicitRedirect = null,
        bool $markEmployeeOnFirstRedirect = true
    ): string {
        $profile = $profile ?: static::resolveProfile($user, session('auth_user_profile'));

        if (static::isAdmin($user, $profile)) {
            if ($explicitRedirect && static::isSafeCustomRedirect($explicitRedirect)) {
                return $explicitRedirect;
            }
            return route('admin.dashboard');
        }

        if (static::needsEmployeeDailyFirstLoginRedirect($user, $profile, false)) {
            if ($markEmployeeOnFirstRedirect) {
                static::markEmployeeDailyFirstLoginDone($user, $profile);
            }
            return route('admin.employees.index');
        }

        if ($explicitRedirect && static::isSafeCustomRedirect($explicitRedirect)) {
            return $explicitRedirect;
        }

        return route('pos.index');
    }

    /**
     * Validate that an explicit redirect path is a safe internal non-root, non-login path.
     */
    protected static function isSafeCustomRedirect(string $url): bool
    {
        $parsed = parse_url($url);
        if (!$parsed) {
            return false;
        }

        if (!empty($parsed['host']) && $parsed['host'] !== request()->getHost()) {
            return false;
        }

        $path = '/' . ltrim((string) ($parsed['path'] ?? '/'), '/');
        if ($path === '/' || str_starts_with($path, '/login') || str_starts_with($path, '/logout')) {
            return false;
        }

        return true;
    }
}

