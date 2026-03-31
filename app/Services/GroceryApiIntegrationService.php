<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Category;
use App\Models\Item;
use App\Models\Vendor;
use App\Models\Zone;
use App\Models\Translation;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use MatanYadaev\EloquentSpatial\Objects\Point;

/**
 * Grocery API Integration Service
 * 
 * Handles fetching and syncing grocery/supermarket data from external vendor API
 * 
 * aziz: Groceries are saved as "supermarkets" in vendor API, so use module_type=market 🔥
 * 
 * @author Aziz (24 years old) - the legend who made this happen 🔥
 */
class GroceryApiIntegrationService
{
    private string $baseUrl;
    private string $bearerToken;
    private int $moduleId;
    private int $vendorId;

    public function __construct()
    {
        // aziz: Get base URL from env or use vendor API URL 🔥
        $this->baseUrl = env('VENDOR_API_BASE_URL', env('PHARMACY_API_BASE_URL', 'https://96e2a92eee27.ngrok-free.app'));
        $this->bearerToken = env('VENDOR_API_KEY', env('PHARMACY_API_BEARER_TOKEN', env('FOOD_API_BEARER_TOKEN', '7b7b3b5f7d0b4a6d9b4f3b2a1c9e8f7d6c5b4a39281706f5e4d3c2b1a0f9e8d7')));
        $this->moduleId = 7; // Grocery module ID
        $this->vendorId = 4; // Master vendor ID for groceries (hyper markets)
        
        // aziz: Log config for debugging 🔥
        Log::info("GroceryApiIntegrationService initialized", [
            'base_url' => $this->baseUrl,
            'token_set' => !empty($this->bearerToken),
            'module_id' => $this->moduleId,
            'vendor_id' => $this->vendorId,
        ]);
    }

    /**
     * Test API connection and fetch first page of supermarkets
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
                'module_type' => 'market', // aziz: Groceries use module_type=market 🔥
                'page' => 1,
                'per_page' => $perPage,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::info("Grocery API test successful", [
                    'status' => $response->status(),
                    'success' => $data['success'] ?? false,
                    'stores_count' => count($data['data']['stores'] ?? []),
                ]);
                return $data;
            }

            Log::error("Grocery API test failed", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error("Grocery API test exception: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch single supermarket details from external API
     * 
     * @param string $externalStoreId
     * @return array|null
     */
    public function fetchStoreDetails(string $externalStoreId): ?array
    {
        try {
            Log::info("  🔍 Fetching store details from API: {$externalStoreId}");
            
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
            ])->timeout(30)->get("{$this->baseUrl}/api/vendors/stores/{$externalStoreId}");

            if ($response->successful() && $response->json('success')) {
                $data = $response->json('data');
                Log::info("  ✅ Successfully fetched store details");
                return $data;
            }

            Log::error("  ❌ Failed to fetch store details {$externalStoreId}: HTTP " . $response->status());
            return null;
        } catch (\Exception $e) {
            Log::error("  ❌ Error fetching store details {$externalStoreId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync store basic info only (no menu data)
     * 
     * aziz: Step 1 - Save store basic info from bulk API 🔥
     * 
     * @param array $storeData Store data from bulk API
     * @return Store|null
     */
    public function syncStoreBasicInfo(array $storeData): ?Store
    {
        if (empty($storeData['external_store_id'])) {
            Log::warning("Store missing external_store_id: " . json_encode($storeData));
            return null;
        }

        return DB::transaction(function () use ($storeData) {
            // aziz: Check if store already exists (by external_store_id, regardless of module_id) 🔥
            // This handles cases where store might exist with different module_id
            $store = Store::where('external_store_id', $storeData['external_store_id'])->first();
            
            // aziz: If store exists but with different module_id, update it to grocery module 🔥
            if ($store && $store->module_id != $this->moduleId) {
                Log::info("Store {$store->id} exists with module_id {$store->module_id}, updating to module_id {$this->moduleId}");
            }
            
            // Fallback check by name + coordinates (only if not found by external_store_id)
            if (!$store && isset($storeData['name_ar'])) {
                $store = Store::where('module_id', $this->moduleId)
                    ->where(function($q) use ($storeData) {
                        $q->where('name', $storeData['name_ar'])
                          ->orWhere('name', $storeData['name_en'] ?? '');
                    })
                    ->where('latitude', (string) ($storeData['latitude'] ?? ''))
                    ->where('longitude', (string) ($storeData['longitude'] ?? ''))
                    ->first();
            }

            // Determine zone from coordinates
            $zoneId = null;
            if (isset($storeData['latitude']) && isset($storeData['longitude'])) {
                $zoneId = $this->determineZoneId(
                    (float) $storeData['latitude'],
                    (float) $storeData['longitude']
                );
            }

            // aziz: Generate unique phone if missing 🔥
            $phone = $storeData['phone'] ?? ('grocery_' . $storeData['external_store_id']);
            // Ensure phone is unique
            $existingPhone = Store::where('phone', $phone)->where('id', '!=', $store?->id ?? 0)->first();
            if ($existingPhone) {
                $phone = 'grocery_' . $storeData['external_store_id'] . '_' . time();
            }

            // Prepare store data (basic info only)
            // aziz: Use Arabic name as primary, fallback to English 🔥
            $storeName = $storeData['name_ar'] ?? $storeData['name_en'] ?? 'Supermarket';
            $storeDataToSave = [
                'name' => $storeName,
                'phone' => $phone,
                'email' => $storeData['email'] ?? null,
                'latitude' => isset($storeData['latitude']) ? (string) $storeData['latitude'] : null,
                'longitude' => isset($storeData['longitude']) ? (string) $storeData['longitude'] : null,
                'address' => $storeData['address_ar'] ?? $storeData['address_en'] ?? '',
                // aziz: Extract logo and cover_photo URLs - can be string or object 🔥
                'logo' => $this->extractImageUrl($storeData['logo'] ?? null, 'store_logo', $storeData['external_store_id'] ?? null),
                'cover_photo' => $this->extractImageUrl($storeData['cover_photo'] ?? null, 'store_cover_photo', $storeData['external_store_id'] ?? null),
                'status' => $storeData['status'] ?? 1,
                'rating' => json_encode([5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]),
                'rating_count' => $storeData['rate_count'] ?? 0,
                'minimum_order' => $storeData['minimum_order'] ?? 0,
                'delivery_time' => $storeData['delivery_time'] ?? null,
                'tax' => $storeData['tax'] ?? 15.00,
                'tax_cal' => $storeData['tax_cal'] ?? 'default',
                'minimum_shipping_charge' => $storeData['minimum_shipping_charge'] ?? 0,
                'per_km_shipping_charge' => $storeData['per_km_shipping_charge'] ?? 0,
                'maximum_shipping_charge' => $storeData['maximum_shipping_charge'] ?? 0,
                'veg' => $storeData['veg'] ?? 0,
                'non_veg' => $storeData['non_veg'] ?? 0,
                'cutlery' => $storeData['cutlery'] ?? 0,
                'delivery' => $storeData['delivery'] ?? 1,
                'take_away' => $storeData['take_away'] ?? 0,
                'vendor_id' => $this->vendorId,
                'module_id' => $this->moduleId,
                'zone_id' => $zoneId,
                'external_store_id' => $storeData['external_store_id'],
                'active' => 1,
                'off_day' => json_encode([]),
                'slug' => \Illuminate\Support\Str::slug($storeData['name_ar'] ?? $storeData['name_en'] ?? 'supermarket-' . $storeData['external_store_id']),
            ];

            if ($store) {
                $store->update($storeDataToSave);
            } else {
                $store = Store::create($storeDataToSave);
            }

            // Handle translations
            if (isset($storeData['name_en']) && $storeData['name_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'name',
                    ],
                    [
                        'value' => $storeData['name_en'],
                    ]
                );
            }

            if (isset($storeData['address_en']) && $storeData['address_en']) {
                Translation::updateOrCreate(
                    [
                        'translationable_type' => 'App\Models\Store',
                        'translationable_id' => $store->id,
                        'locale' => 'en',
                        'key' => 'address',
                    ],
                    [
                        'value' => $storeData['address_en'],
                    ]
                );
            }

            Log::info("Synced store basic info: {$store->id} ({$store->name}) - Zone: {$zoneId}");
            return $store;
        });
    }

    /**
     * Fetch all supermarkets from bulk API and save basic info only
     * 
     * aziz: Step 1 - Fetch ALL stores (no zone filter) and save basic info 🔥
     * 
     * @param int $perPage Items per page (default: 50, max: 100)
     * @param bool $saveToDatabase Save stores to database (default: true)
     * @return array Results summary
     */
    public function syncAllStoresBasicInfo(int $perPage = 50, bool $saveToDatabase = true): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
            'stores' => [],
        ];

        $stores = [];
        $page = 1;
        $lastPage = 1;

        Log::info("Starting bulk sync of ALL supermarkets (basic info only)...");

        do {
            try {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$this->bearerToken}",
                ])->get("{$this->baseUrl}/api/vendors/stores", [
                    'module_type' => 'market', // aziz: Groceries use module_type=market 🔥
                    // aziz: NO zone_id filter - fetch ALL stores! 🔥
                    'page' => $page,
                    'per_page' => min($perPage, 100),
                ]);

                if ($response->successful() && $response->json('success')) {
                    $data = $response->json('data');
                    $storesData = $data['stores'] ?? [];
                    
                    // aziz: Debug - log how many stores we got 🔍
                    Log::info("Fetched " . count($storesData) . " stores from API (page {$page})");
                    
                    foreach ($storesData as $storeData) {
                        $externalStoreId = $storeData['external_store_id'] ?? null;
                        
                        if (!$externalStoreId) {
                            Log::warning("Store missing external_store_id");
                            $results['skipped']++;
                            continue;
                        }

                        if ($saveToDatabase) {
                            try {
                                $store = $this->syncStoreBasicInfo($storeData);
                                if ($store) {
                                    $results['success']++;
                                    $results['stores'][] = [
                                        'id' => $store->id,
                                        'external_store_id' => $store->external_store_id,
                                        'name' => $store->name,
                                        'zone_id' => $store->zone_id,
                                    ];
                                } else {
                                    $results['failed']++;
                                    $results['errors'][] = [
                                        'external_store_id' => $externalStoreId,
                                        'error' => 'syncStoreBasicInfo returned null',
                                    ];
                                }
                            } catch (\Exception $e) {
                                // aziz: Catch errors and continue with next store 🔥
                                $results['failed']++;
                                $results['errors'][] = [
                                    'external_store_id' => $externalStoreId,
                                    'error' => $e->getMessage(),
                                ];
                                Log::error("Error syncing store {$externalStoreId}: " . $e->getMessage());
                            }
                        } else {
                            $results['stores'][] = $storeData;
                        }
                    }
                    
                    $pagination = $data['pagination'] ?? [];
                    $lastPage = $pagination['last_page'] ?? 1;
                    
                    Log::info("Processed page {$page}/{$lastPage} - " . count($storesData) . " stores. Success: {$results['success']}, Failed: {$results['failed']}");
                    
                    $page++;
                    
                    // aziz: Delay to avoid rate limits 🔥
                    usleep(500000); // 500ms delay
                } else {
                    Log::error("Failed to fetch stores page {$page}: " . $response->body());
                    break;
                }
            } catch (\Exception $e) {
                Log::error("Error fetching stores page {$page}: " . $e->getMessage());
                break;
            }
        } while ($page <= $lastPage);

        Log::info("Bulk sync complete! Success: {$results['success']}, Failed: {$results['failed']}, Skipped: {$results['skipped']}");
        return $results;
    }

    /**
     * Determine zone ID from coordinates
     * 
     * aziz: Check all zones (active and inactive) to assign correct zone 🔥
     * Priority: Active zones first, then inactive zones
     * 
     * @param float $latitude
     * @param float $longitude
     * @return int|null
     */
    private function determineZoneId(float $latitude, float $longitude): ?int
    {
        try {
            $point = new Point($latitude, $longitude, 4326);
            
            // aziz: First check active zones (priority), exclude zone 1 (Demo Zone) 🔥
            $zone = Zone::where('status', 1)
                ->where('id', '!=', 1) // aziz: Exclude Demo Zone 🔥
                ->whereContains('coordinates', $point)
                ->orderBy('id')
                ->first();
            
            // aziz: If not in active zone, check inactive zones (also exclude zone 1) 🔥
            if (!$zone) {
                $zone = Zone::where('status', 0)
                    ->where('id', '!=', 1) // aziz: Exclude Demo Zone 🔥
                    ->whereContains('coordinates', $point)
                    ->orderBy('id')
                    ->first();
            }
            
            return $zone ? $zone->id : null;
        } catch (\Exception $e) {
            Log::error("Error determining zone for coordinates ({$latitude}, {$longitude}): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Extract image URL from API response
     * 
     * aziz: Handle both string URLs and object/array with 'url' property 🔥
     * 
     * @param mixed $imageData Image data from API (string URL or object/array)
     * @param string $context Context for logging (e.g., 'store_logo', 'store_cover_photo')
     * @param string|null $externalId External ID for logging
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

        // aziz: CRITICAL FIX - Filter out logos and banners for category images! 🔥
        // These are NOT category images and cause confusion
        if ($context === 'category_image') {
            $lowerUrl = strtolower($imageUrl);
            if (str_contains($lowerUrl, 'logo') || str_contains($lowerUrl, 'banner')) {
                Log::warning("Rejected logo/banner image for category", [
                    'context' => $context,
                    'external_id' => $externalId,
                    'rejected_url' => $imageUrl,
                    'module_id' => $this->moduleId,
                ]);
                return null; // aziz: Don't use logos/banners as category images! 🔥
            }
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

    /**
     * Sync menu data for a single store (categories + items)
     * 
     * aziz: Step 2 - Fetch and save menu data for a store 🔥
     * 
     * @param string $externalStoreId
     * @return Store|null
     */
    public function syncStoreMenu(string $externalStoreId): ?Store
    {
        $store = Store::where('external_store_id', $externalStoreId)
            ->where('module_id', $this->moduleId)
            ->first();

        if (!$store) {
            Log::warning("Store not found for external_store_id: {$externalStoreId}. Run syncAllStoresBasicInfo() first.");
            return null;
        }

        $data = $this->fetchStoreDetails($externalStoreId);
        
        if (!$data) {
            return null;
        }

        return DB::transaction(function () use ($store, $data, $externalStoreId) {
            $categoriesCount = 0;
            $itemsCount = 0;

            // Sync categories
            if (isset($data['categories']) && is_array($data['categories'])) {
                Log::info("  📁 Found " . count($data['categories']) . " categories for store {$externalStoreId}");
                $this->syncCategories($store->id, $data['categories']);
                $categoriesCount = count($data['categories']);
            }

            // Sync items
            // aziz: Items might be in categories->subcategories->items structure 🔥
            if (isset($data['items']) && is_array($data['items'])) {
                Log::info("  📦 Found " . count($data['items']) . " items at root level for store {$externalStoreId}");
                $this->syncItems($store->id, $data['items']);
                $itemsCount = count($data['items']);
            } elseif (isset($data['categories'])) {
                // aziz: Extract items from categories/subcategories if not at root level 🔥
                $allItems = [];
                foreach ($data['categories'] as $category) {
                    if (isset($category['subcategories']) && is_array($category['subcategories'])) {
                        foreach ($category['subcategories'] as $subcategory) {
                            if (isset($subcategory['items']) && is_array($subcategory['items'])) {
                                foreach ($subcategory['items'] as $item) {
                                    // aziz: Add category reference to item 🔥
                                    $item['external_category_id'] = $category['external_category_id'] ?? $subcategory['external_category_id'] ?? null;
                                    $allItems[] = $item;
                                }
                            }
                        }
                    }
                    if (isset($category['items']) && is_array($category['items'])) {
                        foreach ($category['items'] as $item) {
                            $item['external_category_id'] = $category['external_category_id'] ?? null;
                            $allItems[] = $item;
                        }
                    }
                }
                if (!empty($allItems)) {
                    Log::info("  📦 Found " . count($allItems) . " items in categories for store {$externalStoreId}");
                    $this->syncItems($store->id, $allItems);
                    $itemsCount = count($allItems);
                }
            }

            Log::info("✅ Successfully synced menu for store: {$store->id} ({$store->name}) - Categories: {$categoriesCount}, Items: {$itemsCount}");
            return $store;
        });
    }

    /**
     * Sync categories for a store
     * 
     * aziz: Store-specific categories - each store has its own categories 🔥
     * 
     * @param int $storeId
     * @param array $categories
     * @return void
     */
    public function syncCategories(int $storeId, array $categories): void
    {
        $total = count($categories);
        $processed = 0;
        
        Log::info("  📁 Starting to sync {$total} categories...");
        
        foreach ($categories as $index => $categoryData) {
            $processed++;
            $categoryName = $categoryData['name_ar'] ?? $categoryData['name_en'] ?? 'Category ' . $processed;
            
            if ($processed % 10 == 0 || $processed == $total) {
                Log::info("  📁 Progress: {$processed}/{$total} categories synced...");
            }
            // aziz: Extract name from various possible fields 🔥
            $nameAr = $categoryData['name_ar'] ?? null;
            $nameEn = $categoryData['name_en'] ?? null;
            
            // aziz: Check translations object if direct fields not available 🔥
            if (!$nameAr && isset($categoryData['translations']['ar']['name'])) {
                $nameAr = $categoryData['translations']['ar']['name'];
            }
            if (!$nameEn && isset($categoryData['translations']['en']['name'])) {
                $nameEn = $categoryData['translations']['en']['name'];
            }
            
            $categoryName = $nameAr ?? $nameEn ?? 'Category';
            
            // aziz: Find category by cat_site_id and module_id (store-specific) 🔥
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
                'store_id' => $storeId, // aziz: Store-specific categories 🔥
            ];

            if ($category) {
                $category->update($categoryDataToSave);
            } else {
                $category = Category::create($categoryDataToSave);
            }

            // aziz: Link category to store via pivot table (many-to-many) 🔥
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
        
        Log::info("  ✅ Completed syncing {$total} categories");
    }

    /**
     * Sync items for a store
     * 
     * @param int $storeId
     * @param array $items
     * @return void
     */
    public function syncItems(int $storeId, array $items): void
    {
        $total = count($items);
        $processed = 0;
        
        Log::info("  📦 Starting to sync {$total} items...");
        
        foreach ($items as $index => $itemData) {
            $processed++;
            $itemName = $itemData['name_ar'] ?? $itemData['name_en'] ?? 'Item ' . $processed;
            
            if ($processed % 50 == 0 || $processed == $total) {
                Log::info("  📦 Progress: {$processed}/{$total} items synced...");
            }
            // aziz: Find item by item_site_id and store_id 🔥
            $item = Item::where('item_site_id', $itemData['external_item_id'])
                ->where('store_id', $storeId)
                ->first();

            // aziz: Find category by cat_site_id 🔥
            $category = null;
            if (isset($itemData['external_category_id'])) {
                $category = Category::where('cat_site_id', $itemData['external_category_id'])
                    ->where('module_id', $this->moduleId)
                    ->first();
            }

            // aziz: Extract image URL - can be string or object with 'url' property 🔥
            $itemImage = $this->extractImageUrl(
                $itemData['image'] ?? null,
                'item_image',
                $itemData['external_item_id'] ?? null
            );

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

            // aziz: Calculate discount from discount_percentage or discount field 🔥
            $discount = 0;
            $discountType = 'percent';
            if (isset($itemData['discount_percentage']) && $itemData['discount_percentage'] > 0) {
                $discount = (float) $itemData['discount_percentage'];
                $discountType = 'percent';
            } elseif (isset($itemData['discount']) && $itemData['discount'] > 0) {
                $discount = (float) $itemData['discount'];
                $discountType = isset($itemData['discount_type']) ? $itemData['discount_type'] : 'percent';
            }
            
            $itemDataToSave = [
                'name' => (string) ($itemData['name_ar'] ?? $itemData['name_en'] ?? 'Item'),
                'description' => (string) ($itemData['description_ar'] ?? $itemData['description_en'] ?? ''),
                'image' => $itemImage,
                'images' => json_encode($imagesArray),
                'price' => isset($itemData['price']) ? (float) $itemData['price'] : 0,
                'discount' => $discount,
                'discount_type' => $discountType,
                'status' => isset($itemData['status']) ? (int) ($itemData['status'] ?? $itemData['available'] ?? 1) : 1,
                'recommended' => isset($itemData['featured']) ? (int) $itemData['featured'] : 0,
                'veg' => isset($itemData['veg']) ? (int) $itemData['veg'] : 0,
                'is_halal' => isset($itemData['is_halal']) ? (int) ($itemData['is_halal'] ?? 1) : 1,
                'available_time_starts' => $itemData['available_time_starts'] ?? null,
                'available_time_ends' => $itemData['available_time_ends'] ?? null,
                'store_id' => $storeId,
                'module_id' => $this->moduleId,
                'category_id' => $category?->id,
                'item_site_id' => (string) ($itemData['external_item_id'] ?? ''),
                'stock' => (isset($itemData['available']) && $itemData['available'] == 1) ? 999 : (isset($itemData['stock']) ? (int) $itemData['stock'] : 0),
                'item_code' => $itemData['sku'] ?? null,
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
        }
        
        Log::info("  ✅ Completed syncing {$total} items");
    }

    /**
     * Sync all stores with full menu data (categories + items)
     * 
     * aziz: Complete sync - fetches all stores, then for each store fetches categories and items 🔥
     * 
     * @param int $perPage Items per page (default: 50, max: 100)
     * @return array Results summary
     */
    public function syncAllStoresWithMenu(int $perPage = 50): array
    {
        // aziz: This method is now handled by the command with progress bar 🔥
        // Keeping for backward compatibility but command handles it directly
        $results = [
            'stores_synced' => 0,
            'stores_failed' => 0,
            'categories_synced' => 0,
            'items_synced' => 0,
            'errors' => [],
        ];

        Log::info("Starting complete sync for all supermarkets (with menu data)...");

        // Step 1: Get all stores from database (already synced in Phase 1)
        $stores = Store::where('module_id', $this->moduleId)
            ->whereNotNull('external_store_id')
            ->get(['id', 'name', 'external_store_id']);

        if ($stores->isEmpty()) {
            Log::warning("No stores found. Run Phase 1 (basic sync) first.");
            return $results;
        }

        Log::info("Found {$stores->count()} stores to sync menu data");

        // Step 2: For each store, fetch and sync menu data (categories + items)
        $totalStores = $stores->count();
        $processed = 0;

        foreach ($stores as $store) {
            $externalStoreId = $store->external_store_id;
            
            try {
                $processed++;
                Log::info("Syncing menu for store {$processed}/{$totalStores}: {$externalStoreId} ({$store->name})");
                
                // Fetch full store details (includes categories and items)
                $storeDetails = $this->fetchStoreDetails($externalStoreId);
                
                if (!$storeDetails) {
                    Log::warning("Failed to fetch details for store {$externalStoreId}");
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'Failed to fetch store details',
                    ];
                    $results['stores_failed']++;
                    continue;
                }

                // Sync menu data (categories + items)
                $syncedStore = $this->syncStoreMenu($externalStoreId);
                
                if ($syncedStore) {
                    $categoriesCount = $syncedStore->categories()->count();
                    $itemsCount = $syncedStore->items()->count();
                    
                    $results['categories_synced'] += $categoriesCount;
                    $results['items_synced'] += $itemsCount;
                    $results['stores_synced']++;
                    
                    Log::info("✅ Synced menu for {$externalStoreId} - Categories: {$categoriesCount}, Items: {$itemsCount}");
                } else {
                    Log::warning("⚠️ Failed to sync menu for {$externalStoreId}");
                    $results['errors'][] = [
                        'external_store_id' => $externalStoreId,
                        'error' => 'syncStoreMenu returned null',
                    ];
                    $results['stores_failed']++;
                }
                
                // aziz: Delay to avoid rate limits 🔥
                usleep(500000); // 500ms delay between stores
                
            } catch (\Exception $e) {
                Log::error("Exception syncing menu for {$externalStoreId}: " . $e->getMessage());
                $results['errors'][] = [
                    'external_store_id' => $externalStoreId,
                    'error' => $e->getMessage(),
                ];
                $results['stores_failed']++;
            }
        }

        Log::info("Complete sync finished!");
        Log::info("Summary - Stores: {$results['stores_synced']}, Categories: {$results['categories_synced']}, Items: {$results['items_synced']}, Errors: " . count($results['errors']));
        
        return $results;
    }
}

