<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PortalLogisticeDocument;
use App\Models\PortalLogisticeUser;
use App\Models\PortalLogistice;
use App\Services\DocumentExtractionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PortalLogisticeDocumentController extends Controller
{
    /**
     * Normalize extracted data - convert confidence string to numeric
     * 
     * @param array $extractedData
     * @return array
     */
    private function normalizeExtractedData(array $extractedData): array
    {
        // If confidence is already numeric, keep it
        if (isset($extractedData['confidence']) && is_numeric($extractedData['confidence'])) {
            return $extractedData;
        }

        // Convert string confidence to numeric based on extraction method
        $extractionMethod = $extractedData['extraction_method'] ?? 'unknown';
        $confidenceString = $extractedData['confidence'] ?? 'low';
        
        if ($extractionMethod === 'pdfplumber') {
            // Direct text extraction = high confidence
            $extractedData['confidence'] = 95.0;
        } elseif (in_array($extractionMethod, ['tesseract', 'easyocr'])) {
            // OCR confidence based on string value
            if ($confidenceString === 'high') {
                $extractedData['confidence'] = 80.0;
            } elseif ($confidenceString === 'medium') {
                $extractedData['confidence'] = 70.0;
            } else {
                $extractedData['confidence'] = 65.0; // low or default
            }
        } else {
            // Unknown method = low confidence
            $extractedData['confidence'] = 0.0;
        }

        // Keep original confidence_level if it exists
        if (!isset($extractedData['confidence_level'])) {
            $extractedData['confidence_level'] = $confidenceString;
        }

        return $extractedData;
    }

    /**
     * Upload Document
     * POST /portallogistice/documents/upload
     */
    public function uploadDocument(Request $request)
    {
        $user = $request->user(); // From PortalLogisticsAuth middleware
        
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:iban_doc,national_address_doc,receipt',
            'contract_id' => 'required_if:type,receipt|nullable|exists:portal_logistices,id',
            'file' => 'required|file|mimes:pdf,jpeg,jpg,png|max:5120', // Max 5MB
        ], [
            'type.required' => 'نوع المستند مطلوب',
            'type.in' => 'نوع المستند غير صحيح',
            'contract_id.required_if' => 'معرف العقد مطلوب لمستندات الإيصال',
            'contract_id.exists' => 'العقد غير موجود',
            'file.required' => 'الملف مطلوب',
            'file.file' => 'يجب أن يكون الملف ملفاً صحيحاً',
            'file.mimes' => 'نوع الملف غير مدعوم. يرجى رفع ملف PDF أو صورة',
            'file.max' => 'حجم الملف يجب أن يكون أقل من 5 ميجابايت',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $file = $request->file('file');
            $type = $request->type;
            $contractId = $request->contract_id;

            // Validate receipt upload
            if ($type === 'receipt') {
                $contract = PortalLogistice::where('id', $contractId)
                    ->where('user_id', $user->id)
                    ->where('contract_type', 'selling')
                    ->first();

                if (!$contract) {
                    return response()->json([
                        'success' => false,
                        'message' => 'العقد غير موجود أو غير ملكك',
                        'message_en' => 'Contract not found or does not belong to you'
                    ], 404);
                }

                // Check if contract is approved
                if ($contract->status != PortalLogistice::STATUS_APPROVED) {
                    return response()->json([
                        'success' => false,
                        'message' => 'يجب أن يكون العقد معتمداً قبل رفع الإيصال',
                        'message_en' => 'Contract must be approved before uploading receipt'
                    ], 422);
                }

                // Check if receipt already uploaded and approved
                $existingReceipt = PortalLogisticeDocument::where('user_id', $user->id)
                    ->where('contract_id', $contractId)
                    ->where('type', 'receipt')
                    ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                    ->first();

                if ($existingReceipt) {
                    return response()->json([
                        'success' => false,
                        'message' => 'تم رفع إيصال معتمد مسبقاً لهذا العقد',
                        'message_en' => 'An approved receipt already exists for this contract'
                    ], 422);
                }

                // Delete old rejected receipts for this contract
                $rejectedReceipts = PortalLogisticeDocument::where('user_id', $user->id)
                    ->where('contract_id', $contractId)
                    ->where('type', 'receipt')
                    ->where('status', PortalLogisticeDocument::STATUS_REJECTED)
                    ->get();

                foreach ($rejectedReceipts as $rejectedReceipt) {
                    // Delete file from storage
                    if ($rejectedReceipt->file_path && Storage::disk('public')->exists($rejectedReceipt->file_path)) {
                        try {
                            Storage::disk('public')->delete($rejectedReceipt->file_path);
                            \Log::info('Deleted rejected receipt file', [
                                'user_id' => $user->id,
                                'document_id' => $rejectedReceipt->id,
                                'contract_id' => $contractId,
                                'file_path' => $rejectedReceipt->file_path
                            ]);
                        } catch (\Exception $e) {
                            \Log::warning('Failed to delete rejected receipt file', [
                                'user_id' => $user->id,
                                'document_id' => $rejectedReceipt->id,
                                'contract_id' => $contractId,
                                'file_path' => $rejectedReceipt->file_path,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }

                    // Delete database record
                    $rejectedReceipt->delete();
                    \Log::info('Deleted rejected receipt record', [
                        'user_id' => $user->id,
                        'document_id' => $rejectedReceipt->id,
                        'contract_id' => $contractId
                    ]);
                }
            }

            // Validate IBAN/National Address - check if already exists (can re-upload if rejected)
            if (in_array($type, ['iban_doc', 'national_address_doc'])) {
                // FIRST: Delete old rejected documents of the same type (cleanup before validation)
                $rejectedDocs = PortalLogisticeDocument::where('user_id', $user->id)
                    ->where('type', $type)
                    ->where('status', PortalLogisticeDocument::STATUS_REJECTED)
                    ->get();

                foreach ($rejectedDocs as $rejectedDoc) {
                    // Delete file from storage
                    if ($rejectedDoc->file_path && Storage::disk('public')->exists($rejectedDoc->file_path)) {
                        try {
                            Storage::disk('public')->delete($rejectedDoc->file_path);
                            \Log::info('Deleted rejected document file', [
                                'user_id' => $user->id,
                                'document_id' => $rejectedDoc->id,
                                'file_path' => $rejectedDoc->file_path
                            ]);
                        } catch (\Exception $e) {
                            \Log::warning('Failed to delete rejected document file', [
                                'user_id' => $user->id,
                                'document_id' => $rejectedDoc->id,
                                'file_path' => $rejectedDoc->file_path,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }

                    // Delete database record
                    $rejectedDoc->delete();
                    \Log::info('Deleted rejected document record', [
                        'user_id' => $user->id,
                        'document_id' => $rejectedDoc->id,
                        'type' => $type
                    ]);
                }

                // THEN: Check for any non-rejected document (approved OR pending)
                $existingDoc = PortalLogisticeDocument::where('user_id', $user->id)
                    ->where('type', $type)
                    ->whereIn('status', [
                        PortalLogisticeDocument::STATUS_APPROVED,
                        PortalLogisticeDocument::STATUS_PENDING
                    ])
                    ->first();

                if ($existingDoc) {
                    $statusMessage = $existingDoc->status === PortalLogisticeDocument::STATUS_APPROVED 
                        ? 'معتمد' 
                        : 'قيد المراجعة';
                    $statusMessageEn = $existingDoc->status === PortalLogisticeDocument::STATUS_APPROVED 
                        ? 'approved' 
                        : 'pending review';
                    
                    return response()->json([
                        'success' => false,
                        'message' => "تم رفع مستند مسبقاً (حالة: {$statusMessage}). يمكنك رفع مستند جديد فقط إذا تم رفض المستند السابق.",
                        'message_en' => "A document already exists (status: {$statusMessageEn}). You can only upload a new document if the previous one was rejected."
                    ], 422);
                }
            }

            // Generate file name
            $extension = $file->getClientOriginalExtension();
            $timestamp = Carbon::now()->format('YmdHis');
            $randomString = Str::random(10);
            $fileName = "{$type}_{$user->id}_{$timestamp}_{$randomString}.{$extension}";
            
            // Store file
            $directory = 'documents';
            if (!Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->makeDirectory($directory);
            }
            
            $filePath = Storage::disk('public')->putFileAs($directory, $file, $fileName);
            
            // Calculate file hash
            $fileHash = hash_file('sha256', $file->getRealPath());

            // Extract data from document using Python OCR service
            $extractedData = null;
            try {
                $extractionService = new DocumentExtractionService();
                $extractedData = $extractionService->extractFromStorage($filePath, $type);
                
                if ($extractedData) {
                    // Normalize confidence to numeric
                    $extractedData = $this->normalizeExtractedData($extractedData);
                    
                    \Log::info("Document extraction successful", [
                        'document_type' => $type,
                        'user_id' => $user->id,
                        'extracted_data' => $extractedData,
                        'confidence' => $extractedData['confidence'] ?? 'N/A'
                    ]);
                }
            } catch (\Exception $e) {
                \Log::warning("Document extraction failed (non-critical)", [
                    'document_type' => $type,
                    'user_id' => $user->id,
                    'error' => $e->getMessage()
                ]);
                // Continue with upload even if extraction fails
            }

            // Create document record
            $document = PortalLogisticeDocument::create([
                'user_id' => $user->id,
                'national_id' => $user->national_id,
                'contract_id' => $contractId,
                'type' => $type,
                'file_path' => $filePath,
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'file_hash' => $fileHash,
                'status' => PortalLogisticeDocument::STATUS_PENDING,
                'uploaded_at' => now(),
                'extracted_data' => $extractedData ? json_encode($extractedData) : null,
            ]);

            // Compare extracted data with user profile
            $comparisonResult = null;
            $documentRejected = false;
            $profileUpdated = false;
            $autoApproved = false;
            
            if ($extractedData && in_array($type, ['iban_doc', 'national_address_doc'])) {
                try {
                    $comparisonService = new \App\Services\PortalLogistice\DocumentDataComparisonService();
                    $comparisonResult = $comparisonService->compare($user, $extractedData, $type);
                    
                    // Check for critical mismatch (National ID) - MUST reject regardless of any errors
                    if ($comparisonResult['has_critical_mismatch'] ?? false) {
                        // Reject document immediately - this is critical, must happen
                        $document->status = PortalLogisticeDocument::STATUS_REJECTED;
                        $document->rejection_reason = $comparisonResult['mismatches'][0]['message'] . ' (' . $comparisonResult['mismatches'][0]['message_en'] . ')';
                        $document->reviewed_at = now();
                        $document->save();
                        $documentRejected = true;
                        
                        \Log::warning("Document rejected due to National ID mismatch", [
                            'user_id' => $user->id,
                            'document_id' => $document->id,
                            'user_national_id' => $user->national_id,
                            'extracted_national_id' => $extractedData['national_id'] ?? 'N/A',
                        ]);
                        
                        // Create notification to inform user and task them to re-upload
                        try {
                            $this->createReuploadNotification($user, $document, $comparisonResult);
                        } catch (\Exception $e) {
                            // Log error but don't prevent rejection
                            \Log::error('Failed to create re-upload notification (non-critical)', [
                                'user_id' => $user->id,
                                'document_id' => $document->id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    } elseif ($comparisonResult['has_mismatches'] ?? false) {
                        // Check if user decision is required
                        if ($comparisonResult['requires_user_decision'] ?? false) {
                            // User decision required - keep as PENDING, don't auto-update
                            $document->status = PortalLogisticeDocument::STATUS_PENDING;
                            $document->save();
                            
                            // Store decision information in extracted_data for frontend
                            $extractedData['requires_user_decision'] = true;
                            $extractedData['user_decision_type'] = $comparisonResult['user_decision_type'] ?? null;
                            $extractedData['user_decision_fields'] = $comparisonResult['user_decision_fields'] ?? [];
                            $extractedData['mismatches'] = $comparisonResult['mismatches'];
                            $document->extracted_data = json_encode($extractedData);
                            $document->save();
                            
                            // Create notification for user to make decision
                            $comparisonService->createUserDecisionNotification($user, $document, $comparisonResult);
                            
                            \Log::info("User decision required for document", [
                                'user_id' => $user->id,
                                'document_id' => $document->id,
                                'decision_type' => $comparisonResult['user_decision_type'],
                                'decision_fields' => $comparisonResult['user_decision_fields'],
                            ]);
                        } else {
                            // Non-critical mismatches (no user decision needed) - create notification, don't auto-update
                            $comparisonService->createDataMismatchNotification($user, $document, $comparisonResult['mismatches']);
                            
                            \Log::info("Data mismatches detected, notification created", [
                                'user_id' => $user->id,
                                'document_id' => $document->id,
                                'mismatches' => array_column($comparisonResult['mismatches'], 'field'),
                            ]);
                        }
                    } elseif ($comparisonResult['should_update']) {
                        // No mismatches, safe to auto-update
                        $comparisonService->updateUserProfile($user, $extractedData, $type, $comparisonResult);
                        $profileUpdated = true;
                        
                        \Log::info("User profile auto-updated from extracted data", [
                            'user_id' => $user->id,
                            'document_id' => $document->id,
                            'updated_fields' => array_keys($comparisonResult['new_data']),
                        ]);
                    }

                    // Auto-approve ONLY if confidence >= 90% and no mismatches
                    // If null or confidence < 90%, keep as PENDING for admin review (do NOT reject)
                    // IMPORTANT: Don't change status if document was already rejected
                    if (!$documentRejected) {
                        $confidence = $extractedData['confidence'] ?? 0;
                        $confidenceThreshold = 90.0;
                        
                        if (!$comparisonResult['has_mismatches'] && 
                            $confidence >= $confidenceThreshold) {
                            // Auto-approve document (high confidence, no issues)
                            $document->status = PortalLogisticeDocument::STATUS_APPROVED;
                            $document->reviewed_at = now();
                            $document->save();
                            $autoApproved = true;
                            
                            \Log::info("Document auto-approved due to high confidence", [
                                'user_id' => $user->id,
                                'document_id' => $document->id,
                                'confidence' => $confidence,
                                'document_type' => $type,
                            ]);
                        } else {
                            // Low confidence or null - keep as PENDING for admin review
                            // Do NOT reject, just mark for manual review
                            // Only set to PENDING if not already set (e.g., by user decision flow)
                            if ($document->status !== PortalLogisticeDocument::STATUS_REJECTED) {
                                $document->status = PortalLogisticeDocument::STATUS_PENDING;
                                $document->save();
                            }
                            
                            \Log::info("Document pending admin review (low confidence or null)", [
                                'user_id' => $user->id,
                                'document_id' => $document->id,
                                'confidence' => $confidence,
                                'document_type' => $type,
                                'has_mismatches' => $comparisonResult['has_mismatches'] ?? false,
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    \Log::error("Data comparison failed (non-critical)", [
                        'user_id' => $user->id,
                        'document_id' => $document->id,
                        'error' => $e->getMessage()
                    ]);
                    // Continue with upload even if comparison fails
                }
            }

            // Update denormalized paths (for quick access without JOIN)
            if ($type === 'iban_doc') {
                PortalLogisticeUser::where('id', $user->id)
                    ->update(['iban_document_path' => $filePath]);
            } elseif ($type === 'national_address_doc') {
                PortalLogisticeUser::where('id', $user->id)
                    ->update(['national_address_document_path' => $filePath]);
            } elseif ($type === 'receipt') {
                PortalLogistice::where('id', $contractId)
                    ->update([
                        'payment_receipt_path' => $filePath,
                        'receipt_uploaded_at' => now(),
                        'receipt_upload_status' => 'uploaded', // Will be changed to 'approved' when admin approves
                    ]);
                
                // Update payment status from "waiting_for_wire" to "waiting_for_approval"
                // Find the linked rental contract
                $sellingContract = PortalLogistice::where('id', $contractId)->first();
                if ($sellingContract && $sellingContract->linked_rental_contract_id) {
                    \App\Models\PortalLogisticePayment::where('contract_id', $sellingContract->linked_rental_contract_id)
                        ->where('month_number', 0)
                        ->where('status', \App\Models\PortalLogisticePayment::STATUS_WAITING_FOR_WIRE)
                        ->update(['status' => \App\Models\PortalLogisticePayment::STATUS_WAITING_FOR_APPROVAL]);
                    \Log::info("Updated payment status to waiting_for_approval for rental contract {$sellingContract->linked_rental_contract_id}");
                }
            }

            // Invalidate overview cache for this user
            Cache::forget("portal_overview_user_{$user->id}");

            // Parse extracted_data as JSON object (currently stored as JSON string)
            $parsedExtractedData = null;
            if ($document->extracted_data) {
                if (is_string($document->extracted_data)) {
                    $parsedExtractedData = json_decode($document->extracted_data, true);
                } else {
                    $parsedExtractedData = $document->extracted_data;
                }
            }

            // Determine auto_approved, requires_manual_review, and requires_user_decision
            $isAutoApproved = $autoApproved;
            $requiresManualReview = !$documentRejected && 
                                   !$autoApproved && 
                                   $document->status === PortalLogisticeDocument::STATUS_PENDING &&
                                   !($comparisonResult['requires_user_decision'] ?? false);
            $requiresUserDecision = $comparisonResult['requires_user_decision'] ?? false;

            // Build response
            $responseData = [
                'document' => [
                    'id' => $document->id,
                    'type' => $document->type,
                    'file_path' => $document->file_path,
                    'file_name' => $document->file_name,
                    'file_size' => $document->file_size,
                    'status' => $document->status,
                    'auto_approved' => $isAutoApproved,
                    'requires_manual_review' => $requiresManualReview,
                    'requires_user_decision' => $requiresUserDecision,
                    'uploaded_at' => $document->uploaded_at->format('Y-m-d H:i:s'),
                    'reviewed_at' => $document->reviewed_at ? $document->reviewed_at->format('Y-m-d H:i:s') : null,
                    'file_url' => $document->file_url,
                    'extracted_data' => $parsedExtractedData,
                ],
                'profile_updated' => $profileUpdated,
            ];
            
            // Add comparison result if available
            if ($comparisonResult) {
                $responseData['comparison'] = [
                    'has_mismatches' => $comparisonResult['has_mismatches'],
                    'has_critical_mismatch' => $comparisonResult['has_critical_mismatch'] ?? false,
                    'mismatches' => $comparisonResult['mismatches'] ?? [],
                    'matches' => $comparisonResult['matches'] ?? [],
                    'should_reject' => $comparisonResult['should_reject'] ?? false,
                    'requires_user_decision' => $comparisonResult['requires_user_decision'] ?? false,
                    'user_decision_type' => $comparisonResult['user_decision_type'] ?? null,
                    'user_decision_fields' => $comparisonResult['user_decision_fields'] ?? [],
                ];
            }
            
            // Set message based on status
            if ($documentRejected) {
                $message = 'تم رفض المستند: رقم الهوية الوطنية لا يطابق البيانات المسجلة.';
                $messageEn = 'Document rejected: National ID does not match registered data.';
            } elseif ($autoApproved) {
                $message = 'تم رفع المستند بنجاح وتم اعتماده تلقائياً.';
                $messageEn = 'Document uploaded successfully and auto-approved.';
            } elseif ($requiresUserDecision) {
                $decisionType = $comparisonResult['user_decision_type'] ?? 'unknown';
                if ($decisionType === 'name_mismatch') {
                    $message = 'تم رفع المستند بنجاح. الاسم في المستند يختلف عن الاسم المسجل - يرجى اتخاذ قرار.';
                    $messageEn = 'Document uploaded successfully. Name in document differs from registered name - please make a decision.';
                } elseif ($decisionType === 'iban_bank_mismatch') {
                    $message = 'تم رفع المستند بنجاح. بيانات الآيبان تختلف عن البيانات المسجلة - يمكنك الموافقة لتحديث البيانات.';
                    $messageEn = 'Document uploaded successfully. IBAN data differs from registered data - you can approve to update the data.';
                } else {
                    $message = 'تم رفع المستند بنجاح. يرجى مراجعة البيانات واتخاذ قرار.';
                    $messageEn = 'Document uploaded successfully. Please review the data and make a decision.';
                }
            } elseif ($comparisonResult && $comparisonResult['has_mismatches']) {
                $message = 'تم رفع المستند بنجاح. تم اكتشاف اختلافات في البيانات - يرجى المراجعة.';
                $messageEn = 'Document uploaded successfully. Data mismatches detected - please review.';
            } else {
                $message = 'تم رفع المستند بنجاح. قيد مراجعة الإدارة.';
                $messageEn = 'Document uploaded successfully. Under admin review.';
            }
            
            $responseData['message'] = $message;
            $responseData['message_en'] = $messageEn;
            
            return response()->json([
                'success' => !$documentRejected,
                'data' => $responseData
            ], $documentRejected ? 422 : 200);

        } catch (\Exception $e) {
            \Log::error('Document upload error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء رفع المستند',
                'message_en' => 'An error occurred while uploading the document'
            ], 500);
        }
    }

    /**
     * Create notification for rejected document (asks user to re-upload)
     */
    private function createReuploadNotification($user, $document, $comparisonResult)
    {
        $extractedNationalId = $comparisonResult['mismatches'][0]['extracted'] ?? 'N/A';
        $userNationalId = $user->national_id;
        
        // Determine document type name
        $typeNames = [
            'iban_doc' => 'مستند الآيبان',
            'national_address_doc' => 'مستند العنوان الوطني',
        ];
        $typeName = $typeNames[$document->type] ?? 'المستند';
        $typeNameEn = $document->type === 'iban_doc' ? 'IBAN document' : 'National Address document';
        
        // Create notification with upload_doc type to create a task
        $notificationData = [
            'national_id' => $user->national_id,
            'type' => \App\Models\PortalLogisticeNotification::TYPE_UPLOAD_DOC,
            'title' => "إعادة رفع {$typeName}",
            'title_en' => "Re-upload {$typeNameEn}",
            'description' => "تم رفض {$typeName} بسبب عدم تطابق رقم الهوية الوطنية. رقم الهوية في المستند ({$extractedNationalId}) لا يطابق رقم الهوية المسجل في حسابك ({$userNationalId}). يرجى إعادة رفع المستند الصحيح.",
            'description_en' => "Your {$typeNameEn} was rejected due to National ID mismatch. The National ID in the document ({$extractedNationalId}) does not match your registered National ID ({$userNationalId}). Please re-upload the correct document.",
            'priority' => \App\Models\PortalLogisticeNotification::PRIORITY_URGENT,
            'status' => \App\Models\PortalLogisticeNotification::STATUS_PENDING,
            'action_url' => '/dashboard/profile?action=upload_' . $document->type,
        ];
        
        // Add user_id if column exists
        if (Schema::hasColumn('portal_logistice_notifications', 'user_id')) {
            $notificationData['user_id'] = $user->id;
        }
        
        // Add related_document_id if column exists
        if (Schema::hasColumn('portal_logistice_notifications', 'related_document_id')) {
            $notificationData['related_document_id'] = $document->id;
        }
        
        $notification = \App\Models\PortalLogisticeNotification::create($notificationData);
        
        // Send email to user
        try {
            if ($user->email) {
                Mail::to($user->email)
                    ->send(new \App\Mail\PortalLogisticeNotificationMail($notification));
            }
        } catch (\Exception $e) {
            \Log::error('Failed to send re-upload notification email', [
                'user_id' => $user->id,
                'notification_id' => $notification->id,
                'error' => $e->getMessage()
            ]);
        }
        
        \Log::info('Re-upload notification created for rejected document', [
            'user_id' => $user->id,
            'document_id' => $document->id,
            'notification_id' => $notification->id,
        ]);
    }

    /**
     * Handle User Decision for Document
     * PUT /portallogistice/documents/{id}/decision
     * 
     * When user approves/rejects changes, document stays PENDING for admin final approval
     */
    public function handleUserDecision(Request $request, $id)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
        ], [
            'action.required' => 'الإجراء مطلوب',
            'action.in' => 'الإجراء غير صحيح. يجب أن يكون "approve" أو "reject"',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $document = PortalLogisticeDocument::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$document) {
            return response()->json([
                'success' => false,
                'message' => 'المستند غير موجود',
                'message_en' => 'Document not found'
            ], 404);
        }

        // Check if document requires user decision
        $extractedData = json_decode($document->extracted_data, true);
        if (!($extractedData['requires_user_decision'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'هذا المستند لا يتطلب قرار من المستخدم',
                'message_en' => 'This document does not require user decision'
            ], 422);
        }

        $action = $request->action;
        $updatedFields = [];

        try {
            if ($action === 'approve') {
                // User approved the changes - update profile with extracted data
                // But keep document as PENDING for admin final approval
                $comparisonService = new \App\Services\PortalLogistice\DocumentDataComparisonService();
                
                // Update user profile with extracted data
                if ($document->type === 'iban_doc') {
                    if (isset($extractedData['iban']) && $extractedData['iban']) {
                        $user->iban = $extractedData['iban'];
                        $updatedFields[] = 'iban';
                    }
                    if (isset($extractedData['bank_name']) && $extractedData['bank_name']) {
                        $user->bank_name = $extractedData['bank_name'];
                        $updatedFields[] = 'bank_name';
                    }
                } elseif ($document->type === 'national_address_doc') {
                    if (isset($extractedData['city']) && $extractedData['city']) {
                        $user->city = $extractedData['city'];
                        $updatedFields[] = 'city';
                    }
                    if (isset($extractedData['district']) && $extractedData['district']) {
                        $user->district = $extractedData['district'];
                        $updatedFields[] = 'district';
                    }
                    if (isset($extractedData['street']) && $extractedData['street']) {
                        $user->street = $extractedData['street'];
                        $updatedFields[] = 'street';
                    }
                    if (isset($extractedData['postal_code']) && $extractedData['postal_code']) {
                        $user->postal_code = $extractedData['postal_code'];
                        $updatedFields[] = 'postal_code';
                    }
                    if (isset($extractedData['building_number']) && $extractedData['building_number']) {
                        $user->building_number = $extractedData['building_number'];
                        $updatedFields[] = 'building_number';
                    }
                }
                
                $user->save();
                
                // Store user decision in extracted_data
                $extractedData['user_decision'] = 'approved';
                $extractedData['user_decision_at'] = now()->toDateTimeString();
                $document->extracted_data = json_encode($extractedData);
                
                // Keep document as PENDING - admin must approve
                $document->status = PortalLogisticeDocument::STATUS_PENDING;
                $document->save();
                
                \Log::info('User approved document changes', [
                    'user_id' => $user->id,
                    'document_id' => $document->id,
                    'updated_fields' => $updatedFields
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'تم الموافقة على التغييرات. سيتم مراجعة المستند من قبل الإدارة للاعتماد النهائي.',
                    'message_en' => 'Changes approved. Document will be reviewed by admin for final approval.',
                    'data' => [
                        'document' => [
                            'id' => $document->id,
                            'status' => $document->status,
                            'updated_fields' => $updatedFields
                        ]
                    ]
                ], 200);

            } else { // reject
                // User rejected the changes - keep current profile data
                // Store user decision and keep document as PENDING for admin review
                $extractedData['user_decision'] = 'rejected';
                $extractedData['user_decision_at'] = now()->toDateTimeString();
                $document->extracted_data = json_encode($extractedData);
                
                // Keep document as PENDING - admin will review and can update fields
                $document->status = PortalLogisticeDocument::STATUS_PENDING;
                $document->save();
                
                \Log::info('User rejected document changes', [
                    'user_id' => $user->id,
                    'document_id' => $document->id
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'تم رفض التغييرات. سيتم مراجعة المستند من قبل الإدارة.',
                    'message_en' => 'Changes rejected. Document will be reviewed by admin.',
                    'data' => [
                        'document' => [
                            'id' => $document->id,
                            'status' => $document->status
                        ]
                    ]
                ], 200);
            }

        } catch (\Exception $e) {
            \Log::error('Error handling user decision', [
                'user_id' => $user->id,
                'document_id' => $document->id,
                'action' => $action,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء معالجة القرار',
                'message_en' => 'An error occurred while processing the decision'
            ], 500);
        }
    }

    /**
     * Get All User Documents
     * GET /portallogistice/documents
     */
    public function getAllDocuments(Request $request)
    {
        $user = $request->user();
        
        $type = $request->query('type');
        $status = $request->query('status');

        $query = PortalLogisticeDocument::where('user_id', $user->id)
            ->with('contract');

        if ($type) {
            $query->where('type', $type);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $documents = $query->orderBy('uploaded_at', 'desc')->get();

        // Build summary
        $ibanDoc = PortalLogisticeDocument::where('user_id', $user->id)
            ->where('type', 'iban_doc')
            ->orderBy('uploaded_at', 'desc')
            ->first();

        $nationalAddressDoc = PortalLogisticeDocument::where('user_id', $user->id)
            ->where('type', 'national_address_doc')
            ->orderBy('uploaded_at', 'desc')
            ->first();

        $receiptsCount = PortalLogisticeDocument::where('user_id', $user->id)
            ->where('type', 'receipt')
            ->count();

        $pendingReceipts = PortalLogisticeDocument::where('user_id', $user->id)
            ->where('type', 'receipt')
            ->where('status', PortalLogisticeDocument::STATUS_PENDING)
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'documents' => $documents->map(function ($doc) {
                    // Parse extracted_data as JSON object
                    $parsedExtractedData = null;
                    if ($doc->extracted_data) {
                        if (is_string($doc->extracted_data)) {
                            $parsedExtractedData = json_decode($doc->extracted_data, true);
                        } else {
                            $parsedExtractedData = $doc->extracted_data;
                        }
                    }

                    // Determine auto_approved and requires_manual_review
                    $isAutoApproved = $doc->status === PortalLogisticeDocument::STATUS_APPROVED && 
                                     $doc->reviewed_at && 
                                     $doc->uploaded_at && 
                                     $doc->reviewed_at->equalTo($doc->uploaded_at);
                    
                    $requiresManualReview = $doc->status === PortalLogisticeDocument::STATUS_PENDING && 
                                           !$isAutoApproved;

                    return [
                        'id' => $doc->id,
                        'type' => $doc->type,
                        'contract_id' => $doc->contract_id,
                        'file_name' => $doc->file_name,
                        'file_size' => $doc->file_size,
                        'status' => $doc->status,
                        'auto_approved' => $isAutoApproved,
                        'requires_manual_review' => $requiresManualReview,
                        'uploaded_at' => $doc->uploaded_at ? $doc->uploaded_at->format('Y-m-d H:i:s') : null,
                        'reviewed_at' => $doc->reviewed_at ? $doc->reviewed_at->format('Y-m-d H:i:s') : null,
                        'rejection_reason' => $doc->rejection_reason,
                        'file_url' => $doc->file_url,
                        'extracted_data' => $parsedExtractedData,
                        'contract' => $doc->contract ? [
                            'id' => $doc->contract->id,
                            'contract_type' => $doc->contract->contract_type,
                            'amount' => $doc->contract->amount,
                            'status' => $doc->contract->status,
                        ] : null,
                    ];
                }),
                'summary' => [
                    'iban_doc' => [
                        'exists' => $ibanDoc !== null,
                        'status' => $ibanDoc ? $ibanDoc->status : null,
                        'rejection_reason' => $ibanDoc && $ibanDoc->status === PortalLogisticeDocument::STATUS_REJECTED 
                            ? $ibanDoc->rejection_reason 
                            : null,
                        // aziz: Add upload guidance from config 🔥
                        'upload_guidance' => config('document_requirements.iban_doc'),
                    ],
                    'national_address_doc' => [
                        'exists' => $nationalAddressDoc !== null,
                        'status' => $nationalAddressDoc ? $nationalAddressDoc->status : null,
                        'rejection_reason' => $nationalAddressDoc && $nationalAddressDoc->status === PortalLogisticeDocument::STATUS_REJECTED 
                            ? $nationalAddressDoc->rejection_reason 
                            : null,
                        // aziz: Add upload guidance from config 🔥
                        'upload_guidance' => config('document_requirements.national_address_doc'),
                    ],
                    'receipts_count' => $receiptsCount,
                    'pending_receipts' => $pendingReceipts,
                    // aziz: Add receipt upload guidance 💀
                    'receipt_upload_guidance' => config('document_requirements.receipt'),
                ]
            ]
        ], 200);
    }
}
