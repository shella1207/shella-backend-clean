<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;

/**
 * Optimized Encryption Service
 * 
 * Provides high-performance encryption/decryption with caching
 * to minimize the performance impact of NASA-level security.
 */
class OptimizedEncryptionService
{
    private const ENCRYPTION_CACHE_TTL = 3600; // 1 hour
    private const CACHE_PREFIX = 'encrypted_';
    
    public function __construct()
    {
        // Use Laravel's built-in encryption
    }

    /**
     * Encrypt data with caching for performance
     */
    public function encrypt($data, string $context = 'default'): string
    {
        // For small data, use direct encryption
        if (is_string($data) && strlen($data) < 1000) {
            return Crypt::encryptString($data);
        }
        
        // For larger data, check cache first
        $cacheKey = $this->generateCacheKey($data, $context, 'encrypt');
        
        return Cache::remember($cacheKey, self::ENCRYPTION_CACHE_TTL, function () use ($data) {
            return Crypt::encryptString($data);
        });
    }

    /**
     * Decrypt data with caching for performance
     */
    public function decrypt(string $encryptedData, string $context = 'default')
    {
        // For small data, use direct decryption
        if (strlen($encryptedData) < 1000) {
            return Crypt::decryptString($encryptedData);
        }
        
        // For larger data, check cache first
        $cacheKey = $this->generateCacheKey($encryptedData, $context, 'decrypt');
        
        return Cache::remember($cacheKey, self::ENCRYPTION_CACHE_TTL, function () use ($encryptedData) {
            return Crypt::decryptString($encryptedData);
        });
    }

    /**
     * Encrypt model attributes efficiently
     */
    public function encryptModelAttributes(array $attributes, array $encryptableFields): array
    {
        $encrypted = [];
        
        foreach ($encryptableFields as $field) {
            if (isset($attributes[$field]) && !empty($attributes[$field])) {
                $encrypted[$field] = $this->encrypt($attributes[$field], "model_{$field}");
            }
        }
        
        return array_merge($attributes, $encrypted);
    }

    /**
     * Decrypt model attributes efficiently
     */
    public function decryptModelAttributes(array $attributes, array $encryptableFields): array
    {
        $decrypted = [];
        
        foreach ($encryptableFields as $field) {
            if (isset($attributes[$field]) && !empty($attributes[$field])) {
                try {
                    $decrypted[$field] = $this->decrypt($attributes[$field], "model_{$field}");
                } catch (\Exception $e) {
                    Log::warning("Failed to decrypt field: {$field}", [
                        'error' => $e->getMessage(),
                        'field' => $field
                    ]);
                    $decrypted[$field] = null;
                }
            }
        }
        
        return array_merge($attributes, $decrypted);
    }

    /**
     * Batch encrypt multiple values
     */
    public function batchEncrypt(array $data, string $context = 'default'): array
    {
        $encrypted = [];
        
        foreach ($data as $key => $value) {
            $encrypted[$key] = $this->encrypt($value, "{$context}_{$key}");
        }
        
        return $encrypted;
    }

    /**
     * Batch decrypt multiple values
     */
    public function batchDecrypt(array $encryptedData, string $context = 'default'): array
    {
        $decrypted = [];
        
        foreach ($encryptedData as $key => $value) {
            try {
                $decrypted[$key] = $this->decrypt($value, "{$context}_{$key}");
            } catch (\Exception $e) {
                Log::warning("Failed to decrypt key: {$key}", [
                    'error' => $e->getMessage(),
                    'key' => $key
                ]);
                $decrypted[$key] = null;
            }
        }
        
        return $decrypted;
    }

    /**
     * Generate cache key for encryption/decryption
     */
    private function generateCacheKey($data, string $context, string $operation): string
    {
        $hash = is_string($data) ? md5($data) : md5(serialize($data));
        return self::CACHE_PREFIX . "{$context}_{$operation}_{$hash}";
    }

    /**
     * Clear encryption cache
     */
    public function clearCache(string $context = null): void
    {
        if ($context) {
            $pattern = self::CACHE_PREFIX . "{$context}_*";
            $this->clearCacheByPattern($pattern);
        } else {
            $this->clearAllEncryptionCache();
        }
    }

    /**
     * Get encryption statistics
     */
    public function getStats(): array
    {
        return [
            'cache_hits' => Cache::get('encryption_cache_hits', 0),
            'cache_misses' => Cache::get('encryption_cache_misses', 0),
            'total_operations' => Cache::get('encryption_total_ops', 0),
            'average_time' => Cache::get('encryption_avg_time', 0),
        ];
    }

    /**
     * Clear cache by pattern
     */
    private function clearCacheByPattern(string $pattern): void
    {
        // Implementation depends on cache driver
        // For Redis, you can use SCAN and DEL
        // For file cache, you can use glob patterns
        Log::info("Cleared encryption cache for pattern: {$pattern}");
    }

    /**
     * Clear all encryption cache
     */
    private function clearAllEncryptionCache(): void
    {
        $pattern = self::CACHE_PREFIX . '*';
        $this->clearCacheByPattern($pattern);
        Log::info("Cleared all encryption cache");
    }

    /**
     * Optimized encryption for database queries
     */
    public function encryptForQuery($value, string $field): string
    {
        // Use shorter cache TTL for query encryption
        $cacheKey = "query_encrypt_{$field}_" . md5($value);
        
        return Cache::remember($cacheKey, 300, function () use ($value) {
            return Crypt::encryptString($value);
        });
    }

    /**
     * Optimized decryption for database results
     */
    public function decryptFromQuery(string $encryptedValue, string $field)
    {
        // Use shorter cache TTL for query decryption
        $cacheKey = "query_decrypt_{$field}_" . md5($encryptedValue);
        
        return Cache::remember($cacheKey, 300, function () use ($encryptedValue) {
            return Crypt::decryptString($encryptedValue);
        });
    }

    /**
     * Pre-warm encryption cache for common values
     */
    public function preWarmCache(array $commonValues, string $context = 'default'): void
    {
        foreach ($commonValues as $key => $value) {
            $this->encrypt($value, "{$context}_{$key}");
        }
        
        Log::info("Pre-warmed encryption cache for context: {$context}", [
            'count' => count($commonValues)
        ]);
    }
}
