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
 * Pharmacy API Integration Service
 * 
 * Handles fetching and syncing pharmacy data from external vendor API
 * 
 * @author Aziz (24 years old) - the legend who made this happen 🔥
 */
class PharmacyApiIntegrationService
{
    private string $baseUrl;
    private string $bearerToken;
    private int $moduleId;
    private int $vendorId;

    public function __construct()
    {
        // aziz: Get base URL from env or use new ngrok URL 🔥
        // The pharmacy team's API base URL (external API, not our Laravel app)
        $this->baseUrl = env('PHARMACY_API_BASE_URL', 'https://96e2a92eee27.ngrok-free.app');
        $this->bearerToken = env('PHARMACY_API_BEARER_TOKEN', env('FOOD_API_BEARER_TOKEN', '7b7b3b5f7d0b4a6d9b4f3b2a1c9e8f7d6c5b4a39281706f5e4d3c2b1a0f9e8d7'));
        $this->moduleId = 8; // Pharmacy module ID
        $this->vendorId = 3; // Master vendor ID for pharmacies
        
        // aziz: Log config for debugging 🔥
        Log::info("PharmacyApiIntegrationService initialized", [
            'base_url' => $this->baseUrl,
            'token_set' => !empty($this->bearerToken),
            'module_id' => $this->moduleId,
            'vendor_id' => $this->vendorId,
        ]);
    }

    /**
     * Test API connection and fetch first page of pharmacies
     * 
     * aziz: Quick test to see if API is working - returns first page only 🔥
     * 
     * @param int $perPage Items per page (default: 10 for testing)
     * @return array|null
     */
    public function testApiConnection(int $perPage = 10): ?array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
            ])->get("{$this->baseUrl}/api/vendors/stores", [
                'module_type' => 'pharmacy',
                'page' => 1,
                'per_page' => $perPage,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::info("Pharmacy API test successful", [
                    'status' => $response->status(),
                    'success' => $data['success'] ?? false,
                    'stores_count' => count($data['data']['stores'] ?? []),
                ]);
                return $data;
            }

            Log::error("Pharmacy API test failed", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error("Pharmacy API test exception: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch single pharmacy details from external API
     * 
     * @param string $externalStoreId
     * @return array|null
     */
    public function fetchPharmacyDetails(string $externalStoreId): ?array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
            ])->get("{$this->baseUrl}/api/vendors/stores/{$externalStoreId}");

            if ($response->successful() && $response->json('success')) {
                return $response->json('data');
            }

            Log::error("Failed to fetch pharmacy details {$externalStoreId}: " . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error("Error fetching pharmacy details {$externalStoreId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch pharmacy items from external API
     * 
     * @param string $externalStoreId
     * @param int $page Page number
     * @param int $perPage Items per page
     * @return array|null
     */
    public function fetchPharmacyItems(string $externalStoreId, int $page = 1, int $perPage = 50): ?array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
            ])->get("{$this->baseUrl}/api/vendors/stores/{$externalStoreId}/items", [
                'page' => $page,
                'per_page' => $perPage,
            ]);

            if ($response->successful() && $response->json('success')) {
                return $response->json('data');
            }

            Log::error("Failed to fetch pharmacy items {$externalStoreId}: " . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error("Error fetching pharmacy items {$externalStoreId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync pharmacy basic info only (no menu data)
     * 
     * aziz: Step 1 - Save pharmacy basic info from bulk API 🔥
     * 
     * @param array $pharmacyData Pharmacy data from bulk API
     * @return Store|null
     */
    public function syncPharmacyBasicInfo(array $pharmacyData): ?Store
    {
        if (empty($pharmacyData['external_store_id'])) {
            Log::warning("Pharmacy missing external_store_id: " . json_encode($pharmacyData));
            return null;
        }

        return DB::transaction(function () use ($pharmacyData) {
            // Check if store already exists
            $store = Store::where('external_store_id', $pharmacyData['external_store_id'])
                ->where('module_id', $this->moduleId)
                ->first();
            
            // Fallback check by name + coordinates
            if (!$store && isset($pharmacyData['name_ar'])) {
                $store = Store::where('module_id', $this->moduleId)
                    ->where(function($q) use ($pharmacyData) {
                        $q->where('name', $pharmacyData['name_ar'])
                          ->orWhere('name', $pharmacyData['name_en'] ?? '');
                    })
                    ->where('latitude', (string) ($pharmacyData['latitude'] ?? ''))
                    ->where('longitude', (string) ($pharmacyData['longitude'] ?? ''))
                    ->first();
            }

            // Determine zone from coordinates
            $zoneId = null;
            if (isset($pharmacyData['latitude']) && isset($pharmacyData['longitude'])) {
                $zoneId = $this->determineZoneId(
                    (float) $pharmacyData['latitude'],
                    (float) $pharmacyData['longitude']
                );
            }

            // Prepare store data (basic info only)
            $storeData = [
                'name' => $pharmacyData['name_ar'] ?? $pharmacyData['name_en'] ?? 'Pharmacy',
                'phone' => $pharmacyData['phone'] ?? ('pharmacy_' . $pharmacyData['external_store_id']),
                'email' => $pharmacyData['email'] ?? null,
                'latitude' => isset($pharmacyData['latitude']) ? (string) $pharmacyData['latitude'] : null,
                'longitude' => isset($pharmacyData['longitude']) ? (string) $pharmacyData['longitude'] : null,
                'address' => $pharmacyData['address_ar'] ?? $pharmacyData['address_en'] ?? '',
                // aziz: Extract logo and cover_photo URLs - can be string or object 🔥
                'logo' => $this->extractImageUrl($pharmacyData['logo'] ?? null, 'store_logo', $pharmacyData['external_store_id'] ?? null),
                'cover_photo' => $this->extractImageUrl($pharmacyData['cover_photo'] ?? null, 'store_cover_photo', $pharmacyData['external_store_id'] ?? null),
                'status' => $pharmacyData['status'] ?? 1,
                'rating' => json_encode([5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]),
                'rating_count' => $pharmacyData['rate_count'] ?? 0,
                'minimum_order' => $pharmacyData['minimum_order'] ?? 0,
                'delivery_time' => $pharmacyData['delivery_time'] ?? null,
                'tax' => $pharmacyData['tax'] ?? 15.00,
                'tax_cal' => $pharmacyData['tax_cal'] ?? 'default',
                'minimum_shipping_charge' => $pharmacyData['minimum_shipping_charge'] ?? 0,
                'per_km_shipping_charge' => $pharmacyData['per_km_shipping_charge'] ?? 0,
                'maximum_shipping_charge' => $pharmacyData['maximum_shipping_charge'] ?? 0,
                'veg' => $pharmacyData['veg'] ?? 0,
                'non_veg' => $pharmacyData['non_veg'] ?? 0,
                'cutlery' => $pharmacyData['cutlery'] ?? 0,
                'delivery' => $pharmacyData['delivery'] ?? 1,
                'take_away' => $pharmacyData['take_away'] ?? 0,
                'vendor_id' => $this->vendorId,
                'module_id' => $this->moduleId,
                'zone_id' => $zoneId,
                'external_store_id' => $pharmacyData['external_store_id'],
                'active' => 1,
                'off_day' => json_encode([]),
            ];

            if ($store) {
                $store->update($storeData);
            } else {
                $store = Store::create($storeData);
            }

            // Handle translations
            if (isset($pharmacyData['name_en']) && $pharmacyData['name_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    [
                        'value' => $pharmacyData['name_en'],
                    ]
                );
            }

            if (isset($pharmacyData['address_en']) && $pharmacyData['address_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'address',
                    ],
                    [
                        'value' => $pharmacyData['address_en'],
                    ]
                );
            }

            Log::info("Synced pharmacy basic info: {$store->id} ({$store->name})");
            return $store;
        });
    }

    /**
     * Fetch all pharmacies from bulk API filtered by zone_id and save basic info only
     * 
     * aziz: Step 1 - Fetch pharmacies from zone_id=2 and save basic info 🔥
     * 
     * @param int $zoneId Zone ID to filter (default: 2)
     * @param int $perPage Items per page (default: 50, max: 100)
     * @param bool $saveToDatabase Save pharmacies to database (default: true)
     * @return array Results summary
     */
    public function syncAllPharmaciesBasicInfo(int $zoneId = 2, int $perPage = 50, bool $saveToDatabase = true): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
            'pharmacies' => [],
        ];

        $pharmacies = [];
        $page = 1;
        $lastPage = 1;

        Log::info("Starting bulk sync of pharmacies in Zone {$zoneId} (basic info only)...");

        do {
            try {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$this->bearerToken}",
                ])->get("{$this->baseUrl}/api/vendors/stores", [
                    'module_type' => 'pharmacy',
                    'zone_id' => $zoneId, // aziz: Filter by zone_id 🔥
                    'page' => $page,
                    'per_page' => min($perPage, 100),
                ]);

                if ($response->successful() && $response->json('success')) {
                    $data = $response->json('data');
                    $stores = $data['stores'] ?? [];
                    
                    foreach ($stores as $pharmacyData) {
                        $externalStoreId = $pharmacyData['external_store_id'] ?? null;
                        
                        if (!$externalStoreId) {
                            Log::warning("Pharmacy missing external_store_id");
                            $results['skipped']++;
                            continue;
                        }

                        if ($saveToDatabase) {
                            $store = $this->syncPharmacyBasicInfo($pharmacyData);
                            if ($store) {
                                $results['success']++;
                            } else {
                                $results['failed']++;
                                $results['errors'][] = [
                                    'external_store_id' => $externalStoreId,
                                    'error' => 'syncPharmacyBasicInfo returned null',
                                ];
                            }
                        }
                        
                        $results['pharmacies'][] = $pharmacyData;
                    }
                    
                    $pagination = $data['pagination'] ?? [];
                    $lastPage = $pagination['last_page'] ?? 1;
                    
                    Log::info("Processed page {$page}/{$lastPage} - " . count($stores) . " pharmacies in Zone {$zoneId}. Success: {$results['success']}, Failed: {$results['failed']}");
                    
                    $page++;
                    
                    // aziz: Delay to avoid rate limits 🔥
                    usleep(500000); // 500ms delay
                } else {
                    Log::error("Failed to fetch pharmacies page {$page} for Zone {$zoneId}: " . $response->body());
                    break;
                }
            } catch (\Exception $e) {
                Log::error("Error fetching pharmacies page {$page} for Zone {$zoneId}: " . $e->getMessage());
                break;
            }
        } while ($page <= $lastPage);

        Log::info("Zone {$zoneId} bulk sync complete! Success: {$results['success']}, Failed: {$results['failed']}, Skipped: {$results['skipped']}");
        return $results;
    }

    /**
     * Sync all pharmacies in Zone 2 with full menu data (categories + items)
     * 
     * aziz: Complete sync - fetches pharmacies in Zone 2, then for each pharmacy fetches categories and items 🔥
     * 
     * @param int $zoneId Zone ID (default: 2)
     * @param int $perPage Items per page (default: 50, max: 100)
     * @return array Results summary
     */
    public function syncZonePharmaciesWithMenu(int $zoneId = 2, int $perPage = 50): array
    {
        $results = [
            'pharmacies_synced' => 0,
            'pharmacies_failed' => 0,
            'categories_synced' => 0,
            'items_synced' => 0,
            'errors' => [],
        ];

        Log::info("Starting complete sync for Zone {$zoneId} pharmacies (with menu data)...");

        // Step 1: Fetch all pharmacies in Zone 2 (basic info only)
        $basicInfoResults = $this->syncAllPharmaciesBasicInfo($zoneId, $perPage, true);
        
        $results['pharmacies_synced'] = $basicInfoResults['success'];
        $results['pharmacies_failed'] = $basicInfoResults['failed'];
        $results['errors'] = array_merge($results['errors'], $basicInfoResults['errors']);

        if (empty($basicInfoResults['pharmacies'])) {
            Log::warning("No pharmacies found in Zone {$zoneId} to sync menu data");
            return $results;
        }

        Log::info("Step 1 complete: Synced {$results['pharmacies_synced']} pharmacies basic info. Starting menu sync...");

        // Step 2: For each pharmacy, fetch and sync menu data (categories + items)
        $totalPharmacies = count($basicInfoResults['pharmacies']);
        $processed = 0;

        foreach ($basicInfoResults['pharmacies'] as $pharmacyData) {
            $externalStoreId = $pharmacyData['external_store_id'] ?? null;
            
            if (!$externalStoreId) {
                Log::warning("Pharmacy missing external_store_id, skipping menu sync");
                continue;
            }

            try {
                $processed++;
                // aziz: Extract name before using in string to avoid syntax issues 🔥
                $pharmacyName = $pharmacyData['name_ar'] ?? $pharmacyData['name_en'] ?? 'Unknown';
                Log::info("Syncing menu for pharmacy {$processed}/{$totalPharmacies}: {$externalStoreId} ({$pharmacyName})");
                
                // Fetch full pharmacy details (includes categories and items)
                $pharmacyDetails = $this->fetchPharmacyDetails($externalStoreId);
                
                if (!$pharmacyDetails) {
                    Log::warning("Failed to fetch details for pharmacy {$externalStoreId}");
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'Failed to fetch pharmacy details',
                    ];
                    continue;
                }

                // Sync menu data (categories + items)
                $store = $this->syncPharmacyMenu($externalStoreId);
                
                if ($store) {
                    $categoriesCount = $store->categories()->count();
                    $itemsCount = $store->items()->count();
                    
                    $results['categories_synced'] += $categoriesCount;
                    $results['items_synced'] += $itemsCount;
                    
                    Log::info("✅ Synced menu for {$externalStoreId} - Categories: {$categoriesCount}, Items: {$itemsCount}");
                } else {
                    Log::warning("⚠️ Failed to sync menu for {$externalStoreId}");
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'syncPharmacyMenu returned null',
                    ];
                }
                
                // aziz: Delay to avoid rate limits 🔥
                usleep(500000); // 500ms delay between pharmacies
                
            } catch (\Exception $e) {
                Log::error("Exception syncing menu for {$externalStoreId}: " . $e->getMessage());
                $results['errors'][] = [
                    'external_store_id' => $externalStoreId,
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info("Zone {$zoneId} complete sync finished!");
        Log::info("Summary - Pharmacies: {$results['pharmacies_synced']}, Categories: {$results['categories_synced']}, Items: {$results['items_synced']}, Errors: " . count($results['errors']));
        
        return $results;
    }

    /**
     * Sync menu data for a single pharmacy (categories, items)
     * 
     * aziz: Step 2 - Fetch and save menu data for a pharmacy 🔥
     * 
     * @param string $externalStoreId
     * @return Store|null
     */
    public function syncPharmacyMenu(string $externalStoreId): ?Store
    {
        $store = Store::where('external_store_id', $externalStoreId)
            ->where('module_id', $this->moduleId)
            ->first();

        if (!$store) {
            Log::warning("Store not found for external_store_id: {$externalStoreId}. Run syncAllPharmaciesBasicInfo() first.");
            return null;
        }

        $data = $this->fetchPharmacyDetails($externalStoreId);
        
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
                $this->syncItems($store->id, $data['items']);
            }

            Log::info("Successfully synced menu for pharmacy: {$store->id} ({$store->name})");
            return $store;
        });
    }

    /**
     * Determine zone ID from coordinates using spatial queries
     * 
     * @param float $latitude
     * @param float $longitude
     * @return int|null
     */
    private function determineZoneId(float $latitude, float $longitude): ?int
    {
        try {
            $point = new Point($latitude, $longitude, 4326);
            
            $zone = Zone::where('status', 1)
                ->whereContains('coordinates', $point)
                ->orderBy('id')
                ->first();

            if ($zone) {
                Log::info("Zone found for coordinates ({$latitude}, {$longitude}): Zone ID {$zone->id} ({$zone->name})");
                return $zone->id;
            }

            Log::warning("No zone found for coordinates ({$latitude}, {$longitude}). Store will have zone_id = null.");
            return null;
        } catch (\Exception $e) {
            Log::error("Error determining zone for coordinates ({$latitude}, {$longitude}): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync categories for a store
     * 
     * aziz: Handle category names - can be string or array from translations 🔥
     * 
     * @param int $storeId
     * @param array $categories
     * @return void
     */
    private function syncCategories(int $storeId, array $categories): void
    {
        foreach ($categories as $categoryData) {
            // aziz: Extract name - handle both direct name_ar/name_en and translations object 🔥
            $nameAr = is_array($categoryData['name_ar'] ?? null) 
                ? ($categoryData['name_ar']['name'] ?? $categoryData['name_ar'][0] ?? null)
                : ($categoryData['name_ar'] ?? null);
            
            $nameEn = is_array($categoryData['name_en'] ?? null)
                ? ($categoryData['name_en']['name'] ?? $categoryData['name_en'][0] ?? null)
                : ($categoryData['name_en'] ?? null);
            
            // aziz: Also check translations object if name_ar/name_en are not available 🔥
            if (!$nameAr && isset($categoryData['translations']['ar']['name'])) {
                $nameAr = $categoryData['translations']['ar']['name'];
            }
            if (!$nameEn && isset($categoryData['translations']['en']['name'])) {
                $nameEn = $categoryData['translations']['en']['name'];
            }
            
            $categoryName = $nameAr ?? $nameEn ?? 'Category';
            
            $category = Category::where('cat_site_id', $categoryData['external_category_id'])
                ->where('module_id', $this->moduleId)
                ->first();

            // aziz: Extract category image URL - can be string or object 🔥
            $categoryImage = $this->extractImageUrl(
                $categoryData['image'] ?? null,
                'category_image',
                $categoryData['external_category_id'] ?? null
            );
            
            if (!$categoryImage) {
                // aziz: Log when API doesn't provide category image 🔍
                Log::info("Category image missing from API response", [
                    'category_external_id' => $categoryData['external_category_id'] ?? null,
                    'module_id' => $this->moduleId,
                    'store_id' => $storeId,
                ]);
                $categoryImage = 'def.png'; // Can't be null
            }

            // aziz: Ensure all fields are properly cast - no arrays allowed! 🔥
            $categoryDataToSave = [
                'name' => (string) $categoryName,
                'image' => $categoryImage,
                'parent_id' => isset($categoryData['parent_id']) ? (int) $categoryData['parent_id'] : 0,
                'position' => isset($categoryData['position']) ? (int) $categoryData['position'] : 0,
                'status' => isset($categoryData['status']) ? (int) $categoryData['status'] : 1,
                'featured' => isset($categoryData['featured']) ? (int) $categoryData['featured'] : 0,
                'module_id' => $this->moduleId,
                'cat_site_id' => (string) ($categoryData['external_category_id'] ?? ''),
            ];

            if ($category) {
                $category->update($categoryDataToSave);
            } else {
                $category = Category::create($categoryDataToSave);
            }

            // Link category to store
            if (!$category->stores()->where('store_id', $storeId)->exists()) {
                $category->stores()->attach($storeId);
            }

            // Handle English translation
            if ($nameEn) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Category',
                        'translationable_id' => $category->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    [
                        'value' => $nameEn,
                    ]
                );
            }
        }
    }

    /**
     * Sync items for a store
     * 
     * @param int $storeId
     * @param array $items
     * @return void
     */
    private function syncItems(int $storeId, array $items): void
    {
        foreach ($items as $itemData) {
            $item = Item::where('item_site_id', $itemData['external_item_id'])
                ->where('store_id', $storeId)
                ->first();

            // Find category
            $category = Category::where('cat_site_id', $itemData['external_category_id'])
                ->where('module_id', $this->moduleId)
                ->first();

            // aziz: Extract image URL - can be string or object with 'url' property 🔥
            $itemImage = null;
            if (isset($itemData['image'])) {
                if (is_array($itemData['image']) && isset($itemData['image']['url'])) {
                    // aziz: Image is an object, extract URL 🔥
                    $itemImage = $itemData['image']['url'];
                } elseif (is_string($itemData['image'])) {
                    // aziz: Image is already a string URL 🔥
                    $itemImage = $itemData['image'];
                }
                
                // Validate URL format
                if ($itemImage && !filter_var($itemImage, FILTER_VALIDATE_URL)) {
                    Log::warning("Invalid item image URL from API", [
                        'item_external_id' => $itemData['external_item_id'] ?? null,
                        'invalid_url' => $itemImage,
                        'module_id' => $this->moduleId,
                        'store_id' => $storeId,
                    ]);
                    $itemImage = null;
                }
            } else {
                // aziz: Log when API doesn't provide item image 🔍
                Log::info("Item image missing from API response", [
                    'item_external_id' => $itemData['external_item_id'] ?? null,
                    'module_id' => $this->moduleId,
                    'store_id' => $storeId,
                ]);
            }

            // aziz: Extract images array - ensure it's properly formatted 🔥
            $imagesArray = $itemData['images'] ?? [];
            if (is_array($imagesArray)) {
                // aziz: Extract URLs from image objects if needed 🔥
                $imagesArray = array_map(function($img) {
                    if (is_array($img) && isset($img['url'])) {
                        return $img['url']; // Extract URL from object
                    }
                    return is_string($img) ? $img : null;
                }, $imagesArray);
                $imagesArray = array_filter($imagesArray); // Remove nulls
            }
            
            $itemDataToSave = [
                'name' => (string) ($itemData['name_ar'] ?? $itemData['name_en'] ?? 'Item'),
                'description' => (string) ($itemData['description_ar'] ?? $itemData['description_en'] ?? ''),
                'image' => $itemImage,
                'images' => json_encode($imagesArray),
                'price' => isset($itemData['price']) ? (float) $itemData['price'] : 0,
                'discount' => isset($itemData['discount_percentage']) ? (float) $itemData['discount_percentage'] : 0,
                'discount_type' => 'percent',
                'status' => isset($itemData['status']) ? (int) $itemData['status'] : 1,
                'recommended' => isset($itemData['featured']) ? (int) $itemData['featured'] : 0,
                'position' => isset($itemData['position']) ? (int) $itemData['position'] : 0,
                'veg' => isset($itemData['veg']) ? (int) $itemData['veg'] : 0,
                'is_halal' => isset($itemData['is_halal']) ? (int) ($itemData['is_halal'] ?? 1) : 1,
                'available_time_starts' => $itemData['available_time_starts'] ?? null,
                'available_time_ends' => $itemData['available_time_ends'] ?? null,
                'food_variations' => json_encode($itemData['food_variations'] ?? []),
                'add_ons' => json_encode($itemData['food_add_ons'] ?? []),
                'store_id' => $storeId,
                'module_id' => $this->moduleId,
                'category_id' => $category?->id,
                'item_site_id' => (string) ($itemData['external_item_id'] ?? ''),
                'stock' => (isset($itemData['available']) && $itemData['available'] == 1) ? 999 : 0,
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
     * Extract and validate image URL from API response
     * 
     * aziz: Handles both string URLs and object with 'url' property 🔥
     * 
     * @param mixed $imageData Can be string URL or array/object with 'url' property
     * @param string $context Context for logging (e.g., 'store_logo', 'item_image')
     * @param string|null $externalId External ID for logging context
     * @return string|null
     */
    private function extractImageUrl($imageData, string $context, ?string $externalId = null): ?string
    {
        if (!$imageData) {
            // aziz: Log when API doesn't provide image - helps track missing images 🔍
            Log::info("Image missing from API response", [
                'context' => $context,
                'external_id' => $externalId,
                'module_id' => $this->moduleId,
            ]);
            return null;
        }

        // aziz: Extract URL from object/array if needed 🔥
        $imageUrl = null;
        if (is_array($imageData) && isset($imageData['url'])) {
            $imageUrl = $imageData['url'];
        } elseif (is_string($imageData)) {
            $imageUrl = $imageData;
        } elseif (is_object($imageData) && isset($imageData->url)) {
            $imageUrl = $imageData->url;
        }

        if (!$imageUrl) {
            Log::warning("Image data format not recognized", [
                'context' => $context,
                'external_id' => $externalId,
                'image_data_type' => gettype($imageData),
                'module_id' => $this->moduleId,
            ]);
            return null;
        }

        // aziz: Validate URL format before saving 🔥
        if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            Log::warning("Invalid image URL format from API", [
                'context' => $context,
                'external_id' => $externalId,
                'invalid_url' => $imageUrl,
                'module_id' => $this->moduleId,
            ]);
            return null;
        }

        return $imageUrl;
    }
}

