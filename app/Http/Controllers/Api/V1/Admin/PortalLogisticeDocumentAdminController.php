<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalLogisticeDocument;
use App\Models\PortalLogisticeUser;
use App\Models\PortalLogistice;
use App\Models\PortalLogisticePayment;
use App\Models\PortalLogisticeNotification;
use App\Mail\PortalLogisticeNotificationMail;
use App\Services\PortalLogistice\ContractorInfoPdfService;
use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PortalLogisticeDocumentAdminController extends Controller
{
    /**
     * List All Documents for Admin Review
     * GET /portallogistice/admin/documents
     */
    public function listDocuments(Request $request)
    {
        $status = $request->query('status'); // Only filter if explicitly provided
        $type = $request->query('type');
        $contractId = $request->query('contract_id');
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 20);

        $query = PortalLogisticeDocument::with(['user', 'contract']);

        if ($status) {
            $query->where('status', $status);
        }

        if ($type) {
            $query->where('type', $type);
        }

        if ($contractId) {
            $query->where('contract_id', $contractId);
        }

        $total = $query->count();
        $documents = $query->orderBy('uploaded_at', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        // Summary counts
        $pendingCount = PortalLogisticeDocument::where('status', PortalLogisticeDocument::STATUS_PENDING)->count();
        $approvedCount = PortalLogisticeDocument::where('status', PortalLogisticeDocument::STATUS_APPROVED)->count();
        $rejectedCount = PortalLogisticeDocument::where('status', PortalLogisticeDocument::STATUS_REJECTED)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'documents' => $documents->map(function ($doc) {
                    return [
                        'id' => $doc->id,
                        'user_id' => $doc->user_id,
                        'national_id' => $doc->national_id,
                        'type' => $doc->type,
                        'contract_id' => $doc->contract_id,
                        'file_name' => $doc->file_name,
                        'file_size' => $doc->file_size,
                        'status' => $doc->status,
                        'uploaded_at' => $doc->uploaded_at ? $doc->uploaded_at->format('Y-m-d H:i:s') : null,
                        'file_url' => $doc->file_url,
                        'user' => $doc->user ? [
                            'id' => $doc->user->id,
                            'national_id' => $doc->user->national_id,
                            'first_name' => $doc->user->first_name,
                            'family_name' => $doc->user->family_name,
                            'email' => $doc->user->email,
                            'phone' => $doc->user->phone,
                        ] : null,
                        'contract' => $doc->contract ? [
                            'id' => $doc->contract->id,
                            'contract_type' => $doc->contract->contract_type,
                            'amount' => $doc->contract->amount,
                            'status' => $doc->contract->status,
                            'approved_at' => $doc->contract->approved_at ? $doc->contract->approved_at->format('Y-m-d H:i:s') : null,
                        ] : null,
                    ];
                }),
                'pagination' => [
                    'current_page' => (int)$page,
                    'per_page' => (int)$perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage),
                ],
                'summary' => [
                    'pending_count' => $pendingCount,
                    'approved_count' => $approvedCount,
                    'rejected_count' => $rejectedCount,
                ]
            ]
        ], 200);
    }

    /**
     * Approve Document
     * PUT /portallogistice/admin/documents/{id}/approve
     */
    public function approveDocument(Request $request, $id)
    {
        $admin = $request->user(); // Admin from PortalLogisticsAdminAuth middleware

        $validator = Validator::make($request->all(), [
            'send_email' => 'boolean',
            'override_extracted_data' => 'nullable|array',
            'override_extracted_data.iban' => 'nullable|string',
            'override_extracted_data.bank_name' => 'nullable|string',
            'override_extracted_data.city' => 'nullable|string',
            'override_extracted_data.district' => 'nullable|string',
            'override_extracted_data.street' => 'nullable|string',
            'override_extracted_data.postal_code' => 'nullable|string',
            'override_extracted_data.building_number' => 'nullable|string',
            'override_extracted_data.account_number' => 'nullable|string',
            'override_extracted_data.full_name' => 'nullable|string',
        ], [
            'send_email.boolean' => 'حقل إرسال البريد الإلكتروني يجب أن يكون true أو false',
            'override_extracted_data.array' => 'بيانات التجاوز يجب أن تكون مصفوفة',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $document = PortalLogisticeDocument::with(['user', 'contract'])->find($id);

        if (!$document) {
            return response()->json([
                'success' => false,
                'message' => 'المستند غير موجود',
                'message_en' => 'Document not found'
            ], 404);
        }

        if ($document->status === PortalLogisticeDocument::STATUS_APPROVED) {
            return response()->json([
                'success' => false,
                'message' => 'المستند معتمد بالفعل',
                'message_en' => 'Document is already approved'
            ], 422);
        }

        try {
            // Get extracted data
            $extractedData = json_decode($document->extracted_data, true) ?? [];
            
            // Use admin override data if provided, otherwise use extracted data
            $dataToUse = $request->has('override_extracted_data') && $request->override_extracted_data
                ? array_merge($extractedData, $request->override_extracted_data)
                : $extractedData;
            
            // Update extracted_data if admin overrode any fields
            if ($request->has('override_extracted_data') && $request->override_extracted_data) {
                $document->extracted_data = json_encode($dataToUse);
            }
            
            // Update document status
            $document->status = PortalLogisticeDocument::STATUS_APPROVED;
            $document->reviewed_at = now();
            $document->reviewer_id = $admin->id;
            $document->rejection_reason = null;
            $document->save();

            // Update user profile with final data (from extracted, user-approved, or admin-overridden)
            $user = $document->user;
            $updatedFields = [];
            
            if ($document->type === PortalLogisticeDocument::TYPE_IBAN_DOC) {
                // Update IBAN fields
                if (isset($dataToUse['iban']) && $dataToUse['iban']) {
                    $user->iban = $dataToUse['iban'];
                    $updatedFields[] = 'iban';
                }
                if (isset($dataToUse['bank_name']) && $dataToUse['bank_name']) {
                    $user->bank_name = $dataToUse['bank_name'];
                    $updatedFields[] = 'bank_name';
                }
                if (isset($dataToUse['account_number']) && $dataToUse['account_number']) {
                    // Account number might be stored separately if needed
                    $updatedFields[] = 'account_number';
                }
                
                // Update document path
                PortalLogisticeUser::where('id', $document->user_id)
                    ->update(['iban_document_path' => $document->file_path]);
                    
            } elseif ($document->type === PortalLogisticeDocument::TYPE_NATIONAL_ADDRESS_DOC) {
                // Update address fields
                if (isset($dataToUse['city']) && $dataToUse['city']) {
                    $user->city = $dataToUse['city'];
                    $updatedFields[] = 'city';
                }
                if (isset($dataToUse['district']) && $dataToUse['district']) {
                    $user->district = $dataToUse['district'];
                    $updatedFields[] = 'district';
                }
                if (isset($dataToUse['street']) && $dataToUse['street']) {
                    $user->street = $dataToUse['street'];
                    $updatedFields[] = 'street';
                }
                if (isset($dataToUse['postal_code']) && $dataToUse['postal_code']) {
                    $user->postal_code = $dataToUse['postal_code'];
                    $updatedFields[] = 'postal_code';
                }
                if (isset($dataToUse['building_number']) && $dataToUse['building_number']) {
                    $user->building_number = $dataToUse['building_number'];
                    $updatedFields[] = 'building_number';
                }
                
                // Update document path
                PortalLogisticeUser::where('id', $document->user_id)
                    ->update(['national_address_document_path' => $document->file_path]);
            }
            
            // Save user if any fields were updated
            if (!empty($updatedFields) && $user) {
                $user->save();
                \Log::info('User profile updated by admin during document approval', [
                    'user_id' => $user->id,
                    'document_id' => $document->id,
                    'updated_fields' => $updatedFields,
                    'admin_id' => $admin->id
                ]);
            }
            
            if ($document->type === PortalLogisticeDocument::TYPE_RECEIPT) {
                // Update selling contract receipt status
                $sellingContract = PortalLogistice::where('id', $document->contract_id)->first();
                
                if ($sellingContract) {
                    $sellingContract->update([
                        'payment_receipt_path' => $document->file_path,
                        'receipt_upload_status' => 'uploaded', // Mark as uploaded (admin approved)
                        'receipt_uploaded_at' => now(),
                    ]);

                    // CRITICAL: If this selling contract has a linked rental contract,
                    // start the 65-day period and generate payment schedule NOW
                    if ($sellingContract->linked_rental_contract_id) {
                        $rentalContract = PortalLogistice::where('id', $sellingContract->linked_rental_contract_id)->first();
                        
                        if ($rentalContract && !$rentalContract->contract_starts_at) {
                            // Delete the initial "waiting" payment record (month_number = 0)
                            PortalLogisticePayment::where('contract_id', $rentalContract->id)
                                ->where('month_number', 0)
                                ->delete();
                            
                            // Set contract_starts_at = NOW (receipt approved) + 65 days
                            $rentalContract->contract_starts_at = now()->addDays(65);
                            
                            // Get rental price from contract settings
                            $contractSettings = \App\Models\PortalLogisticeContractSettings::getSettings();
                            $monthlyRentalPrice = $contractSettings->rental_price;
                            
                            // Generate 12 payment records (12 months × configured rental price)
                            // First payment: 65 days from approval
                            // Subsequent payments: 30 days from previous payment date
                            $payments = [];
                            $firstPaymentDate = now()->addDays(65);
                            $currentPaymentDate = $firstPaymentDate;
                            
                            for ($month = 1; $month <= 12; $month++) {
                                if ($month === 1) {
                                    $dueDate = $firstPaymentDate;
                                } else {
                                    // Each subsequent payment is 30 days from previous
                                    $currentPaymentDate = $currentPaymentDate->copy()->addDays(30);
                                    $dueDate = $currentPaymentDate;
                                }
                                
                                PortalLogisticePayment::create([
                                    'contract_id' => $rentalContract->id,
                                    'user_id' => $rentalContract->user_id,
                                    'national_id' => $rentalContract->national_id,
                                    'amount' => $monthlyRentalPrice,
                                    'month_number' => $month,
                                    'due_date' => $dueDate->format('Y-m-d'),
                                    'status' => PortalLogisticePayment::STATUS_PENDING,
                                ]);
                                
                                $payments[] = [
                                    'month' => $month,
                                    'amount' => $monthlyRentalPrice,
                                    'due_date' => $dueDate->format('Y-m-d'),
                                    'status' => 'pending',
                                ];
                            }
                            
                            // Cache payment schedule in JSON field
                            $rentalContract->payment_schedule = $payments;
                            $rentalContract->save();
                            
                            // Create notification for user about payment schedule
                            PortalLogisticeNotification::create([
                                'user_id' => $rentalContract->user_id,
                                'national_id' => $rentalContract->national_id,
                                'type' => PortalLogisticeNotification::TYPE_PAYMENT_RECEIVED,
                                'title' => 'تم بدء جدول الدفعات',
                                'title_en' => 'Payment Schedule Started',
                                'description' => 'تم اعتماد إيصال السداد وبدء جدول الدفعات الشهرية للعقد رقم ' . $rentalContract->id,
                                'description_en' => 'Receipt approved and monthly payment schedule started for contract #' . $rentalContract->id,
                                'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
                                'status' => PortalLogisticeNotification::STATUS_PENDING,
                                'action_url' => '/dashboard/payments',
                                'related_contract_id' => $rentalContract->id,
                            ]);
                        }
                    }
                }
            }

            // Invalidate overview cache for this user
            Cache::forget("portal_overview_user_{$document->user_id}");

            // Generate contractor info PDF if contract is approved and both documents are now approved
            // This handles the case where documents are approved AFTER contract approval
            if (in_array($document->type, [PortalLogisticeDocument::TYPE_IBAN_DOC, PortalLogisticeDocument::TYPE_NATIONAL_ADDRESS_DOC])) {
                $user = $document->user;
                if ($user) {
                    // Check if user has an approved contract
                    $hasApprovedContract = PortalLogistice::where('user_id', $user->id)
                        ->where('status', PortalLogistice::STATUS_APPROVED)
                        ->exists();
                    
                    if ($hasApprovedContract) {
                        // Check if both documents are now approved
                        $ibanApproved = PortalLogisticeDocument::where('user_id', $user->id)
                            ->where('type', PortalLogisticeDocument::TYPE_IBAN_DOC)
                            ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                            ->exists();
                            
                        $nationalAddressApproved = PortalLogisticeDocument::where('user_id', $user->id)
                            ->where('type', PortalLogisticeDocument::TYPE_NATIONAL_ADDRESS_DOC)
                            ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                            ->exists();
                        
                        // Generate PDF if both documents are approved and contract is approved
                        if ($ibanApproved && $nationalAddressApproved && !$user->contractor_info_pdf_path) {
                            try {
                                $pdfService = new ContractorInfoPdfService();
                                $pdfPath = $pdfService->generatePdf($user);
                                
                                if ($pdfPath) {
                                    \Log::info('Contractor info PDF generated after document approval', [
                                        'user_id' => $user->id,
                                        'document_id' => $document->id,
                                        'document_type' => $document->type,
                                        'pdf_path' => $pdfPath
                                    ]);
                                }
                            } catch (\Exception $e) {
                                \Log::error('Failed to generate contractor info PDF after document approval', [
                                    'user_id' => $user->id,
                                    'document_id' => $document->id,
                                    'error' => $e->getMessage()
                                ]);
                                // Don't fail the approval if PDF generation fails
                            }
                        }
                    }
                }
            }

            // CRITICAL: If this is a receipt, mark the upload_receipt notification as completed
            if ($document->type === PortalLogisticeDocument::TYPE_RECEIPT && $document->contract_id) {
                $uploadReceiptNotification = PortalLogisticeNotification::where('user_id', $document->user_id)
                    ->where('type', PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT)
                    ->where('related_contract_id', $document->contract_id)
                    ->where('status', PortalLogisticeNotification::STATUS_PENDING)
                    ->first();

                if ($uploadReceiptNotification) {
                    $uploadReceiptNotification->status = PortalLogisticeNotification::STATUS_COMPLETED;
                    $uploadReceiptNotification->completed_at = now();
                    $uploadReceiptNotification->save();
                    
                    \Log::info('Marked upload_receipt notification as completed', [
                        'notification_id' => $uploadReceiptNotification->id,
                        'document_id' => $document->id,
                        'contract_id' => $document->contract_id,
                        'user_id' => $document->user_id,
                    ]);
                }
            }

            // Create notification for user
            $typeNames = [
                PortalLogisticeDocument::TYPE_IBAN_DOC => 'مستند الآيبان',
                PortalLogisticeDocument::TYPE_NATIONAL_ADDRESS_DOC => 'مستند العنوان الوطني',
                PortalLogisticeDocument::TYPE_RECEIPT => 'إيصال السداد',
            ];

            $approvalNotification = PortalLogisticeNotification::create([
                'user_id' => $document->user_id,
                'national_id' => $document->national_id,
                'type' => PortalLogisticeNotification::TYPE_DOCUMENT_APPROVED,
                'title' => 'تم اعتماد المستند',
                'title_en' => 'Document Approved',
                'description' => 'تم اعتماد ' . ($typeNames[$document->type] ?? 'المستند') . ' بنجاح',
                'description_en' => ($typeNames[$document->type] ?? 'Document') . ' has been approved successfully',
                'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
                'status' => PortalLogisticeNotification::STATUS_PENDING,
                'action_url' => $document->type === 'receipt' 
                    ? '/dashboard/tasks?action=upload_receipt&contract_id=' . $document->contract_id
                    : '/dashboard/profile',
                'related_contract_id' => $document->contract_id,
            ]);

            // Send email notification (if admin chose to send)
            $sendEmail = $request->has('send_email') ? (bool)$request->send_email : true; // Default to true if not specified
            if ($sendEmail) {
                try {
                    $user = $document->user;
                    if ($user && $user->email) {
                        Mail::to($user->email)->send(new PortalLogisticeNotificationMail($approvalNotification));
                    }
                } catch (\Exception $e) {
                    \Log::error('Failed to send document approval notification email', [
                        'notification_id' => $approvalNotification->id,
                        'user_id' => $document->user_id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'document_id' => $document->id,
                    'status' => $document->status,
                    'reviewed_at' => $document->reviewed_at->format('Y-m-d H:i:s'),
                    'reviewer_id' => $document->reviewer_id,
                    'updated_fields' => $updatedFields ?? [],
                    'user_decision' => $extractedData['user_decision'] ?? null,
                ],
                'message' => 'تم اعتماد المستند بنجاح' . (!empty($updatedFields) ? ' وتم تحديث بيانات المستخدم' : ''),
                'message_en' => 'Document approved successfully' . (!empty($updatedFields) ? ' and user profile updated' : '')
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Document approval error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء اعتماد المستند',
                'message_en' => 'An error occurred while approving the document'
            ], 500);
        }
    }

    /**
     * Reject Document
     * PUT /portallogistice/admin/documents/{id}/reject
     */
    public function rejectDocument(Request $request, $id)
    {
        $admin = $request->user();

        // Debug: Log incoming request data
        \Log::debug('Document rejection request', [
            'id' => $id,
            'method' => $request->method(),
            'content_type' => $request->header('Content-Type'),
            'all_data' => $request->all(),
            'json_data' => $request->json()->all(),
            'raw_content' => $request->getContent(),
        ]);

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:1000',
            'send_email' => 'boolean',
        ], [
            'rejection_reason.required' => 'سبب الرفض مطلوب',
            'rejection_reason.string' => 'سبب الرفض يجب أن يكون نصاً',
            'rejection_reason.max' => 'سبب الرفض يجب أن يكون أقل من 1000 حرف',
            'send_email.boolean' => 'حقل إرسال البريد الإلكتروني يجب أن يكون true أو false',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $document = PortalLogisticeDocument::with(['user', 'contract'])->find($id);

        if (!$document) {
            return response()->json([
                'success' => false,
                'message' => 'المستند غير موجود',
                'message_en' => 'Document not found'
            ], 404);
        }

        if ($document->status === PortalLogisticeDocument::STATUS_REJECTED) {
            return response()->json([
                'success' => false,
                'message' => 'المستند مرفوض بالفعل',
                'message_en' => 'Document is already rejected'
            ], 422);
        }

        try {
            // Update document status
            $document->status = PortalLogisticeDocument::STATUS_REJECTED;
            $document->reviewed_at = now();
            $document->reviewer_id = $admin->id;
            $document->rejection_reason = $request->rejection_reason;
            $document->save();

            // Invalidate overview cache for this user
            Cache::forget("portal_overview_user_{$document->user_id}");

            // Create notification for user
            $typeNames = [
                PortalLogisticeDocument::TYPE_IBAN_DOC => 'مستند الآيبان',
                PortalLogisticeDocument::TYPE_NATIONAL_ADDRESS_DOC => 'مستند العنوان الوطني',
                PortalLogisticeDocument::TYPE_RECEIPT => 'إيصال السداد',
            ];

            $rejectionNotification = PortalLogisticeNotification::create([
                'user_id' => $document->user_id,
                'national_id' => $document->national_id,
                'type' => PortalLogisticeNotification::TYPE_DOCUMENT_REJECTED,
                'title' => 'تم رفض المستند',
                'title_en' => 'Document Rejected',
                'description' => $request->rejection_reason,
                'description_en' => $request->rejection_reason, // You can add translation later
                'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
                'status' => PortalLogisticeNotification::STATUS_PENDING,
                'action_url' => $document->type === 'receipt' 
                    ? '/dashboard/tasks?action=upload_receipt&contract_id=' . $document->contract_id
                    : '/dashboard/profile',
                'related_contract_id' => $document->contract_id,
            ]);

            // Send email notification (if admin chose to send)
            $sendEmail = $request->has('send_email') ? (bool)$request->send_email : true; // Default to true if not specified
            if ($sendEmail) {
                try {
                    $user = $document->user;
                    if ($user && $user->email) {
                        Mail::to($user->email)->send(new PortalLogisticeNotificationMail($rejectionNotification));
                    }
                } catch (\Exception $e) {
                    \Log::error('Failed to send document rejection notification email', [
                        'notification_id' => $rejectionNotification->id,
                        'user_id' => $document->user_id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            // Send push notification to user's device
            try {
                $user = $document->user;
                if ($user && $user->fcm_token) {
                    $notificationData = [
                        'title' => $rejectionNotification->title,
                        'description' => $rejectionNotification->description,
                        'image' => 'https://shellafood.com/public/assets/admin/img/logo.png',
                        'type' => 'portal_logistics_notification',
                        'notification_id' => (string)$rejectionNotification->id,
                        'action_url' => $rejectionNotification->action_url,
                        'related_contract_id' => $rejectionNotification->related_contract_id ? (string)$rejectionNotification->related_contract_id : '',
                    ];
                    
                    Helpers::send_push_notif_to_device(
                        $user->fcm_token,
                        $notificationData,
                        $rejectionNotification->action_url
                    );
                    
                    \Log::info('Push notification sent for document rejection', [
                        'notification_id' => $rejectionNotification->id,
                        'user_id' => $user->id,
                        'document_id' => $document->id,
                    ]);
                } else {
                    \Log::warning('Cannot send push notification - user has no FCM token', [
                        'user_id' => $user->id ?? 'unknown',
                        'document_id' => $document->id,
                    ]);
                }
            } catch (\Exception $e) {
                \Log::error('Failed to send document rejection push notification', [
                    'notification_id' => $rejectionNotification->id,
                    'user_id' => $document->user_id,
                    'error' => $e->getMessage()
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'document_id' => $document->id,
                    'status' => $document->status,
                    'reviewed_at' => $document->reviewed_at->format('Y-m-d H:i:s'),
                    'reviewer_id' => $document->reviewer_id,
                    'rejection_reason' => $document->rejection_reason,
                ],
                'message' => 'تم رفض المستند',
                'message_en' => 'Document rejected'
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Document rejection error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء رفض المستند',
                'message_en' => 'An error occurred while rejecting the document'
            ], 500);
        }
    }
}
