<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Bus;
use App\Models\Zone;
use App\Models\Module;

/**
 * PreRenderAllHomeUnifiedJob
 * 
 * Pre-renders HomeUnifiedV2 responses for ALL active zones × ALL active modules
 * This is the bulk pre-rendering job that processes all combinations
 * 
 * Purpose: Pre-warm Redis cache with all zone × module combinations
 * Triggers PreRenderHomeUnifiedJob for each combination (ar + en locales)
 * 
 * Estimated: 10 zones × 5 modules × 2 locales = 100 cache entries
 * Processing: ~12 seconds with 10 parallel workers
 */
class PreRenderAllHomeUnifiedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 1800; // 30 minutes max execution (for bulk processing)
    public $tries = 2; // Retry once on failure
    public $backoff = [300]; // Retry after 5 minutes

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        // Use cache-warm queue for pre-rendering jobs
        $this->onQueue('cache-warm');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $startTime = microtime(true);
        
        try {
            // Get all active zones
            $zones = Zone::active()->get();
            
            // Get all active modules (excluding parcel)
            $modules = Module::active()->notParcel()->get();
            
            // Supported locales
            $locales = ['ar', 'en'];
            
            // Collect all jobs to dispatch
            $jobs = [];
            $processedCount = 0;
            $skippedCount = 0;
            
            Log::info("PreRenderAllHomeUnifiedJob: Starting bulk pre-rendering", [
                'zones_count' => $zones->count(),
                'modules_count' => $modules->count(),
                'locales_count' => count($locales),
                'estimated_combinations' => $zones->count() * $modules->count() * count($locales)
            ]);
            
            foreach ($zones as $zone) {
                // Get zone IDs array (zone can have multiple IDs)
                // For now, use single zone ID, but this could be expanded to support multi-zone
                $zoneIds = [$zone->id];
                
                // Check if zone has any modules (skip if no modules)
                $zoneModules = $zone->modules()->whereIn('modules.id', $modules->pluck('id'))->get();
                
                if ($zoneModules->isEmpty()) {
                    Log::debug("PreRenderAllHomeUnifiedJob: Zone has no active modules, skipping", [
                        'zone_id' => $zone->id,
                        'zone_name' => $zone->name
                    ]);
                    $skippedCount++;
                    continue;
                }
                
                foreach ($modules as $module) {
                    // Check if zone has this specific module
                    if (!$zone->modules()->where('modules.id', $module->id)->exists()) {
                        Log::debug("PreRenderAllHomeUnifiedJob: Zone doesn't have module, skipping", [
                            'zone_id' => $zone->id,
                            'module_id' => $module->id
                        ]);
                        $skippedCount++;
                        continue;
                    }
                    
                    foreach ($locales as $locale) {
                        // Dispatch PreRenderHomeUnifiedJob for this combination
                        $jobs[] = new PreRenderHomeUnifiedJob(
                            moduleId: $module->id,
                            zoneIds: $zoneIds,
                            locale: $locale
                        );
                        $processedCount++;
                    }
                }
            }
            
            Log::info("PreRenderAllHomeUnifiedJob: Dispatching jobs", [
                'total_jobs' => count($jobs),
                'processed_combinations' => $processedCount,
                'skipped_combinations' => $skippedCount
            ]);
            
            // Dispatch all jobs in batches (process 10 at a time)
            // This prevents queue overload while still processing in parallel
            $batchSize = 10;
            $batches = array_chunk($jobs, $batchSize);
            
            foreach ($batches as $batchIndex => $batch) {
                Bus::batch($batch)
                    ->name("Pre-render batch " . ($batchIndex + 1))
                    ->onQueue('cache-warm')
                    ->allowFailures() // Don't fail entire batch if one job fails
                    ->dispatch();
                
                Log::debug("PreRenderAllHomeUnifiedJob: Dispatched batch", [
                    'batch_index' => $batchIndex + 1,
                    'batch_size' => count($batch),
                    'total_batches' => count($batches)
                ]);
            }
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info("PreRenderAllHomeUnifiedJob: Successfully dispatched all jobs", [
                'total_jobs' => count($jobs),
                'batches_dispatched' => count($batches),
                'processed_combinations' => $processedCount,
                'skipped_combinations' => $skippedCount,
                'duration_ms' => $duration
            ]);
            
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            Log::error("PreRenderAllHomeUnifiedJob: Failed to dispatch pre-rendering jobs", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'duration_ms' => $duration
            ]);
            
            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }
}
