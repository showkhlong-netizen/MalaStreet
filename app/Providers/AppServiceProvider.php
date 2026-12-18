<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\MasterSummary;
use App\Models\MyStore;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccessControlService;
use App\Services\TenantDatabaseManager;
use App\Support\LoginLandingResolver;
use App\Support\ThaiDate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        TenantDatabaseManager::boot();

        // 1. Strictly enforce Thailand Timezone (Asia/Bangkok) & Thai Locale across the entire application
        date_default_timezone_set('Asia/Bangkok');
        Carbon::setLocale('th');

        Carbon::macro('toThaiDate', function (bool $includeTime = false, bool $fullMonth = false): string {
            /** @var Carbon $this */
            return ThaiDate::format($this, $includeTime, $fullMonth);
        });

        Carbon::macro('toThaiSlash', function (bool $includeTime = false): string {
            /** @var Carbon $this */
            return ThaiDate::formatSlash($this, $includeTime);
        });

        // 2. Enforce HTTPS on Production / Cloud Hosting (Render) to fix mixed-content CSS blocking
        if (app()->environment('production') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') || str_contains(request()->url(), 'onrender.com') || env('APP_ENV') === 'production') {
            URL::forceScheme('https');
        }

        View::composer('*', function ($view) {
            // Skip heavy shared DB queries when rendering the fast login screen
            if ($view->getName() === 'auth.login') {
                return;
            }

            // 3. Resolve current user profile (Synced cleanly per active store tab so multi-tab sessions never overwrite)
            $activeMyStore = TenantDatabaseManager::activeStore();
            $user = Auth::user();
            $profile = null;
            $savedUsers = LoginLandingResolver::getSavedUsersList();

            $isLoggedOut = ($activeMyStore && !$activeMyStore->is_primary)
                ? (empty(session("mystore_auth_{$activeMyStore->id}")) && empty(session('mystore_super_admin_central_user_id')))
                : (bool) (session('is_logged_out', false) || session('mystore_primary_logged_out', false));

            $sessionProfile = ($activeMyStore && !$activeMyStore->is_primary)
                ? (session("mystore_profile_{$activeMyStore->id}") ?: session('auth_user_profile'))
                : (session('mystore_profile_primary') ?: session('auth_user_profile'));

            if ($user && !$isLoggedOut) {
                $profile = LoginLandingResolver::resolveProfile($user, is_array($sessionProfile) ? $sessionProfile : null);

                if (!empty($profile['avatar']) && preg_match('#/(uploads/.+)#', $profile['avatar'], $avatarMatches)) {
                    $profile['avatar'] = '/' . ltrim($avatarMatches[1], '/');
                }
            }

            // 4. Resolve active store context & auto-logout settings (keyed per store to avoid cross-tenant bleed)
            $autoLogoutCacheKey = $activeMyStore ? ('store_' . $activeMyStore->id) : 'primary';

            static $cachedAutoLogoutSettingsByStore = [];
            if (!isset($cachedAutoLogoutSettingsByStore[$autoLogoutCacheKey])) {
                $savedSettings = json_decode(Setting::get('access_auto_logout_settings', '{}'), true) ?: [];
                $cachedAutoLogoutSettingsByStore[$autoLogoutCacheKey] = array_merge([
                    'timeout_minutes' => (int) Setting::get('access_auto_logout_minutes', 15),
                    'timeout_action' => 'full_logout',
                    'exempt_kitchen' => true,
                    'exempt_customer' => true,
                    'lock_on_blur' => false,
                    'warning_countdown' => true,
                    'require_pin_shift_close' => true,
                    'audit_log' => true,
                ], $savedSettings);
            }
            $cachedAutoLogoutSettings = $cachedAutoLogoutSettingsByStore[$autoLogoutCacheKey];

            // 5. Resolve current user effective permissions (cached per user in request)
            $currentUserPermissions = [];
            if ($user && !$isLoggedOut) {
                $currentUserPermissions = AccessControlService::getEffectivePermissions($user);
            }

            $activeStoreBranding = [
                'name' => 'หม่าล่าสตรีท',
                'short_name' => 'Mala Street',
                'tagline' => 'Mala Street POS & Cloud',
                'phone' => Setting::get('store_phone', ''),
                'logo_url' => null,
                'watermark_logo_url' => null,
                'cover_image_url' => null,
                'theme_color' => '#E11D48',
                'slug' => 'malastreet',
                'code' => 'MS-001',
                'is_primary' => true,
            ];
            $activeStoreEnabledTabs = array_keys(MyStore::SYSTEM_TABS);

            try {
                if ($activeMyStore && !$activeMyStore->is_primary) {
                    $activeStoreBranding = [
                        'name' => $activeMyStore->name ?: 'หม่าล่าสตรีท',
                        'short_name' => $activeMyStore->short_name ?: $activeMyStore->name,
                        'tagline' => $activeMyStore->tagline ?: ($activeMyStore->business_type ?: 'POS & Cloud'),
                        'phone' => $activeMyStore->phone ?: '',
                        'logo_url' => $activeMyStore->logo_url ?: null,
                        'watermark_logo_url' => $activeMyStore->watermark_logo_url ?: null,
                        'cover_image_url' => $activeMyStore->cover_image_url ?: null,
                        'theme_color' => $activeMyStore->theme_color ?: '#D97706',
                        'slug' => $activeMyStore->slug,
                        'code' => $activeMyStore->code,
                        'is_primary' => false,
                    ];
                    $activeStoreEnabledTabs = $activeMyStore->getEnabledTabKeys();
                } elseif (\Illuminate\Support\Facades\Schema::connection(TenantDatabaseManager::centralConnectionName())->hasTable('my_stores')) {
                    $primaryStoreBrand = MyStore::where('is_primary', true)
                        ->first(['name', 'short_name', 'tagline', 'phone', 'logo_url', 'watermark_logo_url', 'cover_image_url', 'theme_color', 'slug', 'code']);
                    if ($primaryStoreBrand) {
                        $activeStoreBranding = [
                            'name' => $primaryStoreBrand->name ?: 'หม่าล่าสตรีท',
                            'short_name' => $primaryStoreBrand->short_name ?: 'Mala Street',
                            'tagline' => $primaryStoreBrand->tagline ?: 'Mala Street POS & Cloud',
                            'phone' => $primaryStoreBrand->phone ?: '',
                            'logo_url' => $primaryStoreBrand->logo_url ?: null,
                            'watermark_logo_url' => $primaryStoreBrand->watermark_logo_url ?: null,
                            'cover_image_url' => $primaryStoreBrand->cover_image_url ?: null,
                            'theme_color' => $primaryStoreBrand->theme_color ?: '#E11D48',
                            'slug' => $primaryStoreBrand->slug ?: 'malastreet',
                            'code' => $primaryStoreBrand->code ?: 'MS-001',
                            'is_primary' => true,
                        ];
                    }
                }
            } catch (\Throwable $e) {
            }

            $isSuperAdminViewFlag = false;
            $isRootSuperAdminViewFlag = false;
            if (!$isLoggedOut && $user) {
                if ($activeMyStore && !$activeMyStore->is_primary) {
                    $storeAuth = session("mystore_auth_{$activeMyStore->id}");
                    if (!empty($storeAuth['via_mystore'])) {
                        $centralUser = null;
                        $centralSupId = session('mystore_super_admin_central_user_id');
                        $primaryAuth = session('mystore_primary_auth');
                        $centralUid = $centralSupId ?: ($primaryAuth['user_id'] ?? null);
                        if ($centralUid) {
                            $centralUser = User::on(TenantDatabaseManager::centralConnectionName())->find($centralUid);
                        }
                        if (!$centralUser && !empty($user->email)) {
                            $centralUser = User::on(TenantDatabaseManager::centralConnectionName())
                                ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $user->email))])
                                ->first();
                        }
                        if ($centralUser) {
                            $isSuperAdminViewFlag = LoginLandingResolver::isSuperAdmin($centralUser);
                            $isRootSuperAdminViewFlag = LoginLandingResolver::isRootSuperAdmin($centralUser);
                        }
                    }
                } else {
                    $isSuperAdminViewFlag = LoginLandingResolver::isSuperAdmin($user);
                    $isRootSuperAdminViewFlag = LoginLandingResolver::isRootSuperAdmin($user);
                }
            }

            $view->with('currentUser', $profile);
            $view->with('currentUserPermissions', $currentUserPermissions);
            $view->with('isSuperAdmin', $isSuperAdminViewFlag);
            $view->with('isRootSuperAdmin', $isRootSuperAdminViewFlag);
            $view->with('activeMyStore', $activeMyStore);
            $view->with('activeStoreEnabledTabs', $activeStoreEnabledTabs);
            $view->with('activeStoreBranding', $activeStoreBranding);
            $view->with('allSystemUsers', $savedUsers);
            $view->with('globalAutoLogoutSettings', $cachedAutoLogoutSettings);
            $view->with('thaiServerNow', ThaiDate::now());
        });
    }
}
