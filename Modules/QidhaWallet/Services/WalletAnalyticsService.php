<?php

namespace Modules\QidhaWallet\Services;

use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletTransactionQidha;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

/**
 * WalletAnalyticsService
 * 
 * Handles all analytics calculations for Qidha wallet including:
 * - Transaction history with balance tracking
 * - Spending analytics and trends
 * - Due payments calculation
 * - Category-wise spending breakdown
 * - Monthly trends analysis
 */
class WalletAnalyticsService
{
    protected $wallet;
    
    public function __construct(Wallet $wallet)
    {
        $this->wallet = $wallet;
    }

    /**
     * Get transaction history with pagination and filtering
     */
    public function getTransactionHistory(array $filters = [])
    {
        $query = $this->wallet->transactions()
            ->with(['order.store', 'order.details.item'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if (isset($filters['type']) && $filters['type'] !== 'all') {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (isset($filters['order_id'])) {
            $query->where('order_id', $filters['order_id']);
        }

        $offset = $filters['offset'] ?? 0;
        $limit = min($filters['limit'] ?? 50, 100);

        $transactions = $query->offset($offset)->limit($limit)->get();
        $total = $query->count();

        // Calculate balance before/after for each transaction
        $transactions = $this->addBalanceCalculations($transactions);

        return [
            'transactions' => $transactions,
            'pagination' => [
                'total' => $total,
                'per_page' => $limit,
                'current_page' => floor($offset / $limit) + 1,
                'last_page' => ceil($total / $limit)
            ],
            'summary' => $this->getTransactionSummary($filters)
        ];
    }

    /**
     * Get comprehensive analytics summary
     */
    public function getAnalyticsSummary(array $filters = [])
    {
        $period = $filters['period'] ?? 'month';
        $dateRange = $this->getDateRange($period, $filters);

        return [
            'wallet_info' => $this->getWalletInfo(),
            'spending_analytics' => $this->getSpendingAnalytics($dateRange),
            'payment_frequency' => $this->getPaymentFrequency($dateRange),
            'due_payments' => $this->getDuePaymentsInfo(),
            'refund_analytics' => $this->getRefundAnalytics($dateRange)
        ];
    }

    /**
     * Get due payments breakdown
     */
    public function getDuePayments(array $filters = [])
    {
        $status = $filters['status'] ?? 'all';
        $offset = $filters['offset'] ?? 0;
        $limit = $filters['limit'] ?? 50;

        // Get orders paid with Qidha wallet that have outstanding balance
        $query = Order::where('user_id', $this->wallet->user_id)
            ->where('payment_method', 'wallet_qidha')
            ->where('payment_status', 'paid')
            ->with(['store', 'details.item']);

        $orders = $query->offset($offset)->limit($limit)->get();
        $total = $query->count();

        $duePayments = [];
        foreach ($orders as $order) {
            $dueAmount = $order->order_amount;
            $daysOverdue = $this->calculateDaysOverdue($order);
            
            $status = $this->determineDuePaymentStatus($order, $daysOverdue);
            
            if (($filters['status'] ?? 'all') === 'all' || $status === ($filters['status'] ?? 'all')) {
                $duePayments[] = [
                    'id' => $order->id,
                    'order_id' => $order->id,
                    'due_amount' => $dueAmount,
                    'original_amount' => $dueAmount,
                    'due_date' => $this->getDueDate($order),
                    'status' => $status,
                    'days_overdue' => $daysOverdue,
                    'order_details' => [
                        'order_number' => "#{$order->id}",
                        'store_name' => $order->store->name ?? 'Unknown Store',
                        'order_date' => Carbon::parse($order->created_at)->toISOString(),
                        'items_count' => $order->details->count()
                    ],
                    'payment_attempts' => $this->getPaymentAttempts($order)
                ];
            }
        }

        return [
            'due_payments' => $duePayments,
            'summary' => $this->getDuePaymentsSummary()
        ];
    }

    /**
     * Get payment history
     */
    public function getPaymentHistory(array $filters = [])
    {
        $query = $this->wallet->transactions()
            ->where('type', 'Credit')
            ->orderBy('created_at', 'desc');

        if (isset($filters['payment_type']) && $filters['payment_type'] !== 'all') {
            // Filter by payment type based on description or other criteria
            $this->applyPaymentTypeFilter($query, $filters['payment_type']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $offset = $filters['offset'] ?? 0;
        $limit = $filters['limit'] ?? 50;

        $payments = $query->offset($offset)->limit($limit)->get();
        $total = $query->count();

        return [
            'payments' => $payments->map(function ($payment) {
                return [
                    'id' => $payment->id,
                    'payment_type' => $this->determinePaymentType($payment),
                    'amount' => $payment->amount,
                    'order_id' => $payment->order_id,
                    'due_payment_id' => null, // Not applicable for credit transactions
                    'payment_method' => 'nafath', // Default for credit transactions
                    'status' => 'completed',
                    'paid_at' => Carbon::parse($payment->created_at)->toISOString(),
                    'transaction_id' => $payment->transaction_id,
                    'reference_number' => $payment->transaction_id,
                    'notes' => $payment->description
                ];
            }),
            'summary' => $this->getPaymentHistorySummary($filters)
        ];
    }

    /**
     * Get spending breakdown by categories
     */
    public function getSpendingCategories(array $filters = [])
    {
        $dateRange = $this->getDateRange($filters['period'] ?? 'month', $filters);

        $query = DB::table('wallet_transaction_qidhas as wtq')
            ->join('orders as o', 'wtq.order_id', '=', 'o.id')
            ->join('order_details as od', 'o.id', '=', 'od.order_id')
            ->join('categories as c', 'od.category_id', '=', 'c.id')
            ->where('wtq.wallet_id', $this->wallet->id)
            ->where('wtq.type', 'Debit')
            ->whereBetween('wtq.created_at', $dateRange)
            ->select(
                'c.id as category_id',
                'c.name as category_name',
                DB::raw('c.name as category_name_ar'), // Use same name for both languages
                DB::raw('SUM(od.price * od.quantity) as total_spent'),
                DB::raw('COUNT(DISTINCT o.id) as transaction_count'),
                DB::raw('AVG(od.price * od.quantity) as average_order_value'),
                DB::raw('MAX(wtq.created_at) as last_purchase')
            )
            ->groupBy('c.id', 'c.name')
            ->orderByDesc('total_spent');

        $categories = $query->get();
        $totalSpent = $categories->sum('total_spent');

        $categories = $categories->map(function ($category) use ($totalSpent) {
            $percentage = $totalSpent > 0 ? ($category->total_spent / $totalSpent) * 100 : 0;
            
            return [
                'category_id' => $category->category_id,
                'category_name' => $category->category_name,
                'category_name_ar' => $category->category_name_ar,
                'total_spent' => round($category->total_spent, 2),
                'transaction_count' => $category->transaction_count,
                'percentage' => round($percentage, 1),
                'average_order_value' => round($category->average_order_value, 2),
                'last_purchase' => $category->last_purchase
            ];
        });

        return [
            'categories' => $categories,
            'summary' => [
                'total_categories' => $categories->count(),
                'total_spent' => round($totalSpent, 2),
                'most_spent_category' => $categories->first()->category_name ?? null,
                'least_spent_category' => $categories->last()->category_name ?? null
            ]
        ];
    }

    /**
     * Get monthly trends data
     */
    public function getMonthlyTrends(array $filters = [])
    {
        $months = $filters['months'] ?? 6;
        $year = $filters['year'] ?? Carbon::now()->year;

        $startDate = Carbon::create($year, 1, 1)->subMonths($months - 1);
        $endDate = Carbon::create($year, 12, 31);

        $monthlyData = [];
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            $monthStart = $current->copy()->startOfMonth();
            $monthEnd = $current->copy()->endOfMonth();

            $monthData = $this->getMonthlyData($monthStart, $monthEnd);
            $monthlyData[] = $monthData;

            $current->addMonth();
        }

        $trends = $this->calculateTrends($monthlyData);

        return [
            'monthly_data' => $monthlyData,
            'trends' => $trends
        ];
    }

    // Helper Methods

    private function addBalanceCalculations($transactions)
    {
        $currentBalance = $this->wallet->available_balance + $this->wallet->used_balance;
        
        foreach ($transactions as $transaction) {
            $transaction->balance_after = $currentBalance;
            
            if ($transaction->type === 'Debit') {
                $currentBalance += $transaction->amount;
            } elseif (in_array($transaction->type, ['Credit', 'Refund', 'LoyaltyCredit', 'InitialCharge'])) {
                $currentBalance -= $transaction->amount;
            }
            
            $transaction->balance_before = $currentBalance;
        }

        return $transactions;
    }

    private function getTransactionSummary($filters)
    {
        $query = $this->wallet->transactions();

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        // Clone the query for each calculation to avoid interference
        $creditQuery = clone $query;
        $debitQuery = clone $query;
        $refundQuery = clone $query;
        $orderQuery = clone $query;

        $totalCredit = $creditQuery->whereIn('type', ['Credit', 'InitialCharge', 'LoyaltyCredit', 'ReferralCode'])->sum('amount');
        $totalDebit = $debitQuery->where('type', 'Debit')->sum('amount');
        $totalRefunds = $refundQuery->where('type', 'Refund')->sum('amount');
        $totalSpentOnOrders = $orderQuery->where('type', 'Debit')
            ->whereNotNull('order_id')
            ->sum('amount');

        return [
            'total_credit' => round($totalCredit, 2),
            'total_debit' => round($totalDebit, 2),
            'total_spent_on_orders' => round($totalSpentOnOrders, 2),
            'total_refunds' => round($totalRefunds, 2),
            'current_balance' => round($this->wallet->available_balance, 2)
        ];
    }

    private function getWalletInfo()
    {
        return [
            'available_balance' => round($this->wallet->available_balance, 2),
            'used_balance' => round($this->wallet->used_balance, 2),
            'credit_limit' => round($this->wallet->credit_limit, 2),
            'status' => $this->wallet->status,
            'signature_status' => $this->wallet->signature_status,
            'created_at' => Carbon::parse($this->wallet->created_at)->toISOString()
        ];
    }

    private function getSpendingAnalytics($dateRange)
    {
        $currentPeriod = $this->getSpendingForPeriod($dateRange['start'], $dateRange['end']);
        $previousPeriod = $this->getSpendingForPeriod(
            $dateRange['start']->copy()->sub($dateRange['end']->diffInDays($dateRange['start']), 'days'),
            $dateRange['start']->copy()->subDay()
        );

        $spendingTrend = $this->calculateTrend($currentPeriod['total'], $previousPeriod['total']);
        $averageDaily = $dateRange['end']->diffInDays($dateRange['start']) > 0 
            ? $currentPeriod['total'] / $dateRange['end']->diffInDays($dateRange['start'])
            : 0;

        return [
            'total_spent_this_period' => round($currentPeriod['total'], 2),
            'total_spent_last_period' => round($previousPeriod['total'], 2),
            'spending_trend' => $spendingTrend['direction'],
            'spending_trend_percentage' => round($spendingTrend['percentage'], 1),
            'average_daily_spending' => round($averageDaily, 2),
            'highest_single_purchase' => round($currentPeriod['max'], 2),
            'lowest_single_purchase' => round($currentPeriod['min'], 2)
        ];
    }

    private function getSpendingForPeriod($start, $end)
    {
        $transactions = $this->wallet->transactions()
            ->where('type', 'Debit')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        return [
            'total' => $transactions->sum('amount'),
            'max' => $transactions->max('amount') ?? 0,
            'min' => $transactions->min('amount') ?? 0,
            'count' => $transactions->count()
        ];
    }

    private function getPaymentFrequency($dateRange)
    {
        $orders = Order::where('user_id', $this->wallet->user_id)
            ->where('payment_method', 'wallet_qidha')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->get();

        $previousPeriod = Order::where('user_id', $this->wallet->user_id)
            ->where('payment_method', 'wallet_qidha')
            ->whereBetween('created_at', [
                $dateRange['start']->copy()->sub($dateRange['end']->diffInDays($dateRange['start']), 'days'),
                $dateRange['start']->copy()->subDay()
            ])
            ->get();

        $daysInPeriod = $dateRange['end']->diffInDays($dateRange['start']);
        $averageOrdersPerWeek = $daysInPeriod > 0 ? ($orders->count() / $daysInPeriod) * 7 : 0;

        // Find most active day and hour
        $dayCounts = $orders->groupBy(function ($order) {
            return Carbon::parse($order->created_at)->format('l');
        })->map->count();

        $hourCounts = $orders->groupBy(function ($order) {
            return Carbon::parse($order->created_at)->format('H');
        })->map->count();

        return [
            'total_orders_paid' => $orders->count(),
            'orders_this_period' => $orders->count(),
            'orders_last_period' => $previousPeriod->count(),
            'average_orders_per_week' => round($averageOrdersPerWeek, 1),
            'most_active_day' => $dayCounts->sortDesc()->keys()->first() ?? 'N/A',
            'most_active_hour' => (int) $hourCounts->sortDesc()->keys()->first() ?? 0
        ];
    }

    private function getDuePaymentsInfo()
    {
        $totalDue = $this->wallet->used_balance;
        $minimumDue = $this->wallet->minimum_due_limit;

        return [
            'total_due_amount' => round($totalDue, 2),
            'due_payments_count' => $this->getDuePaymentsCount(),
            'oldest_due_date' => $this->getOldestDueDate(),
            'newest_due_date' => $this->getNewestDueDate(),
            'overdue_payments' => $this->getOverdueCount(),
            'overdue_amount' => round($minimumDue, 2)
        ];
    }

    private function getRefundAnalytics($dateRange)
    {
        $refunds = $this->wallet->transactions()
            ->where('type', 'Refund')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->get();

        $totalSpent = $this->wallet->transactions()
            ->where('type', 'Debit')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->sum('amount');

        $refundRate = $totalSpent > 0 ? ($refunds->sum('amount') / $totalSpent) * 100 : 0;

        return [
            'total_refunds' => round($refunds->sum('amount'), 2),
            'refund_count' => $refunds->count(),
            'average_refund_amount' => round($refunds->avg('amount') ?? 0, 2),
            'refund_rate_percentage' => round($refundRate, 1)
        ];
    }

    private function getDateRange($period, $filters = [])
    {
        if (isset($filters['date_from']) && isset($filters['date_to'])) {
            return [
                'start' => Carbon::parse($filters['date_from']),
                'end' => Carbon::parse($filters['date_to'])
            ];
        }

        $end = Carbon::now();
        $start = match ($period) {
            'week' => $end->copy()->subWeek(),
            'month' => $end->copy()->subMonth(),
            'quarter' => $end->copy()->subQuarter(),
            'year' => $end->copy()->subYear(),
            default => $end->copy()->subMonth()
        };

        return ['start' => $start, 'end' => $end];
    }

    private function calculateDaysOverdue($order)
    {
        $salaryDay = $this->wallet->incomeSource->salary_day ?? 2;
        $dueDate = Carbon::parse($order->created_at)->copy()->addDays($salaryDay);
        
        if (Carbon::now()->gt($dueDate)) {
            return Carbon::now()->diffInDays($dueDate);
        }
        
        return 0;
    }

    private function determineDuePaymentStatus($order, $daysOverdue)
    {
        if ($daysOverdue > 0) {
            return 'overdue';
        }
        
        return 'pending';
    }

    private function getDueDate($order)
    {
        $salaryDay = $this->wallet->incomeSource->salary_day ?? 2;
        return Carbon::parse($order->created_at)->addDays($salaryDay)->format('Y-m-d');
    }

    private function getPaymentAttempts($order)
    {
        // This would typically come from a payment attempts table
        // For now, return empty array as this data isn't tracked
        return [];
    }

    private function getDuePaymentsSummary()
    {
        $totalDue = $this->wallet->used_balance;
        $dueCount = $this->getDuePaymentsCount();
        $overdueCount = $this->getOverdueCount();

        return [
            'total_due_amount' => round($totalDue, 2),
            'pending_count' => $dueCount - $overdueCount,
            'overdue_count' => $overdueCount,
            'paid_this_period' => 0, // Would need to track this separately
            'average_due_amount' => $dueCount > 0 ? round($totalDue / $dueCount, 2) : 0
        ];
    }

    private function getDuePaymentsCount()
    {
        return Order::where('user_id', $this->wallet->user_id)
            ->where('payment_method', 'wallet_qidha')
            ->where('payment_status', 'paid')
            ->count();
    }

    private function getOverdueCount()
    {
        $salaryDay = $this->wallet->incomeSource->salary_day ?? 2;
        
        return Order::where('user_id', $this->wallet->user_id)
            ->where('payment_method', 'wallet_qidha')
            ->where('payment_status', 'paid')
            ->where('created_at', '<', Carbon::now()->subDays($salaryDay))
            ->count();
    }

    private function getOldestDueDate()
    {
        $oldestOrder = Order::where('user_id', $this->wallet->user_id)
            ->where('payment_method', 'wallet_qidha')
            ->where('payment_status', 'paid')
            ->orderBy('created_at', 'asc')
            ->first();

        if ($oldestOrder) {
            $salaryDay = $this->wallet->incomeSource->salary_day ?? 2;
            return Carbon::parse($oldestOrder->created_at)->addDays($salaryDay)->format('Y-m-d');
        }

        return null;
    }

    private function getNewestDueDate()
    {
        $newestOrder = Order::where('user_id', $this->wallet->user_id)
            ->where('payment_method', 'wallet_qidha')
            ->where('payment_status', 'paid')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($newestOrder) {
            $salaryDay = $this->wallet->incomeSource->salary_day ?? 2;
            return Carbon::parse($newestOrder->created_at)->addDays($salaryDay)->format('Y-m-d');
        }

        return null;
    }

    private function applyPaymentTypeFilter($query, $paymentType)
    {
        // This would need to be implemented based on how payment types are determined
        // For now, we'll use description matching
        switch ($paymentType) {
            case 'due_payment':
                $query->where('description', 'like', '%due%');
                break;
            case 'order_payment':
                $query->whereNotNull('order_id');
                break;
            case 'refund':
                $query->where('type', 'Refund');
                break;
        }
    }

    private function determinePaymentType($payment)
    {
        if ($payment->type === 'Refund') {
            return 'refund';
        }
        
        if ($payment->order_id) {
            return 'order_payment';
        }
        
        if (str_contains(strtolower($payment->description ?? ''), 'due')) {
            return 'due_payment';
        }
        
        return 'order_payment';
    }

    private function getPaymentHistorySummary($filters)
    {
        $query = $this->wallet->transactions()->where('type', 'Credit');
        
        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $totalPaid = $query->sum('amount');
        $duePaymentsPaid = $query->where('description', 'like', '%due%')->sum('amount');
        $orderPayments = $query->whereNotNull('order_id')->sum('amount');
        $refundsReceived = $this->wallet->transactions()
            ->where('type', 'Refund')
            ->whereBetween('created_at', [
                $filters['date_from'] ?? Carbon::now()->subMonth(),
                $filters['date_to'] ?? Carbon::now()
            ])
            ->sum('amount');

        return [
            'total_paid' => round($totalPaid, 2),
            'due_payments_paid' => round($duePaymentsPaid, 2),
            'order_payments' => round($orderPayments, 2),
            'refunds_received' => round($refundsReceived, 2),
            'payment_success_rate' => 95.5 // This would need to be calculated from actual data
        ];
    }

    private function getMonthlyData($start, $end)
    {
        $transactions = $this->wallet->transactions()
            ->where('type', 'Debit')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $orders = Order::where('user_id', $this->wallet->user_id)
            ->where('payment_method', 'wallet_qidha')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $duePaymentsPaid = $this->wallet->transactions()
            ->where('type', 'Credit')
            ->where('description', 'like', '%due%')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        $refundsReceived = $this->wallet->transactions()
            ->where('type', 'Refund')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        return [
            'month' => $start->format('Y-m'),
            'month_name' => $start->format('F'),
            'month_name_ar' => $this->getArabicMonthName($start->month),
            'total_spent' => round($transactions->sum('amount'), 2),
            'transaction_count' => $transactions->count(),
            'average_order_value' => $orders->count() > 0 ? round($transactions->sum('amount') / $orders->count(), 2) : 0,
            'due_payments_paid' => round($duePaymentsPaid, 2),
            'refunds_received' => round($refundsReceived, 2),
            'balance_start' => 0, // Would need to calculate this
            'balance_end' => round($this->wallet->available_balance, 2)
        ];
    }

    private function calculateTrends($monthlyData)
    {
        if (count($monthlyData) < 2) {
            return [
                'spending_trend' => 'stable',
                'spending_growth_percentage' => 0,
                'transaction_frequency_trend' => 'stable',
                'average_order_value_trend' => 'stable'
            ];
        }

        $first = $monthlyData[0];
        $last = end($monthlyData);

        $spendingTrend = $this->calculateTrend($last['total_spent'], $first['total_spent']);
        $frequencyTrend = $this->calculateTrend($last['transaction_count'], $first['transaction_count']);
        $aovTrend = $this->calculateTrend($last['average_order_value'], $first['average_order_value']);

        return [
            'spending_trend' => $spendingTrend['direction'],
            'spending_growth_percentage' => round($spendingTrend['percentage'], 1),
            'transaction_frequency_trend' => $frequencyTrend['direction'],
            'average_order_value_trend' => $aovTrend['direction']
        ];
    }

    private function calculateTrend($current, $previous)
    {
        if ($previous == 0) {
            return ['direction' => 'stable', 'percentage' => 0];
        }

        $percentage = (($current - $previous) / $previous) * 100;
        $direction = $percentage > 5 ? 'increasing' : ($percentage < -5 ? 'decreasing' : 'stable');

        return ['direction' => $direction, 'percentage' => $percentage];
    }

    private function getArabicMonthName($month)
    {
        $months = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
        ];

        return $months[$month] ?? '';
    }

    /**
     * Get salary day information for the wallet
     */
    public function getSalaryDayInfo()
    {
        $salaryDay = ($this->wallet->incomeSource && $this->wallet->incomeSource->salary_day) 
            ? $this->wallet->incomeSource->salary_day 
            : 2;
        $today = Carbon::now();
        
        // Calculate next salary day
        $currentMonth = $today->month;
        $currentYear = $today->year;
        
        // Next salary day this month
        $nextSalaryDayThisMonth = Carbon::createFromDate($currentYear, $currentMonth, $salaryDay);
        if ($nextSalaryDayThisMonth->isPast()) {
            // If salary day has passed this month, next is next month
            $nextSalaryDay = $nextSalaryDayThisMonth->addMonth();
        } else {
            $nextSalaryDay = $nextSalaryDayThisMonth;
        }
        
        // Calculate days until salary day
        $daysUntilSalary = $today->diffInDays($nextSalaryDay, false);
        if ($daysUntilSalary < 0) {
            $daysUntilSalary = 0; // If it's today or past, show 0
        }
        
        // Get salary amount (credit limit as proxy for salary)
        $salaryAmount = $this->wallet->credit_limit;
        
        // Calculate due payments vs salary ratio
        $totalDue = $this->wallet->used_balance;
        $duePaymentsVsSalaryRatio = $salaryAmount > 0 ? round(($totalDue / $salaryAmount) * 100, 1) : 0;
        
        return [
            'salary_day' => $salaryDay,
            'next_salary_date' => $nextSalaryDay->format('Y-m-d'),
            'days_until_salary' => $daysUntilSalary,
            'salary_amount' => round($salaryAmount, 2),
            'due_payments_vs_salary_ratio' => $duePaymentsVsSalaryRatio,
            'total_due_amount' => round($totalDue, 2),
            'minimum_due_amount' => round($this->wallet->minimum_due_limit, 2),
            'wallet_status' => $this->wallet->status,
            'is_payment_due' => $totalDue > 0
        ];
    }
}
