<?php

namespace App\CentralLogics;

use App\Models\Banner;
use App\Models\Item;
use App\Models\Store;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\Cache;

class BannerLogic
{
    public static function get_banners($zone_id, $featured = false, $moduleId = null)
    {
        // aziz: when featured=1, BannerController passes promotional module ID explicitly 🔥
        // if moduleId is explicitly passed, use it; otherwise use current module from config
        // This allows Landing Page to get promotional module banners without requiring moduleId header
        if ($moduleId === null) {
            $moduleData = config('module.current_module_data');
            $moduleId = is_object($moduleData) ? ($moduleData->id ?? 'default') : ($moduleData['id'] ?? 'default');
        }
        
        // aziz: FIX - Module 6 (food) uses same banners as Module 3 (promotional/ecommerce) 🔥
        // Keep original moduleId for cache key, but use bannerModuleId for query
        $originalModuleId = $moduleId;
        $bannerModuleId = ($moduleId == 6) ? 3 : $moduleId;
        
        // aziz: Cache key includes module_id to prevent cross-module cache pollution 🔥
        $cacheKey = 'banners_' . md5($zone_id . '_' . ($featured ? 'featured' : 'non_featured') . '_' . $originalModuleId);

        $banners = Cache::remember($cacheKey, now()->addMinutes(20), function() use ($zone_id, $featured, $bannerModuleId, $originalModuleId) {
            $banners = Banner::active()
                ->when($featured, function($query){
                    $query->featured();
                });

            // aziz: use the provided moduleId instead of current module config when specified 🔥
            // aziz: FIX - Use bannerModuleId (3 for module 6, otherwise original) for banner query 🔥
            $allZoneService = false; // Track if all_zone_service is enabled
            if ($bannerModuleId && $bannerModuleId !== 'default') {
                $module = \App\Models\Module::find($bannerModuleId);
                if ($module) {
                    $allZoneService = $module->all_zone_service ?? false;
                    $banners = $banners->whereHas('zone.modules', function($query) use ($bannerModuleId){
                        $query->where('modules.id', $bannerModuleId);
                    })
                        ->module($bannerModuleId) // aziz: Use bannerModuleId (3 for module 6) 🔥
                        ->when(!$module->all_zone_service, function($query) use ($zone_id){
                            $query->whereIn('zone_id', json_decode($zone_id, true));
                        });
                }
            } elseif(config('module.current_module_data')) {
                $moduleData = config('module.current_module_data');
                $currentModuleId = is_object($moduleData) ? ($moduleData->id ?? null) : ($moduleData['id'] ?? null);
                // aziz: FIX - If current module is 6, use 3 for banner query 🔥
                $currentBannerModuleId = ($currentModuleId == 6) ? 3 : $currentModuleId;
                $allZoneService = is_object($moduleData) ? ($moduleData->all_zone_service ?? false) : ($moduleData['all_zone_service'] ?? false);
                
                if ($currentBannerModuleId) {
                    $banners = $banners->whereHas('zone.modules', function($query) use ($currentBannerModuleId){
                        $query->where('modules.id', $currentBannerModuleId);
                    })
                        ->module($currentBannerModuleId) // aziz: Use currentBannerModuleId (3 for module 6) 🔥
                        ->when(!$allZoneService, function($query) use ($zone_id){
                            $query->whereIn('zone_id', json_decode($zone_id, true));
                        });
                }
            }

            // aziz: Only filter by zone_id if all_zone_service is disabled 🔥
            // When all_zone_service = 1, show banners from all active zones
            $banners = $banners->when(!$allZoneService, function($query) use ($zone_id) {
                $query->whereIn('zone_id', json_decode($zone_id, true));
            });

            // aziz: Ensure storage relationship is loaded for image_full_url accessor 🔥
            return $banners->whereHas('module', function($query){
                    $query->active();
                })
                ->where('created_by', 'admin')
                ->with('storage') // aziz: Explicitly load storage for image_full_url 💀
                ->get();
        });

        $data = [];
        foreach($banners as $banner)
        {
            if($banner->type=='store_wise')
            {
                // aziz: use the moduleId from the banner itself for store filtering 🔥
                $storeModuleId = $banner->module_id ?? null;
                $store = Store::active()
                ->when($storeModuleId, function($query) use ($storeModuleId){
                    $query->whereHas('zone.modules', function($query) use ($storeModuleId){
                        $query->where('modules.id', $storeModuleId);
                    });
                })
                ->find($banner->data);
                if($store){
                    $data[]=[
                        'id'=>$banner->id,
                        'title'=>$banner->title,
                        'type'=>$banner->type,
                        'image'=>$banner->image,
                        'link'=> null,
                        'store'=> $store?Helpers::store_data_formatting($store, false):null,
                        'item'=>null,
                        'image_full_url' => $banner->image_full_url ?? '' // aziz: Ensure never null for Flutter 🔥
                    ];
                }
            }
            if($banner->type=='item_wise')
            {
                // aziz: use the moduleId from the banner itself for item filtering 🔥
                $itemModuleId = $banner->module_id ?? null;
                $item = Item::active()
                ->when($itemModuleId, function($query) use ($itemModuleId, $zone_id) {
                    $query->whereHas('module.zones',function($query) use ($zone_id){
                        $query->whereIn('zones.id', json_decode($zone_id, true));
                    })
                    ->module($itemModuleId);
                })
                ->find($banner->data);
                $data[]=[
                    'id'=>$banner->id,
                    'title'=>$banner->title,
                    'type'=>$banner->type,
                    'image'=>$banner->image,
                    'link'=> null,
                    'store'=> null,
                    'item'=> $item?Helpers::product_data_formatting($item, false, false, app()->getLocale()):null,
                    'image_full_url' => $banner->image_full_url ?? '' // aziz: Ensure never null for Flutter 🔥
                ];
            }
            if($banner->type=='default')
            {
                $data[]=[
                    'id'=>$banner->id,
                    'title'=>$banner->title,
                    'type'=>$banner->type,
                    'image'=>$banner->image,
                    'link'=>$banner->default_link,
                    'store'=> null,
                    'item'=> null,
                    'image_full_url' => $banner->image_full_url ?? '' // aziz: Ensure never null for Flutter 🔥
                ];
            }
            if($banner->type == null)
            {
                $data[]=[
                    'id'=>$banner->id,
                    'title'=>$banner->title,
                    'type'=>$banner->type,
                    'image'=>$banner->image,
                    'link'=> null,
                    'store'=> null,
                    'item'=> null,
                    'image_full_url' => $banner->image_full_url ?? '' // aziz: Ensure never null for Flutter 🔥
                ];
            }
        }
        return $data;
    }
}
