<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PortalLogistice;
use App\Models\PortalLogisticePayment;
use Illuminate\Http\Request;

class PortalLogisticeAnalyticsController extends Controller
{
    /**
     * Get Analytics Summary
     * GET /portallogistice/analytics/summary
     */
    public function getSummary(Request $request)
    {
        $user = $request->user();

        $contracts = PortalLogistice::where('user_id', $user->id)->get();
        $payments = PortalLogisticePayment::where('user_id', $user->id)->get();

        $totalContracts = $contracts->count();
        $activeContracts = $contracts->where('status', PortalLogistice::STATUS_APPROVED)->count();
        $pendingContracts = $contracts->where('status', PortalLogistice::STATUS_PENDING)->count();

        $totalInvested = $contracts->where('contract_type', 'selling')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->sum('amount');

        $totalReceived = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount');
        $pendingPayments = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount');

        $nextPayment = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)
            ->sortBy('due_date')
            ->first();

        $contractsBreakdown = [
            'selling' => [
                'count' => $contracts->where('contract_type', 'selling')->count(),
                'total_amount' => (float)$contracts->where('contract_type', 'selling')->sum('amount'),
                'approved' => $contracts->where('contract_type', 'selling')->where('status', PortalLogistice::STATUS_APPROVED)->count(),
                'pending' => $contracts->where('contract_type', 'selling')->where('status', PortalLogistice::STATUS_PENDING)->count(),
            ],
            'rental' => [
                'count' => $contracts->where('contract_type', 'rental')->count(),
                'total_amount' => (float)$contracts->where('contract_type', 'rental')->sum('amount'),
                'approved' => $contracts->where('contract_type', 'rental')->where('status', PortalLogistice::STATUS_APPROVED)->count(),
                'pending' => $contracts->where('contract_type', 'rental')->where('status', PortalLogistice::STATUS_PENDING)->count(),
            ],
        ];

        $paymentStatistics = [
            'total_expected' => (float)$payments->sum('amount'),
            'total_received' => (float)$totalReceived,
            'total_pending' => (float)$pendingPayments,
            'completion_percentage' => $payments->sum('amount') > 0 
                ? round(($totalReceived / $payments->sum('amount')) * 100, 2) 
                : 0,
            'average_monthly_income' => $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->count() > 0
                ? (float)($totalReceived / max(1, $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->count()))
                : 0,
        ];

        // aziz: Compute insights and forecasts 🔥
        $insights = $this->computeInsights($contracts, $payments);
        $forecasts = $this->computeForecasts($payments, $contracts);
        $trends = $this->computeTrends($payments, $contracts);
        
        // aziz: Find top performing contract 💀
        $topContract = $this->findTopPerformingContract($contracts, $payments);

        return response()->json([
            'success' => true,
            'data' => [
                'total_contracts' => $totalContracts,
                'active_contracts' => $activeContracts,
                'pending_contracts' => $pendingContracts,
                'total_invested' => (float)$totalInvested,
                'total_received' => (float)$totalReceived,
                'pending_payments' => (float)$pendingPayments,
                'next_payment' => $nextPayment ? [
                    'contract_id' => $nextPayment->contract_id,
                    'amount' => (float)$nextPayment->amount,
                    'due_date' => $nextPayment->due_date->format('Y-m-d'),
                    'days_remaining' => max(0, now()->diffInDays($nextPayment->due_date, false)),
                ] : null,
                'contracts_breakdown' => $contractsBreakdown,
                'payment_statistics' => $paymentStatistics,
                // aziz: Enhanced with insights, forecasts, and trends 🔥
                'insights' => $insights,
                'forecasts' => $forecasts,
                'trends' => $trends,
                'top_performing_contract' => $topContract,
            ]
        ], 200);
    }
    
    /**
     * Compute analytics insights
     * aziz: Calculates growth and performance insights 💀
     */
    private function computeInsights($contracts, $payments)
    {
        // Note: Growth rate and period comparison require historical data
        // For now, return null or basic insights
        $topContract = $this->findTopPerformingContract($contracts, $payments);
        
        return [
            'growth_rate' => null, // Requires historical data
            'growth_direction' => null, // Requires historical data
            'period_comparison' => null, // Requires historical data
            'top_performing_contract' => $topContract,
        ];
    }
    
    /**
     * Compute forecasts
     * aziz: Estimates future earnings based on current data 🔥
     */
    private function computeForecasts($payments, $contracts)
    {
        // Calculate average monthly payment
        $receivedPayments = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED);
        $averageMonthly = $receivedPayments->count() > 0 
            ? $receivedPayments->sum('amount') / max(1, $receivedPayments->count())
            : 0;
        
        // Estimate next month earnings (based on pending payments due next month)
        $nextMonth = now()->addMonth();
        $nextMonthPayments = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)
            ->filter(function($p) use ($nextMonth) {
                return $p->due_date && $p->due_date->format('Y-m') === $nextMonth->format('Y-m');
            });
        
        $expectedEarningsNextMonth = (float)$nextMonthPayments->sum('amount');
        
        // Estimate next year (12 months * average monthly)
        $expectedEarningsNextYear = (float)($averageMonthly * 12);
        
        // Estimate contract completion (if rental contract exists)
        $rentalContract = $contracts->where('contract_type', 'rental')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->first();
        
        $contractCompletionEstimate = null;
        if ($rentalContract && $rentalContract->contract_starts_at) {
            // Assume 12 months rental period
            $contractCompletionEstimate = $rentalContract->contract_starts_at->addMonths(12)->format('Y-m-d');
        }
        
        return [
            'expected_earnings_next_month' => $expectedEarningsNextMonth,
            'expected_earnings_next_year' => $expectedEarningsNextYear,
            'contract_completion_estimate' => $contractCompletionEstimate,
        ];
    }
    
    /**
     * Compute trends
     * aziz: Simple trend calculation (can be enhanced with historical data) 💀
     */
    private function computeTrends($payments, $contracts)
    {
        $receivedCount = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->count();
        $pendingCount = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)->count();
        
        $paymentTrend = 'stable';
        if ($receivedCount > $pendingCount) {
            $paymentTrend = 'increasing';
        } elseif ($pendingCount > $receivedCount) {
            $paymentTrend = 'pending';
        }
        
        $contractTrend = 'stable';
        $activeContracts = $contracts->where('status', PortalLogistice::STATUS_APPROVED)->count();
        $pendingContracts = $contracts->where('status', PortalLogistice::STATUS_PENDING)->count();
        
        if ($activeContracts > $pendingContracts) {
            $contractTrend = 'growing';
        } elseif ($pendingContracts > $activeContracts) {
            $contractTrend = 'pending';
        }
        
        return [
            'payments' => [
                'trend' => $paymentTrend,
                'average_growth' => null, // Requires historical data
            ],
            'contracts' => [
                'trend' => $contractTrend,
                'average_growth' => null, // Requires historical data
            ],
        ];
    }
    
    /**
     * Find top performing contract
     * aziz: Contract with highest received payments 💀
     */
    private function findTopPerformingContract($contracts, $payments)
    {
        $contractTotals = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)
            ->groupBy('contract_id')
            ->map(function($contractPayments) {
                return $contractPayments->sum('amount');
            })
            ->sortDesc();
        
        if ($contractTotals->isEmpty()) {
            return null;
        }
        
        $topContractId = $contractTotals->keys()->first();
        $topContract = $contracts->find($topContractId);
        
        if (!$topContract) {
            return null;
        }
        
        return [
            'contract_id' => $topContract->id,
            'contract_number' => $topContract->contract_number ?? $topContract->id,
            'contract_type' => $topContract->contract_type,
            'total_received' => (float)$contractTotals->first(),
        ];
    }

    /**
     * Get Payment Analytics
     * GET /portallogistice/analytics/payments
     */
    public function getPaymentAnalytics(Request $request)
    {
        $user = $request->user();

        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $groupBy = $request->query('group_by', 'month');

        $query = PortalLogisticePayment::where('user_id', $user->id);

        if ($fromDate) {
            $query->where('due_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->where('due_date', '<=', $toDate);
        }

        $payments = $query->with('contract')->get();

        if ($groupBy === 'month') {
            $monthlyData = $payments->groupBy(function ($payment) {
                return $payment->sent_at ? $payment->sent_at->format('Y-m') : ($payment->due_date ? $payment->due_date->format('Y-m') : 'pending');
            })->map(function ($monthPayments, $month) {
                return [
                    'month' => $month,
                    'month_name' => $month !== 'pending' ? \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F') : 'Pending',
                    'month_name_ar' => $month !== 'pending' ? $this->getArabicMonthName($month) : 'قيد الانتظار',
                    'total_amount' => (float)$monthPayments->sum('amount'),
                    'payments_count' => $monthPayments->count(),
                    'contracts_count' => $monthPayments->pluck('contract_id')->unique()->count(),
                    'status_breakdown' => [
                        'received' => (float)$monthPayments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount'),
                        'pending' => (float)$monthPayments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount'),
                        'reported_missing' => (float)$monthPayments->where('status', PortalLogisticePayment::STATUS_REPORTED_MISSING)->sum('amount'),
                    ],
                ];
            })->values()->sortBy('month');

            return response()->json([
                'success' => true,
                'data' => [
                    'monthly_data' => $monthlyData,
                    'summary' => [
                        'total_amount' => (float)$payments->sum('amount'),
                        'total_received' => (float)$payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount'),
                        'total_pending' => (float)$payments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount'),
                        'months_covered' => $monthlyData->count(),
                        'average_monthly' => $monthlyData->count() > 0 ? (float)($payments->sum('amount') / $monthlyData->count()) : 0,
                    ]
                ]
            ], 200);
        } else {
            // Group by contract
            $contractData = $payments->groupBy('contract_id')->map(function ($contractPayments, $contractId) {
                $contract = $contractPayments->first()->contract;
                return [
                    'contract_id' => (int)$contractId,
                    'contract_type' => $contract ? $contract->contract_type : null,
                    'total_amount' => (float)$contractPayments->sum('amount'),
                    'received_amount' => (float)$contractPayments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount'),
                    'pending_amount' => (float)$contractPayments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount'),
                    'completion_percentage' => $contractPayments->sum('amount') > 0
                        ? round(($contractPayments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount') / $contractPayments->sum('amount')) * 100, 2)
                        : 0,
                    'payments_count' => $contractPayments->count(),
                    'received_count' => $contractPayments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->count(),
                ];
            })->values();

            return response()->json([
                'success' => true,
                'data' => [
                    'contract_data' => $contractData,
                    'summary' => [
                        'total_amount' => (float)$payments->sum('amount'),
                        'total_received' => (float)$payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount'),
                        'total_pending' => (float)$payments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount'),
                        'contracts_covered' => $contractData->count(),
                    ]
                ]
            ], 200);
        }
    }

    /**
     * Get Arabic month name
     */
    private function getArabicMonthName($monthString)
    {
        $months = [
            '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس', '04' => 'أبريل',
            '05' => 'مايو', '06' => 'يونيو', '07' => 'يوليو', '08' => 'أغسطس',
            '09' => 'سبتمبر', '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر',
        ];

        $parts = explode('-', $monthString);
        if (count($parts) === 2 && isset($months[$parts[1]])) {
            return $months[$parts[1]];
        }

        return $monthString;
    }
}
