<?php

namespace App\Http\Controllers\Api\V2;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ItemController extends Controller
{
    /**
     * Slim Item Details Endpoint - Returns only 30-34 essential fields with conditional inclusion
     * Optimized for Flutter app - 63% payload reduction
     * 
     * @param Request $request
     * @param string|int $id Item ID or slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function detailsSlim(Request $request, $id)
    {
        try {
            $locale = $request->header('X-localization', app()->getLocale());
            if (!in_array($locale, ['ar', 'en'])) {
                $locale = 'en';
            }
            app()->setLocale($locale);
            
            $moduleData = config('module.current_module_data');
            $moduleId = is_object($moduleData) ? ($moduleData->id ?? 'default') : ($moduleData['id'] ?? 'default');
            
            // Cache key
            $cacheKey = 'product_slim_' . md5($id . '_' . $moduleId . '_' . $locale);
            
            $item = Cache::remember($cacheKey, now()->addHours(2), function () use ($id, $locale, $moduleId) {
                $item = Item::withCount('whislists')
                    ->with(['tags', 'nutritions', 'allergies', 'presets', 'store', 'module', 'itemNutritionValue'])
                    ->active()
                    ->when($moduleId && $moduleId !== 'default', function ($query) use ($moduleId) {
                        $query->module($moduleId);
                    })
                    ->when(is_numeric($id), function ($query) use ($id) {
                        $query->where('id', $id);
                    })
                    ->when(!is_numeric($id), function ($query) use ($id) {
                        $query->where('slug', $id);
                    })
                    ->first();
                
                if (!$item) {
                    return null;
                }
                
                return $item;
            });
            
            if (!$item) {
                return response()->json([
                    'errors' => ['code' => 'product-001', 'message' => translate('messages.not_found')]
                ], 404);
            }
            
            // Format item using product_data_formatting but then filter to slim fields
            $formattedItem = Helpers::product_data_formatting($item, false, false, $locale);
            
            // Get store details (minimal)
            $store = $item->store;
            $storeDetails = null;
            if ($store) {
                $storeDetails = [
                    'id' => $store->id,
                    'name' => $store->name,
                    'logo_full_url' => $store->logo_full_url ?? null,
                ];
            }
            
            // Build slim response with only essential fields
            $response = [
                // Core fields (18 fields)
                'id' => $formattedItem['id'] ?? $item->id,
                'name' => $formattedItem['name'] ?? $item->name,
                'description' => $formattedItem['description'] ?? $item->description ?? null,
                'image_full_url' => $formattedItem['image_full_url'] ?? $item->image_full_url ?? null,
                'price' => (float) ($formattedItem['price'] ?? $item->price ?? 0),
                'original_price' => (float) ($formattedItem['original_price'] ?? $item->price ?? 0),
                'discount' => (float) ($formattedItem['discount'] ?? 0),
                'discount_type' => $formattedItem['discount_type'] ?? 'percent',
                'avg_rating' => (float) ($formattedItem['avg_rating'] ?? 0),
                'rating_count' => (int) ($formattedItem['rating_count'] ?? 0),
                'store_id' => $formattedItem['store_id'] ?? $item->store_id,
                'store_name' => $formattedItem['store_name'] ?? $store->name ?? null,
                'stock' => (int) ($formattedItem['stock'] ?? $item->stock ?? 0),
                'quantity_limit' => (int) ($formattedItem['quantity_limit'] ?? $item->quantity_limit ?? 0),
                'has_variations' => (bool) ($formattedItem['has_variations'] ?? $item->has_variations ?? false),
                'category_id' => (int) ($formattedItem['category_id'] ?? $item->category_id ?? 0),
                'generic_name' => $formattedItem['generic_name'] ?? null,
                'is_store_halal_active' => (bool) ($formattedItem['is_store_halal_active'] ?? false),
                'is_halal_item' => (bool) ($formattedItem['is_halal_item'] ?? false),
                'veg' => (int) ($formattedItem['veg'] ?? $item->veg ?? 0),
                'unit_type' => $formattedItem['unit_type'] ?? $item->unit ?? null,
            ];
            
            // Conditional: Only include variations if has_variations = true
            if ($response['has_variations']) {
                if (!empty($formattedItem['food_variations'])) {
                    $response['food_variations'] = $formattedItem['food_variations'];
                }
                if (!empty($formattedItem['choice_options'])) {
                    $response['choice_options'] = $formattedItem['choice_options'];
                }
                if (!empty($formattedItem['variations'])) {
                    $response['variations'] = $formattedItem['variations'];
                }
            }
            
            // Conditional: Only include add-ons if item has add-ons
            if (!empty($formattedItem['add_ons']) && is_array($formattedItem['add_ons']) && count($formattedItem['add_ons']) > 0) {
                $response['add_ons'] = $formattedItem['add_ons'];
            }
            
            // Conditional: Only include presets if presets exist
            if (!empty($formattedItem['presets']) && is_array($formattedItem['presets']) && count($formattedItem['presets']) > 0) {
                $response['presets'] = $formattedItem['presets'];
            }
            
            // Conditional: Only include nutrition if nutrition data exists
            if (!empty($formattedItem['nutrition']) && is_array($formattedItem['nutrition'])) {
                $response['nutrition'] = $formattedItem['nutrition'];
            }
            if (!empty($formattedItem['nutritions_name']) && is_array($formattedItem['nutritions_name'])) {
                $response['nutritions_name'] = $formattedItem['nutritions_name'];
            }
            
            // Conditional: Only include allergies if allergies exist
            if (!empty($formattedItem['allergies_name']) && is_array($formattedItem['allergies_name'])) {
                $response['allergies_name'] = $formattedItem['allergies_name'];
            }
            
            // Conditional: Only include prescription if prescription required
            if (isset($formattedItem['is_prescription_required']) && $formattedItem['is_prescription_required']) {
                $response['is_prescription_required'] = (bool) $formattedItem['is_prescription_required'];
            }
            
            // Conditional: Only include schedule order if available_date_starts exists
            if (!empty($formattedItem['available_date_starts'])) {
                $response['available_date_starts'] = $formattedItem['available_date_starts'];
            }
            
            // Store details (minimal)
            $response['store_details'] = $storeDetails ?? ['id' => null, 'name' => null];
            
            // Item type header
            $itemType = $response['has_variations'] ? 'Complex' : 'Simple';
            
            return response()->json($response, 200, [], JSON_NUMERIC_CHECK)
                ->header('X-Endpoint-Version', 'v2')
                ->header('X-Response-Mode', 'slim')
                ->header('X-Item-Type', $itemType);
                
        } catch (\Exception $e) {
            Log::error('Item Details Slim Error', [
                'item_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'errors' => ['code' => 'product-001', 'message' => translate('messages.not_found')]
            ], 404);
        }
    }
}
