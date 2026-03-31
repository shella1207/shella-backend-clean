<?php

namespace App\Services\Analytics;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Models\Item;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CustomerAnalyticsService
{
    private const CACHE_TTL = 600; // 10 minutes
    private const CACHE_PREFIX = 'analytics';

    /**
     * Get user analytics summary
     */
    public function getSummary(int $userId): array
    {
        $cacheKey = $this->getCacheKey('summary', $userId);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($userId) {
            $now = now();
            
            // Get wallet data from QidhaWallet system
            $wallet = DB::table('wallets')
                ->where('user_id', $userId)
                ->where('status', 'Active')
                ->first();
            
            if ($wallet) {
                // Monthly spending comes directly from wallet's used_balance
                $monthlySpending = $wallet->used_balance;
                
                // Calculate remaining balance: (credit_limit * usage_percentage_limit) - used_balance
                $maxSpendable = $wallet->credit_limit * ($wallet->usage_percentage_limit / 100);
                $remainingBalance = $maxSpendable - $wallet->used_balance;
            } else {
                $monthlySpending = 0;
                $remainingBalance = 0;
            }
            
            // Get current week spending (Monday-Sunday) from transactions
            $weekStart = $now->copy()->startOfWeek(); // Monday
            $weekEnd = $now->copy()->endOfWeek(); // Sunday
            $weeklySpending = $this->getSpendingForPeriod($userId, $weekStart, $weekEnd);
            
            // Get previous month spending from wallet history or calculate
            // For now, compare with previous period's transactions
            $lastMonth = $now->copy()->subMonth();
            $prevMonthSpending = $this->getSpendingForPeriod($userId, $lastMonth->startOfMonth(), $lastMonth->endOfMonth());
            
            // Get previous week spending for comparison
            $lastWeek = $now->copy()->subWeek();
            $prevWeekStart = $lastWeek->copy()->startOfWeek();
            $prevWeekEnd = $lastWeek->copy()->endOfWeek();
            $prevWeekSpending = $this->getSpendingForPeriod($userId, $prevWeekStart, $prevWeekEnd);
            
            // Calculate trends
            $monthlyChange = $this->calculatePercentageChange($prevMonthSpending, $monthlySpending);
            $weeklyChange = $this->calculatePercentageChange($prevWeekSpending, $weeklySpending);
            
            return [
                'monthly_spending' => round($monthlySpending, 2),
                'weekly_spending' => round($weeklySpending, 2),
                'remaining_balance' => round($remainingBalance, 2),
                'spending_trend' => [
                    'monthly_change' => $monthlyChange,
                    'weekly_change' => $weeklyChange,
                    'trend_direction' => $this->getTrendDirection($monthlyChange)
                ],
                'period_comparison' => [
                    'vs_last_month' => $monthlyChange,
                    'vs_last_week' => $weeklyChange
                ]
            ];
        });
    }

    /**
     * Get spending trends data
     */
    public function getSpendingTrends(int $userId, string $period, int $range): array
    {
        $cacheKey = $this->getCacheKey('trends', $userId, [$period, $range]);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($userId, $period, $range) {
            $data = [];
            $totalSpent = 0;
            $totalOrders = 0;
            
            for ($i = $range - 1; $i >= 0; $i--) {
                $date = $this->getPeriodStart($period, $i);
                $endDate = $this->getPeriodEnd($period, $date);
                
                $amount = $this->getSpendingForPeriod($userId, $date, $endDate);
                $ordersCount = $this->getOrdersCountForPeriod($userId, $date, $endDate);
                
                $bucket = $this->formatBucket($period, $date);
                
                $data[] = [
                    'bucket' => $bucket,
                    'amount' => round($amount, 2),
                    'orders' => $ordersCount
                ];
                
                $totalSpent += $amount;
                $totalOrders += $ordersCount;
            }
            
            $average = $range > 0 ? $totalSpent / $range : 0;
            
            return [
                'period' => $period,
                'data' => $data,
                'total_spent' => round($totalSpent, 2),
                'total_orders' => $totalOrders,
                'average' => round($average, 2)
            ];
        });
    }

    /**
     * Get most purchased products
     */
    public function getMostPurchasedProducts(int $userId, string $period, int $limit): array
    {
        $cacheKey = $this->getCacheKey('top_products', $userId, [$period, $limit]);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($userId, $period, $limit) {
            $dateRange = $this->getPeriodRange($period);
            
            $products = OrderDetail::select([
                'order_details.item_id',
                'order_details.category_id',
                DB::raw('COUNT(*) as purchase_count'),
                DB::raw('SUM(order_details.price * order_details.quantity) as total_spent'),
                DB::raw('MAX(orders.created_at) as last_purchased'),
                DB::raw('MIN(order_details.price) as price_min'),
                DB::raw('MAX(order_details.price) as price_max'),
                DB::raw('AVG(order_details.price) as current_price')
            ])
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('order_details.user_id', $userId)
            ->whereIn('orders.order_status', ['delivered', 'pending', 'confirmed'])
            ->whereBetween('orders.created_at', $dateRange)
            ->with(['item:id,name,image'])
            ->groupBy('order_details.item_id', 'order_details.category_id')
            ->orderBy('purchase_count', 'desc')
            ->limit($limit)
            ->get();
            
            $formattedProducts = $products->map(function ($product) use ($userId) {
                $item = $product->item;
                $purchaseFrequency = $this->calculatePurchaseFrequency($userId, $product->item_id, $product->last_purchased);
                
                return [
                    'item_id' => $product->item_id,
                    'name' => $item ? $item->name : 'Unknown Item',
                    'image' => $item ? $item->image : null,
                    'purchase_count' => $product->purchase_count,
                    'total_spent' => round($product->total_spent, 2),
                    'last_purchased' => $product->last_purchased ? (is_string($product->last_purchased) ? \Carbon\Carbon::parse($product->last_purchased) : $product->last_purchased)->format('Y-m-d') : null,
                    'price_range' => [
                        'min' => round($product->price_min, 2),
                        'max' => round($product->price_max, 2),
                        'current' => round($product->current_price, 2)
                    ],
                    'purchase_frequency' => $purchaseFrequency
                ];
            });
            
            $totalSpent = $formattedProducts->sum('total_spent');
            
            return [
                'products' => $formattedProducts,
                'total_products' => $formattedProducts->count(),
                'total_spent_on_products' => round($totalSpent, 2)
            ];
        });
    }

    /**
     * Get product details analytics
     */
    public function getProductDetails(int $userId, int $itemId, string $period): array
    {
        $cacheKey = $this->getCacheKey('product', $userId, [$itemId, $period]);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($userId, $itemId, $period) {
            $dateRange = $this->getPeriodRange($period);
            
            $item = Item::find($itemId);
            if (!$item) {
                return ['error' => 'Product not found'];
            }
            
            $analytics = OrderDetail::select([
                DB::raw('COUNT(*) as total_purchases'),
                DB::raw('SUM(order_details.price * order_details.quantity) as total_spent'),
                DB::raw('AVG(order_details.price * order_details.quantity) as average_order_value'),
                DB::raw('MIN(orders.created_at) as first_purchase'),
                DB::raw('MAX(orders.created_at) as last_purchase'),
                DB::raw('MIN(order_details.price) as price_min'),
                DB::raw('MAX(order_details.price) as price_max')
            ])
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('order_details.user_id', $userId)
            ->where('order_details.item_id', $itemId)
            ->whereIn('orders.order_status', ['delivered', 'pending', 'confirmed'])
            ->whereBetween('orders.created_at', $dateRange)
            ->first();
            
            if (!$analytics || $analytics->total_purchases == 0) {
                return ['error' => 'No purchase history found'];
            }
            
            $purchaseFrequency = $this->calculatePurchaseFrequency($userId, $itemId, $analytics->last_purchase);
            $purchasePattern = $this->getPurchasePattern($userId, $itemId, $dateRange);
            
            $priceHistory = $this->getPriceHistory($userId, $itemId, $dateRange);
            
            return [
                'item_id' => $itemId,
                'name' => $item->name,
                'analytics' => [
                    'total_purchases' => $analytics->total_purchases,
                    'total_spent' => round($analytics->total_spent, 2),
                    'average_order_value' => round($analytics->average_order_value, 2),
                    'purchase_frequency' => $purchaseFrequency,
                    'first_purchase' => $analytics->first_purchase ? (is_string($analytics->first_purchase) ? \Carbon\Carbon::parse($analytics->first_purchase) : $analytics->first_purchase)->format('Y-m-d') : null,
                    'last_purchase' => $analytics->last_purchase ? (is_string($analytics->last_purchase) ? \Carbon\Carbon::parse($analytics->last_purchase) : $analytics->last_purchase)->format('Y-m-d') : null,
                    'price_history' => $priceHistory,
                    'purchase_pattern' => $purchasePattern
                ],
                'purchase_history' => $this->getPurchaseHistory($userId, $itemId, $dateRange)
            ];
        });
    }

    /**
     * Get category breakdown
     */
    public function getCategoryBreakdown(int $userId, string $period): array
    {
        $cacheKey = $this->getCacheKey('categories', $userId, [$period]);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($userId, $period) {
            $dateRange = $this->getPeriodRange($period);
            
            $categories = OrderDetail::select([
                'order_details.category_id',
                DB::raw('SUM(order_details.price * order_details.quantity) as spent_amount'),
                DB::raw('COUNT(*) as purchase_count')
            ])
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('order_details.user_id', $userId)
            ->whereIn('orders.order_status', ['delivered', 'pending', 'confirmed'])
            ->whereBetween('orders.created_at', $dateRange)
            ->whereNotNull('order_details.category_id')
            ->with(['category:id,name'])
            ->groupBy('order_details.category_id')
            ->orderBy('spent_amount', 'desc')
            ->get();
            
            $totalSpent = $categories->sum('spent_amount');
            
            $formattedCategories = $categories->map(function ($category) use ($totalSpent) {
                $categoryName = $category->category ? $category->category->name : 'Unknown Category';
                $percentage = $totalSpent > 0 ? ($category->spent_amount / $totalSpent) * 100 : 0;
                
                return [
                    'category_id' => $category->category_id,
                    'category_name' => $categoryName,
                    'spent_amount' => round($category->spent_amount, 2),
                    'percentage' => round($percentage, 1),
                    'purchase_count' => $category->purchase_count,
                    'trend' => 'stable' // TODO: Implement trend calculation
                ];
            });
            
            return [
                'categories' => $formattedCategories,
                'total_categories' => $formattedCategories->count(),
                'total_spent' => round($totalSpent, 2)
            ];
        });
    }

    /**
     * Helper methods
     */
    private function getCacheKey(string $type, int $userId, array $params = []): string
    {
        $key = self::CACHE_PREFIX . ":user:{$userId}:{$type}";
        if (!empty($params)) {
            $key .= ':' . implode(':', $params);
        }
        return $key;
    }

    private function getSpendingForPeriod(int $userId, Carbon $start, Carbon $end): float
    {
        return OrderDetail::join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('order_details.user_id', $userId)
            ->whereIn('orders.order_status', ['delivered', 'pending', 'confirmed'])
            ->whereBetween('orders.created_at', [$start, $end])
            ->sum(DB::raw('order_details.price * order_details.quantity'));
    }

    private function getOrdersCountForPeriod(int $userId, Carbon $start, Carbon $end): int
    {
        return Order::where('user_id', $userId)
            ->whereIn('order_status', ['delivered', 'pending', 'confirmed'])
            ->whereBetween('created_at', [$start, $end])
            ->count();
    }

    private function calculatePercentageChange(float $old, float $new): float
    {
        if ($old == 0) {
            return $new > 0 ? 100 : 0;
        }
        return round((($new - $old) / $old) * 100, 1);
    }

    private function getTrendDirection(float $change): string
    {
        if ($change > 1) return 'up';
        if ($change < -1) return 'down';
        return 'stable';
    }

    private function getPeriodStart(string $period, int $offset): Carbon
    {
        $now = now();
        
        switch ($period) {
            case 'daily':
                return $now->copy()->subDays($offset)->startOfDay();
            case 'weekly':
                return $now->copy()->subDays($offset)->startOfDay();
            case 'monthly':
                return $now->copy()->subMonths($offset)->startOfMonth();
            default:
                return $now->copy()->startOfDay();
        }
    }

    private function getPeriodEnd(string $period, Carbon $start): Carbon
    {
        switch ($period) {
            case 'daily':
                return $start->copy()->endOfDay();
            case 'weekly':
                return $start->copy()->endOfDay();
            case 'monthly':
                return $start->copy()->endOfMonth();
            default:
                return $start->copy()->endOfDay();
        }
    }

    private function formatBucket(string $period, Carbon $date): string
    {
        switch ($period) {
            case 'daily':
                return $date->format('Y-m-d');
            case 'weekly':
                return $date->format('Y-m-d');
            case 'monthly':
                return $date->format('Y-m');
            default:
                return $date->format('Y-m-d');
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

    private function calculatePurchaseFrequency(int $userId, int $itemId, $lastPurchase): string
    {
        if (!$lastPurchase) return 'unknown';
        
        // Convert string to Carbon if needed
        if (is_string($lastPurchase)) {
            $lastPurchase = \Carbon\Carbon::parse($lastPurchase);
        }
        
        $purchases = OrderDetail::join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('order_details.user_id', $userId)
            ->where('order_details.item_id', $itemId)
            ->whereIn('orders.order_status', ['delivered', 'pending', 'confirmed'])
            ->orderBy('orders.created_at', 'desc')
            ->limit(10)
            ->pluck('orders.created_at');
        
        if ($purchases->count() < 2) return 'unknown';
        
        // Parse all purchases to Carbon objects
        $purchases = $purchases->map(function($date) {
            return is_string($date) ? \Carbon\Carbon::parse($date) : $date;
        });
        
        $intervals = [];
        for ($i = 0; $i < $purchases->count() - 1; $i++) {
            $intervals[] = $purchases[$i]->diffInDays($purchases[$i + 1]);
        }
        
        $avgInterval = array_sum($intervals) / count($intervals);
        
        if ($avgInterval <= 3) return 'daily';
        if ($avgInterval <= 7) return 'weekly';
        if ($avgInterval <= 30) return 'monthly';
        return 'occasional';
    }

    private function getPurchasePattern(int $userId, int $itemId, array $dateRange): array
    {
        $purchases = OrderDetail::join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('order_details.user_id', $userId)
            ->where('order_details.item_id', $itemId)
            ->whereIn('orders.order_status', ['delivered', 'pending', 'confirmed'])
            ->whereBetween('orders.created_at', $dateRange)
            ->select('orders.created_at')
            ->get();
        
        if ($purchases->isEmpty()) {
            return [
                'most_common_day' => 'Unknown',
                'most_common_time' => 'Unknown',
                'seasonal_trend' => 'stable'
            ];
        }
        
        $days = $purchases->map(function ($purchase) {
            $date = is_string($purchase->created_at) ? \Carbon\Carbon::parse($purchase->created_at) : $purchase->created_at;
            return $date->format('l');
        });
        
        $hours = $purchases->map(function ($purchase) {
            $date = is_string($purchase->created_at) ? \Carbon\Carbon::parse($purchase->created_at) : $purchase->created_at;
            return $date->format('H');
        });
        
        $mostCommonDay = $days->countBy()->sortDesc()->keys()->first();
        $mostCommonHour = $hours->countBy()->sortDesc()->keys()->first();
        
        return [
            'most_common_day' => $mostCommonDay,
            'most_common_time' => $mostCommonHour . ':00-' . ($mostCommonHour + 2) . ':00',
            'seasonal_trend' => 'stable'
        ];
    }

    private function getPriceHistory(int $userId, int $itemId, array $dateRange): array
    {
        $purchases = OrderDetail::join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('order_details.user_id', $userId)
            ->where('order_details.item_id', $itemId)
            ->whereIn('orders.order_status', ['delivered', 'pending', 'confirmed'])
            ->whereBetween('orders.created_at', $dateRange)
            ->orderBy('orders.created_at')
            ->get(['order_details.price', 'orders.created_at']);
        
        return $purchases->map(function ($purchase) {
            $date = is_string($purchase->created_at) ? \Carbon\Carbon::parse($purchase->created_at) : $purchase->created_at;
            return [
                'date' => $date->format('Y-m-d'),
                'price' => round($purchase->price, 2)
            ];
        })->toArray();
    }

    private function getPurchaseHistory(int $userId, int $itemId, array $dateRange): array
    {
        $purchases = OrderDetail::join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('order_details.user_id', $userId)
            ->where('order_details.item_id', $itemId)
            ->whereIn('orders.order_status', ['delivered', 'pending', 'confirmed'])
            ->whereBetween('orders.created_at', $dateRange)
            ->orderBy('orders.created_at', 'desc')
            ->limit(20)
            ->get(['orders.created_at', 'order_details.quantity', 'order_details.price', 'orders.id as invoice']);
        
        return $purchases->map(function ($purchase) {
            $date = is_string($purchase->created_at) ? \Carbon\Carbon::parse($purchase->created_at) : $purchase->created_at;
            return [
                'date' => $date->format('Y-m-d'),
                'invoice' => '#' . $purchase->invoice,
                'quantity' => $purchase->quantity,
                'unit_price' => round($purchase->price, 2),
                'total' => round($purchase->price * $purchase->quantity, 2)
            ];
        })->toArray();
    }
}
