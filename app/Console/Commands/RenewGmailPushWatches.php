<?php

namespace App\Console\Commands;

use App\Models\MyStore;
use App\Services\GmailPushService;
use App\Services\TenantDatabaseManager;
use Illuminate\Console\Command;

class RenewGmailPushWatches extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gmail:renew-watch {--force : Force watch renewal even if not expiring soon}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically renew Gmail API Pub/Sub push watches (7-day expiry) across primary and active cloned stores';

    /**
     * Execute the console command.
     */
    public function handle(GmailPushService $gmail): int
    {
        $force = (bool) $this->option('force');
        $renewedCount = 0;

        // 1. Primary (Central) store
        try {
            $res = $gmail->renewWatchIfExpiring(48, $force);
            if (!empty($res['renewed'])) {
                $renewedCount++;
                $this->info("Primary store: renewed Gmail watch until {$res['expires_at']}");
            } else {
                $this->line("Primary store: skipped ({$res['reason']})");
            }
        } catch (\Throwable $e) {
            $this->warn('Primary store: failed - ' . $e->getMessage());
        }

        // 2. Active cloned stores
        $stores = MyStore::where('is_primary', false)
            ->where('status', 'ACTIVE')
            ->get();

        foreach ($stores as $store) {
            try {
                TenantDatabaseManager::runOnStore($store, function () use ($gmail, $store, $force, &$renewedCount) {
                    $res = $gmail->renewWatchIfExpiring(48, $force);
                    if (!empty($res['renewed'])) {
                        $renewedCount++;
                        $this->info("Store [{$store->slug}]: renewed Gmail watch until {$res['expires_at']}");
                    } else {
                        $this->line("Store [{$store->slug}]: skipped ({$res['reason']})");
                    }
                });
            } catch (\Throwable $e) {
                $this->warn("Store [{$store->slug}]: failed - " . $e->getMessage());
            }
        }

        $this->info("Done. Renewed {$renewedCount} Gmail watch(es).");

        return self::SUCCESS;
    }
}
