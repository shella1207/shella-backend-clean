<?php

namespace App\Services\PortalLogistice;

use App\Models\PortalLogisticeUser;
use App\Models\PortalLogisticeNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use App\Mail\PortalLogisticeNotificationMail;

class DocumentDataComparisonService
{
    /**
     * Compare extracted data with user profile
     * 
     * @param PortalLogisticeUser $user
     * @param array $extractedData
     * @param string $documentType
     * @return array
     */
    public function compare(PortalLogisticeUser $user, array $extractedData, string $documentType): array
    {
        $mismatches = [];
        $matches = [];
        $newData = [];
        $criticalMismatch = false;

        // STEP 1: Check National ID FIRST (most important)
        if (!empty($extractedData['national_id'])) {
            $extractedNationalId = trim($extractedData['national_id']);
            $userNationalId = trim($user->national_id ?? '');

            if ($extractedNationalId !== $userNationalId) {
                // CRITICAL: National ID mismatch - reject document
                $criticalMismatch = true;
                $mismatches[] = [
                    'field' => 'national_id',
                    'current' => $userNationalId,
                    'extracted' => $extractedNationalId,
                    'message' => 'رقم الهوية الوطنية في المستند لا يطابق رقم الهوية المسجل في حسابك',
                    'message_en' => 'National ID in document does not match your registered National ID',
                    'critical' => true,
                ];

                // Try to create notification (non-blocking - don't fail if notification creation fails)
                // Note: We'll create the notification in the controller after document is saved
                // so we can pass the document ID

                return [
                    'has_mismatches' => true,
                    'has_critical_mismatch' => true,
                    'critical_mismatch' => 'national_id',
                    'mismatches' => $mismatches,
                    'matches' => [],
                    'new_data' => [],
                    'should_reject' => true,
                    'should_update' => false,
                ];
            } else {
                $matches[] = 'national_id';
            }
        }

        // STEP 2: If National ID matches, compare other fields
        if ($documentType === 'iban_doc') {
            return $this->compareIbanData($user, $extractedData, $matches, $mismatches, $newData);
        } elseif ($documentType === 'national_address_doc') {
            return $this->compareNationalAddressData($user, $extractedData, $matches, $mismatches, $newData);
        }

        return [
            'has_mismatches' => !empty($mismatches),
            'has_critical_mismatch' => false,
            'mismatches' => $mismatches,
            'matches' => $matches,
            'new_data' => $newData,
            'should_reject' => false,
            'should_update' => !empty($newData) && empty($mismatches),
        ];
    }

    /**
     * Compare IBAN document data
     */
    private function compareIbanData($user, $extractedData, &$matches, &$mismatches, &$newData): array
    {
        // Compare IBAN
        if (!empty($extractedData['iban'])) {
            if ($user->iban) {
                if (trim($user->iban) !== trim($extractedData['iban'])) {
                    $mismatches[] = [
                        'field' => 'iban',
                        'current' => $user->iban,
                        'extracted' => $extractedData['iban'],
                        'message' => 'رقم الآيبان في المستند يختلف عن رقم الآيبان المسجل',
                        'message_en' => 'IBAN in document differs from registered IBAN',
                        'critical' => false,
                    ];
                } else {
                    $matches[] = 'iban';
                }
            } else {
                // New data - no conflict
                $newData['iban'] = trim($extractedData['iban']);
            }
        }

        // Compare Bank Name
        if (!empty($extractedData['bank_name'])) {
            if ($user->bank_name) {
                $userBank = strtolower(trim($user->bank_name));
                $extractedBank = strtolower(trim($extractedData['bank_name']));
                
                if ($userBank !== $extractedBank) {
                    $mismatches[] = [
                        'field' => 'bank_name',
                        'current' => $user->bank_name,
                        'extracted' => $extractedData['bank_name'],
                        'message' => 'اسم البنك في المستند يختلف عن اسم البنك المسجل',
                        'message_en' => 'Bank name in document differs from registered bank name',
                        'critical' => false,
                    ];
                } else {
                    $matches[] = 'bank_name';
                }
            } else {
                $newData['bank_name'] = trim($extractedData['bank_name']);
            }
        }

        // Compare Full Name (if extracted)
        $nameMismatch = false;
        if (!empty($extractedData['full_name'])) {
            $extractedName = trim($extractedData['full_name']);
            $userFullName = trim($user->full_name ?? '');
            
            if ($userFullName && $extractedName !== $userFullName) {
                $nameMismatch = true;
                $mismatches[] = [
                    'field' => 'full_name',
                    'current' => $userFullName,
                    'extracted' => $extractedName,
                    'message' => 'الاسم في المستند يختلف عن الاسم المسجل',
                    'message_en' => 'Name in document differs from registered name',
                    'critical' => false,
                    'requires_user_decision' => true, // User can choose to accept/reject
                ];
            } elseif (!$userFullName) {
                // New name - no conflict, can be added
                $newData['full_name'] = $extractedName;
            }
        }

        // Determine if user decision is required
        // User decision needed if:
        // 1. Name differs (but National ID matches) - user can choose
        // 2. IBAN or bank differs (but National ID matches) - user can confirm update
        $requiresUserDecision = false;
        $userDecisionType = null;
        $userDecisionFields = [];
        
        if ($nameMismatch) {
            // Name differs but National ID matches - user can choose
            $requiresUserDecision = true;
            $userDecisionType = 'name_mismatch';
            $userDecisionFields[] = 'full_name';
        }
        
        // Check if IBAN or bank differs (but National ID matches)
        $ibanMismatch = false;
        $bankMismatch = false;
        foreach ($mismatches as $mismatch) {
            if ($mismatch['field'] === 'iban') {
                $ibanMismatch = true;
                $userDecisionFields[] = 'iban';
            }
            if ($mismatch['field'] === 'bank_name') {
                $bankMismatch = true;
                $userDecisionFields[] = 'bank_name';
            }
        }
        
        if ($ibanMismatch || $bankMismatch) {
            // IBAN or bank differs - user can confirm to update
            $requiresUserDecision = true;
            if (!$userDecisionType) {
                $userDecisionType = 'iban_bank_mismatch';
            }
        }

        return [
            'has_mismatches' => !empty($mismatches),
            'has_critical_mismatch' => false,
            'mismatches' => $mismatches,
            'matches' => $matches,
            'new_data' => $newData,
            'should_reject' => false,
            'should_update' => !empty($newData) && empty($mismatches),
            'requires_user_decision' => $requiresUserDecision,
            'user_decision_type' => $userDecisionType,
            'user_decision_fields' => $userDecisionFields,
        ];
    }

    /**
     * Compare National Address document data
     */
    private function compareNationalAddressData($user, $extractedData, &$matches, &$mismatches, &$newData): array
    {
        // Compare Email
        if (!empty($extractedData['email'])) {
            if ($user->national_address_email) {
                if (strtolower(trim($user->national_address_email)) !== strtolower(trim($extractedData['email']))) {
                    $mismatches[] = [
                        'field' => 'national_address_email',
                        'current' => $user->national_address_email,
                        'extracted' => $extractedData['email'],
                        'message' => 'البريد الإلكتروني في المستند يختلف عن البريد المسجل',
                        'message_en' => 'Email in document differs from registered email',
                        'critical' => false,
                    ];
                } else {
                    $matches[] = 'national_address_email';
                }
            } else {
                $newData['national_address_email'] = trim($extractedData['email']);
            }
        }

        // Compare Address Fields
        $addressFields = ['city', 'postal_code', 'street', 'building_number', 'secondary_number', 'district'];
        
        foreach ($addressFields as $field) {
            if (!empty($extractedData[$field])) {
                $userValue = $user->$field ?? null;
                $extractedValue = trim($extractedData[$field]);
                
                if ($userValue) {
                    if (strtolower(trim($userValue)) !== strtolower($extractedValue)) {
                        $mismatches[] = [
                            'field' => $field,
                            'current' => $userValue,
                            'extracted' => $extractedValue,
                            'message' => "قيمة {$field} في المستند تختلف عن القيمة المسجلة",
                            'message_en' => ucfirst(str_replace('_', ' ', $field)) . ' in document differs from registered value',
                            'critical' => false,
                        ];
                    } else {
                        $matches[] = $field;
                    }
                } else {
                    $newData[$field] = $extractedValue;
                }
            }
        }

        return [
            'has_mismatches' => !empty($mismatches),
            'has_critical_mismatch' => false,
            'mismatches' => $mismatches,
            'matches' => $matches,
            'new_data' => $newData,
            'should_reject' => false,
            'should_update' => !empty($newData) && empty($mismatches),
        ];
    }

    /**
     * Create notification for National ID mismatch (critical)
     */
    private function createNationalIdMismatchNotification($user, $extractedNationalId, $userNationalId)
    {
        // Use 'document_rejected' type since 'national_id_mismatch' may not be in ENUM
        // Check if user_id column exists, otherwise use national_id
        $notificationData = [
            'national_id' => $user->national_id,
            'type' => PortalLogisticeNotification::TYPE_DOCUMENT_REJECTED, // Use valid type
            'title' => 'رفض المستند: عدم تطابق رقم الهوية',
            'title_en' => 'Document Rejected: National ID Mismatch',
            'description' => "رقم الهوية الوطنية في المستند ({$extractedNationalId}) لا يطابق رقم الهوية المسجل في حسابك ({$userNationalId}). يرجى التأكد من رفع المستند الصحيح.",
            'description_en' => "National ID in document ({$extractedNationalId}) does not match your registered National ID ({$userNationalId}). Please ensure you upload the correct document.",
            'priority' => PortalLogisticeNotification::PRIORITY_URGENT,
            'status' => PortalLogisticeNotification::STATUS_PENDING,
            'action_url' => '/dashboard/profile',
        ];
        
        // Add user_id if column exists
        if (Schema::hasColumn('portal_logistice_notifications', 'user_id')) {
            $notificationData['user_id'] = $user->id;
        }
        
        // Notification for user
        $userNotification = PortalLogisticeNotification::create($notificationData);

        // Send email to user
        try {
            if ($user->email) {
                Mail::to($user->email)->send(new PortalLogisticeNotificationMail($userNotification));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send National ID mismatch notification email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }

        // TODO: Create admin notification (if admin notification system exists)
        Log::warning('National ID mismatch detected', [
            'user_id' => $user->id,
            'user_national_id' => $userNationalId,
            'extracted_national_id' => $extractedNationalId,
        ]);
    }

    /**
     * Create notification for user decision required
     */
    public function createUserDecisionNotification($user, $document, $comparisonResult)
    {
        $decisionType = $comparisonResult['user_decision_type'] ?? 'unknown';
        $decisionFields = $comparisonResult['user_decision_fields'] ?? [];
        
        // Build message based on decision type
        if ($decisionType === 'name_mismatch') {
            $title = 'قرار مطلوب: الاسم في المستند يختلف';
            $titleEn = 'Decision Required: Name Mismatch';
            $description = 'الاسم في المستند يختلف عن الاسم المسجل في حسابك. يرجى مراجعة والموافقة أو الرفض.';
            $descriptionEn = 'The name in the document differs from your registered name. Please review and approve or reject.';
        } elseif ($decisionType === 'iban_bank_mismatch') {
            $title = 'قرار مطلوب: تحديث بيانات الآيبان';
            $titleEn = 'Decision Required: Update IBAN Data';
            $description = 'رقم الآيبان أو اسم البنك في المستند يختلف عن البيانات المسجلة. يمكنك الموافقة لتحديث البيانات أو الرفض.';
            $descriptionEn = 'The IBAN or bank name in the document differs from your registered data. You can approve to update the data or reject.';
        } else {
            $title = 'قرار مطلوب: مراجعة بيانات المستند';
            $titleEn = 'Decision Required: Review Document Data';
            $description = 'يوجد اختلافات في بيانات المستند. يرجى المراجعة واتخاذ القرار.';
            $descriptionEn = 'There are differences in the document data. Please review and make a decision.';
        }
        
        $notification = PortalLogisticeNotification::create([
            'user_id' => $user->id,
            'national_id' => $user->national_id,
            'type' => PortalLogisticeNotification::TYPE_DATA_MISMATCH,
            'title' => $title,
            'title_en' => $titleEn,
            'description' => $description,
            'description_en' => $descriptionEn,
            'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
            'status' => PortalLogisticeNotification::STATUS_PENDING,
            'action_url' => '/dashboard/documents/' . $document->id . '/decision',
        ]);

        // Send email to user
        try {
            if ($user->email) {
                Mail::to($user->email)->send(new PortalLogisticeNotificationMail($notification));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send user decision notification email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }

        Log::info('User decision notification created', [
            'user_id' => $user->id,
            'document_id' => $document->id,
            'decision_type' => $decisionType,
        ]);
    }

    /**
     * Create notification for data mismatches (non-critical)
     */
    public function createDataMismatchNotification($user, $document, $mismatches)
    {
        $mismatchFields = array_column($mismatches, 'field');
        $mismatchMessages = array_column($mismatches, 'message');
        
        $notification = PortalLogisticeNotification::create([
            'user_id' => $user->id,
            'national_id' => $user->national_id,
            'type' => PortalLogisticeNotification::TYPE_DATA_MISMATCH,
            'title' => 'تنبيه: بيانات المستند تختلف عن بياناتك',
            'title_en' => 'Alert: Document Data Mismatch',
            'description' => 'البيانات المستخرجة من المستند تختلف عن البيانات الموجودة في ملفك الشخصي: ' . implode('، ', $mismatchMessages) . '. يرجى المراجعة والتحديث.',
            'description_en' => 'The data extracted from your document differs from your profile data: ' . implode(', ', array_column($mismatches, 'message_en')) . '. Please review and update.',
            'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
            'status' => PortalLogisticeNotification::STATUS_PENDING,
            'action_url' => '/dashboard/profile?action=review_extracted_data&document_id=' . $document->id,
        ]);

        // Send email to user
        try {
            if ($user->email) {
                Mail::to($user->email)->send(new PortalLogisticeNotificationMail($notification));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send data mismatch notification email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }

        // TODO: Create admin notification
        Log::info('Data mismatch detected', [
            'user_id' => $user->id,
            'document_id' => $document->id,
            'mismatches' => $mismatchFields,
        ]);
    }

    /**
     * Update user profile with extracted data
     */
    public function updateUserProfile($user, $extractedData, $documentType, $comparisonResult)
    {
        $updateData = [];

        if ($documentType === 'iban_doc') {
            if (!empty($comparisonResult['new_data']['iban'])) {
                $updateData['iban'] = $comparisonResult['new_data']['iban'];
            }
            if (!empty($comparisonResult['new_data']['bank_name'])) {
                $updateData['bank_name'] = $comparisonResult['new_data']['bank_name'];
            }
        } elseif ($documentType === 'national_address_doc') {
            if (!empty($comparisonResult['new_data']['national_address_email'])) {
                $updateData['national_address_email'] = $comparisonResult['new_data']['national_address_email'];
            }
            
            $addressFields = ['city', 'postal_code', 'street', 'building_number', 'secondary_number', 'district'];
            foreach ($addressFields as $field) {
                if (!empty($comparisonResult['new_data'][$field])) {
                    $updateData[$field] = $comparisonResult['new_data'][$field];
                }
            }
        }

        if (!empty($updateData)) {
            $updateData['data_extracted_at'] = now();
            $user->update($updateData);
            
            Log::info('User profile updated from extracted data', [
                'user_id' => $user->id,
                'document_type' => $documentType,
                'updated_fields' => array_keys($updateData),
            ]);
        }
    }
}
