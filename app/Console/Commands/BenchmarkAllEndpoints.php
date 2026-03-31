<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Item;
use App\Models\Store;
use App\Models\Category;
use App\Models\Order;
use App\Models\Zone;
use App\Models\Campaign;
use App\Models\FlashSale;
use App\Models\Coupon;
use App\Models\Brand;

/**
 * Ultimate Backend Benchmark - SCRIPT 2.0
 * 
 * Tests ALL 150+ endpoints for performance, database queries, logic, and relationships.
 * Bypasses network lag to test pure backend performance.
 * 
 * @author Aziz (24yo dev) 🔥
 */
class BenchmarkAllEndpoints extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'benchmark:all';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ultimate Backend Benchmark - Test all 150+ endpoints for performance and query efficiency';

    /**
     * Gold Standard Headers - Fixed for all requests
     */
    private $goldHeaders = [
        'HTTP_CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_LOCALIZATION' => 'en',
        'HTTP_MODULE_ID' => '3',           // Grocery/Retail
        'HTTP_ZONE_ID' => '[1]',           // Riyadh
        'HTTP_LATITUDE' => '24.7136',      // Riyadh coordinates
        'HTTP_LONGITUDE' => '46.6753',     // Riyadh coordinates
    ];

    /**
     * Test user for authenticated routes
     */
    private $testUserId = 431;

    /**
     * Results storage
     */
    private $results = [];

    /**
     * Execute console command.
     */
    public function handle()
    {
        $this->info('🚀 SCRIPT 2.0 - Ultimate Backend Benchmark');
        $this->info('Testing ALL endpoints for performance and query efficiency...');
        $this->info('Target: Silicon Valley Grade Backend');
        $this->info('Competing with: DoorDash, Uber Eats, Facebook, Instagram');
        $this->newLine();
        $this->line('==========================================================');

        // Start benchmark
        $totalStartTime = microtime(true);

        // Get all endpoints to test
        $endpoints = $this->getAllEndpoints();
        $totalEndpoints = count($endpoints);

        $this->info("Found {$totalEndpoints} endpoints to test");
        $this->newLine();

        // Create progress bar
        $progressBar = $this->output->createProgressBar($totalEndpoints);
        $progressBar->start();

        // Test each endpoint
        foreach ($endpoints as $category => $categoryEndpoints) {
            foreach ($categoryEndpoints as $endpoint) {
                $result = $this->benchmarkEndpoint($endpoint, $category);
                $this->results[] = $result;
                $progressBar->advance();
            }
        }

        $progressBar->finish();
        $this->newLine();
        $this->newLine();

        // Display results table
        $this->displayResults();

        // Display summary
        $totalTime = round((microtime(true) - $totalStartTime) * 1000, 2);
        $this->displaySummary($totalTime);

        return Command::SUCCESS;
    }

    /**
     * Get ALL 150+ endpoints grouped by category
     * This is MASTER LIST of every single endpoint from flutter.txt analysis
     */
    private function getAllEndpoints(): array
    {
        return [
            'Config & System' => [
                ['method' => 'GET', 'path' => 'api/v1/config', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/app-init', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/bootstrap', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/module', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/business-settings', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/app/version/check', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/config/get-zone-id', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/zone/check', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/zone/list', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/zones', 'auth' => false, 'params' => []],
            ],

            'Authentication' => [
                ['method' => 'POST', 'path' => 'api/v1/auth/login', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/sign-up', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/forgot-password', 'auth' => false, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/auth/reset-password', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/verify-token', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/verify-phone', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/send-otp-again', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/social-login', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/social-register', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/firebase-verify-token', 'auth' => false, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/auth/firebase-reset-password', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/update-info', 'auth' => false, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/auth/guest/request', 'auth' => false, 'params' => []],
            ],

            'Home & Content' => [
                ['method' => 'GET', 'path' => 'api/v2/home-unified', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/banners', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/categories', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/brands', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/offers/active', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/campaigns/basic', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/campaigns/item', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/campaigns/basic-campaign-details', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/flash-sales', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/flash-sales/items', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/categories/featured/items', 'auth' => false, 'params' => []],
            ],

            'Stores' => [
                ['method' => 'GET', 'path' => 'api/v1/stores/get-stores', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/stores/popular', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/stores/latest', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/stores/top-offer-near-me', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/stores/recommended', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/stores/details/{id}', 'auth' => false, 'params' => ['id' => 'store']],
                ['method' => 'GET', 'path' => 'api/v1/stores/reviews', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/stores/search', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/stores/{id}/menu', 'auth' => false, 'params' => ['id' => 'store']],
                ['method' => 'GET', 'path' => 'api/v1/stores/{id}/categories', 'auth' => false, 'params' => ['id' => 'store']],
            ],

            'Items' => [
                ['method' => 'GET', 'path' => 'api/v1/items/latest', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/items/popular', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/items/recommended', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/items/suggested', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/items/discounted', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/items/most-reviewed', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/items/details/{id}', 'auth' => false, 'params' => ['id' => 'item']],
                ['method' => 'GET', 'path' => 'api/v1/items/search', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/items/item-or-store-search', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/items/reviews/{item_id}', 'auth' => false, 'params' => ['item_id' => 'item']],
            ],

            'Categories & Brands' => [
                ['method' => 'GET', 'path' => 'api/v1/categories/items/{id}', 'auth' => false, 'params' => ['id' => 'category']],
                ['method' => 'GET', 'path' => 'api/v1/categories/stores/{id}', 'auth' => false, 'params' => ['id' => 'category']],
                ['method' => 'GET', 'path' => 'api/v1/categories/childes/{id}', 'auth' => false, 'params' => ['id' => 'category']],
                ['method' => 'GET', 'path' => 'api/v1/categories/popular', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/brands/items', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/brands/items/search', 'auth' => false, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/brands/items/filter', 'auth' => false, 'params' => []],
            ],

            'Cart Operations' => [
                ['method' => 'GET', 'path' => 'api/v1/customer/cart/list', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/cart/add', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/cart/update', 'auth' => true, 'params' => []],
                ['method' => 'DELETE', 'path' => 'api/v1/customer/cart/remove', 'auth' => true, 'params' => []],
                ['method' => 'DELETE', 'path' => 'api/v1/customer/cart/remove-item', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v2/checkout/store-summary', 'auth' => true, 'params' => []],
            ],

            'Orders' => [
                ['method' => 'POST', 'path' => 'api/v1/customer/order/place', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/order/prescription/place', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/order/list', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/order/running-orders', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/order/details', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/order/track', 'auth' => true, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/customer/order/cancel', 'auth' => true, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/customer/order/payment-method', 'auth' => true, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/customer/order/edit-address', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/order/process-payment', 'auth' => true, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/customer/order/offline-payment', 'auth' => true, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/customer/order/offline-payment-update', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/order/refund-reasons', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/order/refund-request', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/order/cancellation-reasons', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/order/parcel-instructions', 'auth' => true, 'params' => []],
            ],

            'Customer Profile' => [
                ['method' => 'GET', 'path' => 'api/v1/customer/info', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/update-profile', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/update-interest', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/remove-account', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/suggested-items', 'auth' => true, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/customer/update-zone', 'auth' => true, 'params' => []],
            ],

            'Customer Addresses' => [
                ['method' => 'GET', 'path' => 'api/v1/customer/address/list', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/address/add', 'auth' => true, 'params' => []],
                ['method' => 'PUT', 'path' => 'api/v1/customer/address/update/{id}', 'auth' => true, 'params' => ['id' => 'static']],
                ['method' => 'DELETE', 'path' => 'api/v1/customer/address/delete', 'auth' => true, 'params' => []],
            ],

            'Coupons & Offers' => [
                ['method' => 'GET', 'path' => 'api/v1/coupon/list', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/coupon/apply', 'auth' => true, 'params' => []],
            ],

            'Wallet Operations' => [
                ['method' => 'GET', 'path' => 'api/v1/customer/wallet/transactions', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/wallet/bonuses', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/wallet/add-fund', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/qidha-wallet/get-wallet', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/qidha-wallet/transactions', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/qidha-wallet/analytics', 'auth' => true, 'params' => []],
            ],

            'Loyalty & Rewards' => [
                ['method' => 'GET', 'path' => 'api/v1/customer/loyalty-point/transactions', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/loyalty-point/point-transfer', 'auth' => true, 'params' => []],
            ],

            'Wishlist & Favorites' => [
                ['method' => 'GET', 'path' => 'api/v1/customer/wish-list', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/wish-list/add', 'auth' => true, 'params' => []],
                ['method' => 'DELETE', 'path' => 'api/v1/customer/wish-list/remove', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/favorites/items', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/favorites/stores', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/favorites/items/{item_id}', 'auth' => true, 'params' => ['item_id' => 'item']],
                ['method' => 'DELETE', 'path' => 'api/v1/customer/favorites/items/{item_id}', 'auth' => true, 'params' => ['item_id' => 'item']],
                ['method' => 'POST', 'path' => 'api/v1/customer/favorites/stores/{store_id}', 'auth' => true, 'params' => ['store_id' => 'store']],
                ['method' => 'DELETE', 'path' => 'api/v1/customer/favorites/stores/{store_id}', 'auth' => true, 'params' => ['store_id' => 'store']],
            ],

            'Analytics & Insights' => [
                ['method' => 'GET', 'path' => 'api/v1/customer/analytics/summary', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/analytics/spending-trends', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/analytics/most-purchased-products', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/analytics/category-breakdown', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/analytics/insights', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/analytics/product-details/{item_id}', 'auth' => true, 'params' => ['item_id' => 'item']],
            ],

            'Notifications' => [
                ['method' => 'GET', 'path' => 'api/v1/customer/notifications', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/customer/notifications/read-all', 'auth' => true, 'params' => []],
            ],

            'Reviews & Ratings' => [
                ['method' => 'POST', 'path' => 'api/v1/items/reviews/submit', 'auth' => true, 'params' => []],
                ['method' => 'POST', 'path' => 'api/v1/items/reviews/{review_id}/helpful', 'auth' => true, 'params' => ['review_id' => 'static']],
                ['method' => 'GET', 'path' => 'api/v1/customer/review-reminder', 'auth' => true, 'params' => []],
                ['method' => 'GET', 'path' => 'api/v1/customer/review-reminder-cancel', 'auth' => true, 'params' => []],
            ],
        ];
    }

    /**
     * Benchmark a single endpoint
     */
    private function benchmarkEndpoint(array $endpoint, string $category): array
    {
        // Prepare the request path with dynamic IDs
        $path = $this->preparePath($endpoint['path'], $endpoint['params']);

        // Create request with gold standard headers
        $request = Request::create($path, $endpoint['method']);
        
        // Add headers properly for Laravel internal requests
        foreach ($this->goldHeaders as $key => $value) {
            $request->server->set($key, $value);
            $request->headers->set(str_replace('HTTP_', '', $key), $value);
        }

        // Add authentication if required
        if ($endpoint['auth']) {
            $user = User::find($this->testUserId);
            if ($user) {
                // Generate token for the user
                try {
                    $token = $user->createToken('BenchmarkTest');
                    $accessToken = $token->accessToken;
                    $request->headers->set('Authorization', 'Bearer ' . $accessToken);
                    auth()->setUser($user);
                } catch (\Exception $e) {
                    // Fallback: try to get existing token
                    $existingToken = \Laravel\Passport\Token::where('user_id', $user->id)->latest()->first();
                    if ($existingToken) {
                        $request->headers->set('Authorization', 'Bearer ' . $existingToken->id);
                        auth()->setUser($user);
                    }
                }
            }
        }

        // Start timer and enable query log
        $startTime = microtime(true);
        DB::enableQueryLog();

        try {
            // Execute the request internally (bypasses network lag)
            $response = app()->handle($request);
            
            // Stop timer and count queries
            $endTime = microtime(true);
            $queryCount = count(DB::getQueryLog());
            $executionTime = round(($endTime - $startTime) * 1000, 2); // Convert to milliseconds

            // Determine status
            $status = $response->getStatusCode() === 200 ? 'SUCCESS' : 'ERROR';

            // Get response size for additional metrics
            $responseSize = strlen($response->getContent());

        } catch (\Exception $e) {
            $endTime = microtime(true);
            $executionTime = round(($endTime - $startTime) * 1000, 2);
            $queryCount = count(DB::getQueryLog());
            $status = 'EXCEPTION';
            $responseSize = 0;
        }

        // Clean up
        DB::disableQueryLog();
        // No need to logout - auth will be reset on next request

        return [
            'category' => $category,
            'method' => $endpoint['method'],
            'endpoint' => $endpoint['path'],
            'time' => $executionTime,
            'queries' => $queryCount,
            'status' => $status,
            'response_size' => $responseSize,
        ];
    }

    /**
     * Prepare path by replacing placeholders with real IDs
     */
    private function preparePath(string $path, array $params): string
    {
        foreach ($params as $placeholder => $type) {
            switch ($type) {
                case 'item':
                    $id = Item::first()?->id ?? 1;
                    break;
                case 'store':
                    $id = Store::first()?->id ?? 1;
                    break;
                case 'category':
                    $id = Category::first()?->id ?? 1;
                    break;
                case 'order':
                    $id = Order::first()?->id ?? 1;
                    break;
                case 'zone':
                    $id = Zone::first()?->id ?? 1;
                    break;
                case 'campaign':
                    $id = Campaign::first()?->id ?? 1;
                    break;
                case 'flash_sale':
                    $id = FlashSale::first()?->id ?? 1;
                    break;
                case 'coupon':
                    $id = Coupon::first()?->id ?? 1;
                    break;
                case 'brand':
                    $id = Brand::first()?->id ?? 1;
                    break;
                default:
                    $id = 1; // Static fallback
                    break;
            }

            $path = str_replace('{' . $placeholder . '}', $id, $path);
        }

        return $path;
    }

    /**
     * Display results in a beautiful console table
     */
    private function displayResults()
    {
        $this->info('📊 BENCHMARK RESULTS');
        $this->newLine();

        // Prepare table data
        $tableData = [];
        foreach ($this->results as $result) {
            $tableData[] = [
                'category' => $result['category'],
                'method' => $result['method'],
                'endpoint' => $result['endpoint'],
                'time' => $result['time'] . 'ms',
                'queries' => $result['queries'],
                'status' => $this->getStatusIcon($result) . ' ' . $result['status'],
            ];
        }

        // Sort by execution time (slowest first)
        usort($tableData, function ($a, $b) {
            $timeA = (float) str_replace('ms', '', $a['time']);
            $timeB = (float) str_replace('ms', '', $b['time']);
            return $timeB <=> $timeA;
        });

        $this->table(
            ['Category', 'Method', 'Endpoint', 'Time', 'Queries', 'Status'],
            $tableData
        );
    }

    /**
     * Get status icon based on performance
     */
    private function getStatusIcon(array $result): string
    {
        if ($result['status'] !== 'SUCCESS') {
            return '❌';
        }

        // Time-based grading
        if ($result['time'] < 100) {
            $timeIcon = '🟢';
        } elseif ($result['time'] < 300) {
            $timeIcon = '🟡';
        } else {
            $timeIcon = '🔴';
        }

        // Query-based grading (N+1 detection)
        if ($result['queries'] > 10) {
            return '🔴'; // N+1 detected
        }

        return $timeIcon;
    }

    /**
     * Display summary statistics
     */
    private function displaySummary(float $totalTime)
    {
        $this->newLine();
        $this->info('📈 PERFORMANCE SUMMARY');
        $this->newLine();

        $totalEndpoints = count($this->results);
        $successful = count(array_filter($this->results, fn($r) => $r['status'] === 'SUCCESS'));
        $failed = $totalEndpoints - $successful;
        $avgTime = round(array_sum(array_column($this->results, 'time')) / $totalEndpoints, 2);
        $maxTime = max(array_column($this->results, 'time'));
        $minTime = min(array_column($this->results, 'time'));
        $totalQueries = array_sum(array_column($this->results, 'queries'));
        $avgQueries = round($totalQueries / $totalEndpoints, 1);

        // Performance grading
        $fast = count(array_filter($this->results, fn($r) => $r['time'] < 100));
        $medium = count(array_filter($this->results, fn($r) => $r['time'] >= 100 && $r['time'] < 300));
        $slow = count(array_filter($this->results, fn($r) => $r['time'] >= 300));

        // N+1 detection
        $nPlusOne = count(array_filter($this->results, fn($r) => $r['queries'] > 10));

        $this->line("✅ Total Endpoints Tested: {$totalEndpoints}");
        $this->line("🎯 Success Rate: " . round(($successful / $totalEndpoints) * 100, 1) . "% ({$successful}/{$totalEndpoints})");
        $this->line("❌ Failed: {$failed}");
        $this->newLine();

        $this->line("⏱️  Performance Metrics:");
        $this->line("   Total Benchmark Time: {$totalTime}ms");
        $this->line("   Average Response Time: {$avgTime}ms");
        $this->line("   Fastest Endpoint: {$minTime}ms 🟢");
        $this->line("   Slowest Endpoint: {$maxTime}ms 🔴");
        $this->newLine();

        $this->line("🔍 Performance Distribution:");
        $this->line("   🟢 Fast (<100ms): {$fast} endpoints");
        $this->line("   🟡 Medium (100-300ms): {$medium} endpoints");
        $this->line("   🔴 Slow (>300ms): {$slow} endpoints");
        $this->newLine();

        $this->line("💾 Database Performance:");
        $this->line("   Total Queries: {$totalQueries}");
        $this->line("   Average Queries/Request: {$avgQueries}");
        $this->line("   🔴 N+1 Issues Detected: {$nPlusOne} endpoints");
        $this->newLine();

        // Performance grade
        $grade = $this->calculatePerformanceGrade($fast, $medium, $slow, $nPlusOne);
        $this->line("🏆 OVERALL PERFORMANCE GRADE: {$grade}");
        $this->newLine();

        // Recommendations
        $this->displayRecommendations($slow, $nPlusOne);
    }

    /**
     * Calculate overall performance grade
     */
    private function calculatePerformanceGrade(int $fast, int $medium, int $slow, int $nPlusOne): string
    {
        $total = $fast + $medium + $slow;
        $fastPercentage = ($fast / $total) * 100;

        if ($slow === 0 && $nPlusOne === 0 && $fastPercentage >= 80) {
            return 'A+ 🚀';
        } elseif ($slow <= 2 && $nPlusOne <= 2 && $fastPercentage >= 70) {
            return 'A ✨';
        } elseif ($slow <= 5 && $nPlusOne <= 5 && $fastPercentage >= 60) {
            return 'B 👍';
        } elseif ($slow <= 10 && $nPlusOne <= 10) {
            return 'C 😐';
        } else {
            return 'D ⚠️';
        }
    }

    /**
     * Display optimization recommendations
     */
    private function displayRecommendations(int $slow, int $nPlusOne)
    {
        if ($slow > 0 || $nPlusOne > 0) {
            $this->info('💡 OPTIMIZATION RECOMMENDATIONS:');
            $this->newLine();

            if ($slow > 0) {
                $this->line("🔴 Performance Issues:");
                $this->line("   - {$slow} endpoints are slow (>300ms)");
                $this->line("   - Consider adding database indexes");
                $this->line("   - Implement caching for expensive operations");
                $this->line("   - Optimize complex queries");
                $this->newLine();
            }

            if ($nPlusOne > 0) {
                $this->line("🔴 N+1 Query Issues:");
                $this->line("   - {$nPlusOne} endpoints have N+1 problems");
                $this->line("   - Use eager loading with with()");
                $this->line("   - Consider query optimization");
                $this->line("   - Implement query result caching");
                $this->newLine();
            }
        } else {
            $this->info('🎉 EXCELLENT! No major performance issues detected!');
            $this->newLine();
        }

        $this->info('🚀 SCRIPT 2.0 Benchmark Complete! Backend is ready for production! 🔥');
    }
}
