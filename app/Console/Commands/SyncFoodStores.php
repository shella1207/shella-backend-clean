<?php

namespace App\Console\Commands;

use App\Services\FoodApiIntegrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Sync Food Stores Command
 * 
 * aziz: Syncs stores from new sync API with all their data 🔥
 * 
 * Usage:
 *   php artisan food:sync-stores --zone-id=2    # Sync all stores in zone 2
 *   php artisan food:sync-stores                # Sync all stores (all zones)
 * 
 * @author Aziz (24 years old) - the legend who made this happen 🔥
 */
class SyncFoodStores extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'food:sync-stores 
                            {--zone-id= : Sync stores for specific zone ID}
                            {--store-id= : Sync single store by external_store_id}
                            {--per-page=50 : Items per page (default: 50, max: 100)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync food stores from new sync API with complete data (store + menu + cuisines)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $service = new FoodApiIntegrationService();
        $storeId = $this->option('store-id');
        $zoneId = $this->option('zone-id') ? (int) $this->option('zone-id') : null;
        $perPage = min((int) $this->option('per-page'), 100);

        // aziz: If store-id is provided, sync single store 🔥
        if ($storeId) {
            return $this->syncSingleStore($service, $storeId);
        }

        $this->info('🍽️  Starting Food Stores Sync...');
        if ($zoneId) {
            $this->info("📍 Zone ID: {$zoneId}");
        } else {
            $this->info("📍 All Zones");
        }
        $this->newLine();

        $this->info('📋 Syncing stores from new sync API...');
        $this->info('   This will sync: Store info + Menu categories + Items + Cuisines + Schedule');
        $this->newLine();
        
        // aziz: Show estimated count if zone_id is provided 🔥
        if ($zoneId) {
            $estimatedCount = \App\Models\Store::where('module_id', 6)
                ->where('zone_id', $zoneId)
                ->whereNotNull('external_store_id')
                ->count();
            $this->info("📊 Estimated stores to sync: {$estimatedCount}");
            $this->newLine();
        }

        $results = $service->syncStoresFromSyncApi($zoneId, $perPage);

        $this->newLine();
        $this->info('📊 Final Results:');
        $this->info("✅ Success: {$results['success']}");
        $this->info("❌ Failed: {$results['failed']}");
        $this->info("⏭️  Skipped: {$results['skipped']}");
        
        $total = $results['success'] + $results['failed'] + $results['skipped'];
        if ($total > 0) {
            $successRate = round(($results['success'] / $total) * 100, 1);
            $this->info("📈 Success Rate: {$successRate}%");
        }

        if (!empty($results['errors'])) {
            $this->newLine();
            $this->warn('❌ Errors:');
            foreach (array_slice($results['errors'], 0, 10) as $error) {
                $this->line("  - {$error['external_store_id']}: {$error['error']}");
            }
            if (count($results['errors']) > 10) {
                $this->line("  ... and " . (count($results['errors']) - 10) . " more errors");
            }
        }

        if (!empty($results['stores'])) {
            $this->newLine();
            $this->info('✅ Synced stores (first 10):');
            $tableData = [];
            foreach (array_slice($results['stores'], 0, 10) as $store) {
                $tableData[] = [
                    'ID' => $store['id'] ?? 'N/A',
                    'External ID' => $store['external_store_id'] ?? 'N/A',
                    'Name' => $store['name'] ?? 'N/A',
                ];
            }
            $this->table(['ID', 'External ID', 'Name'], $tableData);
            
            if (count($results['stores']) > 10) {
                $this->info("... and " . (count($results['stores']) - 10) . " more stores");
            }
        }

        $this->newLine();
        $this->info('✅ Sync complete!');

        return 0;
    }

    /**
     * Sync a single store
     */
    private function syncSingleStore(FoodApiIntegrationService $service, string $externalStoreId): int
    {
        $this->info("🍽️  Syncing Store: {$externalStoreId}");
        $this->newLine();

        $this->info('📋 Fetching complete store data...');
        $store = $service->syncStoreComplete($externalStoreId);

        if (!$store) {
            $this->error("❌ Failed to sync store {$externalStoreId}");
            return 1;
        }

        $this->newLine();
        $this->info("✅ Store synced successfully!");
        $this->newLine();

        // Get store details
        $itemsCount = $store->items()->count();
        
        // aziz: Count menu categories (global categories linked via category_store) 🔥
        $categoriesCount = \App\Models\Category::where('module_id', $store->module_id)
            ->whereNull('store_id') // Menu categories are global
            ->whereHas('stores', function($q) use ($store) {
                $q->where('stores.id', $store->id);
            })
            ->count();
        
        // aziz: Count cuisines (categories with store_id NULL) 🔥
        $cuisinesCount = \App\Models\Category::where('module_id', $store->module_id)
            ->whereNull('store_id')
            ->whereHas('stores', function($q) use ($store) {
                $q->where('stores.id', $store->id);
            })
            ->count();

        $this->table(
            ['Field', 'Value'],
            [
                ['Store ID', $store->id],
                ['External Store ID', $store->external_store_id],
                ['Name', $store->name],
                ['Zone ID', $store->zone_id ?? 'N/A'],
                ['Module ID', $store->module_id],
                ['Status', $store->status ? 'Active' : 'Inactive'],
                ['Menu Categories', $categoriesCount],
                ['Items', $itemsCount],
                ['Cuisines Linked', $cuisinesCount],
            ]
        );

        // Verify data
        $this->newLine();
        $this->info('🔍 Verification:');

        if ($itemsCount > 0) {
            $this->info("  ✅ Items: {$itemsCount} items found");
            
            // Check if items have variations
            $itemsWithVariations = $store->items()
                ->whereNotNull('food_variations')
                ->where('food_variations', '!=', 'null')
                ->where('food_variations', '!=', '[]')
                ->count();
            $this->info("  ✅ Items with variations: {$itemsWithVariations}");
        } else {
            $this->warn("  ⚠️  No items found");
        }

        if ($categoriesCount > 0) {
            $this->info("  ✅ Menu Categories: {$categoriesCount} categories found");
        } else {
            $this->warn("  ⚠️  No menu categories found");
        }

        if ($cuisinesCount > 0) {
            $this->info("  ✅ Cuisines: {$cuisinesCount} cuisines linked");
        } else {
            $this->warn("  ⚠️  No cuisines linked (this is normal if cuisines haven't been synced yet)");
        }

        // Check translations
        $hasEnTranslation = \App\Models\Translation::where('translationable_type', 'App\Models\Store')
            ->where('translationable_id', $store->id)
            ->where('locale', 'en')
            ->where('key', 'name')
            ->exists();
        
        if ($hasEnTranslation) {
            $this->info("  ✅ English translation: Present");
        } else {
            $this->warn("  ⚠️  English translation: Missing");
        }

        $this->newLine();
        $this->info('✅ Single store sync complete!');

        return 0;
    }
}

