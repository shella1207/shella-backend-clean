<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Benchmark splash & home flow endpoints per Backend Team Report (Flutter coordination).
 * Measures: response time (ms), payload size (bytes/KB), query count.
 * Optional: ETag/304 second-request check for app-init, home-unified, customer/info.
 */
class SplashHomeBenchmark extends Command
{
    protected $signature = 'benchmark:splash-home
                            {--iterations=5 : Number of requests per endpoint}
                            {--etag : Run second request with If-None-Match to verify 304}
                            {--report= : Write markdown report to path (e.g. docs/BENCHMARK_REPORT.md)}';

    protected $description = 'Benchmark splash & home endpoints: app-init, home-unified (light/full), customer/info, customer/notifications';

    private int $iterations = 5;

    private bool $checkEtag = false;

    private ?string $reportPath = null;

    private array $results = [];

    private ?string $bearerToken = null;

    public function handle(): int
    {
        $this->iterations = (int) $this->option('iterations');
        $this->checkEtag = (bool) $this->option('etag');
        $this->reportPath = $this->option('report') ? (string) $this->option('report') : null;

        $user = User::first();
        if ($user) {
            try {
                $token = $user->createToken('SplashHomeBenchmark');
                $this->bearerToken = $token->accessToken;
            } catch (\Throwable $e) {
                $this->warn('Could not create auth token: ' . $e->getMessage());
            }
        } else {
            $this->warn('No User in DB: customer/info and customer/notifications will be skipped.');
        }

        $this->info('Splash & Home flow benchmark (response time, payload size, queries)');
        $this->line(str_repeat('=', 80));
        $this->newLine();

        $endpoints = $this->endpointConfigs();

        foreach ($endpoints as $config) {
            if ($config['auth'] && !$this->bearerToken) {
                $this->results[$config['name']] = ['skipped' => true, 'reason' => 'no auth'];
                $this->warn("Skipped {$config['name']} (no Bearer token)");
                continue;
            }
            $this->runBenchmark($config);
        }

        $this->printSummaryTable();
        if ($this->reportPath) {
            $this->writeReport();
        }

        return Command::SUCCESS;
    }

    private function endpointConfigs(): array
    {
        $baseHeaders = [
            'Content-Type' => 'application/json; charset=UTF-8',
            'X-localization' => 'en',
            'zoneId' => '[1]',
            'latitude' => '24.7136',
            'longitude' => '46.6753',
        ];

        return [
            [
                'name' => 'GET /api/v1/app-init',
                'method' => 'GET',
                'path' => '/api/v1/app-init',
                'headers' => $baseHeaders,
                'query' => [],
                'auth' => false,
            ],
            [
                'name' => 'GET /api/v2/home-unified (light)',
                'method' => 'GET',
                'path' => '/api/v2/home-unified',
                'headers' => array_merge($baseHeaders, ['moduleId' => '3']),
                'query' => ['module_id' => 3, 'include' => 'banners,offers'],
                'auth' => false,
            ],
            [
                'name' => 'GET /api/v2/home-unified (full)',
                'method' => 'GET',
                'path' => '/api/v2/home-unified',
                'headers' => array_merge($baseHeaders, ['moduleId' => '3']),
                'query' => ['module_id' => 3, 'include' => 'banners,offers,campaigns,categories,brands,popular_stores,stores'],
                'auth' => false,
            ],
            [
                'name' => 'GET /api/v1/customer/info',
                'method' => 'GET',
                'path' => '/api/v1/customer/info',
                'headers' => $baseHeaders,
                'query' => [],
                'auth' => true,
            ],
            [
                'name' => 'GET /api/v1/customer/notifications',
                'method' => 'GET',
                'path' => '/api/v1/customer/notifications',
                'headers' => array_merge($baseHeaders, ['X-Zone-Id' => '1']),
                'query' => [],
                'auth' => true,
            ],
        ];
    }

    private function runBenchmark(array $config): void
    {
        $name = $config['name'];
        $this->line("Benchmark: {$name}");
        $this->line(str_repeat('-', 60));

        $times = [];
        $sizes = [];
        $queriesList = [];
        $statusCodes = [];
        $etag304 = null;

        for ($i = 0; $i < $this->iterations; $i++) {
            $url = $config['path'];
            if (!empty($config['query'])) {
                $url .= '?' . http_build_query($config['query']);
            }

            $request = Request::create($url, $config['method']);
            $headers = $config['headers'];
            if ($config['auth'] && $this->bearerToken) {
                $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
            }
            foreach ($headers as $key => $value) {
                $request->headers->set($key, $value);
                $request->server->set('HTTP_' . strtoupper(str_replace('-', '_', $key)), $value);
            }

            DB::flushQueryLog();
            DB::enableQueryLog();
            $start = microtime(true);

            try {
                $response = app()->handle($request);
                $elapsed = (microtime(true) - $start) * 1000;
                $body = $response->getContent();
                $size = $body === false ? 0 : strlen($body);
                $queries = DB::getQueryLog();
                $code = $response->getStatusCode();

                $times[] = round($elapsed, 2);
                $sizes[] = $size;
                $queriesList[] = count($queries);
                $statusCodes[] = $code;

                if ($this->checkEtag && $i === 0 && $code === 200) {
                    $etag = $response->headers->get('ETag');
                    if ($etag) {
                        $req2 = Request::create($url, $config['method']);
                        $headers2 = $config['headers'];
                        if ($config['auth'] && $this->bearerToken) {
                            $headers2['Authorization'] = 'Bearer ' . $this->bearerToken;
                        }
                        foreach ($headers2 as $k => $v) {
                            $req2->headers->set($k, $v);
                            $req2->server->set('HTTP_' . strtoupper(str_replace('-', '_', $k)), $v);
                        }
                        $req2->headers->set('If-None-Match', $etag);
                        $req2->server->set('HTTP_IF_NONE_MATCH', $etag);
                        $res2 = app()->handle($req2);
                        $etag304 = $res2->getStatusCode() === 304 && strlen($res2->getContent() ?: '') === 0;
                    }
                }
            } catch (\Throwable $e) {
                $this->error('  Error: ' . $e->getMessage());
                $times[] = 0;
                $sizes[] = 0;
                $queriesList[] = 0;
                $statusCodes[] = 500;
            }

            DB::flushQueryLog();
            DB::disableQueryLog();
        }

        $success = array_filter($statusCodes, fn ($c) => $c === 200);
        $successRate = count($success) / max(1, count($statusCodes)) * 100;
        $avgTime = count($times) ? array_sum($times) / count($times) : 0;
        $p50 = $this->percentile($times, 50);
        $p95 = $this->percentile($times, 95);
        $avgSize = count($sizes) ? array_sum($sizes) / count($sizes) : 0;
        $maxSize = count($sizes) ? max($sizes) : 0;
        $avgQueries = count($queriesList) ? array_sum($queriesList) / count($queriesList) : 0;
        $maxQueries = count($queriesList) ? max($queriesList) : 0;

        $this->results[$name] = [
            'skipped' => false,
            'success_rate' => round($successRate, 1),
            'avg_time_ms' => round($avgTime, 2),
            'p50_ms' => round($p50, 2),
            'p95_ms' => round($p95, 2),
            'min_time_ms' => count($times) ? round(min($times), 2) : 0,
            'max_time_ms' => count($times) ? round(max($times), 2) : 0,
            'avg_payload_bytes' => (int) $avgSize,
            'avg_payload_kb' => round($avgSize / 1024, 2),
            'max_payload_bytes' => $maxSize,
            'max_payload_kb' => round($maxSize / 1024, 2),
            'avg_queries' => round($avgQueries, 1),
            'max_queries' => $maxQueries,
            'etag_304_ok' => $etag304,
        ];

        $this->line('  Success: ' . round($successRate, 1) . '%');
        $this->line('  Response time (ms): avg=' . round($avgTime, 2) . ' p50=' . round($p50, 2) . ' p95=' . round($p95, 2) . ' min=' . (count($times) ? min($times) : 0) . ' max=' . (count($times) ? max($times) : 0));
        $this->line('  Payload: avg=' . round($avgSize / 1024, 2) . ' KB  max=' . round($maxSize / 1024, 2) . ' KB');
        $this->line('  Queries: avg=' . round($avgQueries, 1) . ' max=' . $maxQueries);
        if ($etag304 !== null) {
            $this->line('  ETag/304: ' . ($etag304 ? 'OK' : 'FAIL'));
        }
        $this->newLine();
    }

    private function percentile(array $sorted, float $p): float
    {
        if (empty($sorted)) {
            return 0;
        }
        $copy = $sorted;
        sort($copy);
        $idx = ($p / 100) * (count($copy) - 1);
        $lo = (int) floor($idx);
        $hi = (int) ceil($idx);
        if ($lo === $hi) {
            return $copy[$lo];
        }
        return $copy[$lo] + ($idx - $lo) * ($copy[$hi] - $copy[$lo]);
    }

    private function printSummaryTable(): void
    {
        $this->info('Summary');
        $this->line(str_repeat('=', 80));

        $rows = [];
        foreach ($this->results as $name => $r) {
            if (!empty($r['skipped'])) {
                $rows[] = [$name, 'SKIP', '-', '-', '-', '-', $r['reason'] ?? 'no auth'];
                continue;
            }
            $rows[] = [
                $name,
                $r['success_rate'] . '%',
                $r['avg_time_ms'] . ' ms',
                $r['p95_ms'] . ' ms',
                $r['avg_payload_kb'] . ' KB',
                $r['avg_queries'],
                $r['etag_304_ok'] === null ? '-' : ($r['etag_304_ok'] ? 'OK' : 'FAIL'),
            ];
        }

        $this->table(
            ['Endpoint', 'Success', 'Avg time', 'P95 time', 'Payload (avg KB)', 'Queries (avg)', 'ETag/304'],
            $rows
        );
    }

    private function writeReport(): void
    {
        $dir = dirname($this->reportPath);
        if ($dir && !is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $md = "# Splash & Home flow – benchmark report\n\n";
        $md .= "Generated: " . now()->toIso8601String() . "\n\n";
        $md .= "Iterations per endpoint: {$this->iterations}. ETag/304 check: " . ($this->checkEtag ? 'yes' : 'no') . "\n\n";
        $md .= "## Summary\n\n";
        $md .= "| Endpoint | Success | Avg time (ms) | P95 (ms) | Payload avg (KB) | Payload max (KB) | Queries avg | Queries max | ETag/304 |\n";
        $md .= "|----------|---------|---------------|----------|------------------|------------------|-------------|-------------|----------|\n";

        foreach ($this->results as $name => $r) {
            if (!empty($r['skipped'])) {
                $md .= "| {$name} | SKIP | - | - | - | - | - | - | " . ($r['reason'] ?? '') . " |\n";
                continue;
            }
            $etag = $r['etag_304_ok'] === null ? '-' : ($r['etag_304_ok'] ? 'OK' : 'FAIL');
            $md .= sprintf(
                "| %s | %s%% | %s | %s | %s | %s | %s | %s | %s |\n",
                $name,
                $r['success_rate'],
                $r['avg_time_ms'],
                $r['p95_ms'],
                $r['avg_payload_kb'],
                $r['max_payload_kb'],
                $r['avg_queries'],
                $r['max_queries'],
                $etag
            );
        }

        $md .= "\n## Response shape / headers\n\n";
        $md .= "- **app-init**: Expect top-level `config`, `modules`, `user_zone_id`, `zones`, `business_settings`. Headers: ETag.\n";
        $md .= "- **home-unified**: Expect `success`, `data` (banners, campaigns, categories, popular_stores, stores, brands, offers). Headers: ETag, X-Response-Size, X-Cache-Status, X-Response-Time.\n";
        $md .= "- **customer/info**: Expect user object. Headers: ETag.\n";
        $md .= "- **customer/notifications**: Expect array of notifications. No ETag in current client impl.\n";

        $md .= "\n## Splash total payload (approx)\n\n";
        $appInit = $this->results['GET /api/v1/app-init'] ?? null;
        $homeLight = $this->results['GET /api/v2/home-unified (light)'] ?? null;
        $total = 0;
        if ($appInit && empty($appInit['skipped'])) {
            $total += $appInit['avg_payload_bytes'];
        }
        if ($homeLight && empty($homeLight['skipped'])) {
            $total += $homeLight['avg_payload_bytes'];
        }
        $md .= "app-init + home-unified (light) ≈ " . round($total / 1024, 2) . " KB. Target: splash total < 500 KB.\n";

        file_put_contents($this->reportPath, $md);
        $this->info('Report written to: ' . $this->reportPath);
    }
}
