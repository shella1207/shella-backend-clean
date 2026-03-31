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

class RecomputeUserCategoryAggJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180; // 3 minutes
    public $tries = 3;
    public $backoff = [30, 60, 120];

    private $userId;
    private $categoryId;

    public function __construct(int $userId, int $categoryId)
    {
        $this->userId = $userId;
        $this->categoryId = $categoryId;
        $this->onQueue('analytics');
    }

    public function handle(): void
    {
        try {
            Log::info('Starting category aggregate recomputation', [
                'user_id' => $this->userId,
                'category_id' => $this->categoryId
            ]);

            $this->recomputeCategoryAggregates();
            $this->invalidateCategoryCache();
            
            Log::info('Category aggregate recomputation completed', [
                'user_id' => $this->userId,
                'category_id' => $this->categoryId
            ]);
            
        } catch (\Exception $e) {
            Log::error('Category aggregate recomputation failed', [
                'user_id' => $this->userId,
                'category_id' => $this->categoryId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    private function recomputeCategoryAggregates(): void
    {
        $orderDetails = OrderDetail::where('user_id', $this->userId)
            ->where('category_id', $this->categoryId)
            ->where('created_at', '>=', now()->subMonths(6))
            ->get();

        if ($orderDetails->isEmpty()) {
            // Remove existing aggregates if no data
            DB::table('user_category_agg')
                ->where('user_id', $this->userId)
                ->where('category_id', $this->categoryId)
                ->delete();
            return;
        }

        $periods = ['week', 'month', '3m', '6m', 'year'];
        
        foreach ($periods as $period) {
            $dateRange = $this->getPeriodRange($period);
            $periodDetails = $orderDetails->whereBetween('created_at', $dateRange);
            
            if ($periodDetails->isEmpty()) continue;

            $periodStart = $this->getPeriodStart($period, $dateRange[0]);
            $this->updateCategoryAggregate($periodStart, $period, $periodDetails);
        }
    }

    private function updateCategoryAggregate(string $periodStart, string $period, $details): void
    {
        $purchaseCount = $details->count();
        $spentAmount = $details->sum(function($detail) {
            return $detail->price * $detail->quantity;
        });

        DB::table('user_category_agg')->updateOrInsert(
            [
                'user_id' => $this->userId,
                'category_id' => $this->categoryId,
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

    private function invalidateCategoryCache(): void
    {
        $cacheKeys = [
            "analytics:user:{$this->userId}:categories:*"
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
            default:
                return $start->toDateString();
        }
    }
}
