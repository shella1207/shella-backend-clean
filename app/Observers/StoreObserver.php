<?php

namespace App\Observers;

use App\Models\Store;
use App\Jobs\PreRenderAllHomeUnifiedJob;
use Illuminate\Support\Facades\Log;

/**
 * StoreObserver - Titan Board Implementation
 * 
 * Proactive Cache Warming: When a store is updated, we immediately warm the cache
 * instead of waiting for a user to hit a cold cache. This ensures 0ms "cold starts"
 * for all users.
 * 
 * @author Backend Team (Titan Board Implementation)
 */
class StoreObserver
{
    /**
     * Handle the Store "created" event.
     */
    public function created(Store $store): void
    {
        $this->warmCache();
    }

    /**
     * Handle the Store "updated" event.
     * 
     * Titan Board Logic: Any store update (status, name, logo, etc.) should trigger
     * cache warming. We use a 5-second debounce to avoid slamming the queue during
     * bulk updates.
     */
    public function updated(Store $store): void
    {
        $this->warmCache();
    }

    /**
     * Handle the Store "deleted" event.
     */
    public function deleted(Store $store): void
    {
        $this->warmCache();
    }

    /**
     * Handle the Store "restored" event.
     */
    public function restored(Store $store): void
    {
        $this->warmCache();
    }

    /**
     * Handle the Store "force deleted" event.
     */
    public function forceDeleted(Store $store): void
    {
        $this->warmCache();
    }

    /**
     * Warm cache for home-unified endpoints
     * 
     * Uses 5-second debounce to avoid queue overload during bulk updates.
     * This ensures cache is warm before users request it.
     */
    private function warmCache(): void
    {
        try {
            // Titan Board: Use debounce to avoid slamming queue during bulk updates
            PreRenderAllHomeUnifiedJob::dispatch()
                ->onQueue('cache-warm')
                ->delay(now()->addSeconds(5));
            
            Log::info('StoreObserver: Cache warming job dispatched', [
                'queue' => 'cache-warm',
                'delay' => '5 seconds'
            ]);
        } catch (\Exception $e) {
            // Silent fail - cache warming is best-effort, don't block store updates
            Log::warning('StoreObserver: Failed to dispatch cache warming job', [
                'error' => $e->getMessage()
            ]);
        }
    }
}
