<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PharmacyApiIntegrationService;
use Illuminate\Support\Facades\Log;

/**
 * Sync Pharmacies from External API
 * 
 * aziz: Sync all pharmacies and their data to database 🔥
 */
class SyncPharmacies extends Command
{
    protected $signature = 'pharmacy:sync 
                            {--zone-id=2 : Zone ID to sync (default: 2)}
                            {--basic-only : Only sync basic pharmacy info (no categories/items)}
                            {--menu-only : Only sync menu data for existing pharmacies}
                            {--store-id= : Sync specific pharmacy by external_store_id}
                            {--per-page=50 : Items per page (max 100)}';

    protected $description = 'Sync pharmacies from external API to database (Zone 2 by default)';

    public function handle()
    {
        $service = new PharmacyApiIntegrationService();
        $zoneId = (int) $this->option('zone-id');
        $basicOnly = $this->option('basic-only');
        $menuOnly = $this->option('menu-only');
        $storeId = $this->option('store-id');
        $perPage = min((int) $this->option('per-page'), 100);

        $this->info("🏥 Starting Pharmacy Sync for Zone {$zoneId}...");
        $this->newLine();

        // Sync specific pharmacy
        if ($storeId) {
            return $this->syncSinglePharmacy($service, $storeId, $basicOnly);
        }

        // Sync menu only for existing pharmacies
        if ($menuOnly) {
            return $this->syncMenuOnly($service);
        }

        // Sync all pharmacies basic info in Zone 2
        $this->info("📥 Fetching pharmacies from Zone {$zoneId} (per_page: {$perPage})...");
        $results = $service->syncAllPharmaciesBasicInfo($zoneId, $perPage, true);

        $this->newLine();
        $this->displayResults($results, 'Basic Info Sync');

        if (!$basicOnly) {
            $this->newLine();
            $this->info("📦 Syncing menu data for pharmacies in Zone {$zoneId}...");
            
            // Use the new complete sync method
            $menuResults = $service->syncZonePharmaciesWithMenu($zoneId, $perPage);
            
            $this->newLine();
            $this->displayMenuResults($menuResults);
        }

        $this->newLine();
        $this->info('✨ Sync completed!');
        return 0;
    }

    /**
     * Sync single pharmacy
     */
    private function syncSinglePharmacy(PharmacyApiIntegrationService $service, string $storeId, bool $basicOnly): int
    {
        $this->info("🔍 Fetching pharmacy details: {$storeId}...");
        
        $details = $service->fetchPharmacyDetails($storeId);
        if (!$details) {
            $this->error("❌ Failed to fetch pharmacy details for: {$storeId}");
            return 1;
        }

        $this->info("✅ Fetched pharmacy details");
        $this->line("   Name: {$details['name_ar']} ({$details['name_en']})");
        $this->line("   Categories: " . count($details['categories'] ?? []));
        $this->line("   Items: " . count($details['items'] ?? []));

        // Sync basic info
        $store = $service->syncPharmacyBasicInfo($details);
        if (!$store) {
            $this->error("❌ Failed to sync pharmacy basic info");
            return 1;
        }

        $this->info("✅ Synced pharmacy basic info (ID: {$store->id})");

        if (!$basicOnly) {
            $this->newLine();
            $this->info("📦 Syncing menu data...");
            $store = $service->syncPharmacyMenu($storeId);
            if ($store) {
                $itemsCount = $store->items()->count();
                $categoriesCount = $store->categories()->count();
                $this->info("✅ Synced menu data - Items: {$itemsCount}, Categories: {$categoriesCount}");
            } else {
                $this->warn("⚠️  Failed to sync menu data");
            }
        }

        return 0;
    }

    /**
     * Sync menu only for existing pharmacies
     */
    private function syncMenuOnly(PharmacyApiIntegrationService $service): int
    {
        $this->info("📦 Syncing menu data for existing pharmacies...");
        
        $pharmacies = \App\Models\Store::where('module_id', 8)
            ->where('vendor_id', 3)
            ->whereNotNull('external_store_id')
            ->get(['id', 'name', 'external_store_id']);

        if ($pharmacies->isEmpty()) {
            $this->warn("⚠️  No pharmacies found. Run basic sync first.");
            return 1;
        }

        $this->info("Found {$pharmacies->count()} pharmacies to sync menu data");
        $this->newLine();

        $success = 0;
        $failed = 0;
        $bar = $this->output->createProgressBar($pharmacies->count());
        $bar->start();

        foreach ($pharmacies as $pharmacy) {
            $store = $service->syncPharmacyMenu($pharmacy->external_store_id);
            if ($store) {
                $success++;
            } else {
                $failed++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("✅ Success: {$success}, ❌ Failed: {$failed}");

        return 0;
    }

    /**
     * Display menu sync results
     */
    private function displayMenuResults(array $results): void
    {
        $this->info("📊 Menu Sync Results:");
        $this->table(
            ['Metric', 'Count'],
            [
                ['✅ Pharmacies Synced', $results['pharmacies_synced']],
                ['📁 Categories Synced', $results['categories_synced']],
                ['📦 Items Synced', $results['items_synced']],
                ['❌ Failed', $results['pharmacies_failed']],
            ]
        );

        if (!empty($results['errors'])) {
            $this->warn("⚠️  Errors encountered:");
            foreach (array_slice($results['errors'], 0, 5) as $error) {
                $this->line("   - {$error['external_store_id']}: {$error['error']}");
            }
            if (count($results['errors']) > 5) {
                $this->line("   ... and " . (count($results['errors']) - 5) . " more errors");
            }
        }
    }

    /**
     * Display sync results
     */
    private function displayResults(array $results, string $title): void
    {
        $this->info("📊 {$title} Results:");
        $this->table(
            ['Metric', 'Count'],
            [
                ['✅ Success', $results['success']],
                ['❌ Failed', $results['failed']],
                ['⏭️  Skipped', $results['skipped']],
                ['📋 Total Processed', count($results['pharmacies'])],
            ]
        );

        if (!empty($results['errors'])) {
            $this->warn("⚠️  Errors encountered:");
            foreach (array_slice($results['errors'], 0, 5) as $error) {
                $this->line("   - {$error['external_store_id']}: {$error['error']}");
            }
            if (count($results['errors']) > 5) {
                $this->line("   ... and " . (count($results['errors']) - 5) . " more errors");
            }
        }
    }
}

