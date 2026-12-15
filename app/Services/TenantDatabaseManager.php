<?php

namespace App\Services;

use App\Models\MyStore;
use App\Support\LoginLandingResolver;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Manages per-store isolated database connections on the same cloud infrastructure (Approach 1A):
 * - PostgreSQL (Neon / Render): Isolated schema per cloned store (or dedicated db_url when configured).
 * - SQLite (Local / PHPUnit): Isolated per-store SQLite database file while keeping the original
 *   default connection (including :memory: in tests) strictly pinned as Central.
 */
class TenantDatabaseManager
{
    public const TENANT_CONNECTION = 'mystore_tenant';

    protected static ?string $centralConnection = null;

    protected static ?MyStore $activeStore = null;

    /** @var array<string, bool> */
    protected static array $migratedCache = [];

    /**
     * Capture the original booted default connection name once so Central models & sessions
     * always stay pinned to the primary database even after switching default connection to a tenant.
     */
    public static function boot(): void
    {
        if (static::$centralConnection === null) {
            $default = (string) config('database.default', 'sqlite');
            static::$centralConnection = $default === self::TENANT_CONNECTION ? 'sqlite' : $default;
        }

        // Pin database-backed sessions to Central so switching active store never drops auth/session state.
        if (config('session.driver') === 'database' && empty(config('session.connection'))) {
            Config::set('session.connection', static::$centralConnection);
        }
    }

    public static function centralConnectionName(): string
    {
        if (static::$centralConnection === null) {
            static::boot();
        }

        return static::$centralConnection;
    }

    public static function activeStore(): ?MyStore
    {
        return static::$activeStore;
    }

    public static function isTenantActive(): bool
    {
        return static::$activeStore !== null && !static::$activeStore->is_primary;
    }

    /**
     * Deterministic PostgreSQL schema identifier for a cloned store.
     */
    public static function resolveSchemaName(MyStore $store): string
    {
        $slugPart = preg_replace('/[^a-z0-9]+/', '_', strtolower((string) $store->slug));
        $slugPart = trim((string) $slugPart, '_');
        if ($slugPart === '') {
            $slugPart = 'store';
        }

        return substr('ms_s' . $store->id . '_' . $slugPart, 0, 55);
    }

    /**
     * Deterministic isolated SQLite file path for a cloned store (separated safely for unit tests).
     */
    public static function resolveSqlitePath(MyStore $store): string
    {
        $safeSlug = preg_replace('/[^a-z0-9]+/', '_', strtolower((string) $store->slug));
        $safeSlug = trim((string) $safeSlug, '_') ?: 'store';

        if (app()->runningUnitTests()) {
            $token = substr(md5((string) ($store->sync_isolation_key ?: $store->id)), 0, 10);
            return storage_path("framework/testing/mystore_tenants/store_{$store->id}_{$safeSlug}_{$token}.sqlite");
        }

        return storage_path("app/mystore_tenants/store_{$store->id}_{$safeSlug}.sqlite");
    }

    /**
     * Configure the dynamic 'mystore_tenant' connection for the given non-primary store.
     */
    public static function configureTenantConnection(MyStore $store): string
    {
        static::boot();

        $centralName = static::centralConnectionName();
        $centralConfig = (array) config("database.connections.{$centralName}", []);
        $driver = (string) ($centralConfig['driver'] ?? 'sqlite');

        // 1. Dedicated external Postgres DB URL takes precedence if explicitly configured & reachable
        $dedicatedUrl = $store->getDecryptedDbUrl();
        if ($store->db_connection_type === 'dedicated_postgres' && !empty($dedicatedUrl) && !app()->runningUnitTests()) {
            try {
                $tenantConfig = array_merge($centralConfig, [
                    'driver' => 'pgsql',
                    'url' => $dedicatedUrl,
                    'search_path' => 'public',
                ]);
                unset($tenantConfig['database'], $tenantConfig['host'], $tenantConfig['username'], $tenantConfig['password']);

                Config::set('database.connections.' . self::TENANT_CONNECTION, $tenantConfig);
                DB::purge(self::TENANT_CONNECTION);
                DB::connection(self::TENANT_CONNECTION)->getPdo();
                return self::TENANT_CONNECTION;
            } catch (\Throwable $e) {
                // Gracefully fall back to same-cloud isolated tenant storage if external cloud DB isn't live yet
                DB::purge(self::TENANT_CONNECTION);
            }
        }

        // 2. Same-cloud PostgreSQL (Neon / Render): Isolated schema inside the same database
        if ($driver === 'pgsql') {
            $schema = static::resolveSchemaName($store);
            DB::connection($centralName)->statement("CREATE SCHEMA IF NOT EXISTS \"{$schema}\"");

            $tenantConfig = array_merge($centralConfig, [
                'search_path' => $schema,
            ]);
            Config::set('database.connections.' . self::TENANT_CONNECTION, $tenantConfig);
            DB::purge(self::TENANT_CONNECTION);

            // Explicitly enforce search_path for PgBouncer / Neon pooled connections
            DB::connection(self::TENANT_CONNECTION)->statement("SET search_path TO \"{$schema}\"");
            return self::TENANT_CONNECTION;
        }

        // 3. Local / PHPUnit SQLite: Dedicated isolated SQLite file per cloned store
        $sqlitePath = static::resolveSqlitePath($store);
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_file($sqlitePath)) {
            @touch($sqlitePath);
        }

        $tenantConfig = array_merge($centralConfig, [
            'driver' => 'sqlite',
            'url' => null,
            'database' => $sqlitePath,
        ]);

        Config::set('database.connections.' . self::TENANT_CONNECTION, $tenantConfig);
        DB::purge(self::TENANT_CONNECTION);

        return self::TENANT_CONNECTION;
    }

    /**
     * Check whether the cloned store already has a provisioned operational schema/database.
     */
    public static function isTenantProvisioned(MyStore $store): bool
    {
        if ($store->is_primary) {
            return true;
        }

        $cacheKey = static::tenantCacheKey($store);
        if (!empty(static::$migratedCache[$cacheKey])) {
            return true;
        }

        try {
            $centralName = static::centralConnectionName();
            $driver = (string) config("database.connections.{$centralName}.driver", 'sqlite');

            if ($driver === 'sqlite' && $store->db_connection_type !== 'dedicated_postgres') {
                $path = static::resolveSqlitePath($store);
                if (!is_file($path) || filesize($path) === 0) {
                    return false;
                }
            }

            static::configureTenantConnection($store);
            $hasCore = Schema::connection(self::TENANT_CONNECTION)->hasTable('categories')
                && Schema::connection(self::TENANT_CONNECTION)->hasTable('products')
                && Schema::connection(self::TENANT_CONNECTION)->hasTable('orders')
                && Schema::connection(self::TENANT_CONNECTION)->hasTable('settings')
                && Schema::connection(self::TENANT_CONNECTION)->hasTable('users');

            if ($hasCore) {
                static::$migratedCache[$cacheKey] = true;
            }

            return $hasCore;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ensure the cloned store's isolated schema/SQLite DB is migrated with all operational tables.
     */
    public static function ensureTenantMigrated(MyStore $store): void
    {
        if ($store->is_primary) {
            return;
        }

        $cacheKey = static::tenantCacheKey($store);
        if (!empty(static::$migratedCache[$cacheKey])) {
            return;
        }

        $centralName = static::centralConnectionName();
        $driver = (string) config("database.connections.{$centralName}.driver", 'sqlite');

        static::configureTenantConnection($store);

        // Quick check to avoid re-running migrations if all migration files are already applied
        $migrationFiles = glob(database_path('migrations/*.php')) ?: [];
        $expectedCount = count($migrationFiles);
        $alreadyComplete = false;
        try {
            if (Schema::connection(self::TENANT_CONNECTION)->hasTable('migrations')) {
                $ranCount = (int) DB::connection(self::TENANT_CONNECTION)->table('migrations')->count();
                if ($ranCount >= $expectedCount && Schema::connection(self::TENANT_CONNECTION)->hasTable('orders')) {
                    $alreadyComplete = true;
                }
            }
        } catch (\Throwable $e) {
            $alreadyComplete = false;
        }

        if (!$alreadyComplete) {
            // Run migrations with default connection temporarily pinned to mystore_tenant
            // so even data-seeding migrations using Models or Schema::hasTable stay 100% isolated inside the tenant.
            $prevStore = static::$activeStore;
            $prevDefault = DB::getDefaultConnection();

            try {
                static::$activeStore = $store;
                DB::setDefaultConnection(self::TENANT_CONNECTION);
                if ($driver === 'pgsql' && empty($store->getDecryptedDbUrl())) {
                    $schema = static::resolveSchemaName($store);
                    DB::connection(self::TENANT_CONNECTION)->statement("SET search_path TO \"{$schema}\"");
                }

                Artisan::call('migrate', [
                    '--database' => self::TENANT_CONNECTION,
                    '--force' => true,
                ]);
            } finally {
                DB::setDefaultConnection($prevDefault);
                static::$activeStore = $prevStore;
                LoginLandingResolver::flushCache();
            }
        }

        static::$migratedCache[$cacheKey] = true;
    }

    /**
     * Switch Laravel's default database connection to the given store's isolated tenant DB.
     */
    public static function activateTenant(MyStore $store): void
    {
        static::boot();

        if ($store->is_primary) {
            static::useCentral();
            return;
        }

        static::ensureTenantMigrated($store);
        static::configureTenantConnection($store);

        DB::setDefaultConnection(self::TENANT_CONNECTION);
        static::$activeStore = $store;
        app()->instance('mystore.active_store', $store);
        LoginLandingResolver::flushCache();
    }

    /**
     * Restore Laravel's default database connection back to Central (Primary Store).
     */
    public static function useCentral(): void
    {
        static::boot();

        DB::setDefaultConnection(static::centralConnectionName());
        static::$activeStore = null;
        app()->instance('mystore.active_store', null);
        LoginLandingResolver::flushCache();
    }

    /**
     * Execute a callback strictly scoped to the specified store (Primary = Central, Cloned = Tenant),
     * always restoring the caller's original store & connection context afterward.
     */
    public static function runOnStore(MyStore $store, callable $callback): mixed
    {
        static::boot();

        $prevStore = static::$activeStore;
        $prevDefault = DB::getDefaultConnection();

        try {
            if ($store->is_primary) {
                static::useCentral();
            } else {
                static::activateTenant($store);
            }

            return $callback($store);
        } finally {
            if ($prevStore && !$prevStore->is_primary) {
                static::configureTenantConnection($prevStore);
                DB::setDefaultConnection(self::TENANT_CONNECTION);
                static::$activeStore = $prevStore;
                app()->instance('mystore.active_store', $prevStore);
            } else {
                DB::setDefaultConnection($prevDefault === self::TENANT_CONNECTION ? static::centralConnectionName() : $prevDefault);
                static::$activeStore = $prevStore;
                app()->instance('mystore.active_store', $prevStore);
            }
            LoginLandingResolver::flushCache();
        }
    }

    /**
     * Permanently destroy a cloned store's isolated PostgreSQL schema or SQLite file upon deletion.
     */
    public static function dropTenantStorage(MyStore $store): void
    {
        if ($store->is_primary) {
            return;
        }

        static::boot();
        $cacheKey = static::tenantCacheKey($store);
        unset(static::$migratedCache[$cacheKey]);

        // Ensure we aren't currently holding an open handle to the store being dropped
        if (static::$activeStore && static::$activeStore->id === $store->id) {
            static::useCentral();
        }
        DB::purge(self::TENANT_CONNECTION);

        $centralName = static::centralConnectionName();
        $driver = (string) config("database.connections.{$centralName}.driver", 'sqlite');

        try {
            if ($driver === 'pgsql' && $store->db_connection_type !== 'dedicated_postgres') {
                $schema = static::resolveSchemaName($store);
                DB::connection($centralName)->statement("DROP SCHEMA IF EXISTS \"{$schema}\" CASCADE");
            } elseif ($driver === 'sqlite') {
                $path = static::resolveSqlitePath($store);
                foreach ([$path, $path . '-wal', $path . '-shm'] as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal cleanup
        }
    }

    public static function flushRuntimeState(): void
    {
        static::$activeStore = null;
        static::$migratedCache = [];
        if (static::$centralConnection !== null) {
            DB::setDefaultConnection(static::$centralConnection);
        }
    }

    protected static function tenantCacheKey(MyStore $store): string
    {
        return $store->id . ':' . ($store->sync_isolation_key ?: $store->slug);
    }
}
