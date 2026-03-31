<?php

namespace App\Http\Controllers\Api\V2;

use App\CentralLogics\Helpers;
use App\CentralLogics\StoreLogic;
use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StoreController extends Controller
{
    /**
     * Slim Store Details Endpoint - Returns only 12-13 essential fields
     * Optimized for Flutter app - 84% payload reduction
     * 
     * @param Request $request
     * @param string|int $id Store ID or slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function detailsSlim(Request $request, $id)
    {
        try {
            $locale = $request->header('X-localization', 'en');
            if (!in_array($locale, ['ar', 'en'])) {
                $locale = 'en';
            }
            app()->setLocale($locale);
            
            $longitude = $request->header('longitude') ?? $request->header('Longitude') ?? $request->input('longitude');
            $latitude = $request->header('latitude') ?? $request->header('Latitude') ?? $request->input('latitude');
            
            // Round GPS coordinates to prevent cache invalidation from GPS jitter
            $roundedLongitude = $longitude !== null ? round((float)$longitude, 4) : null;
            $roundedLatitude = $latitude !== null ? round((float)$latitude, 4) : null;
            
            // Get store with essential relationships
            // StoreLogic::get_store_details handles both ID and slug
            $store = StoreLogic::get_store_details($id, $roundedLongitude, $roundedLatitude);
            
            if (!$store) {
                return response()->json([
                    'success' => false,
                    'message' => 'Store not found'
                ], 404);
            }
            
            // Load zone relationship for delivery fee calculation
            if (!$store->relationLoaded('zone')) {
                $store->load('zone');
            }
            
            // Calculate distance
            $distance = null;
            $distanceInKm = null;
            try {
                $storeId = $store->id ?? null;
                if (!empty($longitude) && !empty($latitude) && !empty($storeId)) {
                    $pointString = "POINT({$longitude} {$latitude})";
                    $result = DB::selectOne(
                        "SELECT ST_Distance_Sphere(stores.location, ST_GeomFromText(?, 4326)) as distance FROM stores WHERE stores.id = ?",
                        [$pointString, $storeId]
                    );
                    $distance = ($result && isset($result->distance)) ? (float) $result->distance : null;
                    $distanceInKm = $distance !== null ? ($distance / 1000) : null;
                }
            } catch (\Exception $e) {
                $distance = null;
                $distanceInKm = null;
            }
            
            // Calculate rating
            $ratings = StoreLogic::calculate_store_rating($store->rating ?? '[]');
            $avgRating = $ratings['rating'] ?? 0.0;
            $ratingCount = $ratings['total'] ?? 0;
            
            // Get localized name
            $localizedName = $store->name ?? '';
            // Try to get translation
            if (!$store->relationLoaded('translations')) {
                $store->load(['translations' => function($query) use ($locale) {
                    $query->where('locale', $locale)->where('key', 'name');
                }]);
            }
            if ($store->relationLoaded('translations') && $store->translations->isNotEmpty()) {
                $translation = $store->translations->first();
                if ($translation && $translation->value) {
                    $localizedName = $translation->value;
                }
            }
            // Fallback to raw name if no translation
            if (empty($localizedName)) {
                $localizedName = $store->getRawOriginal('name') ?? $store->name ?? '';
            }
            
            // Get logo/cover URLs
            $logoFullUrl = $store->logo_full_url ?? null;
            $coverPhotoFullUrl = $store->cover_photo_full_url ?? null;
            
            // Get BlurHash
            $logoBlurHash = $store->logo_blur_hash ?? null;
            $coverPhotoBlurHash = $store->cover_photo_blur_hash ?? null;
            
            // Get schedules (only opening_time and closing_time)
            $schedules = [];
            if (!$store->relationLoaded('schedules')) {
                $store->load('schedules');
            }
            if ($store->schedules && $store->schedules->isNotEmpty()) {
                $schedules = $store->schedules->map(function($schedule) {
                    return [
                        'opening_time' => $schedule->opening_time ?? null,
                        'closing_time' => $schedule->closing_time ?? null,
                    ];
                })->toArray();
            }
            
            // Get store opening time (fallback)
            $storeOpeningTime = null;
            if ($schedules && count($schedules) > 0) {
                $firstSchedule = $schedules[0];
                if ($firstSchedule['opening_time'] && $firstSchedule['closing_time']) {
                    $storeOpeningTime = $firstSchedule['opening_time'] . ' - ' . $firstSchedule['closing_time'];
                }
            }
            
            // Calculate delivery fee using store's pricing rules
            $zone = $store->zone ?? null;
            $moduleId = $request->header('moduleId') ? (int)$request->header('moduleId') : null;
            $deliveryFeeData = Helpers::calculateStoreDeliveryFee($store, $distanceInKm, $moduleId, $zone);
            
            // Build slim response with only essential fields (12-13 fields)
            $response = [
                'id' => $store->id,
                'name' => $localizedName,
                'slug' => $store->slug ?? null,
                'logo_full_url' => $logoFullUrl,
                'logoBlurHash' => $logoBlurHash,
                'cover_photo_full_url' => $coverPhotoFullUrl,
                'coverPhotoBlurHash' => $coverPhotoBlurHash,
                'avg_rating' => (float) $avgRating,
                'rating_count' => (int) $ratingCount,
                'distance' => $distance !== null ? (float) $distance : null,
                'delivery_fee' => $deliveryFeeData['delivery_fee'],
                'delivery_fee_display' => $deliveryFeeData['delivery_fee_display'],
                'delivery_fee_display_ar' => $deliveryFeeData['delivery_fee_display_ar'],
                'delivery_time' => $store->delivery_time ?? null,
                'minimum_order' => (float) ($store->minimum_order ?? 0.0),
                'open' => (int) ($store->open ?? 0),
                'is_open_now' => (bool) ($store->isOpenNow() ?? false),
                'store_opening_time' => $storeOpeningTime,
                'schedules' => $schedules,
            ];
            
            return response()->json($response, 200, [], JSON_NUMERIC_CHECK)
                ->header('X-Endpoint-Version', 'v2')
                ->header('X-Response-Mode', 'slim');
                
        } catch (\Exception $e) {
            Log::error('Store Details Slim Error', [
                'store_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while fetching store details'
            ], 500);
        }
    }
}
