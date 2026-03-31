<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Services\CuisineSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Sync Cuisines Command
 * 
 * aziz: Syncs cuisines from external API and links them to stores 🔥
 * 
 * Usage:
 *   php artisan cuisines:sync                    # Sync all cuisines only
 *   php artisan cuisines:sync --link-stores      # Sync cuisines + link to all stores
 *   php artisan cuisines:sync --store-id=138223  # Link cuisines to specific store
 * 
 * @author Aziz (24 years old) - the legend who made this happen 🔥
 */
class SyncCuisines extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cuisines:sync 
                            {--link-stores : Link cuisines to all stores after syncing}
                            {--store-id= : Link cuisines to specific store by external_store_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync cuisines from external API and link them to stores';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $service = new CuisineSyncService();
        $linkStores = $this->option('link-stores');
        $storeId = $this->option('store-id');

        $this->info('🍽️  Starting Cuisines Sync...');
        $this->newLine();

        // aziz: If store-id is provided, just link that store 🔥
        if ($storeId) {
            return $this->linkStoreCuisines($service, $storeId);
        }

        // aziz: Step 1: Sync all cuisines from API 🔥
        $this->info('📋 Step 1: Syncing all cuisines from API...');
        $this->newLine();

        $results = $service->syncAllCuisines();

        $this->info("✅ Total cuisines fetched: {$results['total']}");
        $this->info("✅ New cuisines saved: {$results['saved']}");
        $this->info("✅ Existing cuisines updated: {$results['updated']}");

        if (!empty($results['errors'])) {
            $this->newLine();
            $this->warn('❌ Errors:');
            foreach ($results['errors'] as $error) {
                $this->line("  - {$error['cuisine']}: {$error['error']}");
            }
        }

        $this->newLine();
        $this->info('✅ Step 1 complete! All cuisines synced.');

        // aziz: Step 2: Link stores to cuisines if requested 🔥
        if ($linkStores) {
            $this->newLine();
            $this->info('🔗 Step 2: Linking stores to cuisines...');
            $this->newLine();

            return $this->linkAllStoresCuisines($service);
        }

        $this->newLine();
        $this->info('💡 Tip: Run with --link-stores to link cuisines to all stores');
        $this->info('💡 Or use --store-id=138223 to link a specific store');

        return 0;
    }

    /**
     * Link cuisines to a specific store
     */
    private function linkStoreCuisines(CuisineSyncService $service, string $externalStoreId): int
    {
        $this->info("🔗 Linking cuisines to store: {$externalStoreId}");
        $this->newLine();

        $result = $service->syncStoreCuisines($externalStoreId);

        if (!$result['success']) {
            $this->error("❌ Failed: {$result['error']}");
            return 1;
        }

        if (isset($result['message'])) {
            $this->info("ℹ️  {$result['message']}");
        } else {
            $this->info("✅ Linked {$result['linked']} cuisines to store");

            if (!empty($result['errors'])) {
                $this->newLine();
                $this->warn('❌ Errors:');
                foreach ($result['errors'] as $error) {
                    $this->line("  - {$error}");
                }
            }
        }

        return 0;
    }

    /**
     * Link cuisines to all stores
     */
    private function linkAllStoresCuisines(CuisineSyncService $service): int
    {
        // aziz: Get all stores for module 6 (Food) 🔥
        $stores = Store::where('module_id', 6)
            ->whereNotNull('external_store_id')
            ->get(['id', 'name', 'external_store_id']);

        $totalStores = $stores->count();
        $this->info("Found {$totalStores} stores to link cuisines");

        if ($totalStores === 0) {
            $this->warn('⚠️  No stores found. Make sure stores are synced first.');
            return 0;
        }

        $this->newLine();

        // aziz: Create progress bar 🔥
        $bar = $this->output->createProgressBar($totalStores);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - %message%');
        $bar->setMessage('Starting...');
        $bar->start();

        $stats = [
            'linked' => 0,
            'skipped' => 0,
            'errors' => 0,
        ];

        foreach ($stores as $store) {
            $bar->setMessage("Processing: {$store->name}");

            try {
                $result = $service->syncStoreCuisines($store->external_store_id);

                if ($result['success']) {
                    if (isset($result['linked']) && $result['linked'] > 0) {
                        $stats['linked']++;
                    } else {
                        $stats['skipped']++;
                    }
                } else {
                    $stats['errors']++;
                    Log::warning("Failed to link cuisines for store {$store->external_store_id}: " . ($result['error'] ?? 'Unknown'));
                }
            } catch (\Exception $e) {
                $stats['errors']++;
                Log::error("Exception linking cuisines for store {$store->external_store_id}: " . $e->getMessage());
            }

            // aziz: Small delay to avoid overwhelming the API and reduce SSL errors 🔥
            usleep(100000); // 100ms delay between requests

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        // aziz: Display results 🔥
        $this->info('📊 Linking Results:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['✅ Stores with cuisines linked', $stats['linked']],
                ['⏭️  Stores skipped (no cuisines)', $stats['skipped']],
                ['❌ Errors', $stats['errors']],
            ]
        );

        return 0;
    }
}

