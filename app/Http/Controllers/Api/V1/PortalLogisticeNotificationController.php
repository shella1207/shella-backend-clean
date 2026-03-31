<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PortalLogisticeNotification;
use App\Models\PortalLogistice;
use App\Models\PortalLogisticeDocument;
use App\Models\PortalLogisticePayment;
use App\Services\PortalLogistice\NotificationContextService;
use Illuminate\Http\Request;

class PortalLogisticeNotificationController extends Controller
{
    private $contextService;

    /**
     * Constructor - Inject NotificationContextService
     * aziz: Added context service for generating context summaries and help text 🔥
     */
    public function __construct(NotificationContextService $contextService)
    {
        $this->contextService = $contextService;
    }
    /**
     * Get All Notifications
     * GET /portallogistice/notifications
     * 
     * Returns both stored notifications AND dynamically generated tasks
     * based on actual contract/document/payment state
     */
    public function getAllNotifications(Request $request)
    {
        $user = $request->user();

        $status = $request->query('status');
        $type = $request->query('type');
        $read = $request->query('read'); // true or false
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 20);
        // aziz: Add search and grouping parameters 🔥
        $search = $request->query('search');
        $groupBy = $request->query('group_by'); // type, date, priority

        // Get stored notifications
        $query = PortalLogisticeNotification::where('user_id', $user->id)
            ->with('relatedContract');

        if ($status) {
            $query->where('status', $status);
        }

        if ($type) {
            $query->where('type', $type);
        }

        if ($read === 'true') {
            $query->whereNotNull('read_at');
        } elseif ($read === 'false') {
            $query->whereNull('read_at');
        }

        $storedNotifications = $query->orderBy('created_at', 'desc')->get();

        // Generate dynamic tasks based on actual state
        $dynamicTasks = $this->generateDynamicTasks($user, $status);

        // Merge stored notifications and dynamic tasks
        $allTasks = $storedNotifications->map(function ($notification) {
            return $this->formatNotification($notification);
        })->merge($dynamicTasks);

        // Apply filters to merged results
        $filteredTasks = $allTasks->filter(function ($task) use ($status, $type, $read, $user) {
            if ($status && $task['status'] !== $status) {
                return false;
            }
            if ($type && $task['type'] !== $type) {
                return false;
            }
            if ($read === 'true' && !$task['read_at']) {
                return false;
            }
            if ($read === 'false' && $task['read_at']) {
                return false;
            }
            
            // CRITICAL: Filter out upload_receipt tasks if receipt is already approved
            // This is a fallback in case notification wasn't marked as completed
            if ($task['type'] === PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT) {
                $contractId = $task['related_contract']['id'] ?? $task['contract_id'] ?? null;
                if ($contractId) {
                    $approvedReceipt = PortalLogisticeDocument::where('user_id', $user->id)
                        ->where('type', PortalLogisticeDocument::TYPE_RECEIPT)
                        ->where('contract_id', $contractId)
                        ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                        ->first();
                    
                    // Exclude this task if receipt is approved
                    if ($approvedReceipt) {
                        return false;
                    }
                }
            }
            
            return true;
        });

        // aziz: Apply search filter if provided 💀
        if ($search) {
            $filteredTasks = $filteredTasks->filter(function ($task) use ($search) {
                $searchLower = mb_strtolower($search);
                return strpos(mb_strtolower($task['title'] ?? ''), $searchLower) !== false ||
                       strpos(mb_strtolower($task['title_en'] ?? ''), $searchLower) !== false ||
                       strpos(mb_strtolower($task['description'] ?? ''), $searchLower) !== false ||
                       strpos(mb_strtolower($task['description_en'] ?? ''), $searchLower) !== false;
            });
        }
        
        // Sort by created_at desc (or deadline for urgent tasks)
        $sortedTasks = $filteredTasks->sortByDesc(function ($task) {
            // Prioritize urgent tasks with deadlines
            if ($task['priority'] === 'urgent' && $task['deadline']) {
                return $task['deadline'];
            }
            return $task['created_at'] ?? '1970-01-01';
        })->values();
        
        // aziz: Group notifications if requested 🔥
        $groupedTasks = null;
        if ($groupBy) {
            $groupedTasks = $this->groupNotifications($sortedTasks, $groupBy);
        }

        // Paginate
        $total = $sortedTasks->count();
        $paginatedTasks = $sortedTasks->slice(($page - 1) * $perPage, $perPage)->values();

        // Calculate summary counts (including dynamic tasks)
        $unreadCount = $sortedTasks->where('read_at', null)->count();
        $urgentCount = $sortedTasks->where('priority', 'urgent')->where('read_at', null)->count();
        $pendingCount = $sortedTasks->where('status', 'pending')->count();
        $withDeadlineCount = $sortedTasks->where('deadline', '!=', null)->where('status', 'pending')->count();

        $responseData = [
            'notifications' => $paginatedTasks,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$perPage,
                'total' => $total,
                'total_pages' => ceil($total / $perPage),
            ],
            'summary' => [
                'unread_count' => $unreadCount,
                'urgent_count' => $urgentCount,
                'pending_count' => $pendingCount,
                'with_deadline_count' => $withDeadlineCount,
            ]
        ];
        
        // aziz: Add grouped notifications if requested 🔥
        if ($groupedTasks) {
            $responseData['grouped'] = $groupedTasks;
        }
        
        return response()->json([
            'success' => true,
            'data' => $responseData,
        ], 200);
    }
    
    /**
     * Group notifications by type, date, or priority
     * aziz: Groups notifications for better organization 💀
     */
    private function groupNotifications($tasks, $groupBy)
    {
        if ($groupBy === 'type') {
            return $tasks->groupBy('type')->map(function ($group) {
                return [
                    'type' => $group->first()['type'],
                    'count' => $group->count(),
                    'notifications' => $group->values()->toArray(),
                ];
            })->values()->toArray();
        } elseif ($groupBy === 'date') {
            return $tasks->groupBy(function ($task) {
                return \Carbon\Carbon::parse($task['created_at'])->format('Y-m-d');
            })->map(function ($group, $date) {
                return [
                    'date' => $date,
                    'count' => $group->count(),
                    'notifications' => $group->values()->toArray(),
                ];
            })->sortKeysDesc()->values()->toArray();
        } elseif ($groupBy === 'priority') {
            return $tasks->groupBy('priority')->map(function ($group) {
                return [
                    'priority' => $group->first()['priority'],
                    'count' => $group->count(),
                    'notifications' => $group->values()->toArray(),
                ];
            })->values()->toArray();
        }
        
        return null;
    }

    /**
     * Generate dynamic tasks based on actual contract/document/payment state
     */
    private function generateDynamicTasks($user, $statusFilter = null)
    {
        $tasks = collect();

        // Only show pending tasks if status filter is not 'completed'
        $showPending = !$statusFilter || $statusFilter !== 'completed';

        if (!$showPending) {
            return $tasks;
        }

        // 1. Check for contracts needing receipt uploads
        $contractsNeedingReceipt = PortalLogistice::where('user_id', $user->id)
            ->where('contract_type', 'selling')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->whereNull('receipt_uploaded_at')
            ->get();

        foreach ($contractsNeedingReceipt as $contract) {
            // CRITICAL: Check if receipt is already approved (even if receipt_uploaded_at is null)
            // This handles cases where receipt was approved but contract wasn't updated
            $approvedReceipt = PortalLogisticeDocument::where('user_id', $user->id)
                ->where('type', PortalLogisticeDocument::TYPE_RECEIPT)
                ->where('contract_id', $contract->id)
                ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                ->first();
            
            // Skip this contract if receipt is already approved
            if ($approvedReceipt) {
                continue;
            }
            $isOverdue = $contract->receipt_upload_deadline && $contract->receipt_upload_deadline->isPast();
            $hoursRemaining = $contract->receipt_upload_deadline 
                ? max(0, now()->diffInHours($contract->receipt_upload_deadline, false))
                : null;

            $contractNumber = $contract->contract_number ?? $contract->id;
            
            $tasks->push([
                'id' => 'dynamic_receipt_' . $contract->id,
                'type' => PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT,
                'title' => 'رفع إيصال السداد',
                'title_en' => 'Upload Payment Receipt',
                'description' => $isOverdue
                    ? 'انتهت مهلة رفع إيصال السداد للعقد رقم ' . $contractNumber . '. يرجى الرفع في أقرب وقت'
                    : ($hoursRemaining !== null 
                        ? 'يرجى رفع إيصال السداد للعقد رقم ' . $contractNumber . ' خلال ' . $hoursRemaining . ' ساعة'
                        : 'يرجى رفع إيصال السداد للعقد رقم ' . $contractNumber),
                'description_en' => $isOverdue
                    ? 'Receipt upload deadline has passed for contract #' . $contractNumber . '. Please upload as soon as possible'
                    : ($hoursRemaining !== null
                        ? 'Please upload payment receipt for contract #' . $contractNumber . ' within ' . $hoursRemaining . ' hours'
                        : 'Please upload payment receipt for contract #' . $contractNumber),
                'priority' => ($hoursRemaining !== null && $hoursRemaining < 24) || $isOverdue 
                    ? PortalLogisticeNotification::PRIORITY_URGENT 
                    : PortalLogisticeNotification::PRIORITY_NORMAL,
                'deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                'deadline_remaining_hours' => $hoursRemaining,
                'status' => PortalLogisticeNotification::STATUS_PENDING,
                'action_url' => '/dashboard/tasks?action=upload_receipt&contract_id=' . $contract->id,
                'read_at' => null,
                'created_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : $contract->created_at->format('Y-m-d H:i:s'),
                'related_contract' => [
                    'id' => $contract->id,
                    'contract_type' => $contract->contract_type,
                    'amount' => (float)$contract->amount,
                    'contract_number' => $contractNumber,
                    // aziz: Enhanced contract details 💀
                    'status' => $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied'),
                    'approved_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : null,
                    'display_name' => ($contract->contract_type === 'selling' ? 'Selling' : 'Rental') . ' Contract #' . $contractNumber,
                    'display_name_ar' => ($contract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار') . ' رقم ' . $contractNumber,
                    'receipt_upload_deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                    'receipt_uploaded_at' => $contract->receipt_uploaded_at ? $contract->receipt_uploaded_at->format('Y-m-d H:i:s') : null,
                ],
                'is_dynamic' => true,
            ]);
        }

        // 2. Check for missing/rejected IBAN document (only if user has contracts)
        $hasContracts = PortalLogistice::where('user_id', $user->id)->exists();
        if ($hasContracts) {
            $ibanDoc = PortalLogisticeDocument::where('user_id', $user->id)
                ->where('type', PortalLogisticeDocument::TYPE_IBAN_DOC)
                ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                ->first();

            // Check if there's a pending document (uploaded but not reviewed yet)
            $pendingIbanDoc = PortalLogisticeDocument::where('user_id', $user->id)
                ->where('type', PortalLogisticeDocument::TYPE_IBAN_DOC)
                ->where('status', PortalLogisticeDocument::STATUS_PENDING)
                ->latest('uploaded_at')
                ->first();

            // Only show task if no approved doc AND no pending doc
            if (!$ibanDoc && !$pendingIbanDoc) {
                // Check if there's a rejected one that needs re-upload
                $rejectedIbanDoc = PortalLogisticeDocument::where('user_id', $user->id)
                    ->where('type', PortalLogisticeDocument::TYPE_IBAN_DOC)
                    ->where('status', PortalLogisticeDocument::STATUS_REJECTED)
                    ->latest('reviewed_at')
                    ->first();

                $tasks->push([
                    'id' => 'dynamic_iban_doc',
                    'type' => PortalLogisticeNotification::TYPE_UPLOAD_DOC,
                    'title' => $rejectedIbanDoc ? 'إعادة رفع مستند الآيبان' : 'رفع مستند الآيبان',
                    'title_en' => $rejectedIbanDoc ? 'Re-upload IBAN Document' : 'Upload IBAN Document',
                    'description' => $rejectedIbanDoc
                        ? 'تم رفض مستند الآيبان. يرجى إعادة الرفع: ' . ($rejectedIbanDoc->rejection_reason ?? '')
                        : 'يرجى رفع مستند الآيبان لإكمال ملفك الشخصي',
                    'description_en' => $rejectedIbanDoc
                        ? 'IBAN document was rejected. Please re-upload: ' . ($rejectedIbanDoc->rejection_reason ?? '')
                        : 'Please upload IBAN document to complete your profile',
                    'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
                    'deadline' => null,
                    'deadline_remaining_hours' => null,
                    'status' => PortalLogisticeNotification::STATUS_PENDING,
                    'action_url' => '/dashboard/profile',
                    'read_at' => null,
                    'created_at' => $rejectedIbanDoc && $rejectedIbanDoc->reviewed_at
                        ? $rejectedIbanDoc->reviewed_at->format('Y-m-d H:i:s')
                        : $user->created_at->format('Y-m-d H:i:s'),
                    'related_contract' => null,
                    'is_dynamic' => true,
                    'doc_type' => 'iban_doc',
                    'rejection_reason' => $rejectedIbanDoc ? $rejectedIbanDoc->rejection_reason : null,
                ]);
            }
        }

        // 3. Check for missing National Address document (only if user has contracts)
        if ($hasContracts) {
            $nationalAddressDoc = PortalLogisticeDocument::where('user_id', $user->id)
                ->where('type', PortalLogisticeDocument::TYPE_NATIONAL_ADDRESS_DOC)
                ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                ->first();

            // Check if there's a pending document (uploaded but not reviewed yet)
            $pendingNationalAddressDoc = PortalLogisticeDocument::where('user_id', $user->id)
                ->where('type', PortalLogisticeDocument::TYPE_NATIONAL_ADDRESS_DOC)
                ->where('status', PortalLogisticeDocument::STATUS_PENDING)
                ->latest('uploaded_at')
                ->first();

            // Only show task if no approved doc AND no pending doc
            if (!$nationalAddressDoc && !$pendingNationalAddressDoc) {
                // Check if there's a rejected one that needs re-upload
                $rejectedDoc = PortalLogisticeDocument::where('user_id', $user->id)
                    ->where('type', PortalLogisticeDocument::TYPE_NATIONAL_ADDRESS_DOC)
                    ->where('status', PortalLogisticeDocument::STATUS_REJECTED)
                    ->latest('reviewed_at')
                    ->first();

                $tasks->push([
                    'id' => 'dynamic_national_address_doc',
                    'type' => PortalLogisticeNotification::TYPE_UPLOAD_DOC,
                    'title' => $rejectedDoc ? 'إعادة رفع مستند العنوان الوطني' : 'رفع مستند العنوان الوطني',
                    'title_en' => $rejectedDoc ? 'Re-upload National Address Document' : 'Upload National Address Document',
                    'description' => $rejectedDoc 
                        ? 'تم رفض مستند العنوان الوطني. يرجى إعادة الرفع: ' . ($rejectedDoc->rejection_reason ?? '')
                        : 'يرجى رفع مستند العنوان الوطني لإكمال ملفك الشخصي',
                    'description_en' => $rejectedDoc
                        ? 'National Address document was rejected. Please re-upload: ' . ($rejectedDoc->rejection_reason ?? '')
                        : 'Please upload National Address document to complete your profile',
                    'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
                    'deadline' => null,
                    'deadline_remaining_hours' => null,
                    'status' => PortalLogisticeNotification::STATUS_PENDING,
                    'action_url' => '/dashboard/profile',
                    'read_at' => null,
                    'created_at' => $rejectedDoc && $rejectedDoc->reviewed_at 
                        ? $rejectedDoc->reviewed_at->format('Y-m-d H:i:s') 
                        : $user->created_at->format('Y-m-d H:i:s'),
                    'related_contract' => null,
                    'is_dynamic' => true,
                    'doc_type' => 'national_address_doc',
                    'rejection_reason' => $rejectedDoc ? $rejectedDoc->rejection_reason : null,
                ]);
            }
        }


        // 4. Check for orphan selling contracts (approved selling without rental)
        $orphanSelling = PortalLogistice::where('user_id', $user->id)
            ->where('contract_type', 'selling')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->whereNull('linked_rental_contract_id')
            ->first();

        if ($orphanSelling) {
            $contractNumber = $orphanSelling->contract_number ?? $orphanSelling->id;
            $tasks->push([
                'id' => 'dynamic_create_rental_' . $orphanSelling->id,
                'type' => PortalLogisticeNotification::TYPE_CREATE_RENTAL,
                'title' => 'إنشاء عقد إيجار',
                'title_en' => 'Create Rental Contract',
                'description' => 'لديك عقد بيع رقم ' . $contractNumber . ' معتمد بدون عقد إيجار مرتبط. يرجى إنشاء عقد إيجار',
                'description_en' => 'You have an approved selling contract #' . $contractNumber . ' without a linked rental contract. Please create a rental contract',
                'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
                'deadline' => null,
                'deadline_remaining_hours' => null,
                'status' => PortalLogisticeNotification::STATUS_PENDING,
                'action_url' => '/dashboard/contracts?action=create_rental&selling_id=' . $orphanSelling->id,
                'read_at' => null,
                'created_at' => $orphanSelling->approved_at ? $orphanSelling->approved_at->format('Y-m-d H:i:s') : $orphanSelling->created_at->format('Y-m-d H:i:s'),
                'related_contract' => [
                    'id' => $orphanSelling->id,
                    'contract_type' => $orphanSelling->contract_type,
                    'amount' => (float)$orphanSelling->amount,
                    'contract_number' => $contractNumber,
                    // aziz: Enhanced contract details 💀
                    'status' => $orphanSelling->status === null ? 'pending' : ($orphanSelling->status == 1 ? 'approved' : 'denied'),
                    'approved_at' => $orphanSelling->approved_at ? $orphanSelling->approved_at->format('Y-m-d H:i:s') : null,
                    'display_name' => ($orphanSelling->contract_type === 'selling' ? 'Selling' : 'Rental') . ' Contract #' . $contractNumber,
                    'receipt_upload_deadline' => $orphanSelling->receipt_upload_deadline ? $orphanSelling->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                    'receipt_uploaded_at' => $orphanSelling->receipt_uploaded_at ? $orphanSelling->receipt_uploaded_at->format('Y-m-d H:i:s') : null,
                ],
                'is_dynamic' => true,
            ]);
        }

        // 5. Check for overdue payments
        $overduePayments = PortalLogisticePayment::where('user_id', $user->id)
            ->where('status', PortalLogisticePayment::STATUS_PENDING)
            ->where('due_date', '<', now())
            ->with('contract')
            ->get();

        foreach ($overduePayments as $payment) {
            $contract = $payment->contract;
            if ($contract) {
                $contractNumber = $contract->contract_number ?? $contract->id;
                $tasks->push([
                    'id' => 'dynamic_payment_overdue_' . $payment->id,
                    'type' => PortalLogisticeNotification::TYPE_PAYMENT_OVERDUE,
                    'title' => 'دفعة متأخرة',
                    'title_en' => 'Overdue Payment',
                    'description' => 'الدفعة رقم ' . $payment->month_number . ' للعقد رقم ' . $contractNumber . ' متأخرة. المبلغ: ' . $payment->amount . ' ريال',
                    'description_en' => 'Payment #' . $payment->month_number . ' for contract #' . $contractNumber . ' is overdue. Amount: ' . $payment->amount . ' SAR',
                    'priority' => PortalLogisticeNotification::PRIORITY_URGENT,
                    'deadline' => $payment->due_date->format('Y-m-d'),
                    'deadline_remaining_hours' => 0,
                    'status' => PortalLogisticeNotification::STATUS_PENDING,
                    'action_url' => '/dashboard/payments?contract_id=' . $contract->id,
                    'read_at' => null,
                    'created_at' => $payment->due_date->format('Y-m-d H:i:s'),
                    'related_contract' => [
                        'id' => $contract->id,
                        'contract_type' => $contract->contract_type,
                        'amount' => (float)$contract->amount,
                        'contract_number' => $contractNumber,
                        // aziz: Enhanced contract details 💀
                        'status' => $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied'),
                        'approved_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : null,
                        'display_name' => ($contract->contract_type === 'selling' ? 'Selling' : 'Rental') . ' Contract #' . $contractNumber,
                    'display_name_ar' => ($contract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار') . ' رقم ' . $contractNumber,
                        'receipt_upload_deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                        'receipt_uploaded_at' => $contract->receipt_uploaded_at ? $contract->receipt_uploaded_at->format('Y-m-d H:i:s') : null,
                    ],
                    'is_dynamic' => true,
                    'payment_id' => $payment->id,
                    'payment_amount' => (float)$payment->amount,
                    'payment_month' => $payment->month_number,
                ]);
            }
        }

        // aziz: Enhance dynamic tasks with context fields 🔥
        return $tasks->map(function ($task) {
            return $this->enhanceDynamicTask($task);
        });
    }

    /**
     * Enhance dynamic task with context fields
     * aziz: Adds context_summary, help, visual, and quick_action to dynamic tasks 💀
     */
    private function enhanceDynamicTask($task)
    {
        // Add context fields using NotificationContextService
        $task['context_summary'] = $this->contextService->generateContextSummary($task, 'en');
        $task['context_summary_ar'] = $this->contextService->generateContextSummary($task, 'ar');
        $task['help'] = $this->contextService->getHelpInfo($task); // Returns bilingual help
        $task['visual'] = $this->contextService->getVisualConfig($task);
        
        // Add quick action configuration
        $task['quick_action'] = [
            'type' => $task['type'],
            'button_text' => $this->contextService->getQuickActionButtonText($task, 'en'),
            'button_text_ar' => $this->contextService->getQuickActionButtonText($task, 'ar'),
            'icon' => $this->contextService->getVisualConfig($task)['icon'],
            'direct_url' => $task['action_url'],
            'estimated_time' => $this->contextService->getVisualConfig($task)['estimated_time_minutes'],
        ];

        return $task;
    }

    /**
     * Format notification for response
     */
    /**
     * Format notification for response
     * aziz: Enhanced with context_summary, help, visual, and quick_action fields 🔥
     */
    private function formatNotification($notification)
    {
        $formatted = [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'title_en' => $notification->title_en,
            'description' => $notification->description,
            'description_en' => $notification->description_en,
            'priority' => $notification->priority,
            'deadline' => $notification->deadline ? $notification->deadline->format('Y-m-d H:i:s') : null,
            'deadline_remaining_hours' => $notification->hours_remaining,
            'status' => $notification->status,
            'action_url' => $notification->action_url,
            'read_at' => $notification->read_at ? $notification->read_at->format('Y-m-d H:i:s') : null,
            'created_at' => $notification->created_at->format('Y-m-d H:i:s'),
            'related_contract' => $notification->relatedContract ? [
                'id' => $notification->relatedContract->id,
                'contract_type' => $notification->relatedContract->contract_type,
                'amount' => (float)$notification->relatedContract->amount,
                'contract_number' => $notification->relatedContract->contract_number ?? $notification->relatedContract->id,
                // aziz: Enhanced contract details for better context 💀
                'status' => $notification->relatedContract->status === null ? 'pending' : ($notification->relatedContract->status == 1 ? 'approved' : 'denied'),
                'approved_at' => $notification->relatedContract->approved_at ? $notification->relatedContract->approved_at->format('Y-m-d H:i:s') : null,
                'display_name' => ($notification->relatedContract->contract_type === 'selling' ? 'Selling' : 'Rental') . ' Contract #' . ($notification->relatedContract->contract_number ?? $notification->relatedContract->id),
                'display_name_ar' => ($notification->relatedContract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار') . ' رقم ' . ($notification->relatedContract->contract_number ?? $notification->relatedContract->id),
                'receipt_upload_deadline' => $notification->relatedContract->receipt_upload_deadline ? $notification->relatedContract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                'receipt_uploaded_at' => $notification->relatedContract->receipt_uploaded_at ? $notification->relatedContract->receipt_uploaded_at->format('Y-m-d H:i:s') : null,
            ] : null,
            'is_dynamic' => false,
        ];

        // For document_rejected notifications, fetch the related document to get rejection_reason and doc_type
        if ($notification->type === PortalLogisticeNotification::TYPE_DOCUMENT_REJECTED) {
            // Find the rejected document for this user (most recent rejected document)
            // We can match by related_contract_id if it's a receipt, or by user_id for IBAN/National Address
            $rejectedDoc = PortalLogisticeDocument::where('user_id', $notification->user_id)
                ->where('status', PortalLogisticeDocument::STATUS_REJECTED)
                ->when($notification->related_contract_id, function ($query) use ($notification) {
                    return $query->where('contract_id', $notification->related_contract_id);
                })
                ->latest('reviewed_at')
                ->first();

            if ($rejectedDoc) {
                $formatted['rejection_reason'] = $rejectedDoc->rejection_reason;
                $formatted['doc_type'] = $rejectedDoc->type;
            } else {
                // Fallback: use description as rejection_reason if document not found
                $formatted['rejection_reason'] = $notification->description;
            }
        }

        // aziz: Add computed context fields using NotificationContextService 🔥
        $formatted['context_summary'] = $this->contextService->generateContextSummary($notification, 'en');
        $formatted['context_summary_ar'] = $this->contextService->generateContextSummary($notification, 'ar');
        $formatted['help'] = $this->contextService->getHelpInfo($notification); // Returns bilingual help
        $formatted['visual'] = $this->contextService->getVisualConfig($notification);
        
        // aziz: Add quick action configuration 💀
        $formatted['quick_action'] = [
            'type' => $notification->type,
            'button_text' => $this->contextService->getQuickActionButtonText($notification, 'en'),
            'button_text_ar' => $this->contextService->getQuickActionButtonText($notification, 'ar'),
            'icon' => $this->contextService->getVisualConfig($notification)['icon'],
            'direct_url' => $notification->action_url,
            'estimated_time' => $this->contextService->getVisualConfig($notification)['estimated_time_minutes'],
        ];

        return $formatted;
    }

    /**
     * Get Notification Count
     * GET /portallogistice/notifications/count
     */
    public function getNotificationCount(Request $request)
    {
        $user = $request->user();

        $unreadCount = PortalLogisticeNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $urgentCount = PortalLogisticeNotification::where('user_id', $user->id)
            ->where('priority', PortalLogisticeNotification::PRIORITY_URGENT)
            ->whereNull('read_at')
            ->count();

        $pendingCount = PortalLogisticeNotification::where('user_id', $user->id)
            ->where('status', PortalLogisticeNotification::STATUS_PENDING)
            ->count();

        $withDeadlineCount = PortalLogisticeNotification::where('user_id', $user->id)
            ->whereNotNull('deadline')
            ->where('status', PortalLogisticeNotification::STATUS_PENDING)
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'unread_count' => $unreadCount,
                'urgent_count' => $urgentCount,
                'pending_count' => $pendingCount,
                'with_deadline_count' => $withDeadlineCount,
                'breakdown' => [
                    'urgent' => $urgentCount,
                    'normal' => PortalLogisticeNotification::where('user_id', $user->id)
                        ->where('priority', PortalLogisticeNotification::PRIORITY_NORMAL)
                        ->whereNull('read_at')
                        ->count(),
                    'low' => PortalLogisticeNotification::where('user_id', $user->id)
                        ->where('priority', PortalLogisticeNotification::PRIORITY_LOW)
                        ->whereNull('read_at')
                        ->count(),
                ]
            ]
        ], 200);
    }

    /**
     * Mark Notification as Read
     * PUT /portallogistice/notifications/{id}/read
     */
    public function markAsRead(Request $request, $id)
    {
        $user = $request->user();

        $notification = PortalLogisticeNotification::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'الإشعار غير موجود',
                'message_en' => 'Notification not found'
            ], 404);
        }

        if ($notification->read_at) {
            return response()->json([
                'success' => false,
                'message' => 'تم قراءة الإشعار مسبقاً',
                'message_en' => 'Notification already read'
            ], 422);
        }

        $notification->read_at = now();
        $notification->save();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $notification->id,
                'read_at' => $notification->read_at->format('Y-m-d H:i:s'),
            ],
            'message' => 'تم تحديد الإشعار كمقروء',
            'message_en' => 'Notification marked as read'
        ], 200);
    }

    /**
     * Dismiss Notification
     * PUT /portallogistice/notifications/{id}/dismiss
     */
    public function dismiss(Request $request, $id)
    {
        $user = $request->user();

        $notification = PortalLogisticeNotification::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'الإشعار غير موجود',
                'message_en' => 'Notification not found'
            ], 404);
        }

        if ($notification->status === PortalLogisticeNotification::STATUS_DISMISSED) {
            return response()->json([
                'success' => false,
                'message' => 'تم رفض الإشعار مسبقاً',
                'message_en' => 'Notification already dismissed'
            ], 422);
        }

        $notification->status = PortalLogisticeNotification::STATUS_DISMISSED;
        $notification->dismissed_at = now();
        $notification->save();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $notification->id,
                'status' => $notification->status,
                'dismissed_at' => $notification->dismissed_at->format('Y-m-d H:i:s'),
            ],
            'message' => 'تم رفض الإشعار',
            'message_en' => 'Notification dismissed'
        ], 200);
    }

    /**
     * Mark Notification as Completed
     * PUT /portallogistice/notifications/{id}/complete
     */
    public function complete(Request $request, $id)
    {
        $user = $request->user();

        $notification = PortalLogisticeNotification::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'الإشعار غير موجود',
                'message_en' => 'Notification not found'
            ], 404);
        }

        if ($notification->status === PortalLogisticeNotification::STATUS_COMPLETED) {
            return response()->json([
                'success' => false,
                'message' => 'تم إكمال الإشعار مسبقاً',
                'message_en' => 'Notification already completed'
            ], 422);
        }

        $notification->status = PortalLogisticeNotification::STATUS_COMPLETED;
        $notification->completed_at = now();
        $notification->save();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $notification->id,
                'status' => $notification->status,
                'completed_at' => $notification->completed_at->format('Y-m-d H:i:s'),
            ],
            'message' => 'تم إكمال الإشعار',
            'message_en' => 'Notification completed'
        ], 200);
    }
}
