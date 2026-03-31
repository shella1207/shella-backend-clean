<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PortalLogistice;
use App\Models\PortalLogisticePayment;
use App\Models\PortalLogisticeNotification;
use App\Models\PortalLogisticeDocument;
use App\Services\PortalLogistice\NotificationContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PortalLogisticeOverviewController extends Controller
{
    private $contextService;

    /**
     * Constructor - Inject NotificationContextService
     * aziz: Added context service for generating context summaries 🔥
     */
    public function __construct(NotificationContextService $contextService)
    {
        $this->contextService = $contextService;
    }
    /**
     * Get Overview Data
     * GET /portallogistice/overview
     * This endpoint combines data from multiple sources for the overview page
     * 
     * OPTIMIZED: Uses eager loading and caching to reduce database queries
     * Cache TTL: 5 minutes (300 seconds)
     * Cache invalidated on: document upload, contract status change, payment received
     */
    public function getOverview(Request $request)
    {
        $user = $request->user();

        // Cache key for this user's overview
        $cacheKey = "portal_overview_user_{$user->id}";
        
        // Try to get from cache first
        $responseData = Cache::remember($cacheKey, 300, function() use ($user) {
            return $this->buildOverviewData($user);
        });

        return response()->json([
            'success' => true,
            'data' => $responseData,
        ], 200);
    }

    /**
     * Build overview data with eager loading (reduces N+1 queries)
     * 
     * BEFORE: 4 separate queries
     * AFTER: 1 query with eager loading relationships
     */
    private function buildOverviewData($user)
    {
        // Eager load all relationships in single query
        $user->load([
            'contracts' => function($query) {
                $query->with(['payments', 'documents']);
            },
            'documents',
            'payments',
            'notifications' => function($query) {
                $query->whereNull('read_at')
                      ->orderBy('created_at', 'desc')
                      ->limit(5);
            }
        ]);

        // Get collections from relationships (already loaded)
        $contracts = $user->contracts;
        $payments = $user->payments;
        $notifications = $user->notifications;
        $documents = $user->documents;

        // Calculate stats
        $totalContracts = $contracts->count();
        $activeContracts = $contracts->where('status', PortalLogistice::STATUS_APPROVED)->count();
        $pendingContracts = $contracts->where('status', PortalLogistice::STATUS_PENDING)->count();
        
        $totalInvested = $contracts->where('contract_type', 'selling')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->sum('amount');
        
        $totalReceived = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount');
        
        // Pending actions
        $pendingActions = [];
        
        // Profile completion status (only required if user has at least one contract)
        $hasContracts = $totalContracts > 0;
        $profileCompletionStatus = [
            'is_complete' => true,
            'required_documents' => [],
            'missing_documents' => [],
            'message' => null,
            'message_ar' => null,
            'message_en' => null,
        ];
        
        // Check for missing documents (REQUIRED if user has contracts)
        if ($hasContracts) {
            // Check if IBAN document exists (pending or approved)
            $ibanDocAny = $documents->where('type', 'iban_doc')->first();
            $ibanDocApproved = $documents->where('type', 'iban_doc')
                ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                ->first();
            
            if (!$ibanDocAny) {
                // Document doesn't exist at all - show as missing
                $profileCompletionStatus['is_complete'] = false;
                $profileCompletionStatus['missing_documents'][] = 'iban_doc';
                $profileCompletionStatus['message'] = 'يرجى رفع مستند الآيبان لإكمال ملفك الشخصي';
                $profileCompletionStatus['message_ar'] = 'يرجى رفع مستند الآيبان لإكمال ملفك الشخصي';
                $profileCompletionStatus['message_en'] = 'Please upload IBAN document to complete your profile';
                $pendingActions[] = [
                    'type' => 'upload_doc',
                    'doc_type' => 'iban_doc',
                    'title' => 'رفع مستند الآيبان',
                    'title_en' => 'Upload IBAN Document',
                    'description' => 'يرجى رفع مستند الآيبان لإكمال ملفك الشخصي',
                    'description_en' => 'Please upload IBAN document to complete your profile',
                    'priority' => 'normal',
                    'action_url' => '/dashboard/profile',
                    'required_for_profile' => true,
                ];
            } elseif ($ibanDocApproved) {
                // Document exists and is approved
                $profileCompletionStatus['required_documents'][] = 'iban_doc';
            } else {
                // Document exists but is pending - don't show as missing, but profile not complete
                $profileCompletionStatus['is_complete'] = false;
                // Don't add to missing_documents - document is uploaded, just pending review
            }
            
            // Check if National Address document exists (pending or approved)
            $nationalAddressDocAny = $documents->where('type', 'national_address_doc')->first();
            $nationalAddressDocApproved = $documents->where('type', 'national_address_doc')
                ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                ->first();
            
            if (!$nationalAddressDocAny) {
                // Document doesn't exist at all - show as missing
                $profileCompletionStatus['is_complete'] = false;
                $profileCompletionStatus['missing_documents'][] = 'national_address_doc';
                // Update message if both are missing, or set for national address
                if (in_array('iban_doc', $profileCompletionStatus['missing_documents'])) {
                    $profileCompletionStatus['message'] = 'يرجى رفع مستند الآيبان ومستند العنوان الوطني لإكمال ملفك الشخصي';
                    $profileCompletionStatus['message_ar'] = 'يرجى رفع مستند الآيبان ومستند العنوان الوطني لإكمال ملفك الشخصي';
                    $profileCompletionStatus['message_en'] = 'Please upload IBAN document and National Address document to complete your profile';
                } else {
                    $profileCompletionStatus['message'] = 'يرجى رفع مستند العنوان الوطني لإكمال ملفك الشخصي';
                    $profileCompletionStatus['message_ar'] = 'يرجى رفع مستند العنوان الوطني لإكمال ملفك الشخصي';
                    $profileCompletionStatus['message_en'] = 'Please upload National Address document to complete your profile';
                }
                $pendingActions[] = [
                    'type' => 'upload_doc',
                    'doc_type' => 'national_address_doc',
                    'title' => 'رفع مستند العنوان الوطني',
                    'title_en' => 'Upload National Address Document',
                    'description' => 'يرجى رفع مستند العنوان الوطني لإكمال ملفك الشخصي',
                    'description_en' => 'Please upload National Address document to complete your profile',
                    'priority' => 'normal',
                    'action_url' => '/dashboard/profile',
                    'required_for_profile' => true,
                ];
            } elseif ($nationalAddressDocApproved) {
                // Document exists and is approved
                $profileCompletionStatus['required_documents'][] = 'national_address_doc';
            } else {
                // Document exists but is pending - don't show as missing, but profile not complete
                $profileCompletionStatus['is_complete'] = false;
                // Don't add to missing_documents - document is uploaded, just pending review
            }
        }
        
        // Wire receipt requirements
        // Users must upload receipts for at least one contract, max 2 pending receipts
        $approvedSellingContracts = $contracts->where('contract_type', 'selling')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->sortByDesc('approved_at');
        
        $pendingReceipts = [];
        $uploadedReceipts = [];
        $wireReceiptStatus = [
            'has_pending_receipts' => false,
            'pending_count' => 0,
            'uploaded_count' => 0,
            'max_pending_reached' => false,
            'can_create_new_contract' => true,
            'pending_contracts' => [],
            'requires_wire_transfer' => false,
            'message' => null,
            'message_ar' => null,
            'message_en' => null,
        ];
        
        foreach ($approvedSellingContracts as $contract) {
            if ($contract->receipt_uploaded_at) {
                $uploadedReceipts[] = $contract->id;
            } else {
                $pendingReceipts[] = $contract->id;
            }
        }
        
        $wireReceiptStatus['pending_count'] = count($pendingReceipts);
        $wireReceiptStatus['uploaded_count'] = count($uploadedReceipts);
        $wireReceiptStatus['has_pending_receipts'] = count($pendingReceipts) > 0;
        $wireReceiptStatus['max_pending_reached'] = count($pendingReceipts) >= 2;
        
        // Business rule: Cannot create 3rd contract unless at least one receipt is uploaded
        if ($totalContracts >= 2 && count($uploadedReceipts) === 0) {
            $wireReceiptStatus['can_create_new_contract'] = false;
            $wireReceiptStatus['message'] = 'يرجى رفع إيصال السداد لعقد واحد على الأقل قبل إنشاء عقد جديد';
            $wireReceiptStatus['message_ar'] = 'يرجى رفع إيصال السداد لعقد واحد على الأقل قبل إنشاء عقد جديد';
            $wireReceiptStatus['message_en'] = 'Please upload receipt for at least one contract before creating a new contract';
        }
        
        // Check for receipt upload deadlines (max 2 pending)
        $receiptsToShow = array_slice($pendingReceipts, 0, 2); // Max 2 pending receipts
        
        foreach ($approvedSellingContracts as $contract) {
            if (in_array($contract->id, $receiptsToShow) && !$contract->receipt_uploaded_at) {
                $wireReceiptStatus['requires_wire_transfer'] = true;
                $contractNumber = $contract->contract_number ?? $contract->id; // Use user-friendly number
                $wireReceiptStatus['pending_contracts'][] = [
                    'contract_id' => $contract->id,
                    'contract_number' => $contractNumber,
                    'amount' => (float)$contract->amount,
                    'approved_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : null,
                    'receipt_upload_deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                    'hours_remaining' => $contract->receipt_upload_deadline ? max(0, now()->diffInHours($contract->receipt_upload_deadline, false)) : null,
                    'is_overdue' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->isPast() : false,
                ];
                
                $hoursRemaining = $contract->receipt_upload_deadline ? now()->diffInHours($contract->receipt_upload_deadline, false) : null;
                $isOverdue = $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->isPast() : false;
                
                $contractNumber = $contract->contract_number ?? $contract->id; // Use user-friendly number
                $pendingActions[] = [
                    'type' => 'upload_receipt',
                    'title' => 'رفع إيصال السداد',
                    'title_en' => 'Upload Payment Receipt',
                    'description' => $isOverdue 
                        ? 'انتهت مهلة رفع إيصال السداد للعقد رقم ' . $contractNumber . '. يرجى الرفع في أقرب وقت'
                        : 'يرجى رفع إيصال السداد للعقد رقم ' . $contractNumber . ' خلال ' . $hoursRemaining . ' ساعة',
                    'description_en' => $isOverdue
                        ? 'Receipt upload deadline has passed for contract #' . $contractNumber . '. Please upload as soon as possible'
                        : 'Please upload payment receipt for contract #' . $contractNumber . ' within ' . $hoursRemaining . ' hours',
                    'priority' => ($hoursRemaining !== null && $hoursRemaining < 24) || $isOverdue ? 'urgent' : 'normal',
                    'deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                    'hours_remaining' => $hoursRemaining,
                    'is_overdue' => $isOverdue,
                    'contract_id' => $contract->id,
                    'contract_number' => $contractNumber,
                    'amount' => (float)$contract->amount,
                    'action_url' => '/dashboard/tasks?action=upload_receipt&contract_id=' . $contract->id,
                    'requires_wire_transfer' => true,
                ];
            }
        }
        
        // Check for orphan selling contracts (approved selling without rental)
        $orphanSelling = $contracts->where('contract_type', 'selling')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->whereNull('linked_rental_contract_id')
            ->first();
        
        if ($orphanSelling) {
            $contractNumber = $orphanSelling->contract_number ?? $orphanSelling->id; // Use user-friendly number
            $pendingActions[] = [
                'type' => 'create_rental',
                'title' => 'إنشاء عقد إيجار',
                'title_en' => 'Create Rental Contract',
                'description' => 'يرجى إنشاء عقد إيجار للعقد رقم ' . $contractNumber,
                'description_en' => 'Please create rental contract for contract #' . $contractNumber,
                'priority' => 'normal',
                'contract_id' => $orphanSelling->id,
                'contract_number' => $contractNumber,
                'action_url' => '/dashboard/contracts',
            ];
        }

        // Recent activity (last 7 activities)
        $recentActivity = [];
        
        // Add contract activities
        foreach ($contracts->sortByDesc('created_at')->take(5) as $contract) {
            $contractNumber = $contract->contract_number ?? $contract->id; // Use user-friendly number
            $activity = [
                'type' => 'contract_created',
                'title' => 'تم إنشاء العقد',
                'title_en' => 'Contract Created',
                'description' => 'تم إنشاء عقد ' . ($contract->contract_type === 'selling' ? 'البيع' : 'الإيجار') . ' رقم ' . $contractNumber,
                'description_en' => 'Contract #' . $contractNumber . ' created',
                'date' => $contract->created_at->format('Y-m-d H:i:s'),
                'contract_id' => $contract->id,
                'contract_number' => $contractNumber,
            ];
            
            // aziz: Add context and enhanced contract details 🔥
            $activity['context'] = [
                'explanation' => 'Your contract is now pending admin approval',
                'explanation_ar' => 'عقدك الآن قيد انتظار موافقة الإدارة',
                'related_contract' => [
                    'id' => $contract->id,
                    'contract_number' => $contractNumber,
                    'contract_type' => $contract->contract_type,
                    'status' => $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied'),
                    'amount' => (float)$contract->amount,
                    'display_name' => ($contract->contract_type === 'selling' ? 'Selling' : 'Rental') . ' Contract #' . $contractNumber,
                    'display_name_ar' => ($contract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار') . ' رقم ' . $contractNumber,
                ],
                'next_steps' => [
                    'Wait for admin approval (24-48 hours)',
                    'You\'ll be notified when approved',
                ],
                'next_steps_ar' => [
                    'انتظر موافقة الإدارة (24-48 ساعة)',
                    'سيتم إشعارك عند الموافقة',
                ],
            ];
            
            $recentActivity[] = $activity;
        }
        
        // Add payment activities
        foreach ($payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)
            ->sortByDesc('received_at')
            ->take(5) as $payment) {
            $activity = [
                'type' => 'payment_received',
                'title' => 'تم استلام الدفعة',
                'title_en' => 'Payment Received',
                'description' => 'تم استلام دفعة بقيمة ' . $payment->amount . ' ريال',
                'description_en' => 'Received payment of ' . $payment->amount . ' SAR',
                'date' => $payment->received_at ? $payment->received_at->format('Y-m-d H:i:s') : $payment->created_at->format('Y-m-d H:i:s'),
                'contract_id' => $payment->contract_id,
            ];
            
            // aziz: Add context for payment activity 🔥
            $contract = $payment->contract;
            if ($contract) {
                $contractNumber = $contract->contract_number ?? $contract->id;
                $activity['context'] = [
                    'explanation' => 'Your monthly payment has been received and processed',
                    'explanation_ar' => 'تم استلام ومعالجة دفعتك الشهرية',
                    'related_contract' => [
                        'id' => $contract->id,
                        'contract_number' => $contractNumber,
                        'contract_type' => $contract->contract_type,
                        'display_name' => ($contract->contract_type === 'selling' ? 'Selling' : 'Rental') . ' Contract #' . $contractNumber,
                        'display_name_ar' => ($contract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار') . ' رقم ' . $contractNumber,
                    ],
                    'next_steps' => [
                        'Payment has been processed',
                        'Next payment will be due on the scheduled date',
                    ],
                    'next_steps_ar' => [
                        'تم معالجة الدفعة',
                        'ستكون الدفعة التالية مستحقة في التاريخ المحدد',
                    ],
                ];
            }
            
            $recentActivity[] = $activity;
        }
        
        // Sort by date and take last 7
        usort($recentActivity, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        $recentActivity = array_slice($recentActivity, 0, 7);

        // Next payment
        $nextPayment = $payments->where('status', PortalLogisticePayment::STATUS_PENDING)
            ->sortBy('due_date')
            ->first();

        // Build response data - ensure variables are always set with messages
        $finalProfileStatus = $profileCompletionStatus ?? [
            'is_complete' => !$hasContracts,
            'required_documents' => [],
            'missing_documents' => $hasContracts ? ['iban_doc', 'national_address_doc'] : [],
            'message' => null,
            'message_ar' => null,
            'message_en' => null,
        ];
        
        // Ensure messages are set if profile is incomplete
        if (!$finalProfileStatus['is_complete'] && !empty($finalProfileStatus['missing_documents'])) {
            $missingCount = count($finalProfileStatus['missing_documents']);
            if ($missingCount === 2) {
                $finalProfileStatus['message'] = 'يرجى رفع مستند الآيبان ومستند العنوان الوطني لإكمال ملفك الشخصي';
                $finalProfileStatus['message_ar'] = 'يرجى رفع مستند الآيبان ومستند العنوان الوطني لإكمال ملفك الشخصي';
                $finalProfileStatus['message_en'] = 'Please upload IBAN document and National Address document to complete your profile';
            } elseif (in_array('iban_doc', $finalProfileStatus['missing_documents'])) {
                $finalProfileStatus['message'] = 'يرجى رفع مستند الآيبان لإكمال ملفك الشخصي';
                $finalProfileStatus['message_ar'] = 'يرجى رفع مستند الآيبان لإكمال ملفك الشخصي';
                $finalProfileStatus['message_en'] = 'Please upload IBAN document to complete your profile';
            } elseif (in_array('national_address_doc', $finalProfileStatus['missing_documents'])) {
                $finalProfileStatus['message'] = 'يرجى رفع مستند العنوان الوطني لإكمال ملفك الشخصي';
                $finalProfileStatus['message_ar'] = 'يرجى رفع مستند العنوان الوطني لإكمال ملفك الشخصي';
                $finalProfileStatus['message_en'] = 'Please upload National Address document to complete your profile';
            }
        }
        
        $finalWireStatus = $wireReceiptStatus ?? [
            'has_pending_receipts' => false,
            'pending_count' => 0,
            'uploaded_count' => 0,
            'max_pending_reached' => false,
            'can_create_new_contract' => true,
            'pending_contracts' => [],
            'requires_wire_transfer' => false,
            'message' => null,
            'message_ar' => null,
            'message_en' => null,
        ];
        
        // Ensure wire receipt message is set if contract creation is blocked
        if (!$finalWireStatus['can_create_new_contract'] && empty($finalWireStatus['message'])) {
            $finalWireStatus['message'] = 'يرجى رفع إيصال السداد لعقد واحد على الأقل قبل إنشاء عقد جديد';
            $finalWireStatus['message_ar'] = 'يرجى رفع إيصال السداد لعقد واحد على الأقل قبل إنشاء عقد جديد';
            $finalWireStatus['message_en'] = 'Please upload receipt for at least one contract before creating a new contract';
        }
        
        $responseData = [
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'is_active' => $user->is_active,
            ],
            'quick_stats' => [
                'total_contracts' => $totalContracts,
                'active_contracts' => $activeContracts,
                'pending_contracts' => $pendingContracts,
                'total_earned' => (float)$totalReceived,
                // aziz: Enhanced stats with breakdown and explanations 🔥
                'total_invested' => (float)$totalInvested,
                'total_invested_breakdown' => [
                    'selling_contracts' => (float)$contracts->where('contract_type', 'selling')
                        ->where('status', PortalLogistice::STATUS_APPROVED)
                        ->sum('amount'),
                    'rental_contracts' => (float)$contracts->where('contract_type', 'rental')
                        ->where('status', PortalLogistice::STATUS_APPROVED)
                        ->sum('amount'),
                    'explanation' => 'Total amount from approved selling contracts',
                    'explanation_ar' => 'إجمالي المبلغ من عقود البيع المعتمدة',
                    'contracts_count' => $contracts->where('contract_type', 'selling')
                        ->where('status', PortalLogistice::STATUS_APPROVED)
                        ->count(),
                ],
            ],
            'profile_completion_status' => $finalProfileStatus,
            'wire_receipt_status' => $finalWireStatus,
            'pending_actions' => $this->enhancePendingActions($pendingActions),
            'recent_activity' => $recentActivity,
            'next_payment' => $nextPayment ? [
                'contract_id' => $nextPayment->contract_id,
                'amount' => (float)$nextPayment->amount,
                'due_date' => $nextPayment->due_date->format('Y-m-d'),
                'days_remaining' => max(0, now()->diffInDays($nextPayment->due_date, false)),
            ] : null,
            'contract_status_overview' => [
                'approved' => $contracts->where('status', PortalLogistice::STATUS_APPROVED)->count(),
                'pending' => $contracts->where('status', PortalLogistice::STATUS_PENDING)->count(),
                'denied' => $contracts->where('status', PortalLogistice::STATUS_DENIED)->count(),
            ],
        ];

        return $responseData;
    }

    /**
     * Enhance pending actions with context fields
     * aziz: Adds context_summary, quick_action, and enhanced contract details 🔥
     */
    private function enhancePendingActions($pendingActions)
    {
        return array_map(function ($action) {
            // Add context fields using NotificationContextService
            $action['context_summary'] = $this->contextService->generateContextSummary($action, 'en');
            $action['context_summary_ar'] = $this->contextService->generateContextSummary($action, 'ar');
            
            // Add quick action configuration
            $action['quick_action'] = [
                'type' => $action['type'],
                'button_text' => $this->contextService->getQuickActionButtonText($action, 'en'),
                'button_text_ar' => $this->contextService->getQuickActionButtonText($action, 'ar'),
                'icon' => $this->contextService->getVisualConfig($action)['icon'],
                'direct_url' => $action['action_url'],
                'estimated_time' => $this->contextService->getVisualConfig($action)['estimated_time_minutes'],
            ];

            // Enhance contract details if present
            if (isset($action['contract_id']) && isset($action['contract_number'])) {
                // Contract details are already in the action, but we can enhance them
                // The contract details are minimal in pending_actions, so we keep them as is
                // Full contract details should come from the contracts endpoint
            }

            return $action;
        }, $pendingActions);
    }
}
