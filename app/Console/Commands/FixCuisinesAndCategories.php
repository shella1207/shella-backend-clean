<?php

namespace App\Console\Commands;

use App\Services\CuisineSyncService;
use App\Services\FoodApiIntegrationService;
use Illuminate\Console\Command;

/**
 * Fix Cuisines and Categories Command
 * 
 * aziz: Complete fix for cuisines and categories mess 🔥
 * 
 * This command:
 * 1. Cleans up incorrect cuisines (menu categories saved as cuisines)
 * 2. Syncs proper cuisines from API (~35-37 official cuisines)
 * 3. Re-syncs stores to get proper menu categories and links
 * 
 * Usage:
 *   php artisan fix:cuisines-categories --zone-id=2    # Fix for specific zone
 *   php artisan fix:cuisines-categories                # Fix for all zones
 * 
 * @author Aziz (24 years old) - the cleanup master 🔥
 */
class FixCuisinesAndCategories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:cuisines-categories 
                            {--zone-id= : Fix stores for specific zone ID}
                            {--skip-cleanup : Skip cleanup step (if already done)}
                            {--skip-cuisines : Skip cuisine sync step}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Complete fix: Cleanup incorrect cuisines, sync proper cuisines, and re-sync stores';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $zoneId = $this->option('zone-id') ? (int) $this->option('zone-id') : null;
        $skipCleanup = $this->option('skip-cleanup');
        $skipCuisines = $this->option('skip-cuisines');

        $this->info('🔧 Starting Complete Cuisines & Categories Fix...');
        if ($zoneId) {
            $this->info("📍 Zone ID: {$zoneId}");
        }
        $this->newLine();

        // Step 1: Cleanup incorrect cuisines
        if (!$skipCleanup) {
            $this->info('📋 Step 1: Cleaning up incorrect cuisines...');
            $this->newLine();
            
            $this->call('cuisines:cleanup');
            
            $this->newLine();
            $this->info('✅ Step 1 complete! Incorrect cuisines cleaned up.');
            $this->newLine();
        } else {
            $this->info('⏭️  Skipping cleanup step (--skip-cleanup)');
            $this->newLine();
        }

        // Step 2: Sync proper cuisines from API
        if (!$skipCuisines) {
            $this->info('📋 Step 2: Syncing proper cuisines from API...');
            $this->newLine();
            
            $cuisineService = new CuisineSyncService();
            $results = $cuisineService->syncAllCuisines();
            
            $this->info("✅ Total cuisines fetched: {$results['total']}");
            $this->info("✅ New cuisines saved: {$results['saved']}");
            $this->info("✅ Existing cuisines updated: {$results['updated']}");
            
            if (!empty($results['errors'])) {
                $this->warn("⚠️  Errors: " . count($results['errors']));
            }
            
            $this->newLine();
            $this->info('✅ Step 2 complete! Proper cuisines synced.');
            $this->newLine();
        } else {
            $this->info('⏭️  Skipping cuisine sync step (--skip-cuisines)');
            $this->newLine();
        }

        // Step 3: Link stores to cuisines
        $this->info('📋 Step 3: Linking stores to cuisines...');
        $this->newLine();
        
        $this->call('cuisines:sync', ['--link-stores' => true]);
        
        $this->newLine();
        $this->info('✅ Step 3 complete! Stores linked to cuisines.');
        $this->newLine();

        // Step 4: Re-sync stores to get proper menu categories
        $this->info('📋 Step 4: Re-syncing stores to get proper menu categories...');
        $this->info('   This will sync: Store info + Menu categories + Items + Cuisines + Schedule');
        $this->newLine();
        
        if ($zoneId) {
            $this->call('food:sync-stores', ['--zone-id' => $zoneId]);
        } else {
            $this->call('food:sync-stores');
        }
        
        $this->newLine();
        $this->info('✅ Step 4 complete! Stores re-synced with proper categories.');
        $this->newLine();

        // Final summary
        $this->info('🎉 Complete Fix Summary:');
        $this->table(
            ['Step', 'Status'],
            [
                ['1. Cleanup incorrect cuisines', $skipCleanup ? '⏭️  Skipped' : '✅ Complete'],
                ['2. Sync proper cuisines', $skipCuisines ? '⏭️  Skipped' : '✅ Complete'],
                ['3. Link stores to cuisines', '✅ Complete'],
                ['4. Re-sync stores with categories', '✅ Complete'],
            ]
        );

        $this->newLine();
        $this->info('✅ All done! Your cuisines and categories are now properly synced.');
        $this->info('💡 You can verify by checking:');
        $this->line('   - Official cuisines count: Should be ~35-37');
        $this->line('   - Menu categories: Should have long cat_site_id (>3 digits)');
        $this->line('   - Stores linked to cuisines: Check category_store table');

        return 0;
    }
}

