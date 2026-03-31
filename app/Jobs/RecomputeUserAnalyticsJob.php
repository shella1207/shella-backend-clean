<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RecomputeUserAnalyticsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes
    public $tries = 3;
    public $backoff = [30, 60, 120];

    private $userId;

    public function __construct(int $userId)
    {
        $this->userId = $userId;
        $this->onQueue('analytics');
    }

    public function handle(): void
    {
        try {
            Log::info('Starting analytics recomputation', ['user_id' => $this->userId]);

            // Recompute user spend aggregates
            $this->recomputeUserSpendAggregates();
            
            // Recompute user product aggregates
            $this->recomputeUserProductAggregates();
            
            // Recompute user category aggregates
            $this->recomputeUserCategoryAggregates();
            
            // Invalidate cache
            $this->invalidateUserCache();
            
            Log::info('Analytics recomputation completed', ['user_id' => $this->userId]);

        } catch (\Throwable $e) {
            // aziz (24yo dev): analytics can fail, but checkout shouldn't 500 because we can't do math 😅
            Log::error('Analytics recomputation failed', [
                'user_id' => $this->userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            // Do NOT rethrow – keep this best-effort so order placement stays healthy
        }
    }

    private function recomputeUserSpendAggregates(): void
    {
        $user = User::find($this->userId);
        if (!$user) return;

        $orders = Order::where('user_id', $this->userId)
            ->where('created_at', '>=', now()->subMonths(3))
            ->get();

        foreach ($orders as $order) {
            $createdAt = $order->created_at;

            // aziz: some legacy rows / casts might give us strings here, normalize safely 🌚
            if (!$createdAt instanceof Carbon) {
                try {
                    $createdAt = Carbon::parse($createdAt);
                } catch (\Throwable $e) {
                    Log::warning('Analytics: invalid created_at on order, skipping', [
                        'user_id' => $this->userId,
                        'order_id' => $order->id ?? null,
                        'created_at_raw' => $order->created_at,
                        'error' => $e->getMessage(),
                    ]);
                    continue;
                }
            }

            $date = $createdAt->toDateString();
            
            // Daily aggregate
            $this->updateSpendAggregate($this->userId, $date, 'daily', $order);
            
            // Weekly aggregate
            $weekStart = $createdAt->copy()->startOfWeek()->toDateString();
            $this->updateSpendAggregate($this->userId, $weekStart, 'weekly', $order);
            
            // Monthly aggregate
            $monthStart = $createdAt->copy()->startOfMonth()->toDateString();
            $this->updateSpendAggregate($this->userId, $monthStart, 'monthly', $order);
        }
    }

    private function updateSpendAggregate(int $userId, string $bucketDate, string $period, Order $order): void
    {
        DB::table('user_spend_agg')->updateOrInsert(
            [
                'user_id' => $userId,
                'bucket_date' => $bucketDate,
                'period' => $period
            ],
            [
                'orders_count' => DB::raw('orders_count + 1'),
                'amount' => DB::raw('amount + ' . $order->order_amount),
                'updated_at' => now()
            ]
        );
    }

    private function recomputeUserProductAggregates(): void
    {
        $orderDetails = OrderDetail::where('user_id', $this->userId)
            ->where('created_at', '>=', now()->subMonths(6))
            ->with('item')
            ->get();

        $grouped = $orderDetails->groupBy('item_id');

        foreach ($grouped as $itemId => $details) {
            $item = $details->first()->item;
            if (!$item) continue;

            $periods = ['month', '3m', '6m', 'year', 'all'];
            
            foreach ($periods as $period) {
                $dateRange = $this->getPeriodRange($period);
                $periodDetails = $details->whereBetween('created_at', $dateRange);
                
                if ($periodDetails->isEmpty()) continue;

                $periodStart = $this->getPeriodStart($period, $dateRange[0]);
                
                $this->updateProductAggregate($this->userId, $itemId, $periodStart, $period, $periodDetails);
            }
        }
    }

    private function updateProductAggregate(int $userId, int $itemId, string $periodStart, string $period, $details): void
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
                'user_id' => $userId,
                'item_id' => $itemId,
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

    private function recomputeUserCategoryAggregates(): void
    {
        $orderDetails = OrderDetail::where('user_id', $this->userId)
            ->where('created_at', '>=', now()->subMonths(6))
            ->whereNotNull('category_id')
            ->get();

        $grouped = $orderDetails->groupBy('category_id');

        foreach ($grouped as $categoryId => $details) {
            $periods = ['week', 'month', '3m', '6m', 'year'];
            
            foreach ($periods as $period) {
                $dateRange = $this->getPeriodRange($period);
                $periodDetails = $details->whereBetween('created_at', $dateRange);
                
                if ($periodDetails->isEmpty()) continue;

                $periodStart = $this->getPeriodStart($period, $dateRange[0]);
                
                $this->updateCategoryAggregate($this->userId, $categoryId, $periodStart, $period, $periodDetails);
            }
        }
    }

    private function updateCategoryAggregate(int $userId, int $categoryId, string $periodStart, string $period, $details): void
    {
        $purchaseCount = $details->count();
        $spentAmount = $details->sum(function($detail) {
            return $detail->price * $detail->quantity;
        });

        DB::table('user_category_agg')->updateOrInsert(
            [
                'user_id' => $userId,
                'category_id' => $categoryId,
                'period_start' => $periodStart,
                'period' => $period
            ],
            [
                'spent_amount' => $spentAmount,
                'purchase_count' => $purchaseCount,
                'updated_at' => now()
            ]
        );
    }

    private function invalidateUserCache(): void
    {
        $cacheKeys = [
            "analytics:user:{$this->userId}:summary",
            "analytics:user:{$this->userId}:trends:*",
            "analytics:user:{$this->userId}:top_products:*",
            "analytics:user:{$this->userId}:product:*",
            "analytics:user:{$this->userId}:categories:*",
            "analytics:user:{$this->userId}:insights"
        ];

        foreach ($cacheKeys as $pattern) {
            if (str_contains($pattern, '*')) {
                // For wildcard patterns, we'd need to implement pattern-based cache clearing
                // For now, just clear the specific keys we know exist
                continue;
            }
            Cache::forget($pattern);
        }
    }

    private function getPeriodRange(string $period): array
    {
        $now = now();
        
        switch ($period) {
            case 'week':
                return [$now->copy()->subWeek()->startOfWeek(), $now->endOfWeek()];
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
            case 'week':
                return $start->startOfWeek()->toDateString();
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
