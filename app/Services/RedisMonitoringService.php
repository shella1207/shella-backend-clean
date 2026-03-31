<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Redis Monitoring Service
 * 
 * This service provides comprehensive monitoring and health checks for Redis
 * connections, performance metrics, and automated maintenance tasks.
 * 
 * Features:
 * - Connection health monitoring
 * - Performance metrics tracking
 * - Memory usage monitoring
 * - Automatic cleanup and optimization
 * - Error handling and recovery
 */
class RedisMonitoringService
{
    private $redis;
    private $metrics = [];
    private $alerts = [];

    public function __construct()
    {
        $this->redis = Redis::connection();
    }

    /**
     * Check Redis connection health
     * 
     * @return array Health status and metrics
     */
    public function checkHealth(): array
    {
        try {
            $startTime = microtime(true);
            
            // Test basic connectivity
            $this->redis->ping();
            
            $responseTime = (microtime(true) - $startTime) * 1000;
            
            // Get Redis info
            $info = $this->redis->info();
            
            // Get memory usage
            $memoryUsage = $this->getMemoryUsage($info);
            
            // Get connection count
            $connectionCount = $info['connected_clients'] ?? 0;
            
            // Get key count
            $keyCount = $this->redis->dbsize();
            
            $health = [
                'status' => 'healthy',
                'response_time_ms' => round($responseTime, 2),
                'memory_usage' => $memoryUsage,
                'connection_count' => $connectionCount,
                'key_count' => $keyCount,
                'uptime_seconds' => $info['uptime_in_seconds'] ?? 0,
                'redis_version' => $info['redis_version'] ?? 'unknown',
                'timestamp' => now()->toISOString(),
            ];
            
            // Check for warnings
            if ($responseTime > 100) {
                $health['warnings'][] = 'High response time detected';
            }
            
            if ($memoryUsage['percentage'] > 80) {
                $health['warnings'][] = 'High memory usage detected';
            }
            
            if ($connectionCount > 100) {
                $health['warnings'][] = 'High connection count detected';
            }
            
            return $health;
            
        } catch (\Exception $e) {
            Log::error('Redis health check failed: ' . $e->getMessage());
            
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Get Redis performance metrics
     * 
     * @return array Performance metrics
     */
    public function getMetrics(): array
    {
        try {
            $info = $this->redis->info();
            
            return [
                'operations_per_second' => $info['instantaneous_ops_per_sec'] ?? 0,
                'total_commands_processed' => $info['total_commands_processed'] ?? 0,
                'keyspace_hits' => $info['keyspace_hits'] ?? 0,
                'keyspace_misses' => $info['keyspace_misses'] ?? 0,
                'hit_rate' => $this->calculateHitRate($info),
                'memory_usage' => $this->getMemoryUsage($info),
                'connected_clients' => $info['connected_clients'] ?? 0,
                'blocked_clients' => $info['blocked_clients'] ?? 0,
                'used_cpu_sys' => $info['used_cpu_sys'] ?? 0,
                'used_cpu_user' => $info['used_cpu_user'] ?? 0,
                'timestamp' => now()->toISOString(),
            ];
            
        } catch (\Exception $e) {
            Log::error('Failed to get Redis metrics: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Monitor Redis memory usage
     * 
     * @return array Memory usage information
     */
    public function monitorMemory(): array
    {
        try {
            $info = $this->redis->info('memory');
            
            $memoryUsage = $this->getMemoryUsage($info);
            
            // Check if memory usage is high
            if ($memoryUsage['percentage'] > 85) {
                $this->alerts[] = [
                    'type' => 'memory_warning',
                    'message' => 'Redis memory usage is high: ' . $memoryUsage['percentage'] . '%',
                    'timestamp' => now()->toISOString(),
                ];
            }
            
            return $memoryUsage;
            
        } catch (\Exception $e) {
            Log::error('Failed to monitor Redis memory: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Clean up expired keys and optimize Redis
     * 
     * @return array Cleanup results
     */
    public function cleanup(): array
    {
        try {
            $results = [];
            
            // Get key count before cleanup
            $keysBefore = $this->redis->dbsize();
            
            // Clean up expired keys
            $this->redis->eval("return redis.call('del', unpack(redis.call('keys', '*expired*')))", 0);
            
            // Get key count after cleanup
            $keysAfter = $this->redis->dbsize();
            
            $results['keys_removed'] = $keysBefore - $keysAfter;
            $results['keys_before'] = $keysBefore;
            $results['keys_after'] = $keysAfter;
            
            // Clear cache if memory usage is high
            $memoryUsage = $this->monitorMemory();
            if ($memoryUsage['percentage'] > 90) {
                Cache::flush();
                $results['cache_cleared'] = true;
            }
            
            $results['timestamp'] = now()->toISOString();
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Redis cleanup failed: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get Redis configuration
     * 
     * @return array Redis configuration
     */
    public function getConfiguration(): array
    {
        try {
            $config = $this->redis->config('GET', '*');
            
            return [
                'maxmemory' => $config['maxmemory'] ?? '0',
                'maxmemory_policy' => $config['maxmemory-policy'] ?? 'noeviction',
                'timeout' => $config['timeout'] ?? '0',
                'tcp_keepalive' => $config['tcp-keepalive'] ?? '0',
                'databases' => $config['databases'] ?? '16',
                'save' => $config['save'] ?? '',
                'rdb_compression' => $config['rdbcompression'] ?? 'yes',
                'rdb_checksum' => $config['rdbchecksum'] ?? 'yes',
            ];
            
        } catch (\Exception $e) {
            Log::error('Failed to get Redis configuration: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Test Redis performance
     * 
     * @param int $iterations Number of test iterations
     * @return array Performance test results
     */
    public function performanceTest(int $iterations = 1000): array
    {
        try {
            $startTime = microtime(true);
            
            // Test SET operations
            for ($i = 0; $i < $iterations; $i++) {
                $this->redis->set("test_key_$i", "test_value_$i", 'EX', 60);
            }
            
            $setTime = microtime(true) - $startTime;
            
            // Test GET operations
            $startTime = microtime(true);
            
            for ($i = 0; $i < $iterations; $i++) {
                $this->redis->get("test_key_$i");
            }
            
            $getTime = microtime(true) - $startTime;
            
            // Clean up test keys
            for ($i = 0; $i < $iterations; $i++) {
                $this->redis->del("test_key_$i");
            }
            
            return [
                'iterations' => $iterations,
                'set_operations_per_second' => round($iterations / $setTime, 2),
                'get_operations_per_second' => round($iterations / $getTime, 2),
                'total_time' => round($setTime + $getTime, 4),
                'timestamp' => now()->toISOString(),
            ];
            
        } catch (\Exception $e) {
            Log::error('Redis performance test failed: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get memory usage information
     * 
     * @param array $info Redis info array
     * @return array Memory usage details
     */
    private function getMemoryUsage(array $info): array
    {
        $usedMemory = $info['used_memory'] ?? 0;
        $maxMemory = $info['maxmemory'] ?? 0;
        
        if ($maxMemory > 0) {
            $percentage = round(($usedMemory / $maxMemory) * 100, 2);
        } else {
            $percentage = 0;
        }
        
        return [
            'used_bytes' => $usedMemory,
            'used_human' => $this->formatBytes($usedMemory),
            'max_bytes' => $maxMemory,
            'max_human' => $this->formatBytes($maxMemory),
            'percentage' => $percentage,
        ];
    }

    /**
     * Calculate cache hit rate
     * 
     * @param array $info Redis info array
     * @return float Hit rate percentage
     */
    private function calculateHitRate(array $info): float
    {
        $hits = $info['keyspace_hits'] ?? 0;
        $misses = $info['keyspace_misses'] ?? 0;
        $total = $hits + $misses;
        
        if ($total === 0) {
            return 0;
        }
        
        return round(($hits / $total) * 100, 2);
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

    /**
     * Get all alerts
     * 
     * @return array Array of alerts
     */
    public function getAlerts(): array
    {
        return $this->alerts;
    }

    /**
     * Clear all alerts
     * 
     * @return void
     */
    public function clearAlerts(): void
    {
        $this->alerts = [];
    }
}
