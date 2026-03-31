<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PortalLogisticePayment;
use App\Models\PortalLogistice;
use Illuminate\Http\Request;

class PortalLogisticePaymentController extends Controller
{
    /**
     * Get All User Payments
     * GET /portallogistice/payments
     */
    public function getAllPayments(Request $request)
    {
        $user = $request->user();

        $contractId = $request->query('contract_id');
        $status = $request->query('status');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 50);

        $query = PortalLogisticePayment::where('user_id', $user->id)
            ->with('contract');

        if ($contractId) {
            $query->where('contract_id', $contractId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($fromDate) {
            $query->where('due_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->where('due_date', '<=', $toDate);
        }

        // aziz: Get all payments for insights (not paginated) 🔥
        $allPayments = (clone $query)->get();
        
        $total = $query->count();
        $payments = $query->orderBy('due_date', 'asc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        // aziz: Compute insights from all payments 💀
        $insights = $this->computePaymentInsights($allPayments);
        
        // aziz: Compute calendar grouping 🔥
        $calendar = $this->computePaymentCalendar($allPayments);

        return response()->json([
            'success' => true,
            'data' => [
                'payments' => $payments->map(function ($payment) use ($allPayments) {
                    $paymentData = [
                        'id' => $payment->id,
                        'contract_id' => $payment->contract_id,
                        'amount' => (float)$payment->amount,
                        'month_number' => $payment->month_number,
                        'due_date' => $payment->due_date->format('Y-m-d'),
                        'payment_date' => $payment->payment_date ? $payment->payment_date->format('Y-m-d') : null,
                        'status' => $payment->status,
                        'sent_at' => $payment->sent_at ? $payment->sent_at->format('Y-m-d H:i:s') : null,
                        'received_at' => $payment->received_at ? $payment->received_at->format('Y-m-d H:i:s') : null,
                        'reported_at' => $payment->reported_at ? $payment->reported_at->format('Y-m-d H:i:s') : null,
                        'notes' => $payment->notes,
                        'created_at' => $payment->created_at->format('Y-m-d H:i:s'),
                        'updated_at' => $payment->updated_at->format('Y-m-d H:i:s'),
                        'contract' => $payment->contract ? [
                            'id' => $payment->contract->id,
                            'contract_type' => $payment->contract->contract_type,
                            'amount' => $payment->contract->amount,
                            'status' => $payment->contract->status,
                            'contract_number' => $payment->contract->contract_number ?? $payment->contract->id,
                        ] : null,
                    ];
                    
                    // aziz: Add payment context 🔥
                    if ($payment->contract) {
                        $contractPayments = $allPayments->where('contract_id', $payment->contract_id);
                        $totalPayments = $contractPayments->count();
                        $paymentData['context'] = [
                            'contract_number' => $payment->contract->contract_number ?? $payment->contract->id,
                            'contract_type' => $payment->contract->contract_type,
                            'payment_number' => $payment->month_number,
                            'total_payments' => $totalPayments,
                            'progress' => "{$payment->month_number}/{$totalPayments}",
                        ];
                    }
                    
                    // aziz: Add reporting info 💀
                    $paymentData['reporting'] = [
                        'can_report' => $payment->status === PortalLogisticePayment::STATUS_PENDING && 
                                       $payment->due_date->isPast(),
                        'report_deadline' => $payment->due_date->addDays(7)->format('Y-m-d'),
                        'expected_resolution_time' => '3-5 business days',
                        'expected_resolution_time_ar' => '3-5 أيام عمل',
                        'contact_info' => [
                            'email' => config('mail.from.address', 'support@shellafood.com'),
                            'phone' => '+966...', // Add actual support phone if available
                        ],
                    ];
                    
                    return $paymentData;
                }),
                'pagination' => [
                    'current_page' => (int)$page,
                    'per_page' => (int)$perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage),
                ],
                // aziz: Add insights and calendar 🔥
                'insights' => $insights,
                'calendar' => $calendar,
            ]
        ], 200);
    }
    
    /**
     * Compute payment insights
     * aziz: Calculates payment statistics and trends 💀
     */
    private function computePaymentInsights($payments)
    {
        $totalExpected = (float)$payments->sum('amount');
        $totalReceived = (float)$payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount');
        $totalPending = (float)$payments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount');
        
        $completionRate = $totalExpected > 0 
            ? round(($totalReceived / $totalExpected) * 100, 2) 
            : 0;
        
        // Calculate average payment time (days between sent and received)
        $receivedPayments = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)
            ->filter(function($p) {
                return $p->sent_at && $p->received_at;
            });
        
        $averagePaymentTime = null;
        if ($receivedPayments->count() > 0) {
            $totalDays = $receivedPayments->sum(function($p) {
                return $p->sent_at->diffInDays($p->received_at);
            });
            $averagePaymentTime = round($totalDays / $receivedPayments->count(), 1);
        }
        
        // Count on-time and late payments
        $onTimePayments = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)
            ->filter(function($p) {
                return $p->received_at && $p->received_at->lte($p->due_date);
            })
            ->count();
        
        $latePayments = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)
            ->filter(function($p) {
                return $p->received_at && $p->received_at->gt($p->due_date);
            })
            ->count();
        
        return [
            'total_expected' => $totalExpected,
            'total_received' => $totalReceived,
            'total_pending' => $totalPending,
            'completion_rate' => $completionRate,
            'average_payment_time' => $averagePaymentTime ? "{$averagePaymentTime} days" : null,
            'average_payment_time_ar' => $averagePaymentTime ? "{$averagePaymentTime} يوم" : null,
            'on_time_payments' => $onTimePayments,
            'late_payments' => $latePayments,
            'trend' => $this->calculatePaymentTrend($payments),
        ];
    }
    
    /**
     * Compute payment calendar
     * aziz: Groups payments by date for calendar view 🔥
     */
    private function computePaymentCalendar($payments)
    {
        $upcoming = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)
            ->where('due_date', '>=', now()->startOfDay())
            ->sortBy('due_date')
            ->groupBy(function($p) {
                return $p->due_date->format('Y-m-d');
            })
            ->map(function($dayPayments, $date) {
                return [
                    'date' => $date,
                    'amount' => (float)$dayPayments->sum('amount'),
                    'count' => $dayPayments->count(),
                    'payments' => $dayPayments->map(function($p) {
                        return [
                            'id' => $p->id,
                            'amount' => (float)$p->amount,
                            'contract_id' => $p->contract_id,
                            'contract_number' => $p->contract->contract_number ?? $p->contract_id,
                        ];
                    })->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();
        
        $overdue = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)
            ->where('due_date', '<', now()->startOfDay())
            ->sortBy('due_date')
            ->groupBy(function($p) {
                return $p->due_date->format('Y-m-d');
            })
            ->map(function($dayPayments, $date) {
                return [
                    'date' => $date,
                    'amount' => (float)$dayPayments->sum('amount'),
                    'count' => $dayPayments->count(),
                    'payments' => $dayPayments->map(function($p) {
                        return [
                            'id' => $p->id,
                            'amount' => (float)$p->amount,
                            'contract_id' => $p->contract_id,
                            'contract_number' => $p->contract->contract_number ?? $p->contract_id,
                        ];
                    })->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();
        
        return [
            'upcoming' => $upcoming,
            'overdue' => $overdue,
        ];
    }
    
    /**
     * Calculate payment trend
     * aziz: Simple trend calculation (can be enhanced with historical data) 💀
     */
    private function calculatePaymentTrend($payments)
    {
        $receivedCount = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->count();
        $pendingCount = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)->count();
        
        if ($receivedCount > $pendingCount) {
            return 'on_time';
        } elseif ($pendingCount > $receivedCount) {
            return 'pending';
        } else {
            return 'stable';
        }
    }

    /**
     * Get Payments by Contract
     * GET /portallogistice/payments/{contractId}
     */
    public function getPaymentsByContract(Request $request, $contractId)
    {
        $user = $request->user();

        $contract = PortalLogistice::where('id', $contractId)
            ->where('user_id', $user->id)
            ->first();

        if (!$contract) {
            return response()->json([
                'success' => false,
                'message' => 'العقد غير موجود أو غير ملكك',
                'message_en' => 'Contract not found or does not belong to you'
            ], 404);
        }

        $payments = PortalLogisticePayment::where('contract_id', $contractId)
            ->where('user_id', $user->id)
            ->orderBy('month_number', 'asc')
            ->get();

        $totalAmount = $payments->sum('amount');
        $totalReceived = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount');
        $totalPending = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount');
        $completedPayments = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->count();
        $pendingPayments = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)->count();

        $nextPayment = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)
            ->sortBy('due_date')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'contract_id' => (int)$contractId,
                'contract' => [
                    'id' => $contract->id,
                    'contract_type' => $contract->contract_type,
                    'amount' => $contract->amount,
                    'contract_starts_at' => $contract->contract_starts_at ? $contract->contract_starts_at->format('Y-m-d H:i:s') : null,
                    'payment_schedule' => $contract->payment_schedule,
                ],
                'payments' => $payments->map(function ($payment) {
                    return [
                        'id' => $payment->id,
                        'month_number' => $payment->month_number,
                        'amount' => (float)$payment->amount,
                        'due_date' => $payment->due_date->format('Y-m-d'),
                        'payment_date' => $payment->payment_date ? $payment->payment_date->format('Y-m-d') : null,
                        'status' => $payment->status,
                        'sent_at' => $payment->sent_at ? $payment->sent_at->format('Y-m-d H:i:s') : null,
                        'received_at' => $payment->received_at ? $payment->received_at->format('Y-m-d H:i:s') : null,
                    ];
                }),
                'summary' => [
                    'total_amount' => (float)$totalAmount,
                    'total_received' => (float)$totalReceived,
                    'total_pending' => (float)$totalPending,
                    'completed_payments' => $completedPayments,
                    'pending_payments' => $pendingPayments,
                    'next_payment' => $nextPayment ? [
                        'id' => $nextPayment->id,
                        'amount' => (float)$nextPayment->amount,
                        'due_date' => $nextPayment->due_date->format('Y-m-d'),
                    ] : null,
                ]
            ]
        ], 200);
    }

    /**
     * Get Payment Summary
     * GET /portallogistice/payments/summary
     */
    public function getPaymentSummary(Request $request)
    {
        $user = $request->user();

        $payments = PortalLogisticePayment::where('user_id', $user->id)->get();

        $totalReceived = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount');
        $totalPending = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount');

        // This month's payments
        $thisMonth = now()->format('Y-m');
        $thisMonthPayments = $payments->filter(function ($payment) use ($thisMonth) {
            return $payment->sent_at && $payment->sent_at->format('Y-m') === $thisMonth;
        });
        $thisMonthAmount = $thisMonthPayments->sum('amount');

        // Next payment
        $nextPayment = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)
            ->sortBy('due_date')
            ->first();

        // Monthly breakdown
        $monthlyBreakdown = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)
            ->groupBy(function ($payment) {
                return $payment->sent_at ? $payment->sent_at->format('Y-m') : null;
            })
            ->map(function ($monthPayments, $month) {
                return [
                    'month' => $month,
                    'amount' => (float)$monthPayments->sum('amount'),
                    'contracts_count' => $monthPayments->pluck('contract_id')->unique()->count(),
                ];
            })
            ->values()
            ->sortBy('month')
            ->take(12);

        // Count contracts with payments
        $contractsWithPayments = $payments->pluck('contract_id')->unique()->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_received' => (float)$totalReceived,
                'this_month' => (float)$thisMonthAmount,
                'pending' => (float)$totalPending,
                'total_contracts_with_payments' => $contractsWithPayments,
                'next_payment' => $nextPayment ? [
                    'contract_id' => $nextPayment->contract_id,
                    'amount' => (float)$nextPayment->amount,
                    'due_date' => $nextPayment->due_date->format('Y-m-d'),
                    'days_remaining' => max(0, now()->diffInDays($nextPayment->due_date, false)),
                ] : null,
                'monthly_breakdown' => $monthlyBreakdown,
            ]
        ], 200);
    }

    /**
     * Report Missing Payment
     * POST /portallogistice/payments/report-missing
     */
    public function reportMissingPayment(Request $request)
    {
        $user = $request->user();

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'payment_id' => 'required|exists:portal_logistice_payments,id',
            'contract_id' => 'required|exists:portal_logistices,id',
            'expected_date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ], [
            'payment_id.required' => 'معرف الدفعة مطلوب',
            'payment_id.exists' => 'الدفعة غير موجودة',
            'contract_id.required' => 'معرف العقد مطلوب',
            'contract_id.exists' => 'العقد غير موجود',
            'expected_date.required' => 'تاريخ الاستحقاق المتوقع مطلوب',
            'amount.required' => 'المبلغ مطلوب',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $payment = PortalLogisticePayment::where('id', $request->payment_id)
            ->where('user_id', $user->id)
            ->where('contract_id', $request->contract_id)
            ->first();

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'الدفعة غير موجودة أو غير ملكك',
                'message_en' => 'Payment not found or does not belong to you'
            ], 404);
        }

        $payment->status = PortalLogisticePayment::STATUS_REPORTED_MISSING;
        $payment->reported_at = now();
        $payment->notes = $request->notes;
        $payment->save();
        
        // aziz: Enhanced response with next steps and contact info 🔥
        return response()->json([
            'success' => true,
            'data' => [
                'report_id' => $payment->id,
                'payment_id' => $payment->id,
                'status' => 'submitted',
                'reported_at' => $payment->reported_at->format('Y-m-d H:i:s'),
                'expected_resolution_time' => '3-5 business days',
                'expected_resolution_time_ar' => '3-5 أيام عمل',
                'next_steps' => [
                    'We\'ll review your report within 24 hours',
                    'You\'ll receive an email update',
                    'Payment will be processed if confirmed',
                ],
                'next_steps_ar' => [
                    'سنراجع تقريرك خلال 24 ساعة',
                    'ستتلقى تحديثاً عبر البريد الإلكتروني',
                    'سيتم معالجة الدفعة إذا تم التأكيد',
                ],
                'contact_info' => [
                    'email' => config('mail.from.address', 'support@shellafood.com'),
                    'phone' => '+966...', // Add actual support phone if available
                ],
            ],
            'message' => 'تم الإبلاغ عن الدفعة المفقودة بنجاح. سيتم مراجعة طلبك.',
            'message_en' => 'Missing payment reported successfully. Your request will be reviewed.'
        ], 200);
    }
}
