<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ApiResponseOptimizerService
 * 
 * Optimizes API responses for better performance and reduced payload size
 * Implements field selection, pagination limits, and response compression
 */
class ApiResponseOptimizerService
{
    private const MAX_PAGINATION_LIMIT = 100;
    private const DEFAULT_PAGINATION_LIMIT = 20;
    private const CACHE_TTL = 300; // 5 minutes

    /**
     * Optimize API response with field selection and pagination
     * 
     * @param Request $request
     * @param callable $dataCallback
     * @param array $defaultFields
     * @return JsonResponse
     */
    public function optimizeResponse(Request $request, callable $dataCallback, array $defaultFields = []): JsonResponse
    {
        $startTime = microtime(true);
        
        // Get requested fields or use defaults
        $fields = $this->getRequestedFields($request, $defaultFields);
        
        // Apply pagination limits
        $limit = $this->getPaginationLimit($request);
        $offset = $this->getPaginationOffset($request);
        
        // Generate cache key
        $cacheKey = $this->generateCacheKey($request, $fields, $limit, $offset);
        
        // Try to get from cache first
        $cachedResponse = Cache::get($cacheKey);
        if ($cachedResponse) {
            $this->logPerformance('cache_hit', $startTime);
            return response()->json($cachedResponse)->header('X-Cache', 'HIT');
        }
        
        // Get data from callback
        $data = $dataCallback($fields, $limit, $offset);
        
        // Optimize response structure
        $optimizedData = $this->optimizeDataStructure($data, $fields);
        
        // Cache the response
        Cache::put($cacheKey, $optimizedData, self::CACHE_TTL);
        
        $this->logPerformance('cache_miss', $startTime);
        
        return response()->json($optimizedData)
            ->header('X-Cache', 'MISS')
            ->header('X-Response-Time', round((microtime(true) - $startTime) * 1000, 2) . 'ms');
    }

    /**
     * Get requested fields from request
     * 
     * @param Request $request
     * @param array $defaultFields
     * @return array
     */
    private function getRequestedFields(Request $request, array $defaultFields): array
    {
        $fields = $request->get('fields');
        
        if ($fields) {
            return is_array($fields) ? $fields : explode(',', $fields);
        }
        
        return $defaultFields ?: ['id', 'name', 'created_at'];
    }

    /**
     * Get pagination limit with safety checks
     * 
     * @param Request $request
     * @return int
     */
    private function getPaginationLimit(Request $request): int
    {
        $limit = (int) $request->get('limit', self::DEFAULT_PAGINATION_LIMIT);
        return min($limit, self::MAX_PAGINATION_LIMIT);
    }

    /**
     * Get pagination offset
     * 
     * @param Request $request
     * @return int
     */
    private function getPaginationOffset(Request $request): int
    {
        return max(0, (int) $request->get('offset', 0));
    }

    /**
     * Generate cache key for response
     * 
     * @param Request $request
     * @param array $fields
     * @param int $limit
     * @param int $offset
     * @return string
     */
    private function generateCacheKey(Request $request, array $fields, int $limit, int $offset): string
    {
        $params = [
            'url' => $request->fullUrl(),
            'fields' => implode(',', $fields),
            'limit' => $limit,
            'offset' => $offset,
            'locale' => app()->getLocale()
        ];
        
        return 'api_response_' . md5(serialize($params));
    }

    /**
     * Optimize data structure for response
     * 
     * @param mixed $data
     * @param array $fields
     * @return array
     */
    private function optimizeDataStructure($data, array $fields): array
    {
        if (is_array($data)) {
            return $this->filterArrayFields($data, $fields);
        }
        
        if (is_object($data) && method_exists($data, 'toArray')) {
            return $this->filterArrayFields($data->toArray(), $fields);
        }
        
        return $data;
    }

    /**
     * Filter array fields based on requested fields
     * 
     * @param array $data
     * @param array $fields
     * @return array
     */
    private function filterArrayFields(array $data, array $fields): array
    {
        if (empty($fields) || in_array('*', $fields)) {
            return $data;
        }
        
        $filtered = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $filtered[$field] = $data[$field];
            }
        }
        
        return $filtered;
    }

    /**
     * Log performance metrics
     * 
     * @param string $type
     * @param float $startTime
     * @return void
     */
    private function logPerformance(string $type, float $startTime): void
    {
        $executionTime = (microtime(true) - $startTime) * 1000;
        
        Log::info('API Response Optimization', [
            'type' => $type,
            'execution_time_ms' => round($executionTime, 2),
            'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2)
        ]);
    }

    /**
     * Clear API response cache
     * 
     * @param string $pattern
     * @return void
     */
    public function clearApiCache(string $pattern = 'api_response_*'): void
    {
        // This would need Redis-specific implementation
        // For now, we'll clear all cache
        Cache::flush();
        
        Log::info('API Response cache cleared', ['pattern' => $pattern]);
    }

    /**
     * Get API performance statistics
     * 
     * @return array
     */
    public function getPerformanceStats(): array
    {
        return [
            'max_pagination_limit' => self::MAX_PAGINATION_LIMIT,
            'default_pagination_limit' => self::DEFAULT_PAGINATION_LIMIT,
            'cache_ttl_seconds' => self::CACHE_TTL,
            'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            'peak_memory_usage_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2)
        ];
    }
}
