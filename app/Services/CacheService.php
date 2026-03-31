<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Collection;

/**
 * CacheService
 * 
 * Handles comprehensive caching strategy for the application
 * Provides optimized caching for different data types with appropriate TTL
 */
class CacheService
{
    private const DEFAULT_TTL = 300; // 5 minutes
    
    // Cache keys for different data types
    private const CACHE_KEYS = [
        'business_settings' => 'business_settings',
        'popular_items' => 'popular_items',
        'active_stores' => 'active_stores',
        'categories' => 'categories',
        'dashboard_stats' => 'dashboard_stats',
        'user_permissions' => 'user_permissions',
        'zones' => 'zones',
        'modules' => 'modules',
        'banners' => 'banners',
        'app_config' => 'app_config',
    ];
    
    // Cache TTL for different data types (in seconds)
    private const CACHE_TTL = [
        'business_settings' => 300,    // 5 minutes
        'popular_items' => 600,        // 10 minutes
        'active_stores' => 900,        // 15 minutes
        'categories' => 1800,          // 30 minutes
        'dashboard_stats' => 300,      // 5 minutes
        'user_permissions' => 3600,    // 1 hour
        'zones' => 7200,               // 2 hours
        'modules' => 7200,             // 2 hours
        'banners' => 1800,             // 30 minutes
        'app_config' => 3600,          // 1 hour
    ];
    
    /**
     * Get business settings with caching
     * 
     * @return array Business settings
     */
    public function getBusinessSettings(): array
    {
        return Cache::remember(self::CACHE_KEYS['business_settings'], self::CACHE_TTL['business_settings'], function () {
            return \App\Models\BusinessSetting::pluck('value', 'key')->toArray();
        });
    }
    
    /**
     * Get popular items with caching
     * 
     * @param int $limit Number of items to retrieve
     * @return Collection Popular items
     */
    public function getPopularItems(int $limit = 20): Collection
    {
        return Cache::remember(self::CACHE_KEYS['popular_items'], self::CACHE_TTL['popular_items'], function () use ($limit) {
            return \App\Models\Item::select(['id', 'name', 'price', 'image', 'store_id', 'category_id', 'avg_rating', 'order_count'])
                ->with(['store:id,name,logo', 'category:id,name'])
                ->where('is_popular', 1)
                ->where('status', 1)
                ->orderBy('order_count', 'desc')
                ->limit($limit)
                ->get();
        });
    }
    
    /**
     * Get active stores with caching
     * 
     * @param int $limit Number of stores to retrieve
     * @return Collection Active stores
     */
    public function getActiveStores(int $limit = 50): Collection
    {
        return Cache::remember(self::CACHE_KEYS['active_stores'], self::CACHE_TTL['active_stores'], function () use ($limit) {
            return \App\Models\Store::select(['id', 'name', 'logo', 'address', 'phone', 'avg_rating', 'zone_id'])
                ->with(['zone:id,name'])
                ->where('active', 1)
                ->orderBy('avg_rating', 'desc')
                ->limit($limit)
                ->get();
        });
    }
    
    /**
     * Get categories with caching
     * 
     * @return Collection Categories
     */
    public function getCategories(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['categories'], self::CACHE_TTL['categories'], function () {
            return \App\Models\Category::select(['id', 'name', 'image', 'parent_id', 'status'])
                ->where('status', 1)
                ->orderBy('position', 'asc')
                ->get();
        });
    }
    
    /**
     * Get dashboard statistics with caching
     * 
     * @return array Dashboard stats
     */
    public function getDashboardStats(): array
    {
        return Cache::remember(self::CACHE_KEYS['dashboard_stats'], self::CACHE_TTL['dashboard_stats'], function () {
            return [
                'total_orders' => \App\Models\Order::count(),
                'total_revenue' => \App\Models\Order::where('order_status', 'delivered')->sum('order_amount'),
                'active_stores' => \App\Models\Store::where('active', 1)->count(),
                'total_items' => \App\Models\Item::where('status', 1)->count(),
                'total_customers' => \App\Models\User::count(),
                'pending_orders' => \App\Models\Order::where('order_status', 'pending')->count(),
                'processing_orders' => \App\Models\Order::where('order_status', 'processing')->count(),
                'delivered_orders' => \App\Models\Order::where('order_status', 'delivered')->count(),
            ];
        });
    }
    
    /**
     * Get user permissions with caching
     * 
     * @param int $userId User ID
     * @return array User permissions
     */
    public function getUserPermissions(int $userId): array
    {
        $cacheKey = self::CACHE_KEYS['user_permissions'] . '_' . $userId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL['user_permissions'], function () use ($userId) {
            // Implement user permissions logic here
            return [];
        });
    }
    
    /**
     * Get zones with caching
     * 
     * @return Collection Zones
     */
    public function getZones(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['zones'], self::CACHE_TTL['zones'], function () {
            return \App\Models\Zone::select(['id', 'name', 'status'])
                ->where('status', 1)
                ->orderBy('name', 'asc')
                ->get();
        });
    }
    
    /**
     * Get modules with caching
     * 
     * @return Collection Modules
     */
    public function getModules(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['modules'], self::CACHE_TTL['modules'], function () {
            return \App\Models\Module::select(['id', 'module_name', 'module_type', 'status'])
                ->where('status', 1)
                ->orderBy('module_name', 'asc')
                ->get();
        });
    }
    
    /**
     * Get banners with caching
     * 
     * @return Collection Banners
     */
    public function getBanners(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['banners'], self::CACHE_TTL['banners'], function () {
            return \App\Models\Banner::select(['id', 'title', 'image', 'url', 'status'])
                ->where('status', 1)
                ->orderBy('order', 'asc')
                ->get();
        });
    }
    
    /**
     * Get app configuration with caching
     * 
     * @return array App configuration
     */
    public function getAppConfig(): array
    {
        return Cache::remember(self::CACHE_KEYS['app_config'], self::CACHE_TTL['app_config'], function () {
            return [
                'app_name' => config('app.name'),
                'app_url' => config('app.url'),
                'app_env' => config('app.env'),
                'app_debug' => config('app.debug'),
                'timezone' => config('app.timezone'),
                'locale' => config('app.locale'),
                'fallback_locale' => config('app.fallback_locale'),
            ];
        });
    }
    
    /**
     * Clear specific cache
     * 
     * @param string|null $key Cache key to clear (null to clear all)
     * @return void
     */
    public function clearCache(string $key = null): void
    {
        if ($key) {
            Cache::forget($key);
            Log::info('Cache cleared', ['key' => $key]);
        } else {
            Cache::flush();
            Log::info('All cache cleared');
        }
    }
    
    /**
     * Clear cache by type
     * 
     * @param string $type Cache type to clear
     * @return void
     */
    public function clearCacheByType(string $type): void
    {
        if (isset(self::CACHE_KEYS[$type])) {
            Cache::forget(self::CACHE_KEYS[$type]);
            Log::info('Cache cleared by type', ['type' => $type]);
        }
    }
    
    /**
     * Clear all application cache
     * 
     * @return void
     */
    public function clearAllCache(): void
    {
        foreach (self::CACHE_KEYS as $key) {
            Cache::forget($key);
        }
        
        Log::info('All application cache cleared');
    }
    
    /**
     * Warm up cache for frequently accessed data
     * 
     * @return void
     */
    public function warmCache(): void
    {
        try {
            // Pre-load frequently accessed data
            $this->getBusinessSettings();
            $this->getPopularItems();
            $this->getActiveStores();
            $this->getCategories();
            $this->getDashboardStats();
            $this->getZones();
            $this->getModules();
            $this->getBanners();
            $this->getAppConfig();
            
            Log::info('Cache warming completed successfully');
        } catch (\Exception $e) {
            Log::error('Cache warming failed', ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get cache statistics
     * 
     * @return array Cache statistics
     */
    public function getCacheStats(): array
    {
        $stats = [];
        
        foreach (self::CACHE_KEYS as $type => $key) {
            $stats[$type] = [
                'exists' => Cache::has($key),
                'ttl' => self::CACHE_TTL[$type],
            ];
        }
        
        return $stats;
    }
    
    /**
     * Generate cache key for custom data
     * 
     * @param string $prefix Key prefix
     * @param array $params Additional parameters
     * @return string Cache key
     */
    public function generateCacheKey(string $prefix, array $params = []): string
    {
        if (empty($params)) {
            return $prefix;
        }
        
        ksort($params); // Ensure consistent cache key generation
        return $prefix . '_' . md5(serialize($params));
    }
    
    /**
     * Remember cache with custom key
     * 
     * @param string $key Cache key
     * @param int $ttl Time to live in seconds
     * @param callable $callback Callback to generate data
     * @return mixed Cached data
     */
    public function remember(string $key, int $ttl, callable $callback)
    {
        return Cache::remember($key, $ttl, $callback);
    }
    
    /**
     * Put data in cache
     * 
     * @param string $key Cache key
     * @param mixed $value Data to cache
     * @param int $ttl Time to live in seconds
     * @return void
     */
    public function put(string $key, $value, int $ttl = null): void
    {
        $ttl = $ttl ?? self::DEFAULT_TTL;
        Cache::put($key, $value, $ttl);
    }
    
    /**
     * Get data from cache
     * 
     * @param string $key Cache key
     * @param mixed $default Default value if not found
     * @return mixed Cached data or default
     */
    public function get(string $key, $default = null)
    {
        return Cache::get($key, $default);
    }
    
    /**
     * Check if cache key exists
     * 
     * @param string $key Cache key
     * @return bool True if exists
     */
    public function has(string $key): bool
    {
        return Cache::has($key);
    }
}
