<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\V1\OfferController;

/**
 * Test Offers Endpoint Performance
 * 
 * Tests /api/v1/offers/{offerId}/newitems endpoint
 * Reports: response time, query count, payload size, data structure
 */
class TestOffersEndpoint extends Command
{
    protected $signature = 'test:offers-endpoint {offerId=4} {offset=1} {limit=20}';

    protected $description = 'Test offers endpoint performance: queries, time, payload size';

    public function handle()
    {
        $offerId = $this->argument('offerId');
        $offset = (int) $this->argument('offset');
        $limit = (int) $this->argument('limit');

        $this->info("🧪 Testing Offers Endpoint");
        $this->info("Endpoint: /api/v1/offers/{$offerId}/newitems?offset={$offset}&limit={$limit}");
        $this->newLine();

        // Clear cache to test fresh query
        $cacheKey = "offer_items:{$offerId}:limit:{$limit}:offset:{$offset}";
        Cache::forget($cacheKey);
        $this->line("✅ Cache cleared for fresh test");

        // Enable query logging
        DB::enableQueryLog();
        DB::flushQueryLog();

        // Create request
        $request = Request::create(
            "/api/v1/offers/{$offerId}/newitems",
            'GET',
            ['offset' => $offset, 'limit' => $limit]
        );

        // Set headers
        $request->headers->set('Content-Type', 'application/json');
        $request->headers->set('Accept', 'application/json');
        $request->headers->set('X-localization', 'ar');
        $request->headers->set('moduleId', '3');
        $request->headers->set('zoneId', '[1]');
        $request->headers->set('latitude', '24.581235656996643');
        $request->headers->set('longitude', '46.60104710608721');

        // Time the request
        $startTime = microtime(true);
        $startMemory = memory_get_usage();

        try {
            $controller = new OfferController();
            $response = $controller->offerNewItems($request, $offerId);
            
            $endTime = microtime(true);
            $endMemory = memory_get_usage();
            
            $responseTime = ($endTime - $startTime) * 1000; // Convert to ms
            $memoryUsed = $endMemory - $startMemory;

            // Get queries
            $queries = DB::getQueryLog();
            $queryCount = count($queries);

            // Get response data
            $responseData = json_decode($response->getContent(), true);
            $payloadSize = strlen($response->getContent());
            $payloadSizeKB = round($payloadSize / 1024, 2);
            $payloadSizeMB = round($payloadSize / (1024 * 1024), 2);

            // Display results
            $this->newLine();
            $this->line("═══════════════════════════════════════════════════════");
            $this->info("📊 PERFORMANCE METRICS");
            $this->line("═══════════════════════════════════════════════════════");
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Response Time', number_format($responseTime, 2) . ' ms'],
                    ['Query Count', $queryCount],
                    ['Payload Size', $payloadSize . ' bytes (' . $payloadSizeKB . ' KB)'],
                    ['Memory Used', number_format($memoryUsed / 1024, 2) . ' KB'],
                ]
            );

            // Display query details
            $this->newLine();
            $this->line("═══════════════════════════════════════════════════════");
            $this->info("🔍 DATABASE QUERIES ({$queryCount} total)");
            $this->line("═══════════════════════════════════════════════════════");
            
            foreach ($queries as $index => $query) {
                $time = isset($query['time']) ? number_format($query['time'], 2) . ' ms' : 'N/A';
                $this->line(($index + 1) . ". [{$time}] " . $query['query']);
                if (!empty($query['bindings'])) {
                    $this->line("   Bindings: " . implode(', ', $query['bindings']));
                }
            }

            // Display response structure
            $this->newLine();
            $this->line("═══════════════════════════════════════════════════════");
            $this->info("📦 RESPONSE DATA STRUCTURE");
            $this->line("═══════════════════════════════════════════════════════");
            
            if ($responseData) {
                $this->line("✅ Response Status: " . $response->getStatusCode());
                $this->line("📊 Products Count: " . ($responseData['products_count'] ?? 'N/A'));
                $this->line("📄 Page Products Count: " . ($responseData['page_products_count'] ?? 'N/A'));
                $this->line("📏 Limit: " . ($responseData['limit'] ?? 'N/A'));
                $this->line("📍 Offset: " . ($responseData['offset'] ?? 'N/A'));
                
                if (isset($responseData['products']) && is_array($responseData['products'])) {
                    $productCount = count($responseData['products']);
                    $this->line("🛍️  Products in Response: {$productCount}");
                    
                    if ($productCount > 0) {
                        $this->newLine();
                        $this->line("📋 First Product Sample:");
                        $firstProduct = $responseData['products'][0];
                        $this->line("   - ID: " . ($firstProduct['id'] ?? 'N/A'));
                        $this->line("   - Name: " . (mb_substr($firstProduct['name'] ?? 'N/A', 0, 50)) . "...");
                        $this->line("   - Price: " . ($firstProduct['price'] ?? 'N/A'));
                        $this->line("   - Original Price: " . ($firstProduct['original_price'] ?? 'N/A'));
                        $this->line("   - Discount: " . ($firstProduct['discount'] ?? 'N/A') . ($firstProduct['discount_type'] ?? ''));
                        
                        // Show all keys in product
                        if (is_array($firstProduct)) {
                            $this->newLine();
                            $this->line("   📝 Product Keys: " . implode(', ', array_keys($firstProduct)));
                        }
                    }
                } else {
                    $this->warn("⚠️  No products in response");
                }
            } else {
                $this->error("❌ Failed to decode response");
            }

            // Summary
            $this->newLine();
            $this->line("═══════════════════════════════════════════════════════");
            $this->info("📈 SUMMARY");
            $this->line("═══════════════════════════════════════════════════════");
            
            $status = '✅ GOOD';
            if ($responseTime > 2000) {
                $status = '🟡 SLOW';
            }
            if ($responseTime > 5000) {
                $status = '🔴 VERY SLOW';
            }
            if ($queryCount > 10) {
                $status .= ' | ⚠️  HIGH QUERY COUNT';
            }
            
            $this->line("Status: {$status}");
            $this->line("Response Time: " . number_format($responseTime, 2) . " ms");
            $this->line("Queries: {$queryCount}");
            $this->line("Payload: {$payloadSizeKB} KB");

        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
            return 1;
        }

        return 0;
    }
}
