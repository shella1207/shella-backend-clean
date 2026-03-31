<?php

namespace App\Observers;

use App\Models\Order;
use App\Jobs\RecomputeUserAnalyticsJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        // aziz (24yo dev): TEMP - disable analytics recompute on order create to keep checkout blazing fast ⚡
        // If we need analytics later, we can re-enable this once Redis/queue infra is rock solid.
        // if ($order->user_id) {
        //     $this->scheduleAnalyticsRecomputation($order->user_id);
        // }
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        // aziz: same story as created() - avoid extra Redis/queue work on hot path for now 😴
        // if ($order->user_id) {
        //     $this->scheduleAnalyticsRecomputation($order->user_id);
        // }
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        // aziz: disable analytics recompute on delete as well
        // if ($order->user_id) {
        //     $this->scheduleAnalyticsRecomputation($order->user_id);
        // }
    }

    /**
     * Schedule analytics recomputation with debounce
     */
    private function scheduleAnalyticsRecomputation(int $userId): void
    {
        $debounceKey = "analytics:dirty:{$userId}";
        
        // Check if already scheduled (debounce)
        if (Cache::has($debounceKey)) {
            return;
        }
        
        // Set debounce key with 60 second TTL
        Cache::put($debounceKey, true, 60);
        
        // Schedule the job
        RecomputeUserAnalyticsJob::dispatch($userId);
        
        Log::info('Analytics recomputation scheduled', [
            'user_id' => $userId,
            'debounce_key' => $debounceKey
        ]);
    }
}