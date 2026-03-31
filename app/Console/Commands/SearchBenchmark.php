<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchBenchmark extends Command
{
    protected $signature = 'benchmark:search
                            {--iterations=5 : Number of requests per endpoint}
                            {--output=search : Output directory under project root (e.g. search)}
                            {--with-queries : Save sample query log for first run of each endpoint}';

    protected $description = 'Benchmark search endpoints: response time, payload size, query count, response shape';

    private int $iterations = 5;

    private string $outputDir = 'search';

    private bool $withQueries = false;

    private array $results = [];

    private ?string $bearerToken = null;

    public function handle(): int
    {
        $this->iterations = (int) $this->option('iterations');
        $this->outputDir = trim($this->option('output') ?: 'search');
        $this->withQueries = (bool) $this->option('with-queries');

        $base = base_path($this->outputDir);
        if (!is_dir($base)) {
            mkdir($base, 0755, true);
        }

        $user = User::first();
        if ($user) {
            try {
                $token = $user->createToken('SearchBenchmark');
                $this->bearerToken = $token->accessToken;
            } catch (\Throwable $e) {
                $this->warn('Could not create auth token: ' . $e->getMessage());
            }
        } else {
            $this->warn('No User in DB: suggested-items will be skipped.');
        }

        $this->info('Search endpoints benchmark (response time, payload size, queries, response shape)');
        $this->line(str_repeat('=', 80));
        $this->newLine();

        $endpoints = $this->endpointConfigs();

        foreach ($endpoints as $config) {
            if (!empty($config['auth']) && !$this->bearerToken) {
                $this->results[$config['name']] = ['skipped' => true, 'reason' => 'no auth'];
                $this->warn("Skipped {$config['name']} (no Bearer token)");
                continue;
            }
            $this->runBenchmark($config);
        }

        $this->printSummaryTable();

        $jsonPath = $base . DIRECTORY_SEPARATOR . 'benchmark_results.json';
        $this->writeJson($jsonPath);
        $this->info('JSON: ' . $jsonPath);

        $reportPath = $base . DIRECTORY_SEPARATOR . 'BENCHMARK_REPORT.md';
        $this->writeReport($reportPath);
        $this->info('Report: ' . $reportPath);

        return Command::SUCCESS;
    }

    private function endpointConfigs(): array
    {
        $baseHeaders = [
            'Content-Type' => 'application/json; charset=UTF-8',
            'X-localization' => 'en',
            'zoneId' => '[1]',
            'moduleId' => '3',
            'latitude' => '24.7136',
            'longitude' => '46.6753',
        ];

        return [
            [
                'name' => 'GET /api/v1/items/item-or-store-search (typeahead)',
                'method' => 'GET',
                'path' => '/api/v1/items/item-or-store-search',
                'headers' => $baseHeaders,
                'query' => ['name' => 'chicken'],
                'auth' => false,
            ],
            [
                'name' => 'GET /api/v1/items/search (main items)',
                'method' => 'GET',
                'path' => '/api/v1/items/search',
                'headers' => $baseHeaders,
                'query' => ['name' => 'pizza', 'offset' => 1, 'limit' => 50],
                'auth' => false,
            ],
            [
                'name' => 'GET /api/v1/stores/search (main stores)',
                'method' => 'GET',
                'path' => '/api/v1/stores/search',
                'headers' => $baseHeaders,
                'query' => ['name' => 'restaurant', 'offset' => 1, 'limit' => 50],
                'auth' => false,
            ],
            [
                'name' => 'POST /api/v1/items/new-search (filtered)',
                'method' => 'POST',
                'path' => '/api/v1/items/new-search',
                'headers' => $baseHeaders,
                'query' => [],
                'body' => [
                    'name' => 'pizza',
                    'product_arrangement' => 'ascending',
                    'id_category' => '',
                    'id_stores' => '',
                    'min_price' => '0',
                    'max_price' => '100',
                    'discount' => '1',
                ],
                'auth' => false,
            ],
            [
                'name' => 'GET /api/v1/categories/popular',
                'method' => 'GET',
                'path' => '/api/v1/categories/popular',
                'headers' => $baseHeaders,
                'query' => [],
                'auth' => false,
            ],
            [
                'name' => 'GET /api/v1/categories/popular?trending=true&hours=24',
                'method' => 'GET',
                'path' => '/api/v1/categories/popular',
                'headers' => $baseHeaders,
                'query' => ['trending' => 'true', 'hours' => 24],
                'auth' => false,
            ],
            [
                'name' => 'GET /api/v1/customer/suggested-items',
                'method' => 'GET',
                'path' => '/api/v1/customer/suggested-items',
                'headers' => $baseHeaders,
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
        $responseShape = null;
        $sampleQueries = null;

        for ($i = 0; $i < $this->iterations; $i++) {
            $url = $config['path'];
            if (!empty($config['query'])) {
                $url .= '?' . http_build_query($config['query']);
            }

            if ($config['method'] === 'POST') {
                $body = $config['body'] ?? [];
                $request = Request::create($url, $config['method'], [], [], [], [], json_encode($body));
                $request->headers->set('Content-Type', 'application/json');
                $request->server->set('HTTP_CONTENT_TYPE', 'application/json');
            } else {
                $request = Request::create($url, $config['method']);
            }

            $headers = $config['headers'];
            if (!empty($config['auth']) && $this->bearerToken) {
                $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
            }
            foreach ($headers as $key => $value) {
                $request->headers->set($key, $value);
                $request->server->set('HTTP_' . strtoupper(str_replace(['-', ' '], '_', $key)), $value);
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

                if ($i === 0 && $code === 200) {
                    $responseShape = $this->inferResponseShape($body);
                    if ($this->withQueries && count($queries) > 0) {
                        $sampleQueries = array_slice(array_map(function ($q) {
                            return [
                                'sql' => $q['query'],
                                'bindings' => $q['bindings'] ?? [],
                                'time' => $q['time'] ?? null,
                            ];
                        }, $queries), 0, 20);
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
        $successRate = count($statusCodes) ? (count($success) / count($statusCodes)) * 100 : 0;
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
            'status_codes' => array_count_values($statusCodes),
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
            'response_shape' => $responseShape,
            'sample_queries' => $sampleQueries,
        ];

        $this->line('  Success: ' . round($successRate, 1) . '%  Status: ' . json_encode(array_count_values($statusCodes)));
        $this->line('  Response time (ms): avg=' . round($avgTime, 2) . ' p50=' . round($p50, 2) . ' p95=' . round($p95, 2) . ' min=' . (count($times) ? min($times) : 0) . ' max=' . (count($times) ? max($times) : 0));
        $this->line('  Payload: avg=' . round($avgSize / 1024, 2) . ' KB  max=' . round($maxSize / 1024, 2) . ' KB');
        $this->line('  Queries: avg=' . round($avgQueries, 1) . ' max=' . $maxQueries);
        if ($responseShape) {
            $this->line('  Response shape: ' . json_encode($responseShape));
        }
        $this->newLine();
    }

    private function inferResponseShape(?string $body): ?array
    {
        if ($body === null || $body === '') {
            return null;
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return ['raw' => 'non-json'];
        }
        $shape = ['keys' => array_keys($decoded)];
        if (isset($decoded['items']) && is_array($decoded['items'])) {
            $shape['items_count'] = count($decoded['items']);
        }
        if (isset($decoded['stores']) && is_array($decoded['stores'])) {
            $shape['stores_count'] = count($decoded['stores']);
        }
        if (isset($decoded['products']) && is_array($decoded['products'])) {
            $shape['products_count'] = count($decoded['products']);
        }
        if (isset($decoded['total_size'])) {
            $shape['total_size'] = $decoded['total_size'];
        }
        if (isset($decoded['errors']) && is_array($decoded['errors'])) {
            $shape['errors_count'] = count($decoded['errors']);
        }
        if (array_keys($decoded) === array_keys(array_values($decoded)) && is_array($decoded)) {
            $shape['array_length'] = count($decoded);
        }
        return $shape;
    }

    private function percentile(array $arr, float $p): float
    {
        if (empty($arr)) {
            return 0;
        }
        $copy = $arr;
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
                $r['max_queries'],
            ];
        }

        $this->table(
            ['Endpoint', 'Success', 'Avg time', 'P95 time', 'Payload (avg KB)', 'Queries avg', 'Queries max'],
            $rows
        );
    }

    private function writeJson(string $path): void
    {
        $export = [
            'generated_at' => now()->toIso8601String(),
            'iterations' => $this->iterations,
            'output_dir' => $this->outputDir,
            'results' => $this->results,
        ];
        foreach ($export['results'] as $k => $r) {
            if (!empty($r['sample_queries'])) {
                $export['results'][$k]['sample_queries'] = $r['sample_queries'];
            }
        }
        file_put_contents($path, json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function writeReport(string $path): void
    {
        $md = "# Search endpoints – benchmark report\n\n";
        $md .= "**Generated:** " . now()->toIso8601String() . "\n\n";
        $md .= "**Iterations per endpoint:** {$this->iterations}\n\n";
        $md .= "**Output dir:** `{$this->outputDir}/`\n\n";

        $md .= "## Summary table\n\n";
        $md .= "| Endpoint | Success | Avg time (ms) | P50 (ms) | P95 (ms) | Payload avg (KB) | Payload max (KB) | Queries avg | Queries max |\n";
        $md .= "|----------|---------|---------------|----------|----------|------------------|------------------|-------------|-------------|\n";

        foreach ($this->results as $name => $r) {
            if (!empty($r['skipped'])) {
                $md .= "| " . str_replace('|', '\|', $name) . " | SKIP | - | - | - | - | - | - | - |\n";
                continue;
            }
            $md .= sprintf(
                "| %s | %s%% | %s | %s | %s | %s | %s | %s | %s |\n",
                str_replace('|', '\|', $name),
                $r['success_rate'],
                $r['avg_time_ms'],
                $r['p50_ms'],
                $r['p95_ms'],
                $r['avg_payload_kb'],
                $r['max_payload_kb'],
                $r['avg_queries'],
                $r['max_queries']
            );
        }

        $md .= "\n## Response shape (first successful 200)\n\n";
        foreach ($this->results as $name => $r) {
            if (!empty($r['skipped']) || empty($r['response_shape'])) {
                continue;
            }
            $md .= "### " . str_replace('|', '\|', $name) . "\n\n";
            $md .= "```json\n" . json_encode($r['response_shape'], JSON_PRETTY_PRINT) . "\n```\n\n";
        }

        $md .= "\n## Request details\n\n";
        $md .= "- **Headers (all):** zoneId `[1]`, moduleId `3`, X-localization `en`, latitude/longitude (Riyadh).\n";
        $md .= "- **item-or-store-search:** GET, query `name=chicken`.\n";
        $md .= "- **items/search:** GET, query `name=pizza&offset=1&limit=50`.\n";
        $md .= "- **stores/search:** GET, query `name=restaurant&offset=1&limit=50`.\n";
        $md .= "- **items/new-search:** POST, body `name, product_arrangement, id_category, id_stores, min_price, max_price, discount` (route may 404 if not registered).\n";
        $md .= "- **categories/popular:** GET, no query.\n";
        $md .= "- **categories/popular?trending=true&hours=24:** GET.\n";
        $md .= "- **customer/suggested-items:** GET, auth required.\n";

        $md .= "\n## Targets (from Flutter spec)\n\n";
        $md .= "| Endpoint | Target (server) |\n";
        $md .= "|----------|------------------|\n";
        $md .= "| item-or-store-search | &lt; 100–150 ms |\n";
        $md .= "| items/search | &lt; 200–300 ms |\n";
        $md .= "| stores/search | &lt; 200–300 ms |\n";
        $md .= "| categories/popular | &lt; 150 ms |\n";
        $md .= "| categories/popular?trending=true | &lt; 200 ms |\n";
        $md .= "| customer/suggested-items | &lt; 200 ms |\n";

        file_put_contents($path, $md);
    }
}
