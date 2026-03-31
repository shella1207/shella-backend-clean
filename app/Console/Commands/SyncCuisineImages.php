<?php

namespace App\Console\Commands;

use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sync Cuisine Images Command
 * 
 * aziz: Fetches cuisine images from external API and saves them as URLs 🔥
 * 
 * This command:
 * - Gets all cuisine categories missing images (or all if --all flag is used)
 * - Fetches images from /api/sync/cuisines/images endpoint
 * - Updates database with image URLs (no download, just save URLs)
 * 
 * Usage:
 *   php artisan cuisines:sync-images              # Sync missing images only
 *   php artisan cuisines:sync-images --all         # Sync all cuisines (even if they have images)
 * 
 * @author Aziz (24 years old) - the legend who made this happen 🔥
 */
class SyncCuisineImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cuisines:sync-images 
                            {--all : Sync all cuisines, even if they already have images}
                            {--batch-size=50 : Number of cuisines to fetch per API call}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch cuisine images from external API and save as URLs';

    private string $baseUrl;
    private string $bearerToken;
    private int $moduleId;

    public function __construct()
    {
        parent::__construct();
        $this->baseUrl = env('EXTERNAL_API_BASE_URL', 'https://96e2a92eee27.ngrok-free.app');
        $this->bearerToken = env('EXTERNAL_API_BEARER_TOKEN', '7b7b3b5f7d0b4a6d9b4f3b2a1c9e8f7d6c5b4a39281706f5e4d3c2b1a0f9e8d7');
        $this->moduleId = 6; // Food module
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🖼️  Starting Cuisine Images Sync...');
        $this->newLine();

        // aziz: Get cuisines that need images 🔥
        $query = Category::where('module_id', $this->moduleId)
            ->where('position', 0)
            ->whereNotNull('cat_site_id');

        if (!$this->option('all')) {
            // aziz: Only get cuisines missing images 🔥
            $query->where(function($q) {
                $q->whereNull('image')
                  ->orWhere('image', 'def.png')
                  ->orWhere('image', 'null')
                  ->orWhere('image', '');
            });
        }

        $cuisines = $query->get(['id', 'name', 'cat_site_id', 'image']);

        $totalCuisines = $cuisines->count();
        
        if ($totalCuisines === 0) {
            $this->info('✅ All cuisines already have images!');
            $this->info('💡 Use --all flag to sync all cuisines anyway');
            return 0;
        }

        $this->info("Found {$totalCuisines} cuisines to sync images");
        $this->newLine();

        // aziz: Process in batches to avoid overwhelming the API 🔥
        $batchSize = (int) $this->option('batch-size');
        $batches = $cuisines->chunk($batchSize);

        $stats = [
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0,
        ];

        $bar = $this->output->createProgressBar($totalCuisines);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - %message%');
        $bar->setMessage('Starting...');
        $bar->start();

        foreach ($batches as $batch) {
            // aziz: Get internal IDs for this batch (the API expects internal IDs, not cat_site_id) 🔥
            $internalIds = $batch->pluck('id')->filter()->toArray();
            
            if (empty($internalIds)) {
                foreach ($batch as $cuisine) {
                    $bar->setMessage("Skipping: {$cuisine->name} (no ID)");
                    $stats['skipped']++;
                    $bar->advance();
                }
                continue;
            }

            // aziz: Fetch images for this batch using internal IDs 🔥
            $idsString = implode(',', $internalIds);
            $result = $this->fetchCuisineImages($idsString);

            if (!$result['success']) {
                // aziz: If batch fails, try individual requests 🔥
                foreach ($batch as $cuisine) {
                    $bar->setMessage("Processing: {$cuisine->name}");
                    
                    // aziz: Use internal ID, not cat_site_id 🔥
                    $individualResult = $this->fetchCuisineImages($cuisine->id);
                    
                    if ($individualResult['success']) {
                        $apiCuisines = $individualResult['data']['cuisines'] ?? [];
                        $apiCuisine = collect($apiCuisines)->firstWhere('id', $cuisine->id);
                        
                        if ($apiCuisine) {
                            $updated = $this->updateCuisineImage($cuisine, $apiCuisine);
                            if ($updated) {
                                $stats['updated']++;
                            } else {
                                $stats['skipped']++;
                            }
                        } else {
                            $stats['skipped']++;
                        }
                    } else {
                        $stats['errors']++;
                        Log::warning("Failed to fetch image for cuisine {$cuisine->id} ({$cuisine->name}): " . ($individualResult['error'] ?? 'Unknown'));
                    }
                    
                    $bar->advance();
                    usleep(100000); // 100ms delay
                }
                continue;
            }

            // aziz: Process each cuisine in the batch 🔥
            $apiCuisines = $result['data']['cuisines'] ?? [];
            $apiCuisinesMap = [];
            
            foreach ($apiCuisines as $apiCuisine) {
                // aziz: Map by internal ID (the API returns internal IDs) 🔥
                $apiCuisinesMap[$apiCuisine['id']] = $apiCuisine;
            }

            foreach ($batch as $cuisine) {
                $bar->setMessage("Processing: {$cuisine->name}");
                
                // aziz: Match by internal ID 🔥
                $apiCuisine = $apiCuisinesMap[$cuisine->id] ?? null;
                
                if ($apiCuisine) {
                    $updated = $this->updateCuisineImage($cuisine, $apiCuisine);
                    if ($updated) {
                        $stats['updated']++;
                    } else {
                        $stats['skipped']++;
                    }
                } else {
                    $stats['skipped']++;
                    Log::warning("Cuisine {$cuisine->id} ({$cuisine->name}) not found in API response");
                }
                
                $bar->advance();
            }

            // aziz: Small delay between batches to avoid overwhelming the API 🔥
            usleep(200000); // 200ms delay
        }

        $bar->finish();
        $this->newLine(2);

        // aziz: Display results 🔥
        $this->info('📊 Sync Results:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['✅ Images updated', $stats['updated']],
                ['⏭️  Skipped', $stats['skipped']],
                ['❌ Errors', $stats['errors']],
            ]
        );

        return 0;
    }

    /**
     * Fetch cuisine images from API
     * 
     * aziz: Calls /api/sync/cuisines/images endpoint 🔥
     */
    private function fetchCuisineImages(string $ids): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->bearerToken}",
                'Accept' => 'application/json',
                'ngrok-skip-browser-warning' => 'true',
            ])->timeout(30)->get("{$this->baseUrl}/api/sync/cuisines/images", [
                'ids' => $ids,
                'module_id' => $this->moduleId,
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
     * Update cuisine with image URL
     * 
     * aziz: Saves image_url (or icon_url as fallback) as full URL 🔥
     */
    private function updateCuisineImage(Category $cuisine, array $apiCuisine): bool
    {
        // aziz: Prefer image_url over icon_url (image_url is full image, icon_url is small icon) 🔥
        $imageUrl = $apiCuisine['image_url'] ?? $apiCuisine['icon_url'] ?? null;

        if (!$imageUrl) {
            return false;
        }

        // aziz: Validate URL format 🔥
        if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            Log::warning("Invalid image URL for cuisine {$cuisine->id}: {$imageUrl}");
            return false;
        }

        // aziz: Check if cuisine already has this URL or a valid image (not def.png) 🔥
        $currentImage = $cuisine->image;
        if ($currentImage === $imageUrl) {
            return false; // Already has this URL
        }
        
        // aziz: Skip if already has a valid image URL (not def.png, null, or empty) 🔥
        if ($currentImage && 
            $currentImage !== 'def.png' && 
            $currentImage !== 'null' && 
            $currentImage !== '' &&
            filter_var($currentImage, FILTER_VALIDATE_URL)) {
            return false; // Already has a valid image
        }

        // aziz: Save the full URL directly (no download needed!) 🔥
        $cuisine->image = $imageUrl;
        $cuisine->save();

        return true;
    }
}

