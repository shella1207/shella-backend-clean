<?php

namespace App\Http\Controllers\Api\V1\Analytics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Analytics\SpendingTrendsRequest;
use App\Http\Requests\Api\V1\Analytics\MostPurchasedRequest;
use App\Http\Requests\Api\V1\Analytics\ProductDetailsRequest;
use App\Http\Requests\Api\V1\Analytics\CategoryBreakdownRequest;
use App\Services\Analytics\CustomerAnalyticsService;
use App\Services\Analytics\InsightEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AnalyticsController extends Controller
{
    private $analyticsService;
    private $insightEngine;

    public function __construct(CustomerAnalyticsService $analyticsService, InsightEngine $insightEngine)
    {
        $this->analyticsService = $analyticsService;
        $this->insightEngine = $insightEngine;
    }

    /**
     * Get analytics summary
     */
    public function summary(Request $request)
    {
        $startTime = microtime(true);
        $requestId = $request->headers->get('X-Request-ID') ?? Str::uuid();
        
        try {
            $userId = auth()->id();
            if (!$userId) {
                return response()->json([
                    'error' => 'Unauthenticated',
                    'message' => 'User must be logged in to access analytics'
                ], 401);
            }

            $data = $this->analyticsService->getSummary($userId);
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            // Log analytics request
            Log::info('analytics_request', [
                'endpoint' => 'summary',
                'duration_ms' => $duration,
                'cache_hit' => true, // Assuming cache hit for now
                'user_id' => $userId,
                'request_id' => $requestId,
            ]);

            // UTF-8 sanitization
            $sanitized = \App\CentralLogics\Helpers::sanitizeResponseRecursively($data);
            
            return response()->json($sanitized)
                ->header('Cache-Control', 'private, max-age=600')
                ->header('ETag', md5(json_encode($sanitized)));
                
        } catch (\Exception $e) {
            Log::error('Analytics summary error', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'request_id' => $requestId
            ]);
            
            return response()->json([
                'error' => 'Failed to fetch analytics summary',
                'message' => 'An error occurred while processing your request'
            ], 500);
        }
    }

    /**
     * Get spending trends
     */
    public function spendingTrends(SpendingTrendsRequest $request)
    {
        $startTime = microtime(true);
        $requestId = $request->headers->get('X-Request-ID') ?? Str::uuid();
        
        try {
            $userId = auth()->id();
            if (!$userId) {
                return response()->json([
                    'error' => 'Unauthenticated',
                    'message' => 'User must be logged in to access analytics'
                ], 401);
            }
            
            $validated = $request->validated();
            
            // Normalize period parameter
            $period = $this->normalizePeriod($validated['period']);
            
            // Get range with default
            $range = $validated['range'] ?? 12;
            
            $data = $this->analyticsService->getSpendingTrends(
                $userId,
                $period,
                $range
            );
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('analytics_request', [
                'endpoint' => 'spending_trends',
                'duration_ms' => $duration,
                'cache_hit' => true,
                'user_id' => $userId,
                'request_id' => $requestId,
            ]);

            // UTF-8 sanitization
            $sanitized = \App\CentralLogics\Helpers::sanitizeResponseRecursively($data);
            
            return response()->json($sanitized)
                ->header('Cache-Control', 'private, max-age=600')
                ->header('ETag', md5(json_encode($sanitized)));
                
        } catch (\Exception $e) {
            Log::error('Analytics spending trends error', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'request_id' => $requestId
            ]);
            
            return response()->json([
                'error' => 'Failed to fetch spending trends',
                'message' => 'An error occurred while processing your request'
            ], 500);
        }
    }

    /**
     * Get most purchased products
     */
    public function mostPurchasedProducts(MostPurchasedRequest $request)
    {
        $startTime = microtime(true);
        $requestId = $request->headers->get('X-Request-ID') ?? Str::uuid();
        
        try {
            $userId = auth()->id();
            $validated = $request->validated();
            
            $data = $this->analyticsService->getMostPurchasedProducts(
                $userId,
                $validated['period'],
                $validated['limit']
            );
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('analytics_request', [
                'endpoint' => 'most_purchased_products',
                'duration_ms' => $duration,
                'cache_hit' => true,
                'user_id' => $userId,
                'request_id' => $requestId,
            ]);

            // UTF-8 sanitization
            $sanitized = \App\CentralLogics\Helpers::sanitizeResponseRecursively($data);
            
            return response()->json($sanitized)
                ->header('Cache-Control', 'private, max-age=900')
                ->header('ETag', md5(json_encode($sanitized)));
                
        } catch (\Exception $e) {
            Log::error('Analytics most purchased products error', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'request_id' => $requestId
            ]);
            
            return response()->json([
                'error' => 'Failed to fetch most purchased products',
                'message' => 'An error occurred while processing your request'
            ], 500);
        }
    }

    /**
     * Get product details
     */
    public function productDetails(ProductDetailsRequest $request, int $itemId)
    {
        $startTime = microtime(true);
        $requestId = $request->headers->get('X-Request-ID') ?? Str::uuid();
        
        try {
            $userId = auth()->id();
            $validated = $request->validated();
            
            $data = $this->analyticsService->getProductDetails(
                $userId,
                $itemId,
                $validated['period']
            );
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('analytics_request', [
                'endpoint' => 'product_details',
                'duration_ms' => $duration,
                'cache_hit' => true,
                'user_id' => $userId,
                'request_id' => $requestId,
            ]);

            return response()->json($data)
                ->header('Cache-Control', 'private, max-age=900')
                ->header('ETag', md5(json_encode($data)));
                
        } catch (\Exception $e) {
            Log::error('Analytics product details error', [
                'user_id' => auth()->id(),
                'item_id' => $itemId,
                'error' => $e->getMessage(),
                'request_id' => $requestId
            ]);
            
            return response()->json([
                'error' => 'Failed to fetch product details',
                'message' => 'An error occurred while processing your request'
            ], 500);
        }
    }

    /**
     * Get insights
     */
    public function insights(Request $request)
    {
        $startTime = microtime(true);
        $requestId = $request->headers->get('X-Request-ID') ?? Str::uuid();
        
        try {
            $userId = auth()->id();
            if (!$userId) {
                return response()->json([
                    'error' => 'Unauthenticated',
                    'message' => 'User must be logged in to access insights'
                ], 401);
            }

            $insights = $this->insightEngine->generateInsights($userId);
            $smartTips = $this->insightEngine->getSmartTips($userId);
            
            $data = [
                'insights' => $insights,
                'smart_tips' => $smartTips,
                'generated_at' => now()->toIso8601String()
            ];
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('analytics_request', [
                'endpoint' => 'insights',
                'duration_ms' => $duration,
                'cache_hit' => true,
                'user_id' => $userId,
                'request_id' => $requestId,
            ]);

            return response()->json($data)
                ->header('Cache-Control', 'private, max-age=600')
                ->header('ETag', md5(json_encode($data)));
                
        } catch (\Exception $e) {
            Log::error('Analytics insights error', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'request_id' => $requestId
            ]);
            
            return response()->json([
                'error' => 'Failed to fetch insights',
                'message' => 'An error occurred while processing your request'
            ], 500);
        }
    }

    /**
     * Get category breakdown
     */
    public function categoryBreakdown(CategoryBreakdownRequest $request)
    {
        $startTime = microtime(true);
        $requestId = $request->headers->get('X-Request-ID') ?? Str::uuid();
        
        try {
            $userId = auth()->id();
            $validated = $request->validated();
            
            $data = $this->analyticsService->getCategoryBreakdown(
                $userId,
                $validated['period']
            );
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('analytics_request', [
                'endpoint' => 'category_breakdown',
                'duration_ms' => $duration,
                'cache_hit' => true,
                'user_id' => $userId,
                'request_id' => $requestId,
            ]);

            return response()->json($data)
                ->header('Cache-Control', 'private, max-age=900')
                ->header('ETag', md5(json_encode($data)));
                
        } catch (\Exception $e) {
            Log::error('Analytics category breakdown error', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'request_id' => $requestId
            ]);
            
            return response()->json([
                'error' => 'Failed to fetch category breakdown',
                'message' => 'An error occurred while processing your request'
            ], 500);
        }
    }

    /**
     * Normalize period parameter to standard format
     */
    private function normalizePeriod(string $period): string
    {
        $normalized = [
            'week' => 'weekly',
            'month' => 'monthly',
            'daily' => 'daily',
            'weekly' => 'weekly',
            'monthly' => 'monthly',
        ];

        return $normalized[$period] ?? $period;
    }
}
