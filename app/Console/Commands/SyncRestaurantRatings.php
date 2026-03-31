<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\FoodApiIntegrationService;
use App\Models\Store;
use Illuminate\Support\Facades\Log;

/**
 * Sync Restaurant Ratings from External API
 * 
 * aziz: Sync all restaurant ratings from the ratings endpoint 🔥
 */
class SyncRestaurantRatings extends Command
{
    protected $signature = 'food:sync-ratings 
                            {--store-id= : Sync specific restaurant by external_store_id}
                            {--limit= : Limit number of restaurants to sync}
                            {--zone-id= : Only sync restaurants in specific zone}';

    protected $description = 'Sync ratings from external ratings API endpoint for stores in modules 6, 7, 8 (food, pharmacy, groceries)';

    public function handle()
    {
        $service = new FoodApiIntegrationService();
        $storeId = $this->option('store-id');
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $zoneId = $this->option('zone-id') ? (int) $this->option('zone-id') : null;

        $this->info('⭐ Starting Ratings Sync for Modules 6, 7, 8 (Food, Pharmacy, Groceries)...');
        $this->newLine();

        // Sync specific restaurant
        if ($storeId) {
            return $this->syncSingleRestaurant($service, $storeId);
        }

        // Sync all restaurants
        $this->info('📥 Fetching restaurants to sync ratings...');
        
        // aziz: Sync ratings for modules 6, 7, 8 (food, pharmacy, groceries) 🔥
        $query = Store::whereIn('module_id', [6, 7, 8])
            ->whereNotNull('external_store_id');
        
        if ($zoneId) {
            $query->where('zone_id', $zoneId);
            $this->info("   Filtering by Zone ID: {$zoneId}");
        }
        
        if ($limit) {
            $query->limit($limit);
            $this->info("   Limiting to {$limit} restaurants");
        }
        
        $total = $query->count();
        $this->info("   Found {$total} restaurants to sync");
        $this->newLine();

        if ($total === 0) {
            $this->warn('⚠️  No restaurants found to sync');
            return 1;
        }

        // Show progress bar
        $bar = $this->output->createProgressBar($total);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %message%');
        $bar->setMessage('Starting...');
        $bar->start();

        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        $restaurants = $query->get(['id', 'name', 'external_store_id', 'zone_id', 'module_id']);

        foreach ($restaurants as $index => $restaurant) {
            $bar->setMessage("Syncing: {$restaurant->name}...");
            
            $externalStoreId = $restaurant->external_store_id;
            
            if (!$externalStoreId) {
                $results['skipped']++;
                $bar->advance();
                continue;
            }

            try {
                $store = $service->syncStoreRatings($externalStoreId);
                
                if ($store) {
                    $results['success']++;
                } else {
                    $results['failed']++;
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'name' => $restaurant->name,
                        'error' => 'Failed to sync ratings',
                    ];
                }
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'external_store_id' => $externalStoreId,
                    'name' => $restaurant->name,
                    'error' => $e->getMessage(),
                ];
            }
            
            $bar->advance();
            
            // Small delay to avoid rate limits
            usleep(200000); // 200ms
        }

        $bar->finish();
        $this->newLine(2);

        // Display results
        $this->displayResults($results);

        $this->newLine();
        $this->info('✨ Ratings sync completed!');
        
        return 0;
    }

    /**
     * Sync ratings for a single restaurant
     */
    private function syncSingleRestaurant(FoodApiIntegrationService $service, string $storeId): int
    {
        $this->info("🔍 Fetching ratings for restaurant: {$storeId}...");
        
        // aziz: Check in modules 6, 7, 8 🔥
        $store = Store::where('external_store_id', $storeId)
            ->whereIn('module_id', [6, 7, 8])
            ->first();

        if (!$store) {
            $this->error("❌ Restaurant not found with external_store_id: {$storeId}");
            return 1;
        }

        $this->info("   Found: {$store->name} (ID: {$store->id})");
        $this->newLine();

        $updatedStore = $service->syncStoreRatings($storeId);
        
        if (!$updatedStore) {
            $this->error("❌ Failed to sync ratings");
            return 1;
        }

        // Get updated rating data
        $ratingData = json_decode($updatedStore->getRawOriginal('rating'), true);
        $avgRating = $updatedStore->avg_rating ?? 0.00; // aziz: Use the avg_rating from database 🔥

        $this->info("✅ Successfully synced ratings!");
        $this->newLine();
        $this->table(
            ['Field', 'Value'],
            [
                ['External Store ID', $storeId],
                ['Store Name', $updatedStore->name],
                ['Module ID', $updatedStore->module_id],
                ['Rating Count', $updatedStore->rating_count ?? 0],
                ['Average Rating', number_format($avgRating, 2) . '/5.00'],
                ['5 Stars', $ratingData[5] ?? 0],
                ['4 Stars', $ratingData[4] ?? 0],
                ['3 Stars', $ratingData[3] ?? 0],
                ['2 Stars', $ratingData[2] ?? 0],
                ['1 Star', $ratingData[1] ?? 0],
            ]
        );

        return 0;
    }

    /**
     * Display sync results
     */
    private function displayResults(array $results): void
    {
        $this->info('📊 Sync Results:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['✅ Success', $results['success']],
                ['❌ Failed', $results['failed']],
                ['⏭️  Skipped', $results['skipped']],
                ['📋 Total', $results['success'] + $results['failed'] + $results['skipped']],
            ]
        );

        if (!empty($results['errors'])) {
            $this->newLine();
            $this->warn('⚠️  Errors encountered (showing first 10):');
            foreach (array_slice($results['errors'], 0, 10) as $error) {
                $name = $error['name'] ?? 'Unknown';
                $this->line("   - {$name} (ID: {$error['external_store_id']}): {$error['error']}");
            }
            if (count($results['errors']) > 10) {
                $this->line("   ... and " . (count($results['errors']) - 10) . " more errors");
            }
        }
    }
}

