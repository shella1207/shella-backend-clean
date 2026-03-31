<?php

namespace App\Helpers;

use App\Models\PortalLogisticeNotification;
use App\Models\PortalLogisticeEmailTemplate;

/**
 * Helper class for Portal Logistics email template variable replacement
 */
class PortalLogisticeEmailHelper
{
    /**
     * Replace variables in template text with actual values from notification
     */
    public static function replaceVariables(string $text, PortalLogisticeNotification $notification): string
    {
        $user = $notification->user;
        $contract = $notification->relatedContract;
        
        $variables = [
            'user_name' => $user ? ($user->first_name . ' ' . $user->family_name) : 'المستخدم',
            'contract_id' => $notification->related_contract_id ?? ($contract ? $contract->id : 'N/A'),
            'contract_type' => $contract ? ($contract->contract_type === 'selling' ? 'بيع' : 'إيجار') : 'N/A',
        ];

        // Add type-specific variables
        switch ($notification->type) {
            case PortalLogisticeNotification::TYPE_CONTRACT_DENIED:
                // Denial reason is usually in description
                $variables['denial_reason'] = $notification->description ?? 'غير محدد';
                break;
                
            case PortalLogisticeNotification::TYPE_DOCUMENT_REJECTED:
                $variables['rejection_reason'] = $notification->description ?? 'غير محدد';
                $variables['document_type'] = 'مستند'; // Could be enhanced to get actual doc type
                break;
                
            case PortalLogisticeNotification::TYPE_DOCUMENT_APPROVED:
                $variables['document_type'] = 'مستند'; // Could be enhanced
                break;
                
            case PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT:
                if ($notification->deadline) {
                    $variables['deadline'] = $notification->deadline->format('Y-m-d H:i');
                }
                break;
                
            case PortalLogisticeNotification::TYPE_PAYMENT_RECEIVED:
                // Could extract amount from related payment if available
                $variables['amount'] = 'N/A';
                $variables['payment_date'] = now()->format('Y-m-d');
                break;
                
            case PortalLogisticeNotification::TYPE_PAYMENT_OVERDUE:
                $variables['amount'] = 'N/A';
                if ($notification->deadline) {
                    $daysOverdue = now()->diffInDays($notification->deadline);
                    $variables['days_overdue'] = max(0, $daysOverdue);
                }
                break;
        }

        // Replace all variables
        foreach ($variables as $key => $value) {
            $text = str_replace('{' . $key . '}', $value, $text);
        }

        return $text;
    }

    /**
     * Get email template for notification (with fallback to default)
     */
    public static function getEmailTemplate(PortalLogisticeNotification $notification): ?PortalLogisticeEmailTemplate
    {
        return PortalLogisticeEmailTemplate::getTemplateForType($notification->type);
    }
}
