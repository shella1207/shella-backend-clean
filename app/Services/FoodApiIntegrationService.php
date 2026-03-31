<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Category;
use App\Models\Item;
use App\Models\Vendor;
use App\Models\Zone;
use App\Models\Translation;
use App\Models\Allergy;
use App\Models\Tag;
use App\Models\ItemPreset;
use App\Models\ItemNutritionValue;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use MatanYadaev\EloquentSpatial\Objects\Point;

/**
 * Food API Integration Service
 * 
 * Handles fetching and syncing restaurant data from external food API
 * 
 * @author Aziz (24 years old) - the legend who made this happen 🔥
 */
class FoodApiIntegrationService
{
    private string $baseUrl;
    private string $bearerToken;
    private int $moduleId;
    private int $vendorId;

    public function __construct()
    {
        $this->baseUrl = 'https://96e2a92eee27.ngrok-free.app';
        $this->bearerToken = '7b7b3b5f7d0b4a6d9b4f3b2a1c9e8f7d6c5b4a39281706f5e4d3c2b1a0f9e8d7';
        $this->moduleId = 6; // Food module ID
        $this->vendorId = 2; // Master vendor ID for food
    }

    /**
     * Sync restaurant basic info only (no menu data)
     * 
     * aziz: Step 1 - Save restaurant basic info from bulk API 🔥
     * This is used when fetching all restaurants - we only save basic info
     * Menu data (categories, items, variations) comes later via fetchStoreMenuData()
     * 
     * @param array $restaurantData Restaurant data from bulk API
     * @return Store|null
     */
    public function syncRestaurantBasicInfo(array $restaurantData): ?Store
    {
        if (empty($restaurantData['external_store_id'])) {
            Log::warning("Restaurant missing external_store_id: " . json_encode($restaurantData));
            return null;
        }

        return DB::transaction(function () use ($restaurantData) {
            // Check if store already exists
            $store = Store::where('external_store_id', $restaurantData['external_store_id'])
                ->where('module_id', $this->moduleId)
                ->first();
            
            // Fallback check by name + coordinates
            if (!$store && isset($restaurantData['name_ar'])) {
                $store = Store::where('module_id', $this->moduleId)
                    ->where(function($q) use ($restaurantData) {
                        $q->where('name', $restaurantData['name_ar'])
                          ->orWhere('name', $restaurantData['name_en'] ?? '');
                    })
                    ->where('latitude', (string) ($restaurantData['latitude'] ?? ''))
                    ->where('longitude', (string) ($restaurantData['longitude'] ?? ''))
                    ->first();
            }

            // Determine zone from coordinates
            $zoneId = null;
            if (isset($restaurantData['latitude']) && isset($restaurantData['longitude'])) {
                $zoneId = $this->determineZoneId(
                    (float) $restaurantData['latitude'],
                    (float) $restaurantData['longitude']
                );
            }

            // Prepare store data (basic info only)
            $storeData = [
                'name' => $restaurantData['name_ar'] ?? $restaurantData['name_en'] ?? 'Restaurant',
                'phone' => $restaurantData['phone'] ?? ('food_' . $restaurantData['external_store_id']),
                'email' => $restaurantData['email'] ?? null,
                'latitude' => isset($restaurantData['latitude']) ? (string) $restaurantData['latitude'] : null,
                'longitude' => isset($restaurantData['longitude']) ? (string) $restaurantData['longitude'] : null,
                'address' => $restaurantData['address_ar'] ?? $restaurantData['address_en'] ?? '',
                'logo' => $restaurantData['logo'] ?? null, // Full URL
                'cover_photo' => $restaurantData['cover_photo'] ?? null, // Full URL
                'status' => $restaurantData['status'] ?? 1,
                'rating' => json_encode([5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]),
                'rating_count' => $restaurantData['rate_count'] ?? 0,
                'minimum_order' => $restaurantData['minimum_order'] ?? 0,
                'delivery_time' => $restaurantData['delivery_time'] ?? null,
                'tax' => $restaurantData['tax'] ?? 15.00,
                'tax_cal' => $restaurantData['tax_cal'] ?? 'default',
                'minimum_shipping_charge' => $restaurantData['minimum_shipping_charge'] ?? 0,
                'per_km_shipping_charge' => $restaurantData['per_km_shipping_charge'] ?? 0,
                'maximum_shipping_charge' => $restaurantData['maximum_shipping_charge'] ?? 0,
                'veg' => $restaurantData['veg'] ?? 1,
                'non_veg' => $restaurantData['non_veg'] ?? 1,
                'cutlery' => $restaurantData['cutlery'] ?? 0,
                'delivery' => $restaurantData['delivery'] ?? 1,
                'take_away' => $restaurantData['take_away'] ?? 0,
                'vendor_id' => $this->vendorId,
                'module_id' => $this->moduleId,
                'zone_id' => $zoneId,
                'external_store_id' => $restaurantData['external_store_id'],
                'active' => 1,
                'off_day' => json_encode([]),
            ];

            if ($store) {
                $store->update($storeData);
            } else {
                $store = Store::create($storeData);
            }

            // Handle translations
            if (isset($restaurantData['name_en']) && $restaurantData['name_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    [
                        'value' => $restaurantData['name_en'],
                    ]
                );
            }

            if (isset($restaurantData['address_en']) && $restaurantData['address_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'address',
                    ],
                    [
                        'value' => $restaurantData['address_en'],
                    ]
                );
            }

            // aziz: Link store to cuisine categories based on kitchens field 🔥
            // kitchens is an array like ["Fast Food", "Arabic", "Grill"]
            // We match these to cuisine categories by name (Arabic or English)
            if (isset($restaurantData['kitchens']) && is_array($restaurantData['kitchens']) && count($restaurantData['kitchens']) > 0) {
                $this->linkStoreToCuisineCategories($store->id, $restaurantData['kitchens']);
            }

            Log::info("Synced restaurant basic info: {$store->id} ({$store->name})");
            return $store;
        });
    }

    /**
     * Fetch store menu data from external API (categories, items, variations, presets)
     * 
     * aziz: Step 2 - Fetch full menu data for a restaurant 🔥
     * This is called separately after restaurants are saved
     * 
     * @param string $externalStoreId
     * @return array|null
     */
    public function fetchStoreMenuData(string $externalStoreId): ?array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
            ])->get("{$this->baseUrl}/api/stores/{$externalStoreId}");

            if ($response->successful() && $response->json('success')) {
                return $response->json('data');
            }

            Log::error("Failed to fetch store menu {$externalStoreId}: " . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error("Error fetching store menu {$externalStoreId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch complete store data from new sync API endpoint
     * 
     * aziz: Uses the new /api/sync/stores/{external_store_id}/complete endpoint 🔥
     * This includes store info, items, categories, cuisines, schedule, etc.
     * Now with retry logic to handle SSL errors like a boss! 💪
     * 
     * @param string $externalStoreId
     * @param int $maxRetries Maximum retry attempts (default: 3)
     * @return array|null
     */
    public function fetchStoreCompleteData(string $externalStoreId, int $maxRetries = 3): ?array
    {
        $attempt = 0;
        $baseDelay = 1; // seconds - reduced for faster sync

        while ($attempt < $maxRetries) {
            try {
                // aziz: Add timeout and retry delay to avoid SSL connection issues 🔥
                $response = Http::timeout(30) // 30 second timeout
                    ->retry(1, 100) // 1 retry with 100ms delay (we handle retries manually)
                    ->withHeaders([
                        'Authorization' => "Bearer {$this->bearerToken}",
                        'Accept' => 'application/json',
                        'ngrok-skip-browser-warning' => 'true',
                    ])
                    ->withOptions([
                        'verify' => true, // Keep SSL verification
                        'curl' => [
                            CURLOPT_SSL_VERIFYPEER => true,
                            CURLOPT_SSL_VERIFYHOST => 2,
                            CURLOPT_CONNECTTIMEOUT => 10, // Connection timeout
                            CURLOPT_TIMEOUT => 30, // Total timeout
                        ],
                    ])
                    ->get("{$this->baseUrl}/api/sync/stores/{$externalStoreId}/complete");

                if ($response->successful()) {
                    $data = $response->json();
                    return $data['data'] ?? null;
                }

                // aziz: If it's a server error (5xx), retry. Otherwise, fail fast 🔥
                if ($response->status() >= 500 && $attempt < $maxRetries - 1) {
                    $attempt++;
                    $delay = $baseDelay * pow(2, $attempt - 1); // Exponential backoff
                    Log::warning("Retrying store {$externalStoreId} (attempt {$attempt}/{$maxRetries}) after {$delay}s");
                    sleep($delay);
                    continue;
                }

                Log::error("Failed to fetch store complete data {$externalStoreId}: HTTP {$response->status()}");
                return null;
            } catch (\Exception $e) {
                $attempt++;
                
                // aziz: Check if it's an SSL error and we have retries left 🔥
                $isSslError = str_contains($e->getMessage(), 'SSL') || 
                             str_contains($e->getMessage(), 'SSL_ERROR') ||
                             str_contains($e->getMessage(), 'cURL error 35');
                
                if ($isSslError && $attempt < $maxRetries) {
                    $delay = $baseDelay * pow(2, $attempt - 1); // Exponential backoff
                    Log::warning("SSL error for store {$externalStoreId}, retrying (attempt {$attempt}/{$maxRetries}) after {$delay}s: " . $e->getMessage());
                    sleep($delay);
                    continue;
                }

                // aziz: If not SSL error or out of retries, log and fail 🔥
                Log::error("Error fetching store complete data {$externalStoreId}: " . $e->getMessage());
                return null;
            }
        }

        return null;
    }

    /**
     * Fetch single item details from item details endpoint
     * 
     * aziz: Fetches complete item data from /api/stores/{store_id}/items/{item_site_id}/details 🔥
     * This includes variations with choice_groups, presets, add-ons, etc.
     * 
     * @param string $externalStoreId External store ID
     * @param string $externalItemId External item ID (item_site_id)
     * @return array|null
     */
    public function fetchItemDetails(string $externalStoreId, string $externalItemId): ?array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
                'Accept' => 'application/json',
            ])->get("{$this->baseUrl}/api/stores/{$externalStoreId}/items/{$externalItemId}/details");

            if ($response->successful() && $response->json('success')) {
                return $response->json('data');
            }

            Log::error("Failed to fetch item details {$externalItemId} from store {$externalStoreId}: " . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error("Error fetching item details {$externalItemId} from store {$externalStoreId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync a single item from item details endpoint
     * 
     * aziz: Fetches and syncs a single item with complete variations/choices data 🔥
     * Transforms the item details response to match our sync format
     * 
     * @param string $externalStoreId External store ID
     * @param string $externalItemId External item ID (item_site_id)
     * @return Item|null
     */
    public function syncSingleItem(string $externalStoreId, string $externalItemId): ?Item
    {
        $store = Store::where('external_store_id', $externalStoreId)
            ->where('module_id', $this->moduleId)
            ->first();

        if (!$store) {
            Log::warning("Store not found for external_store_id: {$externalStoreId}");
            return null;
        }

        $data = $this->fetchItemDetails($externalStoreId, $externalItemId);
        
        if (!$data) {
            return null;
        }

        return DB::transaction(function () use ($store, $data, $externalItemId) {
            // Transform the response to match our sync format
            $itemData = $data['item'] ?? [];
            $variations = $data['variations'] ?? [];
            
            // aziz: Transform variations with choice_groups to food_variations format 🔥
            $foodVariations = [];
            foreach ($variations as $variation) {
                $variationId = $variation['variation_id'] ?? $externalItemId;
                $choiceGroups = $variation['choice_groups'] ?? [];
                
                // Transform choice_groups to our food_variations format
                $transformedVariation = [
                    'id' => 'variation_' . $variationId,
                    'name' => $variation['name_en'] ?? '',
                    'name_ar' => $variation['name_ar'] ?? '',
                    'type' => 'single', // Default, can be determined from choice_groups
                    'min' => 1,
                    'max' => 1,
                    'values' => []
                ];
                
                // Transform choice_groups to values
                foreach ($choiceGroups as $cg) {
                    $value = [
                        'id' => 'choice_' . ($cg['id'] ?? uniqid()),
                        'name' => $cg['name_en'] ?? '',
                        'name_ar' => $cg['name_ar'] ?? '',
                        'type' => $cg['input_type'] === 'RADIO_BUTTON' ? 'single' : 'multi',
                        'min' => $cg['min_selections'] ?? 0,
                        'max' => $cg['max_selections'] ?? 1,
                        'options' => []
                    ];
                    
                    // Transform options
                    foreach ($cg['options'] ?? [] as $option) {
                        $value['options'][] = [
                            'id' => (string)($option['id'] ?? ''),
                            'name' => $option['name_en'] ?? '',
                            'name_ar' => $option['name_ar'] ?? '',
                            'price' => (float)($option['price'] ?? 0),
                            'calories' => (int)($option['calories'] ?? 0),
                            'available' => $option['available'] ?? true ? 1 : 0,
                        ];
                    }
                    
                    $transformedVariation['values'][] = $value;
                }
                
                $foodVariations[] = $transformedVariation;
            }
            
            // Prepare item data
            $itemDataToSave = [
                'name' => $itemData['name_ar'] ?? $itemData['name_en'] ?? 'Item',
                'description' => $itemData['description_ar'] ?? $itemData['description_en'] ?? '',
                'image' => $itemData['image'] ?? null,
                'images' => json_encode($itemData['images'] ?? []),
                'price' => $itemData['price'] ?? 0,
                'discount' => $itemData['discount'] ?? 0,
                'discount_type' => $itemData['discount_type'] ?? 'percent',
                'status' => $itemData['status'] ?? ($itemData['available'] ?? true ? 1 : 0),
                'recommended' => $itemData['recommended'] ?? 0,
                'veg' => $itemData['veg'] ?? 0,
                'is_halal' => $itemData['is_halal'] ?? 0,
                'maximum_cart_quantity' => $itemData['maximum_cart_quantity'] ?? null,
                'food_variations' => json_encode($foodVariations),
                'add_ons' => json_encode($data['add_ons'] ?? []),
                'store_id' => $store->id,
                'module_id' => $this->moduleId,
                'category_id' => null, // Will be set if category exists
                'item_site_id' => $externalItemId,
                'stock' => $itemData['available'] ?? true ? 999 : 0,
            ];
            
            // Find category if external_category_id exists
            if (isset($itemData['external_category_id'])) {
                $category = Category::where('cat_site_id', $itemData['external_category_id'])
                    ->where('module_id', $this->moduleId)
                    ->first();
                if ($category) {
                    $itemDataToSave['category_id'] = $category->id;
                }
            }
            
            // Find or create item
            $item = Item::where('item_site_id', $externalItemId)
                ->where('store_id', $store->id)
                ->first();
            
            if ($item) {
                $item->update($itemDataToSave);
            } else {
                $item = Item::create($itemDataToSave);
            }
            
            // Save translations
            if (isset($itemData['name_en'])) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Item',
                        'translationable_id' => $item->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    ['value' => $itemData['name_en']]
                );
            }
            
            if (isset($itemData['description_en'])) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Item',
                        'translationable_id' => $item->id,
                        'locale' => 'en',
                        'key' => 'description',
                    ],
                    ['value' => $itemData['description_en']]
                );
            }
            
            // Sync presets
            if (!empty($data['presets'])) {
                $this->syncPresets($item->id, $data['presets'], $externalItemId);
            }
            
            Log::info("Successfully synced item {$item->id} (external: {$externalItemId}) from store {$store->id}");
            return $item;
        });
    }

    /**
     * Sync stores from new sync API with zone filtering
     * 
     * aziz: Fetches stores from /api/sync/stores endpoint with module_id and zone_id 🔥
     * Then syncs complete data for each store
     * 
     * @param int|null $zoneId Zone ID filter (optional)
     * @param int $perPage Items per page (default: 50, max: 100)
     * @return array Results summary
     */
    public function syncStoresFromSyncApi(?int $zoneId = null, int $perPage = 50): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
            'stores' => [],
        ];

        $page = 1;
        $lastPage = 1;

        Log::info("Starting sync of stores from new sync API" . ($zoneId ? " (Zone {$zoneId})" : "") . "...");

        do {
            try {
                $params = [
                    'module_id' => $this->moduleId,
                    'page' => $page,
                    'per_page' => min($perPage, 100),
                ];

                if ($zoneId) {
                    $params['zone_id'] = $zoneId;
                }

                // aziz: Add timeout and retry for pagination requests too 🔥
                $response = Http::timeout(30)
                    ->withHeaders([
                        'Authorization' => "Bearer {$this->bearerToken}",
                        'Accept' => 'application/json',
                        'ngrok-skip-browser-warning' => 'true',
                    ])
                    ->withOptions([
                        'verify' => true,
                        'curl' => [
                            CURLOPT_SSL_VERIFYPEER => true,
                            CURLOPT_SSL_VERIFYHOST => 2,
                            CURLOPT_CONNECTTIMEOUT => 10,
                            CURLOPT_TIMEOUT => 30,
                        ],
                    ])
                    ->get("{$this->baseUrl}/api/sync/stores", $params);

                if ($response->successful() && $response->json('success')) {
                    $data = $response->json('data');
                    $stores = $data['stores'] ?? [];
                    
                    $storeIndex = 0;
                    foreach ($stores as $storeData) {
                        $storeIndex++;
                        $externalStoreId = $storeData['external_store_id'] ?? null;
                        
                        if (!$externalStoreId) {
                            Log::warning("Store missing external_store_id");
                            $results['skipped']++;
                            continue;
                        }

                        // aziz: Log progress for large syncs 🔥
                        $totalProcessed = $results['success'] + $results['failed'] + $results['skipped'];
                        if ($totalProcessed % 10 == 0) {
                            Log::info("Sync progress: {$totalProcessed} stores processed (Success: {$results['success']}, Failed: {$results['failed']})");
                        }

                        // aziz: Sync complete store data with delay to avoid SSL errors 🔥
                        try {
                            $store = $this->syncStoreComplete($externalStoreId);
                            if ($store) {
                                $results['success']++;
                                $results['stores'][] = [
                                    'id' => $store->id,
                                    'external_store_id' => $externalStoreId,
                                    'name' => $store->name,
                                ];
                            } else {
                                $results['failed']++;
                                $results['errors'][] = [
                                    'external_store_id' => $externalStoreId,
                                    'error' => 'syncStoreComplete returned null',
                                ];
                            }
                        } catch (\Exception $e) {
                            // aziz: Catch database errors (like duplicate phone) and continue 🔥
                            $results['failed']++;
                            $results['errors'][] = [
                                'external_store_id' => $externalStoreId,
                                'error' => 'Exception: ' . $e->getMessage(),
                            ];
                            Log::error("Error syncing store {$externalStoreId}: " . $e->getMessage());
                        }
                        
                        // aziz: Reduced delay - only 200ms between stores for faster sync 🔥
                        usleep(200000); // 200ms delay between stores
                    }
                    
                    $pagination = $data['pagination'] ?? [];
                    $lastPage = $pagination['last_page'] ?? 1;
                    
                    Log::info("Processed page {$page}/{$lastPage} - " . count($stores) . " stores. Success: {$results['success']}, Failed: {$results['failed']}");
                    
                    $page++;
                    
                    // aziz: Delay to avoid rate limits 🔥
                    usleep(500000); // 500ms delay
                } else {
                    Log::error("Failed to fetch stores page {$page}: " . $response->body());
                    break;
                }
            } catch (\Exception $e) {
                Log::error("Error fetching stores page {$page}: " . $e->getMessage());
                // aziz: Continue to next page instead of breaking - don't stop entire sync 🔥
                $page++;
                if ($page > 100) {
                    // Safety check to prevent infinite loops
                    Log::error("Reached max page limit (100), stopping sync");
                    break;
                }
                continue;
            }
        } while ($page <= $lastPage);

        Log::info("Store sync complete! Success: {$results['success']}, Failed: {$results['failed']}, Skipped: {$results['skipped']}");
        return $results;
    }

    /**
     * Sync complete store data (store + menu + cuisines + schedule)
     * 
     * aziz: Fetches complete data from /api/sync/stores/{external_store_id}/complete 🔥
     * Syncs store info, categories, items, cuisines, schedule, etc.
     * 
     * @param string $externalStoreId
     * @return Store|null
     */
    public function syncStoreComplete(string $externalStoreId): ?Store
    {
        $data = $this->fetchStoreCompleteData($externalStoreId);
        
        if (!$data) {
            return null;
        }

        $storeData = $data['store'] ?? null;
        if (!$storeData) {
            Log::error("Store data missing in complete response for {$externalStoreId}");
            return null;
        }

        return DB::transaction(function () use ($storeData, $data, $externalStoreId) {
            // aziz: Check if store already exists by external_store_id first 🔥
            $store = Store::where('external_store_id', $externalStoreId)
                ->where('module_id', $this->moduleId)
                ->first();
            
            // Determine zone from data or coordinates
            $zoneId = $storeData['zone_id'] ?? null;
            if (!$zoneId && isset($storeData['latitude']) && isset($storeData['longitude'])) {
                $zoneId = $this->determineZoneId(
                    (float) $storeData['latitude'],
                    (float) $storeData['longitude']
                );
            }

            // aziz: Handle phone number - make it unique to avoid duplicate constraint errors 🔥
            $phone = $storeData['phone'] ?? ('food_' . $externalStoreId);
            // Check if phone already exists for another store
            if ($phone && $store) {
                $existingStoreWithPhone = Store::where('phone', $phone)
                    ->where('id', '!=', $store->id)
                    ->first();
                if ($existingStoreWithPhone) {
                    // Make phone unique by appending external_store_id
                    $phone = 'food_' . $externalStoreId;
                }
            }

            // Prepare store data
            $storeDataToSave = [
                'name' => $storeData['name_ar'] ?? $storeData['name_en'] ?? $storeData['name'] ?? 'Restaurant',
                'phone' => $phone,
                'email' => $storeData['email'] ?? null,
                'latitude' => isset($storeData['latitude']) ? (string) $storeData['latitude'] : null,
                'longitude' => isset($storeData['longitude']) ? (string) $storeData['longitude'] : null,
                'address' => $storeData['address_ar'] ?? $storeData['address_en'] ?? $storeData['address'] ?? '',
                'logo' => $storeData['logo'] ?? null,
                'cover_photo' => $storeData['cover_photo'] ?? null,
                'status' => $storeData['status'] ?? 1,
                'active' => $storeData['active'] ?? 1,
                'rating' => is_string($storeData['rating'] ?? null) ? $storeData['rating'] : json_encode($storeData['rating'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]),
                'avg_rating' => $storeData['avg_rating'] ?? 0,
                'rating_count' => $storeData['rating_count'] ?? 0,
                'minimum_order' => $storeData['minimum_order'] ?? 0,
                'delivery_time' => $storeData['delivery_time'] ?? null,
                'delivery' => $storeData['delivery'] ?? 1,
                'take_away' => $storeData['take_away'] ?? 0,
                'vendor_id' => $this->vendorId,
                'module_id' => $this->moduleId,
                'zone_id' => $zoneId,
                'external_store_id' => $externalStoreId,
                'off_day' => json_encode([]),
            ];

            if ($store) {
                // Update existing store
                $store->update($storeDataToSave);
            } else {
                // Create new store
                $store = Store::create($storeDataToSave);
            }

            // Save translations
            if (isset($storeData['name_en'])) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    ['value' => $storeData['name_en']]
                );
            }

            if (isset($storeData['address_en'])) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'address',
                    ],
                    ['value' => $storeData['address_en']]
                );
            }

            // Sync categories (menu categories)
            if (isset($data['categories']) && is_array($data['categories'])) {
                Log::info("Syncing " . count($data['categories']) . " categories for store {$store->id}");
                $this->syncCategories($store->id, $data['categories']);
                // aziz: FIX - Use category_store pivot table instead of store_id column 🔥
                // Categories are global (store_id = NULL), linked via category_store pivot
                $savedCount = DB::table('category_store')
                    ->where('store_id', $store->id)
                    ->whereIn('category_id', function($query) {
                        $query->select('id')
                            ->from('categories')
                            ->where('module_id', $this->moduleId);
                    })
                    ->count();
                Log::info("After sync: {$savedCount} categories linked to store {$store->id}");
            } else {
                Log::warning("No categories in complete data for store {$store->id}");
            }

            // Sync items
            if (isset($data['items']) && is_array($data['items'])) {
                $this->syncItemsFromCompleteData($store->id, $data['items']);
            }

            // Sync cuisines (link store to cuisine categories)
            if (isset($data['cuisines']) && is_array($data['cuisines'])) {
                $this->linkStoreToCuisinesFromComplete($store->id, $data['cuisines']);
            }

            // Sync schedule
            if (isset($data['schedule']) && is_array($data['schedule'])) {
                $this->syncStoreSchedule($store->id, $data['schedule']);
            }

            Log::info("Successfully synced complete store: {$store->id} ({$store->name})");
            return $store;
        });
    }

    /**
     * Sync items from complete store data
     * 
     * aziz: Handles items from /api/sync/stores/{id}/complete endpoint 🔥
     */
    private function syncItemsFromCompleteData(int $storeId, array $items): void
    {
        foreach ($items as $itemData) {
            $item = Item::where('item_site_id', $itemData['external_item_id'] ?? null)
                ->where('store_id', $storeId)
                ->first();

            // Find category (menu categories are global, linked via category_store pivot)
            $category = null;
            $externalCategoryId = $itemData['external_category_id'] ?? null;
            if ($externalCategoryId) {
                $category = Category::where('cat_site_id', $externalCategoryId)
                    ->where('module_id', $this->moduleId)
                    // aziz: store_id column removed - all categories are global now 🔥
                    ->first();
            }

            // Handle food_variations structure (can be {en: {...}, ar: {...}} or {variation_id: {en: {...}, ar: {...}}})
            $foodVariations = $itemData['food_variations'] ?? [];
            
            // aziz: Handle presets - can be array or nested structure 🔥
            $presets = $itemData['presets'] ?? [];
            
            // aziz: Handle choice_chips if available 🔥
            $choiceChips = $itemData['choice_chips'] ?? null;
            
            $itemDataToSave = [
                'name' => $itemData['name_ar'] ?? $itemData['name_en'] ?? $itemData['name'] ?? 'Item',
                'description' => $itemData['description_ar'] ?? $itemData['description_en'] ?? $itemData['description'] ?? '',
                'image' => $itemData['image'] ?? null,
                'images' => json_encode($itemData['images'] ?? []),
                'price' => $itemData['price'] ?? 0,
                'discount' => $itemData['discount'] ?? 0,
                'discount_type' => $itemData['discount_type'] ?? 'percent',
                'status' => $itemData['status'] ?? 1,
                'recommended' => $itemData['recommended'] ?? 0,
                'veg' => $itemData['veg'] ?? 0,
                'is_halal' => $itemData['is_halal'] ?? 0,
                'maximum_cart_quantity' => $itemData['maximum_cart_quantity'] ?? null,
                'food_variations' => json_encode($foodVariations),
                'add_ons' => json_encode($itemData['add_ons'] ?? []),
                'store_id' => $storeId,
                'module_id' => $this->moduleId,
                'category_id' => $category?->id,
                'item_site_id' => $itemData['external_item_id'] ?? null,
                'stock' => $itemData['stock'] ?? 999,
            ];
            
            // aziz: Add presets and choice_chips if database columns exist 🔥
            // Note: These might be stored in separate tables (ItemPreset) or as JSON
            // For now, we'll sync presets to ItemPreset table via syncPresets method

            if ($item) {
                $item->update($itemDataToSave);
            } else {
                $item = Item::create($itemDataToSave);
            }

            // Save translations
            if (isset($itemData['name_en'])) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Item',
                        'translationable_id' => $item->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    ['value' => $itemData['name_en']]
                );
            }

            if (isset($itemData['description_en'])) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Item',
                        'translationable_id' => $item->id,
                        'locale' => 'en',
                        'key' => 'description',
                    ],
                    ['value' => $itemData['description_en']]
                );
            }
            
            // aziz: Sync presets if available 🔥
            // Presets can be in itemData['presets'] or itemData['food_presets']
            $presetsToSync = $itemData['presets'] ?? $itemData['food_presets'] ?? [];
            if (!empty($presetsToSync)) {
                $this->syncPresets($item->id, $presetsToSync, $itemData['external_item_id'] ?? null);
            }
            
            // aziz: TODO - Handle choice_chips if needed (check if column exists or separate table) 🔥
            // For now, choice_chips might be part of variations or stored separately
            if (isset($itemData['choice_chips']) && !empty($itemData['choice_chips'])) {
                Log::info("Item {$item->id} has choice_chips: " . json_encode($itemData['choice_chips']));
                // TODO: Implement choice_chips sync if needed
            }
        }
    }

    /**
     * Link store to cuisines from complete data
     * 
     * aziz: Links store to cuisine categories from cuisines array 🔥
     */
    private function linkStoreToCuisinesFromComplete(int $storeId, array $cuisines): void
    {
        foreach ($cuisines as $cuisineData) {
            $cuisineId = $cuisineData['id'] ?? null;
            if (!$cuisineId) {
                continue;
            }

            // Find cuisine category (cuisines are global, linked via category_store pivot)
            $cuisine = Category::where('id', $cuisineId)
                ->where('module_id', $this->moduleId)
                // aziz: store_id column removed - all categories are global now 🔥
                ->first();

            if ($cuisine) {
                // Link via pivot table
                if (!$cuisine->stores()->where('store_id', $storeId)->exists()) {
                    $cuisine->stores()->attach($storeId);
                    Log::info("Linked store {$storeId} to cuisine: {$cuisine->name} (ID: {$cuisineId})");
                }
            }
        }
    }

    /**
     * Sync store schedule
     * 
     * aziz: Saves store operating hours 🔥
     */
    private function syncStoreSchedule(int $storeId, array $schedule): void
    {
        // TODO: Implement schedule sync if needed
        // For now, just log it
        Log::info("Store {$storeId} schedule: " . json_encode($schedule));
    }

    /**
     * Fetch store data from external API (full data - for backward compatibility)
     * 
     * @param string $externalStoreId
     * @return array|null
     */
    public function fetchStoreData(string $externalStoreId): ?array
    {
        return $this->fetchStoreMenuData($externalStoreId);
    }

    /**
     * Fetch all restaurants from bulk API and save basic info only
     * 
     * aziz: Step 1 - Fetch all restaurants from bulk API and save basic info 🔥
     * This saves restaurants WITHOUT menu data (categories, items, variations)
     * Menu data is fetched separately via syncRestaurantMenu()
     * 
     * @param int $perPage Items per page (default: 50, max: 100)
     * @param bool $saveToDatabase Save restaurants to database (default: true)
     * @return array Results summary
     */
    public function syncAllRestaurantsBasicInfo(int $perPage = 50, bool $saveToDatabase = true): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
            'restaurants' => [],
        ];

        $restaurants = [];
        $page = 1;
        $lastPage = 1;

        Log::info("Starting bulk sync of restaurants (basic info only)...");

        do {
            try {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$this->bearerToken}",
                ])->get("{$this->baseUrl}/api/stores", [
                    'module_type' => 'food',
                    'page' => $page,
                    'per_page' => min($perPage, 100),
                ]);

                if ($response->successful() && $response->json('success')) {
                    $data = $response->json('data');
                    $stores = $data['stores'] ?? [];
                    
                    foreach ($stores as $restaurantData) {
                        $externalStoreId = $restaurantData['external_store_id'] ?? null;
                        
                        if (!$externalStoreId) {
                            Log::warning("Restaurant missing external_store_id");
                            $results['skipped']++;
                            continue;
                        }

                        if ($saveToDatabase) {
                            $store = $this->syncRestaurantBasicInfo($restaurantData);
                            if ($store) {
                                $results['success']++;
                            } else {
                                $results['failed']++;
                                $results['errors'][] = [
                                    'external_store_id' => $externalStoreId,
                                    'error' => 'syncRestaurantBasicInfo returned null',
                                ];
                            }
                        }
                        
                        $results['restaurants'][] = $restaurantData;
                    }
                    
                    $pagination = $data['pagination'] ?? [];
                    $lastPage = $pagination['last_page'] ?? 1;
                    
                    Log::info("Processed page {$page}/{$lastPage} - " . count($stores) . " restaurants. Success: {$results['success']}, Failed: {$results['failed']}");
                    
                    $page++;
                    
                    // aziz: Delay to avoid rate limits 🔥
                    usleep(500000); // 500ms delay
                } else {
                    Log::error("Failed to fetch restaurants page {$page}: " . $response->body());
                    break;
                }
            } catch (\Exception $e) {
                Log::error("Error fetching restaurants page {$page}: " . $e->getMessage());
                break;
            }
        } while ($page <= $lastPage);

        Log::info("Bulk sync complete! Success: {$results['success']}, Failed: {$results['failed']}, Skipped: {$results['skipped']}");
        return $results;
    }

    /**
     * Sync menu data for a single restaurant (categories, items, variations, presets)
     * 
     * aziz: Step 2 - Fetch and save menu data for a restaurant 🔥
     * This is called after restaurants are saved via syncAllRestaurantsBasicInfo()
     * 
     * @param string $externalStoreId
     * @return Store|null
     */
    public function syncRestaurantMenu(string $externalStoreId): ?Store
    {
        $store = Store::where('external_store_id', $externalStoreId)
            ->where('module_id', $this->moduleId)
            ->first();

        if (!$store) {
            Log::warning("Store not found for external_store_id: {$externalStoreId}. Run syncAllRestaurantsBasicInfo() first.");
            return null;
        }

        $data = $this->fetchStoreMenuData($externalStoreId);
        
        if (!$data) {
            return null;
        }

        return DB::transaction(function () use ($store, $data) {
            // Sync categories
            if (isset($data['categories']) && is_array($data['categories'])) {
                $this->syncCategories($store->id, $data['categories']);
            }

            // Sync items
            if (isset($data['items']) && is_array($data['items'])) {
                $storeVariations = $data['variations'] ?? [];
                $storePresets = $data['presets'] ?? [];
                $this->syncItems($store->id, $data['items'], $storeVariations, $storePresets);
            }

            Log::info("Successfully synced menu for store: {$store->id} ({$store->name})");
            return $store;
        });
    }

    /**
     * Sync menu data for all restaurants in a specific zone that don't have menu data yet
     * 
     * aziz: Fetches menu data ONLY for restaurants that don't have items yet 🔥
     * Uses individual restaurant API endpoint store by store
     * 
     * @param int $zoneId Zone ID
     * @param bool $onlyActive Only sync active restaurants (default: true)
     * @return array Results summary
     */
    public function syncZoneRestaurantsMenuMissing(int $zoneId, bool $onlyActive = true): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'no_menu_data' => 0,
            'errors' => [],
        ];

        Log::info("Starting menu sync for Zone {$zoneId} restaurants WITHOUT menu data...");

        $query = Store::where('module_id', $this->moduleId)
            ->where('vendor_id', $this->vendorId)
            ->where('zone_id', $zoneId)
            ->whereDoesntHave('items'); // aziz: Only restaurants without menu data 🔥

        if ($onlyActive) {
            $query->where('status', 1);
        }

        $restaurants = $query->get(['id', 'name', 'external_store_id']);

        if ($restaurants->isEmpty()) {
            Log::info("All restaurants in Zone {$zoneId} already have menu data!");
            return $results;
        }

        $total = $restaurants->count();
        Log::info("Will sync menu data for {$total} restaurants in Zone {$zoneId} that don't have menu data");

        foreach ($restaurants as $index => $restaurant) {
            $externalStoreId = $restaurant->external_store_id;
            
            if (!$externalStoreId) {
                Log::warning("Restaurant {$restaurant->id} missing external_store_id");
                $results['skipped']++;
                continue;
            }

            try {
                Log::info("Syncing menu for restaurant " . ($index + 1) . "/{$total}: {$externalStoreId} ({$restaurant->name})");
                
                $store = $this->syncRestaurantMenu($externalStoreId);
                
                if ($store) {
                    $itemsCount = $store->items()->count();
                    $categoriesCount = $store->categories()->count();
                    
                    if ($itemsCount > 0) {
                        $results['success']++;
                        Log::info("✅ Successfully synced menu for {$externalStoreId} (ID: {$store->id}) - Items: {$itemsCount}, Categories: {$categoriesCount}");
                    } else {
                        $results['no_menu_data']++;
                        Log::info("⚠️ Restaurant {$externalStoreId} has no menu data in API");
                    }
                } else {
                    $results['failed']++;
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'syncRestaurantMenu returned null',
                    ];
                    Log::error("❌ Failed to sync menu for {$externalStoreId}");
                }
                
                // aziz: Delay to avoid rate limits 🔥
                usleep(500000); // 500ms delay between restaurants
                
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'external_store_id' => $externalStoreId,
                    'error' => $e->getMessage(),
                ];
                Log::error("Exception syncing menu for {$externalStoreId}: " . $e->getMessage());
            }
        }

        Log::info("Zone {$zoneId} missing menu sync complete! Success: {$results['success']}, Failed: {$results['failed']}, No Menu Data: {$results['no_menu_data']}, Skipped: {$results['skipped']}");
        return $results;
    }

    /**
     * Sync menu data for all restaurants in a specific zone
     * 
     * aziz: Fetches and saves menu data (categories, items, variations, presets) for all restaurants in a zone 🔥
     * 
     * @param int $zoneId Zone ID
     * @param bool $onlyActive Only sync active restaurants (default: true)
     * @param int $limit Limit number of restaurants to sync (0 = all)
     * @return array Results summary
     */
    public function syncZoneRestaurantsMenu(int $zoneId, bool $onlyActive = true, int $limit = 0): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        Log::info("Starting menu sync for Zone {$zoneId} restaurants...");

        $query = Store::where('module_id', $this->moduleId)
            ->where('vendor_id', $this->vendorId)
            ->where('zone_id', $zoneId);

        if ($onlyActive) {
            $query->where('status', 1);
        }

        $restaurants = $query->get(['id', 'name', 'external_store_id']);

        if ($restaurants->isEmpty()) {
            Log::warning("No restaurants found for Zone {$zoneId}");
            return $results;
        }

        $total = $limit > 0 ? min($limit, $restaurants->count()) : $restaurants->count();
        Log::info("Will sync menu data for {$total} restaurants in Zone {$zoneId}");

        foreach ($restaurants->take($total) as $index => $restaurant) {
            $externalStoreId = $restaurant->external_store_id;
            
            if (!$externalStoreId) {
                Log::warning("Restaurant {$restaurant->id} missing external_store_id");
                $results['skipped']++;
                continue;
            }

            try {
                Log::info("Syncing menu for restaurant " . ($index + 1) . "/{$total}: {$externalStoreId} ({$restaurant->name})");
                
                $store = $this->syncRestaurantMenu($externalStoreId);
                
                if ($store) {
                    $itemsCount = $store->items()->count();
                    $categoriesCount = $store->categories()->count();
                    $results['success']++;
                    Log::info("✅ Successfully synced menu for {$externalStoreId} (ID: {$store->id}) - Items: {$itemsCount}, Categories: {$categoriesCount}");
                } else {
                    $results['failed']++;
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'syncRestaurantMenu returned null',
                    ];
                    Log::error("❌ Failed to sync menu for {$externalStoreId}");
                }
                
                // aziz: Delay to avoid rate limits 🔥
                usleep(500000); // 500ms delay between restaurants
                
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'external_store_id' => $externalStoreId,
                    'error' => $e->getMessage(),
                ];
                Log::error("Exception syncing menu for {$externalStoreId}: " . $e->getMessage());
            }
        }

        Log::info("Zone {$zoneId} menu sync complete! Success: {$results['success']}, Failed: {$results['failed']}, Skipped: {$results['skipped']}");
        return $results;
    }

    /**
     * Sync all restaurants from external API
     * 
     * aziz: Fetches all restaurants and syncs them one by one 🔥
     * 
     * @param bool $skipExisting Skip restaurants that already exist (default: true)
     * @param int $limit Limit number of restaurants to sync (0 = all)
     * @return array Results summary
     */
    public function syncAllRestaurants(bool $skipExisting = true, int $limit = 0): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        Log::info("Starting sync of all restaurants...");

        // Fetch all restaurants
        $restaurants = $this->fetchAllRestaurants(50);
        
        if (empty($restaurants)) {
            Log::warning("No restaurants found to sync");
            return $results;
        }

        $total = $limit > 0 ? min($limit, count($restaurants)) : count($restaurants);
        Log::info("Will sync {$total} restaurants");

        foreach (array_slice($restaurants, 0, $total) as $index => $restaurant) {
            $externalStoreId = $restaurant['external_store_id'] ?? null;
            
            if (!$externalStoreId) {
                Log::warning("Restaurant missing external_store_id: " . json_encode($restaurant));
                $results['skipped']++;
                continue;
            }

            // aziz: Skip if already exists and skipExisting is true 🔥
            if ($skipExisting) {
                $existing = Store::where('external_store_id', $externalStoreId)
                    ->where('module_id', $this->moduleId)
                    ->first();
                
                if ($existing) {
                    Log::info("Skipping restaurant {$externalStoreId} - already exists (ID: {$existing->id})");
                    $results['skipped']++;
                    continue;
                }
            }

            try {
                $restaurantName = isset($restaurant['name_en']) ? $restaurant['name_en'] : (isset($restaurant['name_ar']) ? $restaurant['name_ar'] : 'Unknown');
                Log::info("Syncing restaurant " . ($index + 1) . "/{$total}: {$externalStoreId} ({$restaurantName})");
                
                $store = $this->syncStore($externalStoreId);
                
                if ($store) {
                    $results['success']++;
                    Log::info("✅ Successfully synced restaurant {$externalStoreId} (ID: {$store->id})");
                } else {
                    $results['failed']++;
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'syncStore returned null',
                    ];
                    Log::error("❌ Failed to sync restaurant {$externalStoreId}");
                }
                
                // aziz: Small delay between syncs to avoid rate limits 🔥
                usleep(300000); // 300ms delay
                
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'external_store_id' => $externalStoreId,
                    'error' => $e->getMessage(),
                ];
                Log::error("Exception syncing restaurant {$externalStoreId}: " . $e->getMessage());
            }
        }

        Log::info("Sync complete! Success: {$results['success']}, Failed: {$results['failed']}, Skipped: {$results['skipped']}");
        return $results;
    }

    /**
     * Determine zone ID from coordinates using spatial queries
     * 
     * How it works:
     * 1. Creates a Point from lat/lng
     * 2. Uses MySQL spatial function ST_Contains to check if point is inside zone polygon
     * 3. Returns the first matching active zone
     * 
     * If coordinates don't match any zone:
     * - Returns null (store will have zone_id = null)
     * - Store won't appear in zone-based queries
     * - Admin should manually assign zone or create new zone
     * 
     * @param float $latitude
     * @param float $longitude
     * @return int|null
     */
    private function determineZoneId(float $latitude, float $longitude): ?int
    {
        try {
            $point = new Point($latitude, $longitude, 4326);
            
            // Find zone that contains these coordinates
            // Uses MySQL spatial function: ST_Contains(coordinates, POINT(lat, lng))
            $zone = Zone::where('status', 1)
                ->whereContains('coordinates', $point)
                ->orderBy('id')
                ->first();

            if ($zone) {
                Log::info("Zone found for coordinates ({$latitude}, {$longitude}): Zone ID {$zone->id} ({$zone->name})");
                return $zone->id;
            }

            // No zone found - log warning
            Log::warning("No zone found for coordinates ({$latitude}, {$longitude}). Store will have zone_id = null. Manual assignment required.");
            return null;
        } catch (\Exception $e) {
            Log::error("Error determining zone for coordinates ({$latitude}, {$longitude}): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync a single store (restaurant) from external API
     * 
     * @param string $externalStoreId
     * @return Store|null
     */
    public function syncStore(string $externalStoreId): ?Store
    {
        $data = $this->fetchStoreData($externalStoreId);
        
        if (!$data) {
            return null;
        }

        return DB::transaction(function () use ($data) {
            // aziz: Check if store already exists by external_store_id first 🔥
            $store = Store::where('external_store_id', $data['external_store_id'])
                ->where('module_id', $this->moduleId)
                ->first();
            
            // aziz: Fallback check - if external_store_id is NULL or store not found, check by name + module + coordinates
            // This prevents duplicates when external_store_id wasn't saved in previous syncs
            if (!$store && isset($data['name_ar'])) {
                $store = Store::where('module_id', $this->moduleId)
                    ->where(function($q) use ($data) {
                        $q->where('name', $data['name_ar'])
                          ->orWhere('name', $data['name_en'] ?? '');
                    })
                    ->where('latitude', (string) $data['latitude'])
                    ->where('longitude', (string) $data['longitude'])
                    ->first();
                
                // aziz: If found by fallback, update external_store_id to prevent future duplicates
                if ($store && !$store->external_store_id) {
                    Log::info("Found existing store {$store->id} without external_store_id. Updating to {$data['external_store_id']}");
                }
            }
            
            // aziz: Fallback check - if external_store_id is NULL or store not found, check by name + module + coordinates
            // This prevents duplicates when external_store_id wasn't saved in previous syncs
            if (!$store && isset($data['name_ar'])) {
                $store = Store::where('module_id', $this->moduleId)
                    ->where(function($q) use ($data) {
                        $q->where('name', $data['name_ar'])
                          ->orWhere('name', $data['name_en'] ?? '');
                    })
                    ->where('latitude', (string) $data['latitude'])
                    ->where('longitude', (string) $data['longitude'])
                    ->first();
                
                // aziz: If found by fallback, update external_store_id to prevent future duplicates
                if ($store && !$store->external_store_id) {
                    Log::info("Found existing store {$store->id} without external_store_id. Updating to {$data['external_store_id']}");
                }
            }

            // Determine zone from coordinates
            $zoneId = $this->determineZoneId(
                (float) $data['latitude'],
                (float) $data['longitude']
            );

            // Prepare store data
            $storeData = [
                'name' => $data['name_ar'] ?? $data['name_en'], // Arabic first, fallback to English
                'phone' => $data['phone'] ?? ('food_' . $data['external_store_id']), // Required field, make unique using external_store_id
                'email' => $data['email'] ?? null,
                'latitude' => (string) $data['latitude'],
                'longitude' => (string) $data['longitude'],
                'address' => $data['address_ar'] ?? $data['address_en'] ?? '',
                'logo' => $this->downloadImage($data['logo'] ?? null, 'stores/logos', 'store_logo'),
                'cover_photo' => $this->downloadImage($data['cover_photo'] ?? null, 'stores/covers', 'store_cover_photo'),
                'status' => $data['status'] ?? 1,
                'rating' => json_encode([5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]), // Default rating structure
                'rating_count' => $data['rate_count'] ?? 0,
                'minimum_order' => $data['minimum_order'] ?? 0,
                'delivery_time' => $data['delivery_time'] ?? null,
                'tax' => $data['tax'] ?? 15.00,
                'tax_cal' => $data['tax_cal'] ?? 'default',
                'minimum_shipping_charge' => $data['minimum_shipping_charge'] ?? 0,
                'per_km_shipping_charge' => $data['per_km_shipping_charge'] ?? 0,
                'maximum_shipping_charge' => $data['maximum_shipping_charge'] ?? 0,
                'veg' => $data['veg'] ?? 1,
                'non_veg' => $data['non_veg'] ?? 1,
                'cutlery' => $data['cutlery'] ?? 0,
                'delivery' => $data['delivery'] ?? 1,
                'take_away' => $data['take_away'] ?? 0,
                'vendor_id' => $this->vendorId,
                'module_id' => $this->moduleId,
                'zone_id' => $zoneId,
                'external_store_id' => $data['external_store_id'],
                'active' => 1,
                'off_day' => json_encode([]), // JSON array (required, can't be empty string)
            ];

            if ($store) {
                // Update existing store
                $store->update($storeData);
            } else {
                // Create new store
                $store = Store::create($storeData);
            }

            // Handle translations (English)
            if (isset($data['name_en']) && $data['name_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    [
                        'value' => $data['name_en'],
                    ]
                );
            }

            if (isset($data['address_en']) && $data['address_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'address',
                    ],
                    [
                        'value' => $data['address_en'],
                    ]
                );
            }

            // Sync categories
            if (isset($data['categories']) && is_array($data['categories'])) {
                $this->syncCategories($store->id, $data['categories']);
            }

            // Sync items
            // aziz: Pass store-level variations and presets (keyed by variation_id) for mapping 🔥
            if (isset($data['items']) && is_array($data['items'])) {
                $storeVariations = $data['variations'] ?? [];
                $storePresets = $data['presets'] ?? [];
                $this->syncItems($store->id, $data['items'], $storeVariations, $storePresets);
            }

            Log::info("Successfully synced store: {$store->id} ({$store->name})");
            
            // GHOST IN THE MACHINE: Trigger cache pre-rendering job when store is synced 🔥
            // This ensures pre-rendered cache is refreshed after external store sync
            try {
                \App\Jobs\PreRenderAllHomeUnifiedJob::dispatch()->onQueue('cache-warm');
            } catch (\Exception $e) {
                // Silent fail - cache pre-rendering is best-effort, don't block store sync
                Log::warning('FoodApiIntegrationService: Failed to dispatch cache pre-rendering job', [
                    'store_id' => $store->id,
                    'error' => $e->getMessage()
                ]);
            }
            
            return $store;
        });
    }

    /**
     * Save image URL (API returns full URLs, we store them directly)
     * 
     * aziz: The external API returns full image URLs, so we just save them as-is 🔥
     * No need to download - the URLs are publicly accessible
     * Now with validation and logging for missing images! 📸
     * 
     * @param string|null $imageUrl
     * @param string $folder (not used, kept for compatibility)
     * @param string|null $context Context for logging (e.g., 'store_logo', 'item_image')
     * @return string|null
     */
    private function downloadImage(?string $imageUrl, string $folder, ?string $context = null): ?string
    {
        if (!$imageUrl) {
            // aziz: Log when API doesn't provide image - helps track missing images 🔍
            if ($context) {
                Log::info("Image missing from API response", [
                    'context' => $context,
                    'folder' => $folder,
                    'module_id' => $this->moduleId,
                ]);
            }
            return null;
        }

        // aziz: Validate URL format before saving 🔥
        if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            Log::warning("Invalid image URL format from API", [
                'context' => $context ?? 'unknown',
                'url' => $imageUrl,
                'folder' => $folder,
                'module_id' => $this->moduleId,
            ]);
            return null;
        }

        // aziz: Just return the full URL - no download needed! 🔥
        // The database columns (logo, cover_photo, image) can store full URLs
        return $imageUrl;
    }

    /**
     * Link store to cuisine categories based on kitchens field
     * 
     * aziz: Match kitchens array (e.g., ["Fast Food", "Arabic"]) to cuisine categories 🔥
     * Cuisine categories are top-level categories (position=0, have cat_site_id from external API)
     * 
     * @param int $storeId
     * @param array $kitchens Array of cuisine type names (e.g., ["Fast Food", "Arabic"])
     * @return void
     */
    private function linkStoreToCuisineCategories(int $storeId, array $kitchens): void
    {
        foreach ($kitchens as $kitchenName) {
            if (empty($kitchenName)) {
                continue;
            }

            // Find cuisine category by name (Arabic or English)
            // Cuisine categories: position=0, have cat_site_id from external API
            $cuisineCategory = Category::where('categories.module_id', $this->moduleId)
                ->where('categories.position', 0)
                ->where(function($q) use ($kitchenName) {
                    $q->where('categories.name', 'like', "%{$kitchenName}%");
                })
                ->whereNotNull('categories.cat_site_id')
                ->first();

            // Also check English translations
            if (!$cuisineCategory) {
                $cuisineCategory = Category::where('categories.module_id', $this->moduleId)
                    ->where('categories.position', 0)
                    ->whereNotNull('categories.cat_site_id')
                    ->whereHas('translations', function($q) use ($kitchenName) {
                        $q->where('locale', 'en')
                          ->where('key', 'name')
                          ->where('value', 'like', "%{$kitchenName}%");
                    })
                    ->first();
            }

            if ($cuisineCategory) {
                // Link store to cuisine category (if not already linked)
                if (!$cuisineCategory->stores()->where('store_id', $storeId)->exists()) {
                    $cuisineCategory->stores()->attach($storeId);
                    Log::info("Linked store {$storeId} to cuisine category: {$cuisineCategory->name} (ID: {$cuisineCategory->id})");
                }
            } else {
                Log::warning("Cuisine category not found for kitchen: {$kitchenName} (store ID: {$storeId})");
            }
        }
    }

    /**
     * Sync categories for a store
     * 
     * aziz: Restaurant menu categories - these are MENU CATEGORIES, NOT cuisines! 🔥
     * CRITICAL: Menu categories have LONG cat_site_id (6-7 digits), cuisines have SHORT (1-3 digits)
     * These come from the "categories" array in complete store data
     * 
     * @param int $storeId
     * @param array $categories
     * @return void
     */
    private function syncCategories(int $storeId, array $categories): void
    {
        foreach ($categories as $categoryData) {
            $externalCategoryId = $categoryData['external_category_id'] ?? $categoryData['cat_site_id'] ?? null;
            
            if (!$externalCategoryId) {
                Log::warning("Category missing external_category_id", ['category_data' => $categoryData]);
                continue;
            }
            
            // aziz: CRITICAL - Validate this is a menu category (long cat_site_id), not a cuisine! 🔥
            // Menu categories have LONG cat_site_id (6-7 digits), cuisines have SHORT (1-3 digits)
            $catSiteIdLength = strlen((string) $externalCategoryId);
            if ($catSiteIdLength <= 3) {
                // This looks like a cuisine, not a menu category - skip it!
                Log::warning("Skipping category with short cat_site_id (likely a cuisine, not menu category)", [
                    'external_category_id' => $externalCategoryId,
                    'store_id' => $storeId,
                    'category_name' => $categoryData['name_ar'] ?? $categoryData['name_en'] ?? 'Unknown',
                ]);
                continue;
            }
            
            // aziz: Menu categories are GLOBAL - per production team docs 🔥
            // Note: store_id column removed - categories are global, linked via category_store pivot
            // Find by cat_site_id (categories are shared across stores, linked via category_store pivot)
            $category = Category::where('cat_site_id', $externalCategoryId)
                ->where('module_id', $this->moduleId)
                ->first();

            // aziz: Extract category image - handle both URL strings and objects 🔥
            // The ngrok API might return image as URL string, object with 'url' key, or missing
            $categoryImage = null;
            
            if (isset($categoryData['image'])) {
                if (is_string($categoryData['image'])) {
                    // Direct URL string
                    $categoryImage = $categoryData['image'];
                } elseif (is_array($categoryData['image'])) {
                    // Object with 'url' or other keys
                    $categoryImage = $categoryData['image']['url'] ?? $categoryData['image']['image'] ?? null;
                }
            }
            
            // Validate URL if we got one (but allow 'def.png' as it's a valid default)
            if ($categoryImage && $categoryImage !== 'def.png' && !filter_var($categoryImage, FILTER_VALIDATE_URL)) {
                Log::warning("Invalid category image URL from API", [
                    'category_external_id' => $categoryData['external_category_id'] ?? null,
                    'invalid_url' => $categoryImage,
                    'module_id' => $this->moduleId,
                    'store_id' => $storeId,
                    'raw_image_data' => $categoryData['image'] ?? null,
                ]);
                $categoryImage = 'def.png'; // Fallback to default
            } elseif (!$categoryImage) {
                // aziz: Log when API doesn't provide category image 🔍
                Log::info("Category image missing from API response", [
                    'category_external_id' => $categoryData['external_category_id'] ?? null,
                    'module_id' => $this->moduleId,
                    'store_id' => $storeId,
                    'available_keys' => array_keys($categoryData),
                ]);
                $categoryImage = 'def.png'; // Can't be null
            }

            // aziz: Keep position from API (can be 0) - per production team docs 🔥
            // Menu categories: global, position can be 0, linked via category_store pivot
            // Cuisine categories: global, position=0, linked via category_store pivot
            // Both are global (store_id column removed), differentiated by usage (menu categories have items)
            $categoryPosition = $categoryData['position'] ?? 0; // Keep position from API

            $categoryDataToSave = [
                'name' => $categoryData['name_ar'] ?? $categoryData['name_en'] ?? $categoryData['name'] ?? 'Category',
                'image' => $categoryImage,
                'parent_id' => $categoryData['parent_id'] ?? 0, // Can't be null
                'position' => $categoryPosition, // Keep position from API (can be 0)
                'status' => $categoryData['status'] ?? 1,
                'featured' => $categoryData['featured'] ?? 0,
                'module_id' => $this->moduleId,
                // aziz: store_id column removed - categories are global, linked via category_store pivot 🔥
                'cat_site_id' => $externalCategoryId,
            ];

            if ($category) {
                $category->update($categoryDataToSave);
                Log::debug("Updated category {$category->id} ({$category->name}) for store {$storeId}");
            } else {
                $category = Category::create($categoryDataToSave);
                Log::debug("Created category {$category->id} ({$category->name}) for store {$storeId}");
            }

            // Link category to store
            if (!$category->stores()->where('store_id', $storeId)->exists()) {
                $category->stores()->attach($storeId);
            }

            // aziz: Handle Arabic translation (save name_ar) 🔥
            if (isset($categoryData['name_ar']) && $categoryData['name_ar']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Category',
                        'translationable_id' => $category->id,
                        'locale' => 'ar',
                        'key' => 'name',
                    ],
                    [
                        'value' => $categoryData['name_ar'],
                    ]
                );
            }

            // aziz: Handle English translation (save name_en) 🔥
            if (isset($categoryData['name_en']) && $categoryData['name_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Category',
                        'translationable_id' => $category->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    [
                        'value' => $categoryData['name_en'],
                    ]
                );
            }
        }
    }

    /**
     * Sync items for a store
     * 
     * aziz: CRITICAL - Variations and presets are now keyed by variation_id (not itemId)
     * We extract variation_id from each item's variations array and map accordingly 🔥
     * 
     * @param int $storeId
     * @param array $items
     * @param array $storeVariations Store-level variations keyed by variation_id (optional)
     * @param array $storePresets Store-level presets keyed by variation_id (optional)
     * @return void
     */
    private function syncItems(int $storeId, array $items, array $storeVariations = [], array $storePresets = []): void
    {
        foreach ($items as $itemData) {
            $item = Item::where('item_site_id', $itemData['external_item_id'])
                ->where('store_id', $storeId)
                ->first();

            // Find category
            $category = Category::where('cat_site_id', $itemData['external_category_id'])
                ->where('module_id', $this->moduleId)
                ->first();

            // aziz: Extract variation_id from item's variations array to map store-level data
            // variation_id is typically the external_item_id itself (e.g., 86102502)
            $variationId = $itemData['external_item_id'] ?? null;
            
            // Map variations: use item's food_variations if available, otherwise try store-level
            $foodVariations = $itemData['food_variations'] ?? [];
            if (empty($foodVariations) && $variationId && isset($storeVariations[$variationId])) {
                $foodVariations = $storeVariations[$variationId];
            }
            
            // Map presets: use item's food_presets if available, otherwise try store-level
            $foodPresets = $itemData['food_presets'] ?? [];
            if (empty($foodPresets) && $variationId) {
                // Check both EN and AR presets
                $enPresets = $storePresets['en'][$variationId] ?? [];
                $arPresets = $storePresets['ar'][$variationId] ?? [];
                if (!empty($enPresets) || !empty($arPresets)) {
                    $foodPresets = [
                        'en' => $enPresets,
                        'ar' => $arPresets,
                    ];
                }
            }

            $itemDataToSave = [
                'name' => $itemData['name_ar'] ?? $itemData['name_en'] ?? 'Item',
                'description' => $itemData['description_ar'] ?? $itemData['description_en'] ?? '',
                'image' => $this->downloadImage($itemData['image'] ?? null, 'items', 'item_image'),
                'images' => json_encode($itemData['images'] ?? []),
                'price' => $itemData['price'] ?? 0,
                'discount' => $itemData['discount_percentage'] ?? 0,
                'discount_type' => 'percent',
                'status' => $itemData['status'] ?? 1,
                'recommended' => $itemData['featured'] ?? 0,
                'position' => $itemData['position'] ?? 0,
                'veg' => $itemData['veg'] ?? 0,
                'is_halal' => $itemData['is_halal'] ?? 0,
                'available_time_starts' => $itemData['available_time_starts'] ?? null,
                'available_time_ends' => $itemData['available_time_ends'] ?? null,
                'maximum_cart_quantity' => $itemData['maximum_cart_quantity'] ?? null,
                'food_variations' => json_encode($foodVariations),
                'add_ons' => json_encode($itemData['food_add_ons'] ?? []),
                'store_id' => $storeId,
                'module_id' => $this->moduleId,
                'category_id' => $category?->id,
                'item_site_id' => $itemData['external_item_id'],
                'stock' => $itemData['available'] ?? 1 ? 999 : 0, // Set high stock if available
            ];

            if ($item) {
                $item->update($itemDataToSave);
            } else {
                $item = Item::create($itemDataToSave);
            }

            // Handle translations
            if (isset($itemData['name_en']) && $itemData['name_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Item',
                        'translationable_id' => $item->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    [
                        'value' => $itemData['name_en'],
                    ]
                );
            }

            if (isset($itemData['description_en']) && $itemData['description_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Item',
                        'translationable_id' => $item->id,
                        'locale' => 'en',
                        'key' => 'description',
                    ],
                    [
                        'value' => $itemData['description_en'],
                    ]
                );
            }

            // Sync presets
            // aziz: Handle nested preset structure: presets['en'][variation_id] = [preset_groups] 🔥
            if (!empty($foodPresets)) {
                $this->syncPresets($item->id, $foodPresets, $variationId);
            }

            // Sync nutrition
            if (isset($itemData['nutrition']) && is_array($itemData['nutrition'])) {
                $this->syncNutrition($item->id, $itemData['nutrition']);
            }

            // Sync allergies
            if (isset($itemData['allergies']) && is_array($itemData['allergies'])) {
                $this->syncAllergies($item->id, $itemData['allergies']);
            }

            // Sync tags
            if (isset($itemData['tags']) && is_array($itemData['tags'])) {
                $this->syncTags($item->id, $itemData['tags']);
            }
        }
    }

    /**
     * Sync presets for an item
     * 
     * aziz: Handle nested preset structure: presets['en'][variation_id] = [preset_groups]
     * Each preset group has a 'presets' array with individual preset objects 🔥
     * 
     * @param int $itemId
     * @param array $presets Can be: [preset objects] OR ['en' => [...], 'ar' => [...]]
     * @param string|null $variationId Optional variation_id for logging
     * @return void
     */
    private function syncPresets(int $itemId, array $presets, ?string $variationId = null): void
    {
        // aziz: Handle nested structure: presets['en'][variation_id] = [preset_groups]
        if (isset($presets['en']) || isset($presets['ar'])) {
            // Flatten nested structure: iterate through EN and AR presets
            $allPresets = [];
            foreach (['en', 'ar'] as $locale) {
                if (isset($presets[$locale]) && is_array($presets[$locale])) {
                    // If it's keyed by variation_id, get the presets for this variation
                    if ($variationId && isset($presets[$locale][$variationId])) {
                        $presetGroups = $presets[$locale][$variationId];
                        // Each group has a 'presets' array
                        foreach ($presetGroups as $group) {
                            if (isset($group['presets']) && is_array($group['presets'])) {
                                $allPresets = array_merge($allPresets, $group['presets']);
                            } else {
                                // If it's a direct preset object, add it
                                $allPresets[] = $group;
                            }
                        }
                    } else {
                        // If it's a flat array of presets
                        $allPresets = array_merge($allPresets, $presets[$locale]);
                    }
                }
            }
            $presets = $allPresets;
        }

        // aziz: Now process the flattened presets array 🔥
        foreach ($presets as $presetData) {
            // Skip if not a valid preset structure
            if (!is_array($presetData) || empty($presetData)) {
                continue;
            }

            $presetId = $presetData['id'] ?? $presetData['external_preset_id'] ?? null;
            if (!$presetId) {
                Log::warning("Preset missing ID for item {$itemId}, variation {$variationId}: " . json_encode($presetData));
                continue;
            }

            $preset = ItemPreset::where('external_preset_id', $presetId)
                ->where('item_id', $itemId)
                ->first();

            $presetDataToSave = [
                'item_id' => $itemId,
                'external_preset_id' => $presetId,
                'name_ar' => $presetData['name_ar'] ?? $presetData['name'] ?? '',
                'name_en' => $presetData['name_en'] ?? ($presetData['name'] ?? null),
                'preset_data' => json_encode($presetData['preset_data'] ?? $presetData['data'] ?? []),
                'price' => $presetData['price'] ?? 0,
                'status' => 1,
            ];

            if ($preset) {
                $preset->update($presetDataToSave);
            } else {
                ItemPreset::create($presetDataToSave);
            }
        }
    }

    /**
     * Sync nutrition values for an item
     * 
     * @param int $itemId
     * @param array $nutrition
     * @return void
     */
    private function syncNutrition(int $itemId, array $nutrition): void
    {
        ItemNutritionValue::updateOrCreate(
            ['item_id' => $itemId],
            [
                'calories' => $nutrition['calories'] ?? 0,
                'protein' => $nutrition['protein'] ?? null,
                'carbs' => $nutrition['carbs'] ?? null,
                'fat' => $nutrition['fat'] ?? null,
                'fiber' => $nutrition['fiber'] ?? null,
            ]
        );
    }

    /**
     * Sync allergies for an item
     * 
     * @param int $itemId
     * @param array $allergies
     * @return void
     */
    private function syncAllergies(int $itemId, array $allergies): void
    {
        $item = Item::find($itemId);
        
        if (!$item) {
            return;
        }
        
        foreach ($allergies as $allergyName) {
            $allergy = Allergy::firstOrCreate(['allergy' => $allergyName]);
            
            if (!$item->allergies()->where('allergy_id', $allergy->id)->exists()) {
                $item->allergies()->attach($allergy->id);
            }
        }
    }

    /**
     * Sync tags for an item
     * 
     * @param int $itemId
     * @param array $tags
     * @return void
     */
    private function syncTags(int $itemId, array $tags): void
    {
        $item = Item::find($itemId);
        
        foreach ($tags as $tagName) {
            $tag = Tag::firstOrCreate(['tag' => $tagName]);
            
            if (!$item->tags()->where('tag_id', $tag->id)->exists()) {
                $item->tags()->attach($tag->id);
            }
        }
    }

    /**
     * Fetch and sync global categories (cuisines) from API
     * 
     * @return array Results summary
     */
    public function syncGlobalCategories(): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        try {
            $page = 1;
            $perPage = 100;
            $hasMore = true;

            while ($hasMore) {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$this->bearerToken}",
                ])->get("{$this->baseUrl}/api/categories", [
                    'module' => 'food',
                    'type' => 'cuisine',
                    'per_page' => $perPage,
                    'page' => $page,
                ]);

                if (!$response->successful() || !$response->json('data')) {
                    Log::error("Failed to fetch categories: " . $response->body());
                    break;
                }

                $categories = $response->json('data');
                $pagination = $response->json('meta') ?? [];

                if (empty($categories)) {
                    break;
                }

                foreach ($categories as $categoryData) {
                    try {
                        $this->syncGlobalCategory($categoryData);
                        $results['success']++;
                    } catch (\Exception $e) {
                        $results['failed']++;
                        $results['errors'][] = "Error syncing category {$categoryData['slug']}: " . $e->getMessage();
                        Log::error("Error syncing category {$categoryData['slug']}: " . $e->getMessage());
                    }
                }

                // Check if there are more pages
                $lastPage = $pagination['last_page'] ?? 1;
                if ($page >= $lastPage) {
                    $hasMore = false;
                } else {
                    $page++;
                }
            }

            Log::info("Category sync completed: {$results['success']} success, {$results['failed']} failed");
        } catch (\Exception $e) {
            Log::error("Error in syncGlobalCategories: " . $e->getMessage());
            $results['errors'][] = "Fatal error: " . $e->getMessage();
        }

        return $results;
    }

    /**
     * Sync a single global category
     * 
     * @param array $categoryData
     * @return Category
     */
    private function syncGlobalCategory(array $categoryData): Category
    {
        // Check if category exists by slug or external mapping
        $externalId = $categoryData['external_mappings']['hungerstation'] ?? null;
        
        $category = Category::where('slug', $categoryData['slug'])
            ->orWhere(function($query) use ($externalId) {
                if ($externalId) {
                    $query->where('cat_site_id', $externalId);
                }
            })
            ->where('module_id', $this->moduleId)
            ->first();

        // Aziz - FIX: Preserve existing category image if it exists! Don't overwrite with def.png
        // Before: Always set image to def.png, wiping out existing images
        // Now: Only set def.png if category is new or doesn't have an image
        $categoryImage = 'def.png';
        if ($category && $category->image && $category->image !== 'def.png') {
            // Preserve existing image - don't overwrite it!
            $categoryImage = $category->image;
        } elseif (isset($categoryData['image']) && $categoryData['image']) {
            // Use image from API if provided
            $categoryImage = $categoryData['image'];
        }

        $categoryDataToSave = [
            'name' => $categoryData['name'], // Arabic primary
            'slug' => $categoryData['slug'],
            'module_id' => $this->moduleId,
            'cat_site_id' => $externalId,
            'status' => 1,
            'position' => 0,
            'featured' => 0,
            'image' => $categoryImage, // Preserve existing image or use default
            'parent_id' => 0, // Use 0 instead of null (column doesn't allow null)
        ];

        if ($category) {
            $category->update($categoryDataToSave);
        } else {
            $category = Category::create($categoryDataToSave);
        }

        // Handle English translation
        if (isset($categoryData['translations']['en']['name'])) {
            Translation::updateOrCreate(
                [
                    'translationable_type' => 'App\Models\Category',
                    'translationable_id' => $category->id,
                    'locale' => 'en',
                    'key' => 'name',
                ],
                [
                    'value' => $categoryData['translations']['en']['name'],
                ]
            );
        }

        return $category;
    }

    /**
     * Fetch ratings for a single restaurant from the ratings API endpoint
     * 
     * aziz: Fetch rating data from the dedicated ratings endpoint 🔥
     * 
     * @param string $externalStoreId The external store ID (hungerstation_id)
     * @return array|null Rating data or null if failed
     */
    public function fetchStoreRatings(string $externalStoreId): ?array
    {
        try {
            $url = "{$this->baseUrl}/api/stores/{$externalStoreId}/ratings";
            
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
                'Accept' => 'application/json',
                'ngrok-skip-browser-warning' => 'true',
            ])->timeout(30)->get($url);

            if (!$response->successful()) {
                Log::warning("Failed to fetch ratings for store {$externalStoreId}: HTTP {$response->status()}");
                return null;
            }

            $data = $response->json();
            
            if (!isset($data['success']) || !$data['success'] || !isset($data['data'])) {
                Log::warning("Invalid ratings response for store {$externalStoreId}");
                return null;
            }

            return $data['data'];
        } catch (\Exception $e) {
            Log::error("Exception fetching ratings for store {$externalStoreId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync ratings for a single restaurant
     * 
     * aziz: Update store rating data from API 🔥
     * 
     * @param string $externalStoreId The external store ID
     * @return Store|null Updated store or null if failed
     */
    public function syncStoreRatings(string $externalStoreId): ?Store
    {
        // aziz: Find store in modules 6, 7, 8 (food, pharmacy, groceries) 🔥
        $store = Store::where('external_store_id', $externalStoreId)
            ->whereIn('module_id', [6, 7, 8])
            ->first();

        if (!$store) {
            Log::warning("Store not found for external_store_id: {$externalStoreId}");
            return null;
        }

        $ratingsData = $this->fetchStoreRatings($externalStoreId);
        
        if (!$ratingsData) {
            return null;
        }

        // Prepare rating JSON from distribution or use zeros
        $ratingJson = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        
        if (isset($ratingsData['rating_distribution']) && is_array($ratingsData['rating_distribution'])) {
            $ratingJson = [
                5 => (int) ($ratingsData['rating_distribution']['5'] ?? 0),
                4 => (int) ($ratingsData['rating_distribution']['4'] ?? 0),
                3 => (int) ($ratingsData['rating_distribution']['3'] ?? 0),
                2 => (int) ($ratingsData['rating_distribution']['2'] ?? 0),
                1 => (int) ($ratingsData['rating_distribution']['1'] ?? 0),
            ];
        }

        // aziz: Update store with rating data - store what production team gets from API 🔥
        $avgRating = isset($ratingsData['rating']) && $ratingsData['rating'] !== null 
            ? (float) $ratingsData['rating'] 
            : 0.00;
        
        $store->update([
            'rating' => json_encode($ratingJson),
            'rating_count' => (int) ($ratingsData['rate_count'] ?? 0),
            'avg_rating' => $avgRating, // aziz: Store the average rating from API response 🔥
        ]);

        Log::info("Synced ratings for store {$externalStoreId} (ID: {$store->id}) - Avg Rating: {$avgRating}, Count: " . ($ratingsData['rate_count'] ?? 0));
        
        return $store;
    }

    /**
     * Sync ratings for all restaurants
     * 
     * aziz: Sync ratings for all restaurants in module 6 🔥
     * 
     * @param int|null $limit Optional limit on number of restaurants to sync
     * @return array Results with success/failed counts
     */
    public function syncAllRestaurantsRatings(?int $limit = null): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        // aziz: Sync ratings for modules 6, 7, 8 (food, pharmacy, groceries) 🔥
        $restaurants = Store::whereIn('module_id', [6, 7, 8])
            ->whereNotNull('external_store_id')
            ->when($limit, function($q) use ($limit) {
                return $q->limit($limit);
            })
            ->get(['id', 'name', 'external_store_id', 'module_id']);

        $total = $restaurants->count();
        Log::info("Starting ratings sync for {$total} restaurants");

        foreach ($restaurants as $index => $restaurant) {
            $externalStoreId = $restaurant->external_store_id;
            
            if (!$externalStoreId) {
                $results['skipped']++;
                continue;
            }

            try {
                $store = $this->syncStoreRatings($externalStoreId);
                
                if ($store) {
                    $results['success']++;
                } else {
                    $results['failed']++;
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'syncStoreRatings returned null',
                    ];
                }

                // aziz: Small delay to avoid rate limits 🔥
                usleep(200000); // 200ms delay between requests
                
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'external_store_id' => $externalStoreId,
                    'error' => $e->getMessage(),
                ];
                Log::error("Exception syncing ratings for {$externalStoreId}: " . $e->getMessage());
            }
        }

        Log::info("Ratings sync complete! Success: {$results['success']}, Failed: {$results['failed']}, Skipped: {$results['skipped']}");
        return $results;
    }
}

