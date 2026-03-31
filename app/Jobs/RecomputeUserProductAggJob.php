<?php

namespace App\Jobs;

use App\Models\OrderDetail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RecomputeUserProductAggJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180; // 3 minutes
    public $tries = 3;
    public $backoff = [30, 60, 120];

    private $userId;
    private $itemId;

    public function __construct(int $userId, int $itemId)
    {
        $this->userId = $userId;
        $this->itemId = $itemId;
        $this->onQueue('analytics');
    }

    public function handle(): void
    {
        try {
            Log::info('Starting product aggregate recomputation', [
                'user_id' => $this->userId,
                'item_id' => $this->itemId
            ]);

            $this->recomputeProductAggregates();
            $this->invalidateProductCache();
            
            Log::info('Product aggregate recomputation completed', [
                'user_id' => $this->userId,
                'item_id' => $this->itemId
            ]);
            
        } catch (\Exception $e) {
            Log::error('Product aggregate recomputation failed', [
                'user_id' => $this->userId,
                'item_id' => $this->itemId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    private function recomputeProductAggregates(): void
    {
        $orderDetails = OrderDetail::where('user_id', $this->userId)
            ->where('item_id', $this->itemId)
            ->where('created_at', '>=', now()->subMonths(6))
            ->get();

        if ($orderDetails->isEmpty()) {
            // Remove existing aggregates if no data
            DB::table('user_product_agg')
                ->where('user_id', $this->userId)
                ->where('item_id', $this->itemId)
                ->delete();
            return;
        }

        $periods = ['month', '3m', '6m', 'year', 'all'];
        
        foreach ($periods as $period) {
            $dateRange = $this->getPeriodRange($period);
            $periodDetails = $orderDetails->whereBetween('created_at', $dateRange);
            
            if ($periodDetails->isEmpty()) continue;

            $periodStart = $this->getPeriodStart($period, $dateRange[0]);
            $this->updateProductAggregate($periodStart, $period, $periodDetails);
        }
    }

    private function updateProductAggregate(string $periodStart, string $period, $details): void
    {
        $purchaseCount = $details->count();
        $totalSpent = $details->sum(function($detail) {
            return $detail->price * $detail->quantity;
        });
        $avgOrderValue = $totalSpent / $purchaseCount;
        $firstPurchase = $details->min('created_at');
        $lastPurchase = $details->max('created_at');
        $priceMin = $details->min('price');
        $priceMax = $details->max('price');

        DB::table('user_product_agg')->updateOrInsert(
            [
                'user_id' => $this->userId,
                'item_id' => $this->itemId,
                'period_start' => $periodStart,
                'period' => $period
            ],
            [
                'purchase_count' => $purchaseCount,
                'total_spent' => $totalSpent,
                'avg_order_value' => $avgOrderValue,
                'first_purchase' => $firstPurchase,
                'last_purchase' => $lastPurchase,
                'price_min' => $priceMin,
                'price_max' => $priceMax,
                'updated_at' => now()
            ]
        );
    }

    private function invalidateProductCache(): void
    {
        $cacheKeys = [
            "analytics:user:{$this->userId}:top_products:*",
            "analytics:user:{$this->userId}:product:{$this->itemId}:*"
        ];

        foreach ($cacheKeys as $pattern) {
            if (str_contains($pattern, '*')) {
                // For wildcard patterns, we'd need to implement pattern-based cache clearing
                continue;
            }
            Cache::forget($pattern);
        }
    }

    private function getPeriodRange(string $period): array
    {
        $now = now();
        
        switch ($period) {
            case 'month':
                return [$now->copy()->subMonth()->startOfMonth(), $now->endOfMonth()];
            case '3m':
                return [$now->copy()->subMonths(3)->startOfMonth(), $now->endOfMonth()];
            case '6m':
                return [$now->copy()->subMonths(6)->startOfMonth(), $now->endOfMonth()];
            case 'year':
                return [$now->copy()->subYear()->startOfYear(), $now->endOfYear()];
            case 'all':
                return [Carbon::create(2020, 1, 1), $now];
            default:
                return [$now->copy()->subMonth()->startOfMonth(), $now->endOfMonth()];
        }
    }

    private function getPeriodStart(string $period, Carbon $start): string
    {
        switch ($period) {
            case 'month':
            case '3m':
            case '6m':
            case 'year':
                return $start->startOfMonth()->toDateString();
            case 'all':
                return '2020-01-01';
            default:
                return $start->toDateString();
        }
    }
}
