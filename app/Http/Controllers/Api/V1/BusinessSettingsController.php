<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Services\BusinessSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * BusinessSettingsController - Handles business settings API endpoints
 * 
 * Aziz here - this endpoint was getting called twice on startup with zero caching!
 * Added 24-hour cache since these settings change maybe once per month.
 * Also added ETag support for conditional requests.
 */
class BusinessSettingsController extends Controller {
    
    protected $businessSettingsService;

    public function __construct(BusinessSettingsService $businessSettingsService)
    {
        $this->businessSettingsService = $businessSettingsService;
    }

    /**
     * Get mobile app home screen setup settings
     * 
     * Cached for 24 hours since these settings change very rarely
     * Supports ETag for conditional requests (If-None-Match header)
     * 
     * aziz: Now uses BusinessSettingsService to eliminate N+1 queries and centralize module logic 🔥
     */
    public function get_mobile_app_settings(Request $request){
        // Get current module from middleware (ModuleCheckMiddleware sets this)
        $currentModule = config('module.current_module_data');
        
        // aziz: Fallback - get module from header if config not set (safety check) 🔥
        if (!$currentModule && $request->hasHeader('moduleId')) {
            $moduleIdFromHeader = $request->header('moduleId');
            $currentModule = \App\Models\Module::find($moduleIdFromHeader);
            if ($currentModule) {
                config(['module.current_module_data' => $currentModule]);
            }
        }
        
        $moduleId = $currentModule ? (is_object($currentModule) ? $currentModule->id : (is_array($currentModule) ? $currentModule['id'] : null)) : null;
        
        // aziz: Include module_id in cache key so different modules get different cached responses 🔥
        // Note: This endpoint doesn't use zoneIds (for backward compatibility), so cache key is simpler
        $cacheKey = 'mobile_app_settings_' . ($moduleId ?? 'global');
        
        // Check ETag for conditional request (304 Not Modified)
        $cachedETag = Cache::get("{$cacheKey}_etag");
        if ($cachedETag && $request->header('If-None-Match') === $cachedETag) {
            return response()->json([], 304)
                ->header('ETag', $cachedETag)
                ->header('Cache-Control', 'public, max-age=86400');
        }
        
        // aziz: Use BusinessSettingsService to get settings (no N+1, centralized module logic) 🔥
        // Note: checkDataExistence = false for this endpoint (simpler, doesn't need zoneIds)
        $settings = $this->businessSettingsService->getCachedSettings(
            $moduleId,
            [], // No zoneIds for this endpoint (backward compatibility)
            false, // checkDataExistence = false (simpler endpoint)
            24 // 24 hours cache
        );
        
        // Generate ETag from response content
        $etag = md5(json_encode($settings));
        Cache::put("{$cacheKey}_etag", $etag, now()->addHours(24));
        
        return response()->json($settings)
            ->header('ETag', $etag)
            ->header('Cache-Control', 'public, max-age=86400')
            ->header('Last-Modified', gmdate('D, d M Y H:i:s', time()) . ' GMT');
    }

}
