<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class HealthController extends Controller
{
    /**
     * Redis health check endpoint
     * Returns connection status, memory usage, and cache hit rate
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function redis()
    {
        try {
            // Cache Redis info for 30 seconds to prevent endpoint slowdown
            $redisInfo = Cache::remember('health_redis_info', now()->addSeconds(30), function () {
                try {
                    $redis = Redis::connection('cache');
                    $info = $redis->info();
                    return $info;
                } catch (\Exception $e) {
                    Log::error('HealthController::redis - Failed to fetch Redis info', [
                        'error' => $e->getMessage()
                    ]);
                    return null;
                }
            });

            if ($redisInfo === null) {
                return response()->json([
                    'redis_connected' => false,
                    'memory_used' => 'N/A',
                    'hit_rate' => 0,
                    'error' => 'Unable to connect to Redis'
                ], 503);
            }

            // Calculate hit rate
            $hits = $redisInfo['keyspace_hits'] ?? 0;
            $misses = $redisInfo['keyspace_misses'] ?? 0;
            $total = $hits + $misses;
            $hitRate = $total > 0 ? round(($hits / $total) * 100, 2) : 0;

            // Format memory usage
            $memoryUsed = $this->formatBytes($redisInfo['used_memory'] ?? 0);

            // Calculate miss-to-hit ratio for monitoring (if misses grow 10x faster than hits, TTL might be too short)
            $missToHitRatio = $hits > 0 ? round($misses / $hits, 2) : ($misses > 0 ? 'infinity' : 0);

            return response()->json([
                'redis_connected' => true,
                'memory_used' => $memoryUsed,
                'hit_rate' => $hitRate,
                'hits' => $hits,
                'misses' => $misses,
                'cache_hits' => $hits,  // Alias for monitoring
                'cache_misses' => $misses,  // Alias for monitoring
                'miss_to_hit_ratio' => $missToHitRatio,  // Monitor: if > 10, consider increasing TTL
                'total_requests' => $total
            ], 200);

        } catch (\Exception $e) {
            Log::error('HealthController::redis - Exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'redis_connected' => false,
                'memory_used' => 'N/A',
                'hit_rate' => 0,
                'error' => $e->getMessage()
            ], 503);
        }
    }

    /**
     * Format bytes to human readable format
     * 
     * @param int $bytes
     * @return string
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $unitIndex = 0;

        while ($bytes >= 1024 && $unitIndex < count($units) - 1) {
            $bytes /= 1024;
            $unitIndex++;
        }

        return round($bytes, 2) . ' ' . $units[$unitIndex];
    }
}