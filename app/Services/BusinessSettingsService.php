<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Offer;
use App\Models\Store;
use Illuminate\Support\Facades\Cache;

/**
 * BusinessSettingsService
 * 
 * Centralized service for business settings retrieval and module-specific logic.
 * Eliminates code duplication across HomeUnifiedController, BusinessSettingsController, and ConfigController.
 * 
 * Features:
 * - Batch database queries (no N+1)
 * - Module-specific section visibility rules
 * - Zone-aware caching
 * - Data existence checks for dynamic section visibility
 */
class BusinessSettingsService
{
    /**
     * Get all business settings keys that should be retrieved
     * 
     * @return array
     */
    public function getSettingsKeys(): array
    {
        return [
            'categories_section', 'banners_section', 'visit_again_section',
            'popular_products_section', 'flash_sales_section', 'campaigns_basic_section',
            'advertisement_list_section', 'popular_stores_section', 'brand_section',
            'discounted_products_section', 'most_reviewed_products_section',
            'top_stores_offers_near_me_section', 'featured_products_section',
            'top_restaurants_section', 'all_restaurants_section', 'all_stores_section', 'offers_section'
        ];
    }

    /**
     * Get business settings for a module and zones
     * 
     * Uses batch query (whereIn) to avoid N+1 pattern.
     * Applies module-specific rules and data existence checks.
     * 
     * @param int|null $moduleId Module ID
     * @param string|null $moduleType Module type (ecommerce, food, grocery, pharmacy)
     * @param array $zoneIds Zone IDs array
     * @param bool $checkDataExistence Whether to check if data exists for dynamic sections (Module 3)
     * @return array Business settings with section visibility flags
     */
    public function getSettings(
        ?int $moduleId = null,
        ?string $moduleType = null,
        array $zoneIds = [],
        bool $checkDataExistence = false
    ): array {
        $keys = $this->getSettingsKeys();
        
        // Batch query - get all settings in one query (no N+1)
        $settings = BusinessSetting::whereIn('key', $keys)
            ->pluck('value', 'key')
            ->toArray();
        
        // Initialize result with defaults (0 if not found in DB)
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = isset($settings[$key]) && $settings[$key] !== null ? (int) $settings[$key] : 0;
        }

        // Apply module-specific rules
        $this->applyModuleRules($result, $moduleId, $moduleType, $zoneIds, $checkDataExistence);
        
        return $result;
    }

    /**
     * Apply module-specific section visibility rules
     * 
     * @param array &$result Reference to result array (modified in place)
     * @param int|null $moduleId Module ID
     * @param string|null $moduleType Module type
     * @param array $zoneIds Zone IDs for data existence checks
     * @param bool $checkDataExistence Whether to check data existence
     * @return void
     */
    protected function applyModuleRules(
        array &$result,
        ?int $moduleId,
        ?string $moduleType,
        array $zoneIds,
        bool $checkDataExistence
    ): void {
        // Module 3 (Ecommerce) - Dynamic visibility based on data existence
        if ($moduleId === 3 || $moduleType === 'ecommerce') {
            $result['categories_section'] = 1; // Always
            $result['all_stores_section'] = 1; // Always
            
            if ($checkDataExistence && !empty($zoneIds)) {
                // Dynamic visibility: only show sections if data exists
                $result['banners_section'] = $this->hasBanners($zoneIds, $moduleId) ? 1 : 0;
                $result['brand_section'] = $this->hasBrands($zoneIds, $moduleId) ? 1 : 0;
                $result['offers_section'] = $this->hasOffers($zoneIds, $moduleId) ? 1 : 0;
            } else {
                // Fallback: use DB value if not checking existence
                // (preserves existing behavior when checkDataExistence = false)
            }
        }

        // Module 6 & 9 (Food) - Always show certain sections
        if ($moduleId === 6 || $moduleId === 9 || $moduleType === 'food') {
            $result['categories_section'] = 1; // Always
            $result['banners_section'] = 1; // Always
            $result['top_restaurants_section'] = 1; // Always
            
            if ($checkDataExistence && !empty($zoneIds)) {
                $result['all_restaurants_section'] = $this->hasStores($zoneIds, $moduleId) ? 1 : 0;
            }
        }

        // Module 7 (Grocery) - Always show categories and stores
        if ($moduleId === 7 || $moduleType === 'grocery') {
            $result['categories_section'] = 1; // Always
            $result['all_stores_section'] = 1; // Always
        }

        // Module 8 (Pharmacy) - Always show categories and stores
        if ($moduleId === 8 || $moduleType === 'pharmacy') {
            $result['categories_section'] = 1; // Always
            $result['all_stores_section'] = 1; // Always
        }
    }

    /**
     * Check if banners exist for given zones and module
     * Uses ->exists() for O(1) performance (stops at first match)
     * 
     * @param array $zoneIds Zone IDs
     * @param int $moduleId Module ID
     * @return bool
     */
    public function hasBanners(array $zoneIds, int $moduleId): bool
    {
        // aziz: Empty zoneIds array = no zones = no banners (safe early return) 🔥
        if (empty($zoneIds)) {
            return false;
        }
        
        return Banner::query()
            ->whereHas('zone', fn($q) => $q->whereIn('id', $zoneIds))
            ->where('module_id', $moduleId)
            ->where('status', 1)
            ->exists();
    }

    /**
     * Check if brands exist for given zones and module
     * Uses ->exists() for O(1) performance
     * 
     * @param array $zoneIds Zone IDs
     * @param int $moduleId Module ID
     * @return bool
     */
    public function hasBrands(array $zoneIds, int $moduleId): bool
    {
        // aziz: Empty zoneIds array = no zones = no brands (safe early return) 🔥
        if (empty($zoneIds)) {
            return false;
        }
        
        // Brands don't have zone_id directly, check via items that belong to stores in zones
        return Brand::query()
            ->where('module_id', $moduleId)
            ->where('status', 1)
            ->whereHas('items', function($q) use ($zoneIds) {
                $q->where('status', 1)
                  ->whereHas('store', fn($sq) => $sq->whereIn('zone_id', $zoneIds));
            })
            ->exists();
    }

    /**
     * Check if offers exist for given zones and module
     * Uses ->exists() for O(1) performance
     * 
     * @param array $zoneIds Zone IDs
     * @param int $moduleId Module ID
     * @return bool
     */
    public function hasOffers(array $zoneIds, int $moduleId): bool
    {
        // aziz: Empty zoneIds array = no zones = no offers (safe early return) 🔥
        if (empty($zoneIds)) {
            return false;
        }
        
        $query = Offer::query();
        
        // Check if Offer model has zones relationship
        if (method_exists(Offer::class, 'zones')) {
            $query->whereHas('zones', fn($q) => $q->whereIn('zones.id', $zoneIds));
        }
        
        // Check if Offer model has module relationship
        if (method_exists(Offer::class, 'module')) {
            $query->whereHas('module', fn($q) => $q->where('id', $moduleId));
        } else {
            // Fallback - check via items if module relationship doesn't exist
            $query->whereHas('items', function($q) use ($moduleId, $zoneIds) {
                $q->where('status', 1)
                  ->where('module_id', $moduleId)
                  ->whereHas('store', fn($sq) => $sq->whereIn('zone_id', $zoneIds));
            });
        }
        
        return $query->active()->exists();
    }

    /**
     * Check if stores exist for given zones and module
     * Uses ->exists() for O(1) performance
     * 
     * @param array $zoneIds Zone IDs
     * @param int $moduleId Module ID
     * @return bool
     */
    public function hasStores(array $zoneIds, int $moduleId): bool
    {
        // aziz: Empty zoneIds array = no zones = no stores (safe early return) 🔥
        if (empty($zoneIds)) {
            return false;
        }
        
        return Store::query()
            ->whereIn('zone_id', $zoneIds)
            ->where('module_id', $moduleId)
            ->where('status', 1)
            ->exists();
    }

    /**
     * Get cached business settings with zone and module awareness
     * 
     * @param int|null $moduleId Module ID
     * @param array $zoneIds Zone IDs
     * @param bool $checkDataExistence Whether to check data existence
     * @param int $cacheHours Cache TTL in hours (default 24)
     * @return array
     */
    public function getCachedSettings(
        ?int $moduleId = null,
        array $zoneIds = [],
        bool $checkDataExistence = false,
        int $cacheHours = 24
    ): array {
        // Get module type if moduleId provided
        $moduleType = null;
        if ($moduleId) {
            $module = \App\Models\Module::find($moduleId);
            $moduleType = $module ? $module->module_type : null;
        }
        
        // Build cache key with moduleId and zoneId to prevent cross-zone/module leakage
        $zoneKey = md5(json_encode($zoneIds));
        $cacheKey = 'mobile_app_settings_' . ($moduleId ?? 'global') . '_' . $zoneKey . '_' . ($checkDataExistence ? '1' : '0');
        
        // Build cache tags for smart invalidation
        $cacheTags = [
            'business_settings',
            "module_" . ($moduleId ?? 'global'),
            "zone_{$zoneKey}"
        ];
        
        return Cache::tags($cacheTags)->remember($cacheKey, now()->addHours($cacheHours), function () use (
            $moduleId, $moduleType, $zoneIds, $checkDataExistence
        ) {
            return $this->getSettings($moduleId, $moduleType, $zoneIds, $checkDataExistence);
        });
    }
}


