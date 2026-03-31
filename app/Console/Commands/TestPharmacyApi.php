<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PharmacyApiIntegrationService;
use Illuminate\Support\Facades\Log;

/**
 * Test Pharmacy API Connection
 * 
 * aziz: Quick test command to verify pharmacy API is working 🔥
 */
class TestPharmacyApi extends Command
{
    protected $signature = 'pharmacy:test-api {--count=10 : Number of pharmacies to fetch for testing}';
    protected $description = 'Test pharmacy API connection and fetch sample data';

    public function handle()
    {
        $this->info('🧪 Testing Pharmacy API Connection...');
        $this->newLine();

        $service = new PharmacyApiIntegrationService();
        $count = (int) $this->option('count');

        // Test API connection
        $this->info("📡 Fetching first {$count} pharmacies from API...");
        $result = $service->testApiConnection($count);

        if (!$result) {
            $this->error('❌ API connection failed! Check logs for details.');
            $this->warn('💡 Make sure PHARMACY_API_BASE_URL and PHARMACY_API_BEARER_TOKEN are set in .env');
            return 1;
        }

        if (!isset($result['success']) || !$result['success']) {
            $this->error('❌ API returned error response');
            $this->line(json_encode($result, JSON_PRETTY_PRINT));
            return 1;
        }

        $stores = $result['data']['stores'] ?? [];
        $pagination = $result['data']['pagination'] ?? [];

        $this->info("✅ API Connection Successful!");
        $this->newLine();

        $this->table(
            ['Field', 'Value'],
            [
                ['Status', $result['success'] ? '✅ Success' : '❌ Failed'],
                ['Stores Found', count($stores)],
                ['Total Stores', $pagination['total'] ?? 'N/A'],
                ['Current Page', $pagination['current_page'] ?? 'N/A'],
                ['Last Page', $pagination['last_page'] ?? 'N/A'],
            ]
        );

        if (count($stores) > 0) {
            $this->newLine();
            $this->info('📋 Sample Pharmacy Data:');
            $this->newLine();

            $sample = $stores[0];
            $this->table(
                ['Field', 'Value'],
                [
                    ['External Store ID', $sample['external_store_id'] ?? 'N/A'],
                    ['Name (AR)', $sample['name_ar'] ?? 'N/A'],
                    ['Name (EN)', $sample['name_en'] ?? 'N/A'],
                    ['Latitude', $sample['latitude'] ?? 'N/A'],
                    ['Longitude', $sample['longitude'] ?? 'N/A'],
                    ['Status', $sample['status'] ?? 'N/A'],
                    ['Delivery', $sample['delivery'] ?? 'N/A'],
                    ['Rating', $sample['rating'] ?? 'N/A'],
                    ['Rate Count', $sample['rate_count'] ?? 'N/A'],
                ]
            );

            // Test fetching single pharmacy details
            $this->newLine();
            $this->info('🔍 Testing single pharmacy details fetch...');
            $externalStoreId = $sample['external_store_id'] ?? null;
            
            if ($externalStoreId) {
                $details = $service->fetchPharmacyDetails($externalStoreId);
                if ($details) {
                    $this->info("✅ Successfully fetched details for pharmacy: {$externalStoreId}");
                    $categoriesCount = count($details['categories'] ?? []);
                    $itemsCount = count($details['items'] ?? []);
                    $this->line("   - Categories: {$categoriesCount}");
                    $this->line("   - Items: {$itemsCount}");
                } else {
                    $this->warn("⚠️  Failed to fetch details for pharmacy: {$externalStoreId}");
                }
            }
        }

        $this->newLine();
        $this->info('✨ Test completed successfully!');
        return 0;
    }
}



