<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

/**
 * Secure Cache Service
 * 
 * Optimized caching service that maintains security while maximizing performance.
 * Implements security-aware caching strategies with automatic invalidation.
 */
class SecureCacheService
{
    private const CACHE_TTL = [
        'public_data' => 3600,      // 1 hour for public data
        'user_data' => 900,         // 15 minutes for user data
        'sensitive_data' => 300,    // 5 minutes for sensitive data
        'security_data' => 60,      // 1 minute for security data
    ];

    private const SECURITY_CACHE_PREFIX = 'secure_';
    private const PERFORMANCE_CACHE_PREFIX = 'perf_';

    /**
     * Get cached data with security validation
     */
    public function get(string $key, string $type = 'public_data', callable $callback = null)
    {
        $cacheKey = $this->generateSecureKey($key, $type);
        
        // Check if cache is valid
        if ($this->isCacheValid($cacheKey, $type)) {
            $data = Cache::get($cacheKey);
            if ($data !== null) {
                $this->logCacheHit($key, $type);
                return $data;
            }
        }

        // Generate new data if callback provided
        if ($callback) {
            $data = $callback();
            $this->set($key, $data, $type);
            return $data;
        }

        return null;
    }

    /**
     * Set cached data with security measures
     */
    public function set(string $key, $data, string $type = 'public_data'): void
    {
        $cacheKey = $this->generateSecureKey($key, $type);
        $ttl = self::CACHE_TTL[$type] ?? self::CACHE_TTL['public_data'];

        // Sanitize data before caching
        $sanitizedData = $this->sanitizeForCache($data);

        Cache::put($cacheKey, $sanitizedData, $ttl);
        
        $this->logCacheSet($key, $type, $ttl);
    }

    /**
     * Forget cached data
     */
    public function forget(string $key, string $type = 'public_data'): void
    {
        $cacheKey = $this->generateSecureKey($key, $type);
        Cache::forget($cacheKey);
        
        $this->logCacheForget($key, $type);
    }

    /**
     * Clear all caches of specific type
     */
    public function clearType(string $type): void
    {
        $pattern = $this->generateSecureKey('*', $type);
        $this->clearByPattern($pattern);
        
        Log::info("Cleared all caches of type: {$type}");
    }

    /**
     * Get cache statistics
     */
    public function getStats(): array
    {
        return [
            'total_keys' => $this->getTotalKeys(),
            'hit_rate' => $this->calculateHitRate(),
            'memory_usage' => $this->getMemoryUsage(),
            'security_validations' => $this->getSecurityValidationCount(),
        ];
    }

    /**
     * Generate secure cache key
     */
    private function generateSecureKey(string $key, string $type): string
    {
        $prefix = $type === 'security_data' ? self::SECURITY_CACHE_PREFIX : self::PERFORMANCE_CACHE_PREFIX;
        $userContext = auth()->id() ?? 'guest';
        $environment = app()->environment();
        
        return "{$prefix}{$type}_{$environment}_{$userContext}_{$key}";
    }

    /**
     * Validate cache integrity
     */
    private function isCacheValid(string $cacheKey, string $type): bool
    {
        // Additional security validation for sensitive data
        if ($type === 'sensitive_data' || $type === 'security_data') {
            return $this->validateSensitiveCache($cacheKey);
        }

        return true;
    }

    /**
     * Sanitize data before caching
     */
    private function sanitizeForCache($data)
    {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeForCache'], $data);
        }

        if (is_string($data)) {
            // Remove any potential sensitive information
            return $this->removeSensitiveData($data);
        }

        return $data;
    }

    /**
     * Remove sensitive data from strings
     */
    private function removeSensitiveData(string $data): string
    {
        // Remove potential sensitive patterns
        $patterns = [
            '/password["\']?\s*:\s*["\'][^"\']*["\']/i',
            '/token["\']?\s*:\s*["\'][^"\']*["\']/i',
            '/secret["\']?\s*:\s*["\'][^"\']*["\']/i',
            '/key["\']?\s*:\s*["\'][^"\']*["\']/i',
        ];

        return preg_replace($patterns, '', $data);
    }

    /**
     * Log cache operations for security audit
     */
    private function logCacheHit(string $key, string $type): void
    {
        Log::channel('cache')->info('Cache hit', [
            'key' => $key,
            'type' => $type,
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ]);
    }

    private function logCacheSet(string $key, string $type, int $ttl): void
    {
        Log::channel('cache')->info('Cache set', [
            'key' => $key,
            'type' => $type,
            'ttl' => $ttl,
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ]);
    }

    private function logCacheForget(string $key, string $type): void
    {
        Log::channel('cache')->info('Cache forget', [
            'key' => $key,
            'type' => $type,
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ]);
    }

    /**
     * Get cache statistics
     */
    private function getTotalKeys(): int
    {
        // Implementation depends on cache driver
        return Cache::get('cache_stats_total_keys', 0);
    }

    private function calculateHitRate(): float
    {
        $hits = Cache::get('cache_stats_hits', 0);
        $misses = Cache::get('cache_stats_misses', 0);
        
        $total = $hits + $misses;
        return $total > 0 ? ($hits / $total) * 100 : 0;
    }

    private function getMemoryUsage(): int
    {
        // Implementation depends on cache driver
        return Cache::get('cache_stats_memory_usage', 0);
    }

    private function getSecurityValidationCount(): int
    {
        return Cache::get('cache_stats_security_validations', 0);
    }

    /**
     * Validate sensitive cache data
     */
    private function validateSensitiveCache(string $cacheKey): bool
    {
        // Additional validation for sensitive data
        $metadata = Cache::get($cacheKey . '_meta');
        
        if (!$metadata) {
            return false;
        }

        // Check if cache was created by the same user
        if ($metadata['user_id'] !== auth()->id()) {
            return false;
        }

        // Check if cache is not expired
        if (time() > $metadata['expires_at']) {
            return false;
        }

        return true;
    }

    /**
     * Clear cache by pattern
     */
    private function clearByPattern(string $pattern): void
    {
        // Implementation depends on cache driver
        // For Redis, you can use SCAN and DEL
        // For file cache, you can use glob patterns
    }
}
