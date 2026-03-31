<?php

namespace App\Observers;

use App\Models\Category;
use App\Jobs\PreRenderAllHomeUnifiedJob;
use Illuminate\Support\Facades\Log;

/**
 * CategoryObserver - Titan Board Implementation
 * 
 * Proactively warms cache when Category is updated (affects home-unified and slim-menu).
 */
class CategoryObserver
{
    /**
     * Handle the Category "created" event.
     */
    public function created(Category $category): void
    {
        $this->warmCache();
    }

    /**
     * Handle the Category "updated" event.
     */
    public function updated(Category $category): void
    {
        $this->warmCache();
    }

    /**
     * Handle the Category "deleted" event.
     */
    public function deleted(Category $category): void
    {
        $this->warmCache();
    }

    /**
     * Handle the Category "restored" event.
     */
    public function restored(Category $category): void
    {
        $this->warmCache();
    }

    /**
     * Handle the Category "force deleted" event.
     */
    public function forceDeleted(Category $category): void
    {
        $this->warmCache();
    }

    /**
     * Warm cache for home-unified and slim-menu endpoints
     */
    private function warmCache(): void
    {
        try {
            PreRenderAllHomeUnifiedJob::dispatch()
                ->onQueue('cache-warm')
                ->delay(now()->addSeconds(5));
        } catch (\Exception $e) {
            Log::warning('CategoryObserver: Failed to dispatch cache warming job', [
                'error' => $e->getMessage()
            ]);
        }
    }
}
