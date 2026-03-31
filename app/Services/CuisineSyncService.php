<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Store;
use App\Models\Translation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cuisine Sync Service
 * 
 * aziz: Syncs cuisines from external API and links them to stores 🔥
 * 
 * This service handles:
 * - Fetching cuisines from /api/sync/cuisines endpoint
 * - Saving cuisines to categories table (with store_id = NULL)
 * - Saving translations (AR + EN)
 * - Linking stores to cuisines via category_store pivot table
 * 
 * @author Aziz (24 years old) - the legend who made this happen 🔥
 */
class CuisineSyncService
{
    private string $baseUrl;
    private string $bearerToken;
    private int $moduleId;

    public function __construct()
    {
        $this->baseUrl = 'https://96e2a92eee27.ngrok-free.app';
        $this->bearerToken = env('EXTERNAL_API_BEARER_TOKEN', '7b7b3b5f7d0b4a6d9b4f3b2a1c9e8f7d6c5b4a39281706f5e4d3c2b1a0f9e8d7');
        $this->moduleId = 6; // Food module
    }

    /**
     * Fetch cuisines from API with pagination
     * 
     * aziz: Fetches all cuisines page by page 🔥
     */
    public function fetchAllCuisines(int $perPage = 100): array
    {
        $allCuisines = [];
        $page = 1;
        $hasMore = true;

        while ($hasMore) {
            $response = $this->fetchCuisinesPage($page, $perPage);
            
            if (!$response['success']) {
                Log::error("Failed to fetch cuisines page {$page}: " . ($response['error'] ?? 'Unknown error'));
                break;
            }

            $cuisines = $response['data']['cuisines'] ?? [];
            $allCuisines = array_merge($allCuisines, $cuisines);

            $pagination = $response['data']['pagination'] ?? [];
            $hasMore = ($pagination['current_page'] ?? 0) < ($pagination['last_page'] ?? 0);
            $page++;

            // aziz: Safety check to prevent infinite loops 🔥
            if ($page > 1000) {
                Log::warning("Reached max pages limit (1000)");
                break;
            }
        }

        return $allCuisines;
    }

    /**
     * Fetch a single page of cuisines
     */
    private function fetchCuisinesPage(int $page, int $perPage): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
                'Accept' => 'application/json',
                'ngrok-skip-browser-warning' => 'true',
            ])->get("{$this->baseUrl}/api/sync/cuisines", [
                'module_id' => $this->moduleId,
                'page' => $page,
                'per_page' => $perPage,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'error' => "HTTP {$response->status()}: {$response->body()}",
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Save a single cuisine to database
     * 
     * aziz: Saves cuisine to categories table - CRITICAL: Only cuisines with SHORT cat_site_id (1-3 digits)! 🔥
     * Menu categories have LONG cat_site_id (6-7 digits) and should NOT be saved here!
     */
    public function saveCuisine(array $cuisineData): ?Category
    {
        return DB::transaction(function () use ($cuisineData) {
            // aziz: CRITICAL - Validate this is a cuisine (short cat_site_id), not a menu category! 🔥
            $catSiteId = $cuisineData['cat_site_id'] ?? null;
            if ($catSiteId && strlen((string) $catSiteId) > 3) {
                // This is a menu category, not a cuisine - skip it!
                Log::warning("Skipping category with long cat_site_id (menu category, not cuisine)", [
                    'cat_site_id' => $catSiteId,
                    'name' => $cuisineData['name'] ?? $cuisineData['name_ar'] ?? 'Unknown',
                ]);
                return null;
            }
            
            // aziz: Check if cuisine exists by cat_site_id or name+slug 🔥
            // Note: store_id column was removed - categories are global, linked via category_store
            $cuisine = Category::where('module_id', $this->moduleId)
                ->where(function ($query) use ($cuisineData) {
                    if (!empty($cuisineData['cat_site_id'])) {
                        $query->where('cat_site_id', $cuisineData['cat_site_id']);
                    }
                    $query->orWhere('name', $cuisineData['name'] ?? '')
                          ->orWhere('slug', $cuisineData['slug'] ?? '');
                })
                ->first();

            // aziz: Prepare cuisine data 🔥
            $data = [
                'name' => $cuisineData['name'] ?? $cuisineData['name_ar'] ?? '',
                'slug' => $cuisineData['slug'] ?? null,
                'image' => $cuisineData['image'] ?? null,
                'module_id' => $this->moduleId,
                // aziz: store_id column removed - categories are global, linked via category_store 🔥
                'position' => $cuisineData['position'] ?? 0,
                'status' => $cuisineData['status'] ?? 1,
                'featured' => $cuisineData['featured'] ?? 0,
                'cat_site_id' => $cuisineData['cat_site_id'] ?? null,
            ];

            if ($cuisine) {
                // aziz: Update existing cuisine 🔥
                $cuisine->update($data);
            } else {
                // aziz: Create new cuisine 🔥
                $cuisine = Category::create($data);
            }

            // aziz: Save translations (AR + EN) 🔥
            $this->saveCuisineTranslations($cuisine, $cuisineData);

            return $cuisine;
        });
    }

    /**
     * Save cuisine translations
     * 
     * aziz: Saves AR and EN translations to translations table 🔥
     */
    private function saveCuisineTranslations(Category $cuisine, array $cuisineData): void
    {
        // aziz: Save Arabic translation 🔥
        if (!empty($cuisineData['name_ar'])) {
            Translation::updateOrCreate(
                [
                    'translationable_type' => 'App\Models\Category',
                    'translationable_id' => $cuisine->id,
                    'locale' => 'ar',
                    'key' => 'name',
                ],
                [
                    'value' => $cuisineData['name_ar'],
                ]
            );
        }

        // aziz: Save English translation 🔥
        if (!empty($cuisineData['name_en'])) {
            Translation::updateOrCreate(
                [
                    'translationable_type' => 'App\Models\Category',
                    'translationable_id' => $cuisine->id,
                    'locale' => 'en',
                    'key' => 'name',
                ],
                [
                    'value' => $cuisineData['name_en'],
                ]
            );
        }
    }

    /**
     * Fetch complete store data including cuisines
     * 
     * aziz: Added retry logic and timeout to handle SSL errors like a boss 🔥
     */
    public function fetchStoreCompleteData(string $externalStoreId, int $maxRetries = 3): ?array
    {
        $attempt = 0;
        $baseDelay = 1; // seconds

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

                Log::error("Failed to fetch store complete data for {$externalStoreId}: HTTP {$response->status()}");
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
                Log::error("Exception fetching store complete data for {$externalStoreId}: " . $e->getMessage());
                return null;
            }
        }

        return null;
    }

    /**
     * Link store to cuisines
     * 
     * aziz: Links store to cuisines via category_store pivot table 🔥
     */
    public function linkStoreToCuisines(string $externalStoreId, array $cuisineIds): array
    {
        $store = Store::where('external_store_id', $externalStoreId)
            ->where('module_id', $this->moduleId)
            ->first();

        if (!$store) {
            return [
                'success' => false,
                'error' => "Store not found: {$externalStoreId}",
            ];
        }

        $linked = 0;
        $errors = [];

        foreach ($cuisineIds as $cuisineId) {
            try {
                // aziz: Check if cuisine exists 🔥
                // Note: store_id column removed - categories are global, linked via category_store
                $cuisine = Category::where('id', $cuisineId)
                    ->where('module_id', $this->moduleId)
                    ->first();

                if (!$cuisine) {
                    $errors[] = "Cuisine ID {$cuisineId} not found or not a cuisine";
                    continue;
                }

                // aziz: Link via pivot table (sync without detaching) 🔥
                $store->categories()->syncWithoutDetaching([$cuisineId]);
                $linked++;
            } catch (\Exception $e) {
                $errors[] = "Failed to link cuisine {$cuisineId}: " . $e->getMessage();
                Log::error("Error linking store {$store->id} to cuisine {$cuisineId}: " . $e->getMessage());
            }
        }

        return [
            'success' => true,
            'linked' => $linked,
            'errors' => $errors,
        ];
    }

    /**
     * Sync store cuisines from complete store data
     * 
     * aziz: Fetches store complete data and links cuisines 🔥
     */
    public function syncStoreCuisines(string $externalStoreId): array
    {
        $storeData = $this->fetchStoreCompleteData($externalStoreId);

        if (!$storeData) {
            return [
                'success' => false,
                'error' => 'Failed to fetch store data',
            ];
        }

        $cuisines = $storeData['cuisines'] ?? [];

        if (empty($cuisines)) {
            return [
                'success' => true,
                'linked' => 0,
                'message' => 'No cuisines to link',
            ];
        }

        // aziz: Extract cuisine IDs from cuisines array 🔥
        $cuisineIds = array_map(function ($cuisine) {
            return $cuisine['id'] ?? null;
        }, $cuisines);

        $cuisineIds = array_filter($cuisineIds); // Remove nulls

        if (empty($cuisineIds)) {
            return [
                'success' => true,
                'linked' => 0,
                'message' => 'No valid cuisine IDs found',
            ];
        }

        return $this->linkStoreToCuisines($externalStoreId, $cuisineIds);
    }

    /**
     * Sync all cuisines from API
     * 
     * aziz: Main method to sync all cuisines 🔥
     */
    public function syncAllCuisines(): array
    {
        $results = [
            'total' => 0,
            'saved' => 0,
            'updated' => 0,
            'errors' => [],
        ];

        Log::info("Fetching all cuisines from API...");
        $cuisines = $this->fetchAllCuisines();

        $results['total'] = count($cuisines);
        Log::info("Found {$results['total']} cuisines to sync");

        foreach ($cuisines as $cuisineData) {
            try {
                // aziz: Check if cuisine exists (store_id column removed) 🔥
                $existing = Category::where('module_id', $this->moduleId)
                    ->where(function ($query) use ($cuisineData) {
                        if (!empty($cuisineData['cat_site_id'])) {
                            $query->where('cat_site_id', $cuisineData['cat_site_id']);
                        }
                        $query->orWhere('name', $cuisineData['name'] ?? '');
                    })
                    ->exists();

                $cuisine = $this->saveCuisine($cuisineData);

                if ($cuisine) {
                    if ($existing) {
                        $results['updated']++;
                    } else {
                        $results['saved']++;
                    }
                }
            } catch (\Exception $e) {
                $results['errors'][] = [
                    'cuisine' => $cuisineData['name'] ?? 'Unknown',
                    'error' => $e->getMessage(),
                ];
                Log::error("Error saving cuisine: " . $e->getMessage(), ['cuisine' => $cuisineData]);
            }
        }

        return $results;
    }

}

