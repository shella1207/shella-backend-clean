<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;
use App\Repositories\BusinessSettingRepository;
use App\Services\QueryOptimizerService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * CacheWarm Command
 * 
 * Warms up application caches for better performance
 * Pre-loads frequently accessed data into cache
 */
class CacheWarm extends Command
{
    protected $signature = 'app:cache-warm {--type=all : Specific cache type to warm (business_settings, popular_items, dashboard_stats, all)}';
    protected $description = 'Warm up application caches for better performance';

    private $cacheService;
    private $businessSettingRepository;
    private $queryOptimizer;

    public function __construct()
    {
        parent::__construct();
        
        $this->cacheService = app(CacheService::class);
        $this->businessSettingRepository = app(\App\Repositories\BusinessSettingRepository::class);
        $this->queryOptimizer = app(QueryOptimizerService::class);
    }

    public function handle()
    {
        $this->info('🔥 Starting cache warming process...');
        
        $type = $this->option('type');
        $startTime = microtime(true);
        
        try {
            switch ($type) {
                case 'business_settings':
                    $this->warmBusinessSettings();
                    break;
                    
                case 'popular_items':
                    $this->warmPopularItems();
                    break;
                    
                case 'dashboard_stats':
                    $this->warmDashboardStats();
                    break;
                    
                case 'all':
                default:
                    $this->warmAllCaches();
                    break;
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            $this->info("✅ Cache warming completed successfully in {$executionTime}ms");
            
            Log::info('Cache warming completed', [
                'type' => $type,
                'execution_time_ms' => $executionTime
            ]);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("❌ Cache warming failed: {$e->getMessage()}");
            
            Log::error('Cache warming failed', [
                'type' => $type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }

    /**
     * Warm all caches
     */
    private function warmAllCaches(): void
    {
        $this->info('📊 Warming all caches...');
        
        $this->warmBusinessSettings();
        $this->warmPopularItems();
        $this->warmDashboardStats();
        $this->warmCategoryCache();
        $this->warmStoreCache();
        $this->warmZoneCache();
        $this->warmUserCache();
        $this->warmOrderCache();
        $this->warmBannerCache();
        $this->warmAddonCache();
        $this->warmCouponCache();
    }

    /**
     * Warm business settings cache
     */
    private function warmBusinessSettings(): void
    {
        $this->line('  🔧 Warming business settings cache...');
        
        // Warm all business settings
        $this->businessSettingRepository->getAllSettings();
        
        // Warm specific frequently accessed settings
        $this->businessSettingRepository->getSettingsByKeys([
            'app_name',
            'app_logo',
            'currency',
            'business_name',
            'business_phone',
            'business_email',
            'business_address',
            'footer_text',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'tamimi_cron_time',
            'carrefour_cron_time',
            'panda_cron_time'
        ]);
        
        $this->line('  ✅ Business settings cache warmed');
    }

    /**
     * Warm popular items cache
     */
    private function warmPopularItems(): void
    {
        $this->line('  🏆 Warming popular items cache...');
        
        try {
            $this->cacheService->getPopularItems();
            $this->line('  ✅ Popular items cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Popular items cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm dashboard stats cache
     */
    private function warmDashboardStats(): void
    {
        $this->line('  📈 Warming dashboard stats cache...');
        
        try {
            $this->cacheService->getDashboardStats();
            $this->line('  ✅ Dashboard stats cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Dashboard stats cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm category cache
     */
    private function warmCategoryCache(): void
    {
        $this->line('  📂 Warming category cache...');
        
        try {
            $this->cacheService->getCategories();
            $this->line('  ✅ Category cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Category cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm store cache
     */
    private function warmStoreCache(): void
    {
        $this->line('  🏪 Warming store cache...');
        
        try {
            $this->cacheService->getStores();
            $this->line('  ✅ Store cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Store cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm zone cache
     */
    private function warmZoneCache(): void
    {
        $this->line('  🌍 Warming zone cache...');
        
        try {
            $this->cacheService->getZones();
            $this->line('  ✅ Zone cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Zone cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm user cache
     */
    private function warmUserCache(): void
    {
        $this->line('  👥 Warming user cache...');
        
        try {
            $this->cacheService->getUsers();
            $this->line('  ✅ User cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ User cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm order cache
     */
    private function warmOrderCache(): void
    {
        $this->line('  📦 Warming order cache...');
        
        try {
            $this->cacheService->getOrders();
            $this->line('  ✅ Order cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Order cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm banner cache
     */
    private function warmBannerCache(): void
    {
        $this->line('  🎨 Warming banner cache...');
        
        try {
            $this->cacheService->getBanners();
            $this->line('  ✅ Banner cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Banner cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm addon cache
     */
    private function warmAddonCache(): void
    {
        $this->line('  ➕ Warming addon cache...');
        
        try {
            $this->cacheService->getAddons();
            $this->line('  ✅ Addon cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Addon cache warming failed: {$e->getMessage()}");
        }
    }

    /**
     * Warm coupon cache
     */
    private function warmCouponCache(): void
    {
        $this->line('  🎫 Warming coupon cache...');
        
        try {
            $this->cacheService->getCoupons();
            $this->line('  ✅ Coupon cache warmed');
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Coupon cache warming failed: {$e->getMessage()}");
        }
    }
}
