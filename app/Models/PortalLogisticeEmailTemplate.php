<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Portal Logistics Email Template Model
 * 
 * Stores customizable email templates for different notification types
 */
class PortalLogisticeEmailTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'portal_logistice_email_templates';

    protected $fillable = [
        'notification_type',
        'name',
        'name_en',
        'subject',
        'subject_en',
        'body',
        'body_en',
        'is_active',
        'priority',
        'include_action_button',
        'action_button_text',
        'action_button_text_en',
        'header_color',
        'priority_color',
        'description',
        'available_variables',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'include_action_button' => 'boolean',
        'available_variables' => 'array',
    ];

    /**
     * Get available variables for a notification type
     */
    public static function getAvailableVariables(string $notificationType): array
    {
        $variables = [
            'contract_denied' => [
                'user_name' => 'اسم المستخدم',
                'contract_id' => 'رقم العقد',
                'denial_reason' => 'سبب الرفض',
                'contract_type' => 'نوع العقد',
            ],
            'contract_approved' => [
                'user_name' => 'اسم المستخدم',
                'contract_id' => 'رقم العقد',
                'contract_type' => 'نوع العقد',
            ],
            'document_rejected' => [
                'user_name' => 'اسم المستخدم',
                'document_type' => 'نوع المستند',
                'rejection_reason' => 'سبب الرفض',
                'contract_id' => 'رقم العقد',
            ],
            'document_approved' => [
                'user_name' => 'اسم المستخدم',
                'document_type' => 'نوع المستند',
                'contract_id' => 'رقم العقد',
            ],
            'upload_receipt' => [
                'user_name' => 'اسم المستخدم',
                'contract_id' => 'رقم العقد',
                'deadline' => 'الموعد النهائي',
            ],
            'payment_received' => [
                'user_name' => 'اسم المستخدم',
                'contract_id' => 'رقم العقد',
                'amount' => 'المبلغ',
                'payment_date' => 'تاريخ الدفع',
            ],
            'payment_overdue' => [
                'user_name' => 'اسم المستخدم',
                'contract_id' => 'رقم العقد',
                'amount' => 'المبلغ المتأخر',
                'days_overdue' => 'عدد الأيام المتأخرة',
            ],
            'user_login_credentials' => [
                'user_name' => 'اسم المستخدم الكامل',
                'login_identifier' => 'معرف تسجيل الدخول (بريد إلكتروني/هاتف/هوية)',
                'password' => 'كلمة المرور',
                'login_url' => 'رابط تسجيل الدخول',
                'user_email' => 'البريد الإلكتروني',
                'user_phone' => 'رقم الهاتف',
                'user_national_id' => 'رقم الهوية الوطنية',
            ],
        ];

        return $variables[$notificationType] ?? [
            'user_name' => 'اسم المستخدم',
            'contract_id' => 'رقم العقد',
        ];
    }

    /**
     * Get template by notification type (with fallback)
     */
    public static function getTemplateForType(string $notificationType): ?self
    {
        return self::where('notification_type', $notificationType)
            ->where('is_active', true)
            ->first();
    }
}
