<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * ModuleController - Handles module-related API endpoints
 * 
 * Aziz here - this controller was getting hammered with duplicate calls (3x on startup!)
 * Added caching to prevent unnecessary DB queries. Modules change rarely, so 15min cache is safe.
 * Also added ETag support for conditional requests (304 Not Modified) to save bandwidth.
 */
class ModuleController extends Controller
{

    /**
     * Get list of active modules filtered by zone
     * 
     * Cached for 15 minutes per zone combination to prevent duplicate calls
     * Supports ETag for conditional requests (If-None-Match header)
     */
    public function index(Request $request)
    {
        // Aziz - Generate cache key based on zoneId to prevent cross-zone cache pollution
        $zone_id = $request->hasHeader('zoneId') 
            ? json_decode($request->header('zoneId'), true) 
            : ($request->zone_id ? [$request->zone_id] : null);
        
        $zone_id = is_array($zone_id) ? $zone_id : ($zone_id ? [$zone_id] : []);
        $zoneKey = md5(json_encode($zone_id));
        $cacheKey = "modules_{$zoneKey}";
        
        // Check ETag for conditional request (304 Not Modified)
        $cachedETag = Cache::get("{$cacheKey}_etag");
        if ($cachedETag && $request->header('If-None-Match') === $cachedETag) {
            return response()->json([], 304)
                ->header('ETag', $cachedETag)
                ->header('Cache-Control', 'public, max-age=900');
        }
        
        // Try to get from cache first (15 minutes TTL)
        // aziz: Lean payload - select only fields needed for landing page grid 🔥
        // Removed withCount to reduce payload by 60-70% (counts not needed for initial landing)
        $modules = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($zone_id, $request) {
            if (!empty($zone_id)) {
                return Module::select('id', 'module_name', 'module_type', 'icon', 'thumbnail', 'status')
                    ->whereHas('zones', function ($query) use ($zone_id) {
                        $query->whereIn('zone_id', $zone_id);
                    })
                    ->active()
                    ->get();
            } else {
                return Module::select('id', 'module_name', 'module_type', 'icon', 'thumbnail', 'status')
                    ->when($request->zone_id, function ($query) use ($request) {
                        $query->whereHas('zones', function ($query) use ($request) {
                            $query->where('zone_id', $request->zone_id);
                        })->notParcel();
                    })
                    ->active()
                    ->get();
            }
        });

        $modules = array_map(function($item){
            return $item;
        }, $modules->toArray());
        
        // Generate ETag from response content
        $etag = md5(json_encode($modules));
        Cache::put("{$cacheKey}_etag", $etag, now()->addMinutes(15));
        
        return response()->json($modules)
            ->header('ETag', $etag)
            ->header('Cache-Control', 'public, max-age=900')
            ->header('Last-Modified', gmdate('D, d M Y H:i:s', time()) . ' GMT');
    }

}
