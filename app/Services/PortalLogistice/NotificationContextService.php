<?php

namespace App\Services\PortalLogistice;

use App\Models\PortalLogisticeNotification;
use Illuminate\Support\Str;

class NotificationContextService
{
    /**
     * Generate context summary for a notification
     * 
     * @param PortalLogisticeNotification|array $notification Notification model or array (for dynamic tasks)
     * @param string $locale
     * @return string|null
     */
    public function generateContextSummary($notification, $locale = 'en'): ?string
    {
        $type = is_array($notification) ? $notification['type'] : $notification->type;
        $config = config("notification_context.{$type}");
        
        if (!$config || !isset($config['context_summary'][$locale])) {
            return null;
        }
        
        $template = $config['context_summary'][$locale];
        
        // Replace placeholders with actual data
        $replacements = $this->getReplacements($notification, $locale);
        
        return Str::replace(array_keys($replacements), array_values($replacements), $template);
    }
    
    /**
     * Get help information for a notification (bilingual)
     * aziz: Returns both Arabic and English help text 🔥
     * 
     * @param PortalLogisticeNotification|array $notification Notification model or array (for dynamic tasks)
     * @return array|null
     */
    public function getHelpInfo($notification): ?array
    {
        $type = is_array($notification) ? $notification['type'] : $notification->type;
        $config = config("notification_context.{$type}");
        
        if (!$config || !isset($config['help'])) {
            return null;
        }
        
        $help = [];
        
        // Get English help
        if (isset($config['help']['en'])) {
            $helpEn = $config['help']['en'];
            $replacementsEn = $this->getReplacements($notification, 'en');
            
            if (isset($helpEn['text'])) {
                $helpEn['text'] = Str::replace(
                    array_keys($replacementsEn),
                    array_values($replacementsEn),
                    $helpEn['text']
                );
            }
            $help['en'] = $helpEn;
        }
        
        // Get Arabic help
        if (isset($config['help']['ar'])) {
            $helpAr = $config['help']['ar'];
            $replacementsAr = $this->getReplacements($notification, 'ar');
            
            if (isset($helpAr['text'])) {
                $helpAr['text'] = Str::replace(
                    array_keys($replacementsAr),
                    array_values($replacementsAr),
                    $helpAr['text']
                );
            }
            $help['ar'] = $helpAr;
        }
        
        return !empty($help) ? $help : null;
    }
    
    /**
     * Get visual configuration for notification
     * 
     * @param PortalLogisticeNotification|array $notification Notification model or array (for dynamic tasks)
     * @return array
     */
    public function getVisualConfig($notification): array
    {
        $type = is_array($notification) ? $notification['type'] : $notification->type;
        $config = config("notification_context.{$type}");
        
        if (!$config) {
            return [
                'icon' => 'fa-bell',
                'color_scheme' => 'normal',
                'estimated_time_minutes' => null,
            ];
        }
        
        return [
            'icon' => $config['icon'] ?? 'fa-bell',
            'color_scheme' => $config['color_scheme'] ?? 'normal',
            'estimated_time_minutes' => $config['estimated_time_minutes'] ?? null,
        ];
    }
    
    /**
     * Get quick action button text
     * 
     * @param PortalLogisticeNotification|array $notification
     * @param string $locale
     * @return string
     */
    public function getQuickActionButtonText($notification, $locale = 'en'): string
    {
        $type = is_array($notification) ? $notification['type'] : $notification->type;
        
        $buttonTexts = [
            'upload_receipt' => [
                'en' => 'Upload Receipt Now',
                'ar' => 'رفع الإيصال الآن',
            ],
            'upload_doc' => [
                'en' => 'Upload Document',
                'ar' => 'رفع المستند',
            ],
            'create_rental' => [
                'en' => 'Create Rental Contract',
                'ar' => 'إنشاء عقد إيجار',
            ],
            'complete_profile' => [
                'en' => 'Complete Profile',
                'ar' => 'إكمال الملف الشخصي',
            ],
            'payment_overdue' => [
                'en' => 'Report Missing Payment',
                'ar' => 'الإبلاغ عن دفعة مفقودة',
            ],
            'document_rejected' => [
                'en' => 'Re-upload Document',
                'ar' => 'إعادة رفع المستند',
            ],
        ];
        
        return $buttonTexts[$type][$locale] ?? ($locale === 'ar' ? 'تنفيذ الإجراء' : 'Take Action');
    }
    
    /**
     * Get replacement values for template strings
     * 
     * @param PortalLogisticeNotification|array $notification
     * @param string $locale
     * @return array
     */
    private function getReplacements($notification, $locale = 'en'): array
    {
        $replacements = [];
        
        // Handle both model and array formats
        $isArray = is_array($notification);
        
        // Contract-related replacements
        $contract = null;
        if ($isArray) {
            $contract = $notification['related_contract'] ?? null;
        } else {
            $contract = isset($notification->relatedContract) ? $notification->relatedContract : null;
        }
        
        if ($contract) {
            $contractNumber = $isArray 
                ? ($contract['contract_number'] ?? $contract['id'] ?? null)
                : ($contract->contract_number ?? $contract->id);
            
            if ($contractNumber) {
                $replacements['{contract_number}'] = $contractNumber;
            }
            
            $amount = $isArray 
                ? ($contract['amount'] ?? null)
                : ($contract->amount ?? null);
            
            if ($amount) {
                $replacements['{amount}'] = number_format((float)$amount, 2);
            }
            
            // Approved date
            if ($isArray) {
                $approvedAt = $contract['approved_at'] ?? null;
            } else {
                $approvedAt = $contract->approved_at;
            }
            
            if ($approvedAt) {
                $date = is_string($approvedAt) ? \Carbon\Carbon::parse($approvedAt) : $approvedAt;
                $replacements['{approved_date}'] = $date->format('M d, Y');
            }
        }
        
        // Document type replacements
        $type = $isArray ? $notification['type'] : $notification->type;
        if ($type === PortalLogisticeNotification::TYPE_UPLOAD_DOC) {
            $docTypeMap = [
                'iban_doc' => $locale === 'ar' ? 'مستند الآيبان' : 'IBAN document',
                'national_address_doc' => $locale === 'ar' ? 'مستند العنوان الوطني' : 'National Address document',
                'receipt' => $locale === 'ar' ? 'إيصال السداد' : 'Payment Receipt',
            ];
            
            $docType = $isArray 
                ? ($notification['doc_type'] ?? 'document')
                : ($notification->doc_type ?? 'document');
            
            $replacements['{doc_type}'] = $docTypeMap[$docType] ?? $docType;
        }
        
        // Payment-related replacements
        if ($isArray) {
            $paymentMonth = $notification['payment_month'] ?? null;
            $paymentAmount = $notification['payment_amount'] ?? null;
        } else {
            $paymentMonth = $notification->payment_month ?? null;
            $paymentAmount = $notification->payment_amount ?? null;
        }
        
        if ($paymentMonth !== null) {
            $replacements['{payment_month}'] = (string)$paymentMonth;
        }
        
        if ($paymentAmount !== null) {
            $replacements['{amount}'] = number_format((float)$paymentAmount, 2);
        }
        
        // Rejection reason
        $rejectionReason = $isArray 
            ? ($notification['rejection_reason'] ?? null)
            : ($notification->rejection_reason ?? null);
        
        if ($rejectionReason) {
            $replacements['{rejection_reason}'] = $rejectionReason;
        }
        
        return $replacements;
    }
}
