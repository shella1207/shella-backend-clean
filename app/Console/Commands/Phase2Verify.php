<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Jobs\SendOrderNotificationJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Phase2Verify Command
 * 
 * Aziz (24yo dev): Verification command to test Phase 2 async refactoring 🔍
 * Tests that SendOrderNotificationJob works correctly and OrderController is properly refactored.
 */
class Phase2Verify extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'phase2:verify';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify Phase 2 async refactoring: OrderController job dispatch and queue configuration';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🔍 Phase 2 Verification: Async Job Stability Test');
        $this->newLine();

        $results = [
            'test1' => $this->test1_StaticCodeAnalysis(),
            'test2' => $this->test2_DryRun(),
            'test3' => $this->test3_QueueConfiguration(),
        ];

        $this->newLine();
        $this->info('📊 Test Results Summary:');
        $this->newLine();

        $passed = 0;
        $failed = 0;
        $warnings = 0;

        foreach ($results as $testName => $result) {
            $status = $result['status'];
            $message = $result['message'];

            if ($status === 'PASS') {
                $this->line("  ✅ {$testName}: {$message}");
                $passed++;
            } elseif ($status === 'FAIL') {
                $this->error("  ❌ {$testName}: {$message}");
                $failed++;
            } elseif ($status === 'WARN') {
                $this->warn("  ⚠️  {$testName}: {$message}");
                $warnings++;
            }
        }

        $this->newLine();
        $this->info("Total: {$passed} passed, {$failed} failed, {$warnings} warnings");

        if ($failed > 0) {
            $this->error('❌ Verification FAILED - Some tests did not pass!');
            return Command::FAILURE;
        }

        if ($warnings > 0) {
            $this->warn('⚠️  Verification passed with warnings');
            return Command::SUCCESS;
        }

        $this->info('✅ All tests PASSED! Phase 2 refactoring is verified.');
        return Command::SUCCESS;
    }

    /**
     * TEST 1: Static Code Analysis
     * Check if OrderController uses SendOrderNotificationJob::dispatch with afterCommit()
     */
    private function test1_StaticCodeAnalysis()
    {
        $this->info('🧪 TEST 1: Static Code Analysis');
        
        $controllerPath = app_path('Http/Controllers/Api/V1/OrderController.php');
        
        if (!File::exists($controllerPath)) {
            return [
                'status' => 'FAIL',
                'message' => 'OrderController.php not found'
            ];
        }

        $content = File::get($controllerPath);
        
        // Check for job dispatch with afterCommit
        $hasJobDispatch = strpos($content, 'SendOrderNotificationJob::dispatch') !== false;
        $hasAfterCommit = strpos($content, '->afterCommit()') !== false;
        
        // Check for old blocking call in place_order method
        // We need to check specifically in the place_order method context
        $placeOrderMethod = $this->extractMethod($content, 'place_order');
        
        if (!$placeOrderMethod) {
            return [
                'status' => 'FAIL',
                'message' => 'place_order method not found'
            ];
        }
        
        $hasOldCall = strpos($placeOrderMethod, '$this->sendOrderNotfication($order)') !== false;
        
        if ($hasOldCall) {
            return [
                'status' => 'FAIL',
                'message' => 'Old blocking call $this->sendOrderNotfication() still found in place_order method'
            ];
        }
        
        if (!$hasJobDispatch) {
            return [
                'status' => 'FAIL',
                'message' => 'SendOrderNotificationJob::dispatch not found in OrderController'
            ];
        }
        
        if (!$hasAfterCommit) {
            return [
                'status' => 'FAIL',
                'message' => '->afterCommit() not found - job may run before transaction commits!'
            ];
        }
        
        // Check if both are in place_order method
        $hasJobInPlaceOrder = strpos($placeOrderMethod, 'SendOrderNotificationJob::dispatch') !== false;
        $hasAfterCommitInPlaceOrder = strpos($placeOrderMethod, '->afterCommit()') !== false;
        
        if (!$hasJobInPlaceOrder || !$hasAfterCommitInPlaceOrder) {
            return [
                'status' => 'WARN',
                'message' => 'Job dispatch found but may not be in place_order method - verify manually'
            ];
        }
        
        return [
            'status' => 'PASS',
            'message' => 'OrderController uses SendOrderNotificationJob::dispatch()->afterCommit() correctly'
        ];
    }

    /**
     * TEST 2: Dry Run - Job Logic Stress Test
     * Dispatch job synchronously with a real order to test handle() method
     */
    private function test2_DryRun()
    {
        $this->info('🧪 TEST 2: Dry Run (Job Logic Stress Test)');
        
        $order = Order::latest()->first();
        
        if (!$order) {
            return [
                'status' => 'WARN',
                'message' => 'No orders found in database - skipping dry run test'
            ];
        }
        
        $this->line("  Using Order ID: {$order->id}");
        
        try {
            // Dispatch synchronously to force immediate execution
            // This tests if handle() method crashes when loading relationships
            SendOrderNotificationJob::dispatchSync($order);
            
            return [
                'status' => 'PASS',
                'message' => "Job executed successfully with Order #{$order->id} (relationships loaded correctly)"
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'FAIL',
                'message' => "Job crashed: {$e->getMessage()} (File: {$e->getFile()}, Line: {$e->getLine()})"
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'FAIL',
                'message' => "Job crashed with Throwable: {$e->getMessage()} (File: {$e->getFile()}, Line: {$e->getLine()})"
            ];
        }
    }

    /**
     * TEST 3: Queue Configuration Check
     * Verify queue is using redis, not sync
     */
    private function test3_QueueConfiguration()
    {
        $this->info('🧪 TEST 3: Queue Configuration Check');
        
        $queueConnection = config('queue.default');
        $envQueueConnection = env('QUEUE_CONNECTION');
        
        // Use env if available, otherwise use config
        $activeConnection = $envQueueConnection ?: $queueConnection;
        
        $this->line("  Queue Connection: {$activeConnection}");
        
        if ($activeConnection === 'sync') {
            return [
                'status' => 'FAIL',
                'message' => "Queue is set to 'sync' - jobs will still block! Change QUEUE_CONNECTION to 'redis' in .env"
            ];
        }
        
        if ($activeConnection === 'redis') {
            return [
                'status' => 'PASS',
                'message' => "Queue is correctly configured to use 'redis' - jobs will run asynchronously"
            ];
        }
        
        return [
            'status' => 'WARN',
            'message' => "Queue connection is '{$activeConnection}' - verify this is correct for async processing"
        ];
    }

    /**
     * Extract a specific method from PHP file content
     * Simplified approach: find method start and extract reasonable chunk
     */
    private function extractMethod($content, $methodName)
    {
        // Find the method declaration - match with Request parameter
        $pattern = '/function\s+' . preg_quote($methodName) . '\s*\([^)]*\)\s*\{/';
        
        if (!preg_match($pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        
        $startPos = $matches[0][1];
        
        // Extract a large chunk (50KB should cover most methods)
        // We'll search within this chunk for our patterns
        $chunk = substr($content, $startPos, 50000);
        
        // Find the next method declaration after this one (if any) to limit scope
        $nextMethodPattern = '/\n\s*(public|private|protected)\s+function\s+\w+\s*\(/';
        if (preg_match($nextMethodPattern, $chunk, $nextMatches, PREG_OFFSET_CAPTURE, 1000)) {
            // Limit to before next method
            $chunk = substr($chunk, 0, $nextMatches[0][1]);
        }
        
        return $chunk;
    }
}

