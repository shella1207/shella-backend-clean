<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalLogisticeEmailTemplate;
use App\Models\PortalLogisticeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Admin API Controller for managing Portal Logistics Email Templates
 */
class PortalLogisticeEmailTemplateController extends Controller
{
    /**
     * List all email templates
     * GET /api/v1/portallogistice/admin/email-templates
     */
    public function index(Request $request)
    {
        $perPage = $request->query('per_page', 15);
        $search = $request->query('search');
        $isActive = $request->query('is_active'); // filter by active status

        $query = PortalLogisticeEmailTemplate::query();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('name_en', 'like', "%{$search}%")
                  ->orWhere('notification_type', 'like', "%{$search}%");
            });
        }

        if ($isActive !== null) {
            $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
        }

        $templates = $query->orderBy('notification_type')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $templates,
        ], 200);
    }

    /**
     * Get single template
     * GET /api/v1/portallogistice/admin/email-templates/{id}
     */
    public function show($id)
    {
        $template = PortalLogisticeEmailTemplate::findOrFail($id);
        
        // Add available variables for this notification type
        $template->available_variables_list = PortalLogisticeEmailTemplate::getAvailableVariables(
            $template->notification_type
        );

        return response()->json([
            'success' => true,
            'data' => $template,
        ], 200);
    }

    /**
     * Get all notification types (for dropdown)
     * GET /api/v1/portallogistice/admin/email-templates/notification-types
     */
    public function getNotificationTypes()
    {
        $types = [
            [
                'value' => PortalLogisticeNotification::TYPE_CONTRACT_DENIED,
                'label' => 'رفض العقد / Contract Denied',
                'label_en' => 'Contract Denied',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_CONTRACT_APPROVED,
                'label' => 'موافقة على العقد / Contract Approved',
                'label_en' => 'Contract Approved',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_DOCUMENT_REJECTED,
                'label' => 'رفض المستند / Document Rejected',
                'label_en' => 'Document Rejected',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_DOCUMENT_APPROVED,
                'label' => 'موافقة على المستند / Document Approved',
                'label_en' => 'Document Approved',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT,
                'label' => 'طلب رفع الإيصال / Upload Receipt',
                'label_en' => 'Upload Receipt',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_COMPLETE_PROFILE,
                'label' => 'إكمال الملف الشخصي / Complete Profile',
                'label_en' => 'Complete Profile',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_UPLOAD_DOC,
                'label' => 'رفع مستند / Upload Document',
                'label_en' => 'Upload Document',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_CREATE_RENTAL,
                'label' => 'إنشاء عقد إيجار / Create Rental',
                'label_en' => 'Create Rental',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_CONTRACT_PENDING,
                'label' => 'عقد قيد المراجعة / Contract Pending',
                'label_en' => 'Contract Pending',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_PAYMENT_RECEIVED,
                'label' => 'استلام الدفع / Payment Received',
                'label_en' => 'Payment Received',
            ],
            [
                'value' => PortalLogisticeNotification::TYPE_PAYMENT_OVERDUE,
                'label' => 'تأخر الدفع / Payment Overdue',
                'label_en' => 'Payment Overdue',
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $types,
        ], 200);
    }

    /**
     * Create new template
     * POST /api/v1/portallogistice/admin/email-templates
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'notification_type' => 'required|string|max:50|unique:portal_logistice_email_templates,notification_type',
            'name' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'subject' => 'nullable|string|max:255',
            'subject_en' => 'nullable|string|max:255',
            'body' => 'nullable|string',
            'body_en' => 'nullable|string',
            'is_active' => 'boolean',
            'priority' => 'in:urgent,normal,low',
            'include_action_button' => 'boolean',
            'action_button_text' => 'nullable|string|max:100',
            'action_button_text_en' => 'nullable|string|max:100',
            'header_color' => 'nullable|string|max:20',
            'priority_color' => 'nullable|string|max:20',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $template = PortalLogisticeEmailTemplate::create($request->all());

        // Add available variables
        $template->available_variables_list = PortalLogisticeEmailTemplate::getAvailableVariables(
            $template->notification_type
        );

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء القالب بنجاح',
            'message_en' => 'Template created successfully',
            'data' => $template,
        ], 201);
    }

    /**
     * Update template
     * PUT /api/v1/portallogistice/admin/email-templates/{id}
     */
    public function update(Request $request, $id)
    {
        $template = PortalLogisticeEmailTemplate::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'notification_type' => 'sometimes|string|max:50|unique:portal_logistice_email_templates,notification_type,' . $id,
            'name' => 'sometimes|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'subject' => 'nullable|string|max:255',
            'subject_en' => 'nullable|string|max:255',
            'body' => 'nullable|string',
            'body_en' => 'nullable|string',
            'is_active' => 'boolean',
            'priority' => 'in:urgent,normal,low',
            'include_action_button' => 'boolean',
            'action_button_text' => 'nullable|string|max:100',
            'action_button_text_en' => 'nullable|string|max:100',
            'header_color' => 'nullable|string|max:20',
            'priority_color' => 'nullable|string|max:20',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $template->update($request->all());
        $template->refresh();

        // Add available variables
        $template->available_variables_list = PortalLogisticeEmailTemplate::getAvailableVariables(
            $template->notification_type
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث القالب بنجاح',
            'message_en' => 'Template updated successfully',
            'data' => $template,
        ], 200);
    }

    /**
     * Delete template (soft delete)
     * DELETE /api/v1/portallogistice/admin/email-templates/{id}
     */
    public function destroy($id)
    {
        $template = PortalLogisticeEmailTemplate::findOrFail($id);
        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف القالب بنجاح',
            'message_en' => 'Template deleted successfully',
        ], 200);
    }

    /**
     * Preview template with sample data
     * POST /api/v1/portallogistice/admin/email-templates/{id}/preview
     */
    public function preview(Request $request, $id)
    {
        $template = PortalLogisticeEmailTemplate::findOrFail($id);
        
        // Create a sample notification for preview
        $sampleNotification = new \App\Models\PortalLogisticeNotification([
            'type' => $template->notification_type,
            'title' => $template->subject ?? 'Sample Title',
            'title_en' => $template->subject_en ?? 'Sample Title',
            'description' => $template->body ?? 'Sample description',
            'description_en' => $template->body_en ?? 'Sample description',
            'priority' => $template->priority ?? 'normal',
            'status' => 'pending',
        ]);

        // This would render the email - for now just return the processed template
        return response()->json([
            'success' => true,
            'data' => [
                'template' => $template,
                'preview_data' => [
                    'subject' => $this->replaceVariables($template->subject ?? '', $template->notification_type),
                    'subject_en' => $this->replaceVariables($template->subject_en ?? '', $template->notification_type),
                    'body' => $this->replaceVariables($template->body ?? '', $template->notification_type),
                    'body_en' => $this->replaceVariables($template->body_en ?? '', $template->notification_type),
                ],
            ],
        ], 200);
    }

    /**
     * Replace variables in template text with sample data
     */
    private function replaceVariables(string $text, string $notificationType): string
    {
        $variables = [
            'user_name' => 'أحمد محمد',
            'contract_id' => '12345',
            'denial_reason' => 'المستندات غير مكتملة',
            'rejection_reason' => 'المستندات غير مكتملة',
            'contract_type' => 'بيع',
            'document_type' => 'هوية وطنية',
            'amount' => '5,000 ريال',
            'payment_date' => '2025-01-10',
            'days_overdue' => '5',
            'deadline' => '2025-01-15',
            'login_identifier' => 'user@example.com',
            'password' => '********',
            'login_url' => config('app.url') . '/portallogistice/login',
            'user_email' => 'user@example.com',
            'user_phone' => '0501234567',
            'user_national_id' => '1234567890',
        ];

        foreach ($variables as $key => $value) {
            $text = str_replace('{' . $key . '}', $value, $text);
        }

        return $text;
    }
}
