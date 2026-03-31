<?php

namespace App\Repositories;

use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * BusinessSettingRepository
 * 
 * Handles all business setting operations with caching and optimization
 * Reduces database queries and improves performance for dashboard operations
 */
class BusinessSettingRepository
{
    private const CACHE_TTL = 300; // 5 minutes
    private const CACHE_PREFIX = 'business_settings';
    
    /**
     * Get settings by multiple keys with caching
     * 
     * @param array $keys Array of setting keys to retrieve
     * @return array Associative array of key-value pairs
     */
    public function getSettingsByKeys(array $keys): array
    {
        $cacheKey = $this->generateCacheKey($keys);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($keys) {
            return BusinessSetting::whereIn('key', $keys)
                ->pluck('value', 'key')
                ->toArray();
        });
    }
    
    /**
     * Get a single setting by key with caching
     * 
     * @param string $key Setting key
     * @param mixed $default Default value if setting not found
     * @return mixed Setting value or default
     */
    public function getSetting(string $key, $default = null)
    {
        $cacheKey = $this->generateCacheKey([$key]);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($key, $default) {
            $setting = BusinessSetting::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }
    
    /**
     * Get all business settings with caching
     * 
     * @return array All settings as key-value pairs
     */
    public function getAllSettings(): array
    {
        return Cache::remember(self::CACHE_PREFIX . '_all', self::CACHE_TTL, function () {
            return BusinessSetting::pluck('value', 'key')->toArray();
        });
    }
    
    /**
     * Update or create a setting
     * 
     * @param string $key Setting key
     * @param string $value Setting value
     * @return void
     */
    public function updateSetting(string $key, string $value): void
    {
        BusinessSetting::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
        
        // Clear related caches
        $this->clearSettingsCache($key);
        
        Log::info('Business setting updated', ['key' => $key]);
    }
    
    /**
     * Update multiple settings at once
     * 
     * @param array $settings Associative array of key-value pairs
     * @return void
     */
    public function updateMultipleSettings(array $settings): void
    {
        foreach ($settings as $key => $value) {
            $this->updateSetting($key, $value);
        }
        
        // Clear all settings cache
        $this->clearAllSettingsCache();
        
        Log::info('Multiple business settings updated', ['count' => count($settings)]);
    }
    
    /**
     * Delete a setting
     * 
     * @param string $key Setting key to delete
     * @return bool Success status
     */
    public function deleteSetting(string $key): bool
    {
        $deleted = BusinessSetting::where('key', $key)->delete();
        
        if ($deleted) {
            $this->clearSettingsCache($key);
            Log::info('Business setting deleted', ['key' => $key]);
        }
        
        return $deleted > 0;
    }
    
    /**
     * Clear cache for specific setting keys
     * 
     * @param string|array $keys Setting key(s) to clear cache for
     * @return void
     */
    public function clearSettingsCache($keys): void
    {
        if (is_string($keys)) {
            $keys = [$keys];
        }
        
        foreach ($keys as $key) {
            $cacheKey = $this->generateCacheKey([$key]);
            Cache::forget($cacheKey);
        }
        
        // Also clear the all settings cache
        Cache::forget(self::CACHE_PREFIX . '_all');
    }
    
    /**
     * Clear all business settings cache
     * 
     * @return void
     */
    public function clearAllSettingsCache(): void
    {
        Cache::forget(self::CACHE_PREFIX . '_all');
        Log::info('All business settings cache cleared');
    }
    
    /**
     * Generate cache key for settings
     * 
     * @param array $keys Setting keys
     * @return string Cache key
     */
    private function generateCacheKey(array $keys): string
    {
        sort($keys); // Ensure consistent cache key generation
        return self::CACHE_PREFIX . '_' . md5(implode(',', $keys));
    }
    
    /**
     * Get dashboard-specific settings with optimized caching
     * 
     * @return array Dashboard settings
     */
    public function getDashboardSettings(): array
    {
        $dashboardKeys = [
            'app_name',
            'app_logo',
            'currency',
            'tamimi_cron_time',
            'carrefour_cron_time',
            'panda_cron_time',
            'business_name',
            'business_phone',
            'business_email',
            'business_address',
            'footer_text',
            'meta_title',
            'meta_description',
            'meta_keywords',
        ];
        
        return $this->getSettingsByKeys($dashboardKeys);
    }
    
    /**
     * Warm up cache for frequently accessed settings
     * 
     * @return void
     */
    public function warmCache(): void
    {
        $this->getAllSettings();
        $this->getDashboardSettings();
        
        Log::info('Business settings cache warmed up');
    }
}
