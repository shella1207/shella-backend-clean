<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Controllers\Api\V1\SearchController;
use App\Models\Item;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class Phase4Verify extends Command
{
    protected $signature = 'phase4:verify {--verbose-output : Print extra details for debugging}';

    protected $description = 'Phase 4 verification: infrastructure & search proof.';

    public function handle(): int
    {
        $results = [];

        $results[] = $this->test1SchemaForensicsIndexCheck();
        $results[] = $this->test2SearchWildcardTest();
        $results[] = $this->test3LiveWorkerProbe();

        $failed = array_values(array_filter($results, static fn ($r) => $r['status'] !== 'PASS'));

        $this->newLine();
        $this->line('============================');
        $this->line('PHASE 4 VERIFICATION SUMMARY');
        $this->line('============================');

        foreach ($results as $r) {
            $prefix = $r['status'] === 'PASS' ? '<info>[PASS]</info>' : '<error>[FAIL]</error>';
            $this->line($prefix . ' ' . $r['name']);

            if (!empty($r['details'])) {
                foreach ((array) $r['details'] as $d) {
                    $this->line('  - ' . $d);
                }
            }
        }

        $this->newLine();

        if (count($failed) > 0) {
            $this->error('Phase 4 verification FAILED.');
            return self::FAILURE;
        }

        $this->info('Phase 4 verification PASSED.');
        return self::SUCCESS;
    }

    /**
     * aziz: CSI: MySQL edition 🕵️‍♂️ — if the index is missing, we cooked nothing.
     */
    private function test1SchemaForensicsIndexCheck(): array
    {
        $name = 'TEST 1: Schema Forensics (The Index Check)';

        try {
            $rows = DB::select("SHOW INDEX FROM items WHERE Key_name = 'idx_items_name_desc'");

            if (!is_array($rows) || count($rows) === 0) {
                return [
                    'name' => $name,
                    'status' => 'FAIL',
                    'details' => ['idx_items_name_desc not found (migration may not have run on this DB).'],
                ];
            }

            $details = [];
            if ($this->option('verbose-output')) {
                $first = $rows[0] ?? null;
                if ($first) {
                    $details[] = 'Index row sample: ' . json_encode($first, JSON_UNESCAPED_UNICODE);
                }
            } else {
                $details[] = 'idx_items_name_desc exists.';
            }

            return [
                'name' => $name,
                'status' => 'PASS',
                'details' => $details,
            ];
        } catch (Throwable $e) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => [$this->option('verbose-output') ? $e->getMessage() : 'Exception while checking index.'],
            ];
        }
    }

    /**
     * aziz: wildcard check 🐔✨ — we search "Chic" and expect "Chicken Burger" energy.
     */
    private function test2SearchWildcardTest(): array
    {
        $name = 'TEST 2: Search Engine "Wildcard" Test (Functional)';

        try {
            $item = Item::active()->with('store')->inRandomOrder()->first();

            if (!$item) {
                $item = Item::query()->withoutGlobalScopes()->with('store')->where('status', 1)->inRandomOrder()->first();
            }

            if (!$item) {
                return [
                    'name' => $name,
                    'status' => 'FAIL',
                    'details' => ['No active item found to test search against.'],
                ];
            }

            $itemName = (string) ($item->name ?? '');
            $needle = mb_substr($itemName, 0, 4);
            if (mb_strlen($needle) < 2) {
                return [
                    'name' => $name,
                    'status' => 'FAIL',
                    'details' => ["Item name too short for wildcard test (item_id={$item->id})."],
                ];
            }

            $zoneId = null;
            if ($item->store && isset($item->store->zone_id)) {
                $zoneId = json_encode([(int) $item->store->zone_id]);
            }

            if (!$zoneId) {
                return [
                    'name' => $name,
                    'status' => 'FAIL',
                    'details' => ["Item store/zone_id not available for zone-scoped search (item_id={$item->id})."],
                ];
            }

            $request = Request::create('/api/v1/items/search', 'GET', [
                'name' => $needle,
                'limit' => 50,
                'offset' => 1,
            ]);
            $request->headers->set('zoneId', $zoneId);

            $controller = app(SearchController::class);
            $response = $controller->get_searched_products($request);

            $payload = method_exists($response, 'getData') ? (array) $response->getData(true) : [];
            $products = $payload['products'] ?? [];

            $found = false;
            foreach ((array) $products as $p) {
                $pid = is_array($p) ? ($p['id'] ?? null) : ($p->id ?? null);
                if ((int) $pid === (int) $item->id) {
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $details = [
                    "Search needle='{$needle}' did not return original item_id={$item->id}.",
                ];

                if ($this->option('verbose-output')) {
                    $details[] = 'Item name: ' . $itemName;
                    $details[] = 'Response total_size: ' . (string) ($payload['total_size'] ?? 'n/a');
                    $details[] = 'Returned IDs (first 20): ' . implode(',', array_slice(array_map(static function ($p) {
                        return (string) (is_array($p) ? ($p['id'] ?? '?') : ($p->id ?? '?'));
                    }, (array) $products), 0, 20));
                }

                return [
                    'name' => $name,
                    'status' => 'FAIL',
                    'details' => $details,
                ];
            }

            return [
                'name' => $name,
                'status' => 'PASS',
                'details' => ["Wildcard search OK: '{$needle}' matched item_id={$item->id} (name='{$itemName}')."],
            ];
        } catch (Throwable $e) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => [$this->option('verbose-output') ? $e->getMessage() : 'Exception while running wildcard search test.'],
            ];
        }
    }

    /**
     * aziz: worker heartbeat 💓 — if cache doesn’t update, supervisor is trolling us.
     */
    private function test3LiveWorkerProbe(): array
    {
        $name = 'TEST 3: The "Live Worker" Probe (Queue Latency)';

        try {
            $uuid = (string) Str::uuid();

            dispatch(function () use ($uuid) {
                Cache::put('p4_worker_test', $uuid, 10);
            })->onConnection('redis')->onQueue('default');

            sleep(2);

            $value = Cache::get('p4_worker_test');

            if ((string) $value !== $uuid) {
                $details = [
                    'Queue worker probe failed: cache value mismatch or empty.',
                ];

                if ($this->option('verbose-output')) {
                    $details[] = 'Expected UUID: ' . $uuid;
                    $details[] = 'Cache value: ' . var_export($value, true);
                }

                return [
                    'name' => $name,
                    'status' => 'FAIL',
                    'details' => $details,
                ];
            }

            return [
                'name' => $name,
                'status' => 'PASS',
                'details' => ['Queue worker processed the job and updated cache within 2 seconds.'],
            ];
        } catch (Throwable $e) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => [$this->option('verbose-output') ? $e->getMessage() : 'Exception while running worker probe.'],
            ];
        }
    }
}
