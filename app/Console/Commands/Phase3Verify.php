<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\V1\CartController;
use App\Models\Cart;
use App\Models\Item;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class Phase3Verify extends Command
{
    protected $signature = 'phase3:verify {--verbose-output : Print extra details for static checks}';

    protected $description = 'Phase 3 verification: security & integrity proof.';

    public function handle(): int
    {
        $results = [];

        $results[] = $this->test1AtomicWalletCheck();
        $results[] = $this->test2InventoryLockCheck();
        $results[] = $this->test3OutOfStockLogic();

        $failed = array_values(array_filter($results, fn ($r) => $r['status'] !== 'PASS'));

        $this->newLine();
        $this->line('============================');
        $this->line('PHASE 3 VERIFICATION SUMMARY');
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
            $this->error('Phase 3 verification FAILED.');
            return self::FAILURE;
        }

        $this->info('Phase 3 verification PASSED.');
        return self::SUCCESS;
    }

    private function test1AtomicWalletCheck(): array
    {
        $name = 'TEST 1: Atomic Wallet Check (Static Analysis)';

        $targets = [
            app_path('Http/Controllers/Api/V1/OrderController.php'),
            app_path('Http/Controllers/Api/V1/WalletController.php'),
        ];

        $mustHave = [
            '$user->decrement(\'wallet_balance\'',
            '$user->increment(\'wallet_balance\'',
        ];

        $unsafePatterns = [
            // Explicitly detect the classic unsafe pattern: modify property + save.
            '/\\$user\\s*->\\s*wallet_balance\\s*-\\=\\s*[^;]+;\\s*\\$user\\s*->\\s*save\\s*\\(\\s*\\)\\s*;/s',
            '/\\$user\\s*->\\s*wallet_balance\\s*\\+\\=\\s*[^;]+;\\s*\\$user\\s*->\\s*save\\s*\\(\\s*\\)\\s*;/s',
        ];

        $missing = [];
        $unsafeHits = [];
        $missingFiles = [];

        foreach ($targets as $path) {
            if (!is_file($path)) {
                $missingFiles[] = $path;
                continue;
            }

            $content = (string) file_get_contents($path);

            foreach ($unsafePatterns as $p) {
                if (preg_match($p, $content)) {
                    $unsafeHits[] = basename($path) . " matches unsafe pattern: {$p}";
                }
            }
        }

        // Pass condition is based on the presence of the atomic ops in the specified controllers.
        // We check across both files combined.
        $combined = '';
        foreach ($targets as $path) {
            if (is_file($path)) {
                $combined .= (string) file_get_contents($path) . "\n";
            }
        }

        foreach ($mustHave as $needle) {
            if (strpos($combined, $needle) === false) {
                $missing[] = "Missing required substring: {$needle}";
            }
        }

        if (count($missingFiles) > 0) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => array_map(fn ($p) => "Missing file: {$p}", $missingFiles),
            ];
        }

        if (count($unsafeHits) > 0) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => $this->option('verbose-output') ? $unsafeHits : ['Unsafe wallet update pattern detected.'],
            ];
        }

        if (count($missing) > 0) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => $this->option('verbose-output') ? $missing : ['Atomic increment/decrement calls not found as required.'],
            ];
        }

        return [
            'name' => $name,
            'status' => 'PASS',
            'details' => ['Atomic wallet balance updates detected; unsafe patterns not detected in target files.'],
        ];
    }

    private function test2InventoryLockCheck(): array
    {
        $name = 'TEST 2: Inventory Lock Check (Static Analysis)';

        $path = app_path('Http/Controllers/Api/V1/CartController.php');
        if (!is_file($path)) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => ["Missing file: {$path}"],
            ];
        }

        $content = (string) file_get_contents($path);

        $hasTransaction = strpos($content, 'DB::transaction') !== false;
        $hasLock = strpos($content, 'lockForUpdate()') !== false;

        if (!$hasTransaction || !$hasLock) {
            $details = [];
            if (!$hasTransaction) {
                $details[] = 'Missing DB::transaction wrapper.';
            }
            if (!$hasLock) {
                $details[] = 'Missing lockForUpdate() usage.';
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
            'details' => ['DB::transaction and lockForUpdate() detected in CartController.'],
        ];
    }

    private function test3OutOfStockLogic(): array
    {
        $name = 'TEST 3: The "Out of Stock" Logic Test (Functional)';

        $user = User::find(431);
        if (!$user) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => ['User 431 not found.'],
            ];
        }

        if ((string) $user->phone !== '+966599966674') {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => ["User 431 phone mismatch. Expected +966599966674, got {$user->phone}"],
            ];
        }

        $item = Item::query()->whereNotNull('stock')->inRandomOrder()->first();
        if (!$item) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => ['No Item found in DB with non-null stock.'],
            ];
        }

        $originalStock = $item->stock;

        // We'll also snapshot any existing cart row for this user+item to ensure we didn't add anything.
        $existingCount = Cart::query()
            ->where('user_id', $user->id)
            ->where('is_guest', 0)
            ->where('item_id', $item->id)
            ->count();

        $caught = null;
        $stockSetOk = false;

        try {
            DB::table('items')->where('id', $item->id)->update(['stock' => 0]);

            $freshStock = DB::table('items')->where('id', $item->id)->value('stock');
            $stockSetOk = ((string) $freshStock === '0');
            if (!$stockSetOk) {
                throw new \RuntimeException('Failed to force stock to 0 for functional test.');
            }

            $request = Request::create('/api/v1/cart/add-to-cart', 'POST', [
                'guest_id' => null,
                'item_id' => $item->id,
                'model' => 'Item',
                'price' => (float) ($item->discounted_price ?? $item->price ?? 1),
                'quantity' => 1,
                'variation' => [],
                'add_on_ids' => [],
                'add_on_qtys' => [],
            ]);
            $request->headers->set('moduleId', '3');
            // CartController uses $request->user (property), not $request->user() in multiple places.
            // We must set the property to the authenticated User object to accurately simulate the API request.
            $request->user = $user;

            $controller = app(CartController::class);
            $controller->add_to_cart($request);

        } catch (Throwable $e) {
            $caught = $e;

        } finally {
            DB::table('items')->where('id', $item->id)->update(['stock' => $originalStock]);
        }

        $afterCount = Cart::query()
            ->where('user_id', $user->id)
            ->where('is_guest', 0)
            ->where('item_id', $item->id)
            ->count();

        if (!$caught) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => [
                    'No exception was thrown when stock was forced to 0.',
                    $stockSetOk ? 'Verified DB stock was set to 0.' : 'Could not verify DB stock was set to 0.',
                    "Cart rows before: {$existingCount}, after: {$afterCount}",
                ],
            ];
        }

        // Ensure nothing got added.
        if ($afterCount > $existingCount) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => [
                    'Exception was thrown but cart row count increased (item may have been added).',
                    "Cart rows before: {$existingCount}, after: {$afterCount}",
                    'Exception: ' . $caught->getMessage(),
                ],
            ];
        }

        $msg = (string) $caught->getMessage();
        if (stripos($msg, 'out of stock') === false && stripos($msg, 'نفذت') === false && stripos($msg, 'غير متوفر') === false) {
            return [
                'name' => $name,
                'status' => 'FAIL',
                'details' => [
                    'An exception was thrown, but it was not an "Out of Stock" exception.',
                    'Exception: ' . $msg,
                ],
            ];
        }

        return [
            'name' => $name,
            'status' => 'PASS',
            'details' => [
                'Exception caught as expected: ' . $msg,
                "Item tested: ID {$item->id}",
            ],
        ];
    }
}
