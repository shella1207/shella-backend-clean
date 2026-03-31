<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use App\Models\Store;

/**
 * Flutter Endpoints Comprehensive Benchmark
 * 
 * Tests all Flutter-critical endpoints with:
 * - Payload sizes
 * - Response times (p50, p95, p99)
 * - Query counts
 * - N+1 detection
 * - Cache hit rates
 */
class FlutterEndpointsBenchmark extends Command
{
    protected $signature = 'benchmark:flutter {--warm : Test warm cache only}';
    protected $description = 'Comprehensive benchmark of Flutter-critical endpoints';

    private $iterations = 10;
    private $results = [];

    public function handle()
    {
        $this->info('🚀 FLUTTER ENDPOINTS COMPREHENSIVE BENCHMARK');
        $this->line(str_repeat('=', 80));
        $this->newLine();

        // Test endpoints
        $endpoints = $this->getFlutterEndpoints();

        if (!$this->option('warm')) {
            // Clear cache for cold cache test
            Cache::flush();
            $this->warn('❄️  Cache cleared - testing COLD CACHE performance');
            $this->newLine();
        }

        foreach ($endpoints as $endpoint) {
            $this->testEndpoint($endpoint);
        }

        // Test warm cache if not already warm
        if (!$this->option('warm')) {
            $this->newLine();
            $this->info('🔥 Testing WARM CACHE performance');
            $this->line(str_repeat('=', 80));
            $this->newLine();

            foreach ($endpoints as $endpoint) {
                $this->testEndpoint($endpoint, true);
            }
        }

        $this->displayFinalReport();
    }

    private function getFlutterEndpoints(): array
    {
        return [
            [
                'name' => 'App-Init (Splash)',
                'method' => 'GET',
                'path' => '/api/v1/app-init',
                'headers' => [
                    'X-localization' => 'en',
                    'moduleId' => '3',
                    'zoneId' => '[2,4,3,5]',
                    'latitude' => '24.604301879077966',
                    'longitude' => '46.59593515098095',
                ],
                'params' => [],
            ],
            [
                'name' => 'Home-Unified (Full)',
                'method' => 'GET',
                'path' => '/api/v2/home-unified',
                'headers' => [
                    'X-localization' => 'en',
                    'moduleId' => '6',
                    'zoneId' => '[2,4,3,5]',
                    'latitude' => '24.604301879077966',
                    'longitude' => '46.59593515098095',
                ],
                'params' => [
                    'include' => 'banners,offers,campaigns,categories,brands,popular_stores,stores',
                ],
            ],
            [
                'name' => 'Home-Unified (Slim)',
                'method' => 'GET',
                'path' => '/api/v2/home-unified',
                'headers' => [
                    'X-localization' => 'en',
                    'moduleId' => '6',
                    'zoneId' => '[2,4,3,5]',
                    'X-Request-Type' => 'prefetch',
                ],
                'params' => [
                    'slim' => 'true',
                    'include' => 'banners,categories,popular_stores',
                ],
            ],
            [
                'name' => 'Home-Unified (Minimal Mode)',
                'method' => 'GET',
                'path' => '/api/v2/home-unified',
                'headers' => [
                    'X-localization' => 'en',
                    'moduleId' => '6',
                    'zoneId' => '[2,4,3,5]',
                    'X-Response-Mode' => 'minimal',
                ],
                'params' => [
                    'include' => 'banners,categories,popular_stores',
                ],
            ],
            [
                'name' => 'Get Stores (All)',
                'method' => 'GET',
                'path' => '/api/v1/stores/get-stores/all',
                'headers' => [
                    'X-localization' => 'en',
                    'moduleId' => '6',
                    'zoneId' => '[2,4,3,5]',
                ],
                'params' => [
                    'store_type' => 'all',
                    'offset' => '1',
                    'limit' => '15',
                ],
            ],
            [
                'name' => 'Slim Menu',
                'method' => 'GET',
                'path' => '/api/v1/stores/details/62/slim-menu',
                'headers' => [
                    'X-localization' => 'en',
                    'moduleId' => '6',
                    'zoneId' => '[2]',
                ],
                'params' => [],
            ],
            [
                'name' => 'Get Zone ID',
                'method' => 'GET',
                'path' => '/api/v1/config/get-zone-id',
                'headers' => [
                    'X-localization' => 'en',
                ],
                'params' => [
                    'lat' => '24.604301879077966',
                    'lng' => '46.59593515098095',
                ],
            ],
        ];
    }

    private function testEndpoint(array $endpoint, bool $warmCache = false): void
    {
        $this->line(str_repeat('-', 80));
        $this->info("📡 Testing: {$endpoint['name']}" . ($warmCache ? ' (Warm Cache)' : ''));
        $this->line(str_repeat('-', 80));

        $times = [];
        $queryCounts = [];
        $payloadSizes = [];
        $statusCodes = [];

        $iterations = $warmCache ? 5 : $this->iterations;

        for ($i = 0; $i < $iterations; $i++) {
            $url = $endpoint['path'];
            if (!empty($endpoint['params'])) {
                $url .= '?' . http_build_query($endpoint['params']);
            }

            $request = Request::create($url, $endpoint['method']);

            foreach ($endpoint['headers'] as $key => $value) {
                // Set both HTTP_ prefixed (for server) and direct header name
                $request->server->set('HTTP_' . strtoupper(str_replace('-', '_', $key)), $value);
                $request->headers->set($key, $value);
            }

            // Clear query log before each request
            DB::flushQueryLog();
            DB::enableQueryLog();
            $startTime = microtime(true);

            try {
                $response = app()->handle($request);
                $endTime = microtime(true);
                $responseTime = ($endTime - $startTime) * 1000;

                // Get queries for THIS request only
                $queries = DB::getQueryLog();
                $queryCount = count($queries);
                $payloadSize = strlen($response->getContent());
                $statusCode = $response->getStatusCode();

                // Parse response to check if it's valid
                $responseData = json_decode($response->getContent(), true);
                $isValid = $statusCode === 200 && $responseData !== null;

                $times[] = $responseTime;
                $queryCounts[] = $queryCount;
                $payloadSizes[] = $payloadSize;
                $statusCodes[] = $statusCode;

                if (!$isValid && $i === 0) {
                    // Log error on first attempt
                    $this->warn("⚠️  Response status: {$statusCode}, Payload: " . substr($response->getContent(), 0, 200));
                }

            } catch (\Exception $e) {
                $this->error("❌ ERROR: " . $e->getMessage());
                $times[] = 9999;
                $queryCounts[] = 0;
                $payloadSizes[] = 0;
                $statusCodes[] = 500;
            }

            // Clear query log after each request
            DB::flushQueryLog();
            DB::disableQueryLog();
            usleep(100000); // 100ms delay
        }

        // Calculate statistics
        sort($times);
        $p50 = $times[floor($iterations * 0.5)];
        $p95 = $times[min(floor($iterations * 0.95), $iterations - 1)];
        $p99 = $times[min(floor($iterations * 0.99), $iterations - 1)];

        $avg = array_sum($times) / count($times);
        $min = min($times);
        $max = max($times);

        $avgQueries = array_sum($queryCounts) / count($queryCounts);
        $maxQueries = max($queryCounts);

        $avgPayload = array_sum($payloadSizes) / count($payloadSizes);
        $avgPayloadKB = round($avgPayload / 1024, 2);
        $maxPayloadKB = round(max($payloadSizes) / 1024, 2);

        $successRate = (count(array_filter($statusCodes, fn($s) => $s === 200)) / $iterations) * 100;

        // Store results
        $key = $endpoint['name'] . ($warmCache ? '_warm' : '_cold');
        $this->results[$key] = [
            'name' => $endpoint['name'],
            'warm' => $warmCache,
            'avg_time' => round($avg, 2),
            'p50' => round($p50, 2),
            'p95' => round($p95, 2),
            'p99' => round($p99, 2),
            'min_time' => round($min, 2),
            'max_time' => round($max, 2),
            'avg_queries' => round($avgQueries, 1),
            'max_queries' => $maxQueries,
            'avg_payload_kb' => $avgPayloadKB,
            'max_payload_kb' => $maxPayloadKB,
            'success_rate' => round($successRate, 1),
        ];

        // Display results
        $this->line("✅ Success Rate: {$successRate}%");
        $this->line("⏱️  Response Time:");
        $this->line("   Average: " . number_format($avg, 2) . " ms");
        $this->line("   P50: " . number_format($p50, 2) . " ms");
        $this->line("   P95: " . number_format($p95, 2) . " ms");
        $this->line("   P99: " . number_format($p99, 2) . " ms");
        $this->line("   Min: " . number_format($min, 2) . " ms");
        $this->line("   Max: " . number_format($max, 2) . " ms");
        $this->line("🔢 Queries:");
        $this->line("   Average: " . number_format($avgQueries, 1));
        $this->line("   Max: {$maxQueries}");
        $this->line("📦 Payload:");
        $this->line("   Average: " . number_format($avgPayloadKB, 2) . " KB");
        $this->line("   Max: " . number_format($maxPayloadKB, 2) . " KB");

        if ($maxQueries > 20) {
            $this->warn("⚠️  WARNING: High query count - possible N+1 issue");
        }

        $this->newLine();
    }

    private function displayFinalReport(): void
    {
        $this->newLine();
        $this->line(str_repeat('=', 80));
        $this->info('📊 FINAL BENCHMARK REPORT');
        $this->line(str_repeat('=', 80));
        $this->newLine();

        $tableData = [];
        foreach ($this->results as $key => $result) {
            if (str_ends_with($key, '_cold')) {
                $warmKey = str_replace('_cold', '_warm', $key);
                $warmResult = $this->results[$warmKey] ?? null;

                $cacheImprovement = $warmResult 
                    ? round((($result['avg_time'] - $warmResult['avg_time']) / $result['avg_time']) * 100, 1)
                    : 0;

                $tableData[] = [
                    'Endpoint' => $result['name'],
                    'Cold Avg (ms)' => $result['avg_time'],
                    'Cold P95 (ms)' => $result['p95'],
                    'Cold P99 (ms)' => $result['p99'],
                    'Warm Avg (ms)' => $warmResult ? $warmResult['avg_time'] : '-',
                    'Cache %' => $warmResult ? "-{$cacheImprovement}%" : '-',
                    'Queries' => $result['avg_queries'],
                    'Payload (KB)' => $result['avg_payload_kb'],
                    'Success %' => $result['success_rate'],
                ];
            }
        }

        $this->table([
            'Endpoint',
            'Cold Avg',
            'Cold P95',
            'Cold P99',
            'Warm Avg',
            'Cache %',
            'Queries',
            'Payload',
            'Success',
        ], $tableData);

        $this->newLine();
        $this->info('✅ BENCHMARK COMPLETE');
    }
}
