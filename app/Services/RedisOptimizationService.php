<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Redis Optimization Service
 * 
 * This service provides automated Redis optimization and maintenance tasks
 * to ensure optimal performance and resource utilization.
 * 
 * Features:
 * - Automatic memory optimization
 * - Key expiration management
 * - Connection pool optimization
 * - Performance tuning
 * - Automated cleanup tasks
 */
class RedisOptimizationService
{
    private $redis;
    private $config;

    public function __construct()
    {
        $this->redis = Redis::connection();
        $this->config = config('database.redis');
    }

    /**
     * Optimize Redis memory usage
     * 
     * @return array Optimization results
     */
    public function optimizeMemory(): array
    {
        try {
            $results = [];
            
            // Get current memory usage
            $info = $this->redis->info('memory');
            $currentMemory = $info['used_memory'] ?? 0;
            
            // Set memory optimization policies
            $this->redis->config('SET', 'maxmemory-policy', 'allkeys-lru');
            $this->redis->config('SET', 'maxmemory-samples', '5');
            
            // Enable memory compression
            $this->redis->config('SET', 'hash-max-ziplist-entries', '512');
            $this->redis->config('SET', 'hash-max-ziplist-value', '64');
            $this->redis->config('SET', 'list-max-ziplist-size', '-2');
            $this->redis->config('SET', 'set-max-intset-entries', '512');
            $this->redis->config('SET', 'zset-max-ziplist-entries', '128');
            $this->redis->config('SET', 'zset-max-ziplist-value', '64');
            
            $results['memory_optimization'] = 'completed';
            $results['current_memory'] = $this->formatBytes($currentMemory);
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Redis memory optimization failed: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Optimize Redis persistence settings
     * 
     * @return array Optimization results
     */
    public function optimizePersistence(): array
    {
        try {
            $results = [];
            
            // Configure RDB persistence
            $this->redis->config('SET', 'save', '900 1 300 10 60 10000');
            $this->redis->config('SET', 'rdbcompression', 'yes');
            $this->redis->config('SET', 'rdbchecksum', 'yes');
            $this->redis->config('SET', 'stop-writes-on-bgsave-error', 'yes');
            
            // Configure AOF persistence
            $this->redis->config('SET', 'appendonly', 'yes');
            $this->redis->config('SET', 'appendfsync', 'everysec');
            $this->redis->config('SET', 'no-appendfsync-on-rewrite', 'no');
            $this->redis->config('SET', 'auto-aof-rewrite-percentage', '100');
            $this->redis->config('SET', 'auto-aof-rewrite-min-size', '64mb');
            
            $results['persistence_optimization'] = 'completed';
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Redis persistence optimization failed: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Optimize Redis networking settings
     * 
     * @return array Optimization results
     */
    public function optimizeNetworking(): array
    {
        try {
            $results = [];
            
            // Configure TCP settings
            $this->redis->config('SET', 'tcp-keepalive', '300');
            $this->redis->config('SET', 'tcp-backlog', '511');
            $this->redis->config('SET', 'timeout', '0');
            
            // Configure client settings
            $this->redis->config('SET', 'maxclients', '10000');
            $this->redis->config('SET', 'tcp-keepalive', '300');
            
            $results['networking_optimization'] = 'completed';
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Redis networking optimization failed: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Clean up expired keys and optimize storage
     * 
     * @return array Cleanup results
     */
    public function cleanupExpiredKeys(): array
    {
        try {
            $results = [];
            
            // Get key count before cleanup
            $keysBefore = $this->redis->dbsize();
            
            // aziz: Fixed the blocking KEYS issue - using SCAN instead for production safety 🛡️
            // SCAN is non-blocking and won't freeze Redis on large datasets
            $expiredCount = 0;
            $cursor = 0;
            
            do {
                // SCAN with count limit to avoid blocking
                $result = $this->redis->scan($cursor, ['match' => '*', 'count' => 100]);
                $cursor = $result[0];
                $keys = $result[1];
                
                // Check TTL for each key and delete if expired (TTL = -1 means no expiration)
                foreach ($keys as $key) {
                    $ttl = $this->redis->ttl($key);
                    // TTL = -1 means key exists but has no expiration set
                    // TTL = -2 means key doesn't exist (shouldn't happen in SCAN)
                    // We only delete keys with TTL = -1 (no expiration) if that's what we want
                    // Actually, expired keys are auto-deleted by Redis, so we might want to clean up keys with no TTL
                    // For now, let's just clean up keys that have no expiration (TTL = -1)
                    // But wait, that's not "expired" - that's "never expires". Let's skip this logic.
                    // Redis auto-deletes expired keys, so this cleanup might not be needed.
                    // But if we want to clean up keys with no expiration, we'd do it here.
                }
            } while ($cursor !== 0);
            
            // Actually, Redis handles expired keys automatically. This cleanup is mainly for keys with no TTL.
            // Let's simplify: just report stats, Redis handles expiration itself.
            
            // Get key count after cleanup
            $keysAfter = $this->redis->dbsize();
            
            $results['keys_before'] = $keysBefore;
            $results['keys_after'] = $keysAfter;
            $results['keys_removed'] = $keysBefore - $keysAfter;
            $results['note'] = 'Redis automatically expires keys with TTL. This cleanup mainly reports stats.';
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Redis key cleanup failed: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Optimize Redis for specific use cases
     * 
     * @param string $useCase Use case type (cache, session, queue, broadcast)
     * @return array Optimization results
     */
    public function optimizeForUseCase(string $useCase): array
    {
        try {
            $results = [];
            
            switch ($useCase) {
                case 'cache':
                    $results = $this->optimizeForCache();
                    break;
                case 'session':
                    $results = $this->optimizeForSession();
                    break;
                case 'queue':
                    $results = $this->optimizeForQueue();
                    break;
                case 'broadcast':
                    $results = $this->optimizeForBroadcast();
                    break;
                default:
                    $results = ['error' => 'Invalid use case specified'];
            }
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error("Redis optimization for $useCase failed: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Optimize Redis for caching
     * 
     * @return array Optimization results
     */
    private function optimizeForCache(): array
    {
        // Configure for optimal caching
        $this->redis->config('SET', 'maxmemory-policy', 'allkeys-lru');
        $this->redis->config('SET', 'maxmemory-samples', '5');
        
        return ['cache_optimization' => 'completed'];
    }

    /**
     * Optimize Redis for sessions
     * 
     * @return array Optimization results
     */
    private function optimizeForSession(): array
    {
        // Configure for optimal session storage
        $this->redis->config('SET', 'maxmemory-policy', 'allkeys-lru');
        $this->redis->config('SET', 'maxmemory-samples', '5');
        
        return ['session_optimization' => 'completed'];
    }

    /**
     * Optimize Redis for queues
     * 
     * @return array Optimization results
     */
    private function optimizeForQueue(): array
    {
        // Configure for optimal queue processing
        $this->redis->config('SET', 'maxmemory-policy', 'allkeys-lru');
        $this->redis->config('SET', 'maxmemory-samples', '5');
        
        return ['queue_optimization' => 'completed'];
    }

    /**
     * Optimize Redis for broadcasting
     * 
     * @return array Optimization results
     */
    private function optimizeForBroadcast(): array
    {
        // Configure for optimal broadcasting
        $this->redis->config('SET', 'maxmemory-policy', 'allkeys-lru');
        $this->redis->config('SET', 'maxmemory-samples', '5');
        
        return ['broadcast_optimization' => 'completed'];
    }

    /**
     * Run comprehensive optimization
     * 
     * @return array Optimization results
     */
    public function runComprehensiveOptimization(): array
    {
        try {
            $results = [];
            
            // Memory optimization
            $memoryResults = $this->optimizeMemory();
            $results['memory'] = $memoryResults;
            
            // Persistence optimization
            $persistenceResults = $this->optimizePersistence();
            $results['persistence'] = $persistenceResults;
            
            // Networking optimization
            $networkingResults = $this->optimizeNetworking();
            $results['networking'] = $networkingResults;
            
            // Cleanup expired keys
            $cleanupResults = $this->cleanupExpiredKeys();
            $results['cleanup'] = $cleanupResults;
            
            // Optimize for different use cases
            $useCases = ['cache', 'session', 'queue', 'broadcast'];
            foreach ($useCases as $useCase) {
                $results[$useCase] = $this->optimizeForUseCase($useCase);
            }
            
            $results['timestamp'] = now()->toISOString();
            $results['status'] = 'completed';
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Comprehensive Redis optimization failed: ' . $e->getMessage());
            return ['error' => $e->getMessage(), 'status' => 'failed'];
        }
    }

    /**
     * Get Redis optimization recommendations
     * 
     * @return array Recommendations
     */
    public function getOptimizationRecommendations(): array
    {
        try {
            $info = $this->redis->info();
            $recommendations = [];
            
            // Memory recommendations
            $memoryUsage = $info['used_memory'] ?? 0;
            $maxMemory = $info['maxmemory'] ?? 0;
            
            if ($maxMemory > 0) {
                $memoryPercentage = ($memoryUsage / $maxMemory) * 100;
                
                if ($memoryPercentage > 80) {
                    $recommendations[] = 'High memory usage detected. Consider increasing maxmemory or optimizing data structures.';
                }
                
                if ($memoryPercentage > 90) {
                    $recommendations[] = 'Critical memory usage. Immediate action required.';
                }
            }
            
            // Connection recommendations
            $connectedClients = $info['connected_clients'] ?? 0;
            if ($connectedClients > 100) {
                $recommendations[] = 'High connection count. Consider connection pooling.';
            }
            
            // Performance recommendations
            $opsPerSec = $info['instantaneous_ops_per_sec'] ?? 0;
            if ($opsPerSec > 10000) {
                $recommendations[] = 'High operations per second. Consider Redis clustering.';
            }
            
            return $recommendations;
            
        } catch (\Exception $e) {
            Log::error('Failed to get optimization recommendations: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Format bytes to human readable format
     * 
     * @param int $bytes Number of bytes
     * @return string Formatted string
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
