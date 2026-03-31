<?php

namespace App\Services\Analytics;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InsightEngine
{
    /**
     * Generate insights for a user
     */
    public function generateInsights(int $userId): array
    {
        $insights = [];
        
        // Spending trend insights
        $spendingInsights = $this->getSpendingInsights($userId);
        $insights = array_merge($insights, $spendingInsights);
        
        // Product recommendation insights
        $productInsights = $this->getProductRecommendations($userId);
        $insights = array_merge($insights, $productInsights);
        
        // Discount opportunity insights
        $discountInsights = $this->getDiscountOpportunities($userId);
        $insights = array_merge($insights, $discountInsights);
        
        return $insights;
    }

    /**
     * Get smart tips for a user
     */
    public function getSmartTips(int $userId): array
    {
        $tips = [];
        
        // Bulk buying tip
        $bulkTip = $this->getBulkBuyingTip($userId);
        if ($bulkTip) {
            $tips[] = $bulkTip;
        }
        
        // Store discount tip
        $storeTip = $this->getStoreDiscountTip($userId);
        if ($storeTip) {
            $tips[] = $storeTip;
        }
        
        // Category spending tip
        $categoryTip = $this->getCategorySpendingTip($userId);
        if ($categoryTip) {
            $tips[] = $categoryTip;
        }
        
        return $tips;
    }

    /**
     * Get spending trend insights
     */
    private function getSpendingInsights(int $userId): array
    {
        $insights = [];
        
        $currentMonth = $this->getCurrentMonthSpending($userId);
        $lastMonth = $this->getLastMonthSpending($userId);
        
        if ($lastMonth > 0) {
            $change = (($currentMonth - $lastMonth) / $lastMonth) * 100;
            
            if ($change > 15) {
                $insights[] = [
                    'type' => 'spending_alert',
                    'title' => 'Spending Increase Detected',
                    'message' => "Your spending increased by " . round($change, 1) . "% this month",
                    'severity' => 'warning',
                    'action' => 'Consider setting a monthly budget'
                ];
            } elseif ($change < -15) {
                $insights[] = [
                    'type' => 'spending_alert',
                    'title' => 'Spending Decrease Detected',
                    'message' => "Your spending decreased by " . round(abs($change), 1) . "% this month",
                    'severity' => 'info',
                    'action' => 'Great job managing your expenses!'
                ];
            }
        }
        
        return $insights;
    }

    /**
     * Get product recommendations
     */
    private function getProductRecommendations(int $userId): array
    {
        $insights = [];
        
        // Get user's most purchased categories
        $topCategories = DB::table('order_details')
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subMonths(3))
            ->whereNotNull('category_id')
            ->select('category_id')
            ->groupBy('category_id')
            ->orderByRaw('COUNT(*) DESC')
            ->limit(3)
            ->pluck('category_id');
        
        if ($topCategories->isNotEmpty()) {
            // Find popular items in those categories that user hasn't bought
            $recommendedItem = Item::whereIn('category_id', $topCategories)
                ->where('status', 1)
                ->whereNotIn('id', function($query) use ($userId) {
                    $query->select('item_id')
                        ->from('order_details')
                        ->where('user_id', $userId);
                })
                ->orderBy('order_count', 'desc')
                ->first();
            
            if ($recommendedItem) {
                $insights[] = [
                    'type' => 'product_recommendation',
                    'title' => 'You might like this',
                    'message' => "Based on your purchase history, you might enjoy " . $recommendedItem->name,
                    'severity' => 'info',
                    'product_id' => $recommendedItem->id
                ];
            }
        }
        
        return $insights;
    }

    /**
     * Get discount opportunities
     */
    private function getDiscountOpportunities(int $userId): array
    {
        $insights = [];
        
        // Check for bulk buying opportunities
        $frequentlyBoughtItems = DB::table('order_details')
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subMonths(3))
            ->select('item_id')
            ->groupBy('item_id')
            ->havingRaw('COUNT(*) >= 5')
            ->pluck('item_id');
        
        if ($frequentlyBoughtItems->isNotEmpty()) {
            $insights[] = [
                'type' => 'discount_opportunity',
                'title' => 'Bulk Buying Opportunity',
                'message' => 'You frequently buy certain items. Consider bulk purchases for better deals',
                'severity' => 'info',
                'action' => 'Check for bulk discounts on your favorite items'
            ];
        }
        
        return $insights;
    }

    /**
     * Get bulk buying tip
     */
    private function getBulkBuyingTip(int $userId): ?string
    {
        $frequentlyBoughtItems = DB::table('order_details')
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subMonths(3))
            ->selectRaw('item_id, COUNT(*) as purchase_count')
            ->groupBy('item_id')
            ->havingRaw('COUNT(*) >= 3')
            ->count();
        
        if ($frequentlyBoughtItems > 0) {
            return "You save 10% when buying in bulk";
        }
        
        return null;
    }

    /**
     * Get store discount tip
     */
    private function getStoreDiscountTip(int $userId): ?string
    {
        // Get user's favorite store
        $favoriteStore = DB::table('orders')
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subMonths(3))
            ->select('store_id')
            ->groupBy('store_id')
            ->orderByRaw('COUNT(*) DESC')
            ->first();
        
        if ($favoriteStore) {
            return "Your favorite store has a 20% discount on weekends";
        }
        
        return null;
    }

    /**
     * Get category spending tip
     */
    private function getCategorySpendingTip(int $userId): ?string
    {
        $categorySpending = DB::table('order_details')
            ->select('category_id')
            ->selectRaw('SUM(price * quantity) as total_spent')
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subMonth())
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->orderBy('total_spent', 'desc')
            ->first();
        
        if ($categorySpending && $categorySpending->total_spent > 100) {
            return "Consider diversifying your purchases across different categories";
        }
        
        return null;
    }

    /**
     * Helper methods
     */
    private function getCurrentMonthSpending(int $userId): float
    {
        return OrderDetail::where('user_id', $userId)
            ->whereBetween('created_at', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ])
            ->sum(DB::raw('price * quantity'));
    }

    private function getLastMonthSpending(int $userId): float
    {
        $lastMonth = now()->subMonth();
        
        return OrderDetail::where('user_id', $userId)
            ->whereBetween('created_at', [
                $lastMonth->startOfMonth(),
                $lastMonth->endOfMonth()
            ])
            ->sum(DB::raw('price * quantity'));
    }
}
