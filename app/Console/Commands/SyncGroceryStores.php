<?php

namespace App\Console\Commands;

use App\Services\GroceryApiIntegrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Sync Grocery Stores Command
 * 
 * aziz: Sync supermarkets from vendor API to our database 🔥
 * 
 * Usage:
 *   php artisan grocery:sync --basic-only    # Sync stores only (no categories/items)
 *   php artisan grocery:sync --full          # Sync everything (stores + categories + items)
 *   php artisan grocery:sync --store-id=123  # Sync single store
 * 
 * @author Aziz (24 years old) - the legend who made this happen 🔥
 */
class SyncGroceryStores extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'grocery:sync 
                            {--basic-only : Sync stores only (no categories/items)}
                            {--full : Sync everything (stores + categories + items)}
                            {--store-id= : Sync single store by external_store_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync grocery stores (supermarkets) from vendor API to database';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $service = new GroceryApiIntegrationService();
        
        $basicOnly = $this->option('basic-only');
        $full = $this->option('full');
        $storeId = $this->option('store-id');

        // aziz: If no options specified, default to basic-only 🔥
        if (!$basicOnly && !$full && !$storeId) {
            $basicOnly = true;
        }

        $this->info('🛒 Starting Grocery Store Sync...');
        $this->newLine();

        // Single store sync
        if ($storeId) {
            $this->info("Syncing single store: {$storeId}");
            // TODO: Implement single store sync
            $this->warn('Single store sync not yet implemented');
            return 0;
        }

        // Basic info only (Phase 1)
        if ($basicOnly) {
            $this->info('📋 Phase 1: Syncing all stores (basic info only)...');
            $this->newLine();

            $results = $service->syncAllStoresBasicInfo(50, true);

            $this->info("✅ Success: {$results['success']}");
            $this->info("❌ Failed: {$results['failed']}");
            $this->info("⏭️  Skipped: {$results['skipped']}");

            if (!empty($results['errors'])) {
                $this->newLine();
                $this->warn('Errors:');
                foreach ($results['errors'] as $error) {
                    $this->line("  - {$error['external_store_id']}: {$error['error']}");
                }
            }

            if (!empty($results['stores'])) {
                $this->newLine();
                $this->info('Synced stores:');
                $tableData = [];
                foreach ($results['stores'] as $store) {
                    $tableData[] = [
                        'ID' => $store['id'] ?? 'N/A',
                        'External ID' => $store['external_store_id'] ?? 'N/A',
                        'Name' => $store['name'] ?? 'N/A',
                        'Zone' => $store['zone_id'] ?? 'N/A',
                    ];
                }
                $this->table(['ID', 'External ID', 'Name', 'Zone'], $tableData);
            }

            $this->newLine();
            $this->info('✅ Phase 1 complete! Run with --full to sync categories and items.');
            return 0;
        }

        // Full sync (Phase 1 + Phase 2)
        if ($full) {
            $this->info('📋 Phase 1: Syncing all stores (basic info only)...');
            $this->newLine();

            $basicResults = $service->syncAllStoresBasicInfo(50, true);

            $this->info("✅ Phase 1 complete - Stores synced: {$basicResults['success']}");
            $this->newLine();

            $this->info('📦 Phase 2: Syncing categories and items for all stores...');
            $this->newLine();

            // Get stores count first
            $stores = \App\Models\Store::where('module_id', 7)
                ->whereNotNull('external_store_id')
                ->get(['id', 'name', 'external_store_id']);
            
            $this->info("Found {$stores->count()} stores to sync menu data");
            $this->newLine();

            // Create progress bar
            $bar = $this->output->createProgressBar($stores->count());
            $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - %message%');
            $bar->setMessage('Starting...');
            $bar->start();

            // Override the service to add progress callbacks
            $menuResults = $this->syncStoresWithProgress($service, $stores, $bar);
            
            $bar->finish();
            $this->newLine(2);

            $this->newLine();
            $this->info('📊 Phase 2 Results:');
            $this->table(
                ['Metric', 'Count'],
                [
                    ['✅ Stores Synced', $menuResults['stores_synced']],
                    ['📁 Categories Synced', $menuResults['categories_synced']],
                    ['📦 Items Synced', $menuResults['items_synced']],
                    ['❌ Failed', $menuResults['stores_failed']],
                ]
            );

            if (!empty($menuResults['errors'])) {
                $this->newLine();
                $this->warn('⚠️  Errors encountered:');
                foreach (array_slice($menuResults['errors'], 0, 5) as $error) {
                    $this->line("   - {$error['external_store_id']}: {$error['error']}");
                }
                if (count($menuResults['errors']) > 5) {
                    $this->line("   ... and " . (count($menuResults['errors']) - 5) . " more errors");
                }
            }

            $this->newLine();
            $this->info('✨ Full sync completed!');

            return 0;
        }

        return 0;
    }

    /**
     * Sync stores with progress bar - ONE STORE AT A TIME
     * 
     * aziz: Process store by store, finish one completely before moving to next 🔥
     */
    private function syncStoresWithProgress(GroceryApiIntegrationService $service, $stores, $bar): array
    {
        $results = [
            'stores_synced' => 0,
            'stores_failed' => 0,
            'categories_synced' => 0,
            'items_synced' => 0,
            'errors' => [],
        ];

        $total = $stores->count();
        
        foreach ($stores as $index => $store) {
            $externalStoreId = $store->external_store_id;
            $storeName = $store->name;
            $current = $index + 1;
            
            // aziz: Show which store we're working on 🔥
            $this->newLine();
            $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->info("📦 Store {$current}/{$total}: {$storeName} (ID: {$externalStoreId})");
            $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            
            try {
                // Step 1: Fetch store details
                $this->line("  🔍 Step 1: Fetching store details from API...");
                $startTime = microtime(true);
                $storeDetails = $service->fetchStoreDetails($externalStoreId);
                $fetchTime = round(microtime(true) - $startTime, 2);
                
                if (!$storeDetails) {
                    $this->error("  ❌ Failed to fetch store details from API (took {$fetchTime}s)");
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'Failed to fetch store details',
                    ];
                    $results['stores_failed']++;
                    $bar->advance();
                    continue;
                }
                
                $this->line("  ✅ Fetched store details in {$fetchTime}s");
                
                $categoriesCount = count($storeDetails['categories'] ?? []);
                $itemsCount = 0;
                
                // Count items
                if (isset($storeDetails['items']) && is_array($storeDetails['items'])) {
                    $itemsCount = count($storeDetails['items']);
                } elseif (isset($storeDetails['categories'])) {
                    foreach ($storeDetails['categories'] as $category) {
                        if (isset($category['subcategories'])) {
                            foreach ($category['subcategories'] as $subcategory) {
                                $itemsCount += count($subcategory['items'] ?? []);
                            }
                        }
                        $itemsCount += count($category['items'] ?? []);
                    }
                }
                
                $this->line("  📊 Found: {$categoriesCount} categories, {$itemsCount} items");
                $this->newLine();
                
                // Step 2: Sync categories
                if ($categoriesCount > 0) {
                    $this->line("  📁 Step 2: Syncing {$categoriesCount} categories...");
                    $catStartTime = microtime(true);
                    
                    if (isset($storeDetails['categories']) && is_array($storeDetails['categories'])) {
                        $service->syncCategories($store->id, $storeDetails['categories']);
                    }
                    
                    $catTime = round(microtime(true) - $catStartTime, 2);
                    $this->line("  ✅ Synced {$categoriesCount} categories in {$catTime}s");
                    $this->newLine();
                }
                
                // Step 3: Sync items
                if ($itemsCount > 0) {
                    $this->line("  📦 Step 3: Syncing {$itemsCount} items...");
                    $itemStartTime = microtime(true);
                    
                    if (isset($storeDetails['items']) && is_array($storeDetails['items'])) {
                        $service->syncItems($store->id, $storeDetails['items']);
                        $this->line("  ✅ Synced {$itemsCount} items");
                    } elseif (isset($storeDetails['categories'])) {
                        // Extract items from categories/subcategories
                        $allItems = [];
                        foreach ($storeDetails['categories'] as $category) {
                            if (isset($category['subcategories']) && is_array($category['subcategories'])) {
                                foreach ($category['subcategories'] as $subcategory) {
                                    if (isset($subcategory['items']) && is_array($subcategory['items'])) {
                                        foreach ($subcategory['items'] as $item) {
                                            $item['external_category_id'] = $category['external_category_id'] ?? $subcategory['external_category_id'] ?? null;
                                            $allItems[] = $item;
                                        }
                                    }
                                }
                            }
                            if (isset($category['items']) && is_array($category['items'])) {
                                foreach ($category['items'] as $item) {
                                    $item['external_category_id'] = $category['external_category_id'] ?? null;
                                    $allItems[] = $item;
                                }
                            }
                        }
                        if (!empty($allItems)) {
                            $service->syncItems($store->id, $allItems);
                            $this->line("  ✅ Synced " . count($allItems) . " items");
                        }
                    }
                    
                    $itemTime = round(microtime(true) - $itemStartTime, 2);
                    $this->line("  ✅ Synced {$itemsCount} items in {$itemTime}s");
                    $this->newLine();
                }
                
                // Get final counts from database
                $syncedStore = \App\Models\Store::find($store->id);
                $finalCategoriesCount = $syncedStore->categories()->count();
                $finalItemsCount = $syncedStore->items()->count();
                
                $results['categories_synced'] += $finalCategoriesCount;
                $results['items_synced'] += $finalItemsCount;
                $results['stores_synced']++;
                
                $totalTime = round(microtime(true) - $startTime, 2);
                $this->info("  ✨ Store complete! Final: {$finalCategoriesCount} categories, {$finalItemsCount} items (Total time: {$totalTime}s)");
                
            } catch (\Exception $e) {
                $this->error("  ❌ Error: " . $e->getMessage());
                $results['errors'][] = [
                    'external_store_id' => $externalStoreId,
                    'error' => $e->getMessage(),
                ];
                $results['stores_failed']++;
            }
            
            // Update progress bar
            $bar->advance();
            
            // aziz: Small delay between stores to avoid rate limits 🔥
            if ($current < $total) {
                $this->line("  ⏳ Waiting 1 second before next store...");
                sleep(1);
            }
        }

        return $results;
    }
}

