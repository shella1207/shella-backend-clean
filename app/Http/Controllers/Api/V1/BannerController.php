<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Banner;
use App\Models\Campaign;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\CentralLogics\BannerLogic;
use App\CentralLogics\ModuleHelper;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

/**
 * BannerController - Handles banner-related API endpoints
 * 
 * aziz: Refactored to use ModuleHelper instead of hardcoded module IDs 🔥
 * Landing Page uses featured=1 to get promotional module banners without requiring moduleId header 💀
 */
class BannerController extends Controller
{

    // With Caching
    public function get_banners(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $zone_id = $request->header('zoneId');
        $featuredParam = $request->query('featured');
        
        // aziz: when featured=1, always return promotional module banners regardless of current module 🔥
        // this ensures consistent featured banners across all modules (Landing Page anchor logic)
        $targetModuleId = null;
        $featured = false;
        if ($featuredParam == '1' || $featuredParam === 1 || $featuredParam === 'true') {
            $featured = true;
            $targetModuleId = ModuleHelper::getPromotionalModuleId();
        }
        
        // Aziz - FIX: Include module_id in cache key to prevent cross-module cache pollution
        $moduleId = config('module.current_module_data');
        $currentModuleId = is_object($moduleId) ? ($moduleId->id ?? 'no_module') : ($moduleId['id'] ?? 'no_module');
        $cacheModuleId = $targetModuleId ?? $currentModuleId;
        $bannersCacheKey = 'banners_' . md5($zone_id . '_' . ($featured ? 'featured' : 'all') . '_' . $cacheModuleId);
        $banners = Cache::remember($bannersCacheKey, now()->addHours(5), function () use ($zone_id, $featured, $targetModuleId) {
            return BannerLogic::get_banners($zone_id, $featured, $targetModuleId);
        });

        $campaigns = [];
        if (!$featured) {
            $moduleData = config('module.current_module_data');
            $moduleId = is_object($moduleData) ? ($moduleData->id ?? 'default') : ($moduleData['id'] ?? 'default');

            // Redis cache key for campaigns
            $campaignsCacheKey = 'campaigns_' . md5($zone_id . '_' . $moduleId);
            $campaigns = Cache::remember($campaignsCacheKey, now()->addHours(5), function () use ($zone_id) {
                return Campaign::whereHas('module.zones', function ($query) use ($zone_id) {
                    $query->whereIn('zones.id', json_decode($zone_id, true));
                })
                ->when(config('module.current_module_data'), function ($query) use ($zone_id) {
                    $moduleData = config('module.current_module_data');
                    $moduleId = is_object($moduleData) ? ($moduleData->id ?? null) : ($moduleData['id'] ?? null);
                    $allZoneService = is_object($moduleData) ? ($moduleData->all_zone_service ?? false) : ($moduleData['all_zone_service'] ?? false);
                    if ($moduleId) {
                        $query->module($moduleId);
                    }
                    if (!$allZoneService) {
                        $query->whereHas('stores', function ($q) use ($zone_id) {
                            $q->whereIn('zone_id', json_decode($zone_id, true));
                        });
                    }
                })
                ->running()
                ->active()
                ->get();
            });
        }

        try {
            return response()->json([
                'campaigns' => Helpers::basic_campaign_data_formatting($campaigns, true),
                'banners' => $banners
            ], 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }
    // Without Caching
    // public function get_banners(Request $request)
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         $errors = [];
    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 403);
    //     }
    //     $zone_id= $request->header('zoneId');
    //     $banners = BannerLogic::get_banners($zone_id, $request->query('featured'));
    //     $campaigns = [];
    //     if(!$request->featured)
    //     {
    //         $moduleData = config('module.current_module_data');
    //         $moduleId = isset($moduleData['id']) ? $moduleData['id'] : 'default';
    //         $cacheKey = 'campaigns_' . md5($zone_id . '_' . $moduleId);
    //         $campaigns = Cache::remember($cacheKey, now()->addMinutes(20), function() use ($zone_id) {
    //             return Campaign::whereHas('module.zones', function($query) use($zone_id) {
    //                 $query->whereIn('zones.id', json_decode($zone_id, true));
    //             })
    //                 ->when(config('module.current_module_data'), function($query) use($zone_id) {
    //                     $query->module(config('module.current_module_data')['id']);
    //                     if (!config('module.current_module_data')['all_zone_service']) {
    //                         $query->whereHas('stores', function($q) use($zone_id) {
    //                             $q->whereIn('zone_id', json_decode($zone_id, true));
    //                         });
    //                     }
    //                 })
    //                 ->running()
    //                 ->active()
    //                 ->get();
    //         });
    //     }

    //     try {
    //         return response()->json(['campaigns'=>Helpers::basic_campaign_data_formatting($campaigns, true),'banners'=>$banners], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([], 200);
    //     }
    // }

    public function get_store_banners(Request $request,$store_id)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $zone_id= $request->header('zoneId');
        $moduleData = config('module.current_module_data');
        $moduleId = is_object($moduleData) ? ($moduleData->id ?? 'default') : ($moduleData['id'] ?? 'default');
        $cacheKey = 'banners_' . md5(implode('_', [
                $zone_id,
                $moduleId,
                $store_id
            ]));
        $banners = Cache::remember($cacheKey, now()->addMinutes(20), function() use ($zone_id, $store_id) {
            $banners = Banner::active();

            $allZoneService = false; // Track if all_zone_service is enabled
            if (config('module.current_module_data')) {
                $moduleData = config('module.current_module_data');
                $currentModuleId = is_object($moduleData) ? ($moduleData->id ?? null) : ($moduleData['id'] ?? null);
                $allZoneService = is_object($moduleData) ? ($moduleData->all_zone_service ?? false) : ($moduleData['all_zone_service'] ?? false);
                if ($currentModuleId) {
                    $banners = $banners->whereHas('zone.modules', function($query) use ($currentModuleId) {
                        $query->where('modules.id', $currentModuleId);
                    })
                        ->module($currentModuleId);
                }
            }

            // aziz: Only filter by zone_id if all_zone_service is disabled 🔥
            // When all_zone_service = 1, show banners from all active zones
            $banners = $banners->when(!$allZoneService, function($query) use ($zone_id) {
                    $query->whereIn('zone_id', json_decode($zone_id, true));
                })
                ->whereHas('module', function($query) {
                    $query->active();
                })
                ->where('data', $store_id)
                ->where('created_by', 'store')
                ->get();

            return $banners;
        });

        return response()->json($banners, 200);
    }
}
