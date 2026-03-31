<?php

namespace App\Mail;

use App\Models\PortalLogisticeNotification;
use App\Models\PortalLogisticeEmailTemplate;
use App\Helpers\PortalLogisticeEmailHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Storage;

/**
 * Portal Logistics Notification Email
 * 
 * Sends email notifications to users when notifications are created
 * Supports bilingual content (Arabic + English)
 * Uses database templates if available, falls back to default template
 */
class PortalLogisticeNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $notification;
    public $user;
    public $emailTemplate;

    /**
     * Create a new message instance.
     *
     * @param PortalLogisticeNotification $notification
     */
    public function __construct(PortalLogisticeNotification $notification)
    {
        $this->notification = $notification;
        $this->user = $notification->user;
        $this->emailTemplate = PortalLogisticeEmailHelper::getEmailTemplate($notification);
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $notification = $this->notification;
        $user = $this->user;
        $template = $this->emailTemplate;
        
        // If template exists, use it; otherwise use default behavior
        if ($template) {
            return $this->buildFromTemplate($template, $notification, $user);
        }
        
        // Fallback to default template (original behavior)
        return $this->buildDefault($notification, $user);
    }

    /**
     * Build email from database template
     */
    private function buildFromTemplate(PortalLogisticeEmailTemplate $template, PortalLogisticeNotification $notification, $user)
    {
        // Replace variables in subject and body
        $subject = $template->subject 
            ? PortalLogisticeEmailHelper::replaceVariables($template->subject, $notification)
            : ($notification->title_en ? $notification->title . ' | ' . $notification->title_en : $notification->title);
            
        $subjectEn = $template->subject_en 
            ? PortalLogisticeEmailHelper::replaceVariables($template->subject_en, $notification)
            : ($notification->title_en ?? null);
            
        $body = $template->body 
            ? PortalLogisticeEmailHelper::replaceVariables($template->body, $notification)
            : $notification->description;
            
        $bodyEn = $template->body_en 
            ? PortalLogisticeEmailHelper::replaceVariables($template->body_en, $notification)
            : $notification->description_en;

        // Determine priority badge color (use template override if available)
        $priorityColors = [
            'urgent' => '#dc3545',    // Red
            'normal' => '#0d6efd',     // Blue
            'low' => '#6c757d',        // Gray
        ];
        
        $priorityColor = $template->priority_color 
            ?: ($priorityColors[$template->priority] ?? $priorityColors[$notification->priority] ?? '#0d6efd');
        
        // Format deadline if exists
        $deadlineText = null;
        $deadlineHours = null;
        if ($notification->deadline) {
            $deadlineHours = $notification->hours_remaining;
            if ($deadlineHours !== null) {
                if ($deadlineHours < 0) {
                    $deadlineText = 'منتهي';
                } elseif ($deadlineHours < 24) {
                    $deadlineText = 'متبقي ' . round($deadlineHours) . ' ساعة';
                } else {
                    $deadlineText = 'متبقي ' . round($deadlineHours / 24) . ' يوم';
                }
            }
        }
        
        // Build action URL (full URL if relative path)
        $actionUrl = $notification->action_url;
        if ($actionUrl && !filter_var($actionUrl, FILTER_VALIDATE_URL)) {
            $actionUrl = config('app.url') . $actionUrl;
        }

        // Action button text
        $actionButtonText = $template->action_button_text ?? 'عرض التفاصيل / View Details';
        $actionButtonTextEn = $template->action_button_text_en ?? null;

        // Final subject (bilingual if both exist)
        $finalSubject = $subjectEn ? $subject . ' | ' . $subjectEn : $subject;
        
        $mail = $this->subject($finalSubject)
            ->view('emails.portal-logistice-notification', [
                'notification' => $notification,
                'user' => $user,
                'template' => $template,
                'emailSubject' => $subject,
                'emailSubjectEn' => $subjectEn,
                'emailBody' => $body,
                'emailBodyEn' => $bodyEn,
                'priorityColor' => $priorityColor,
                'headerColor' => $template->header_color ?? '#667eea',
                'deadlineText' => $deadlineText,
                'deadlineHours' => $deadlineHours,
                'actionUrl' => $actionUrl,
                'includeActionButton' => $template->include_action_button,
                'actionButtonText' => $actionButtonText,
                'actionButtonTextEn' => $actionButtonTextEn,
                'useTemplate' => true,
            ]);
        
        // Attach contractor info PDF if this is a contract approval and PDF exists
        if ($notification->type === PortalLogisticeNotification::TYPE_CONTRACT_APPROVED && $user && $user->contractor_info_pdf_path) {
            $pdfPath = Storage::disk('public')->path($user->contractor_info_pdf_path);
            if (file_exists($pdfPath)) {
                $mail->attach($pdfPath, [
                    'as' => 'contractor_info.pdf',
                    'mime' => 'application/pdf',
                ]);
            }
        }
        
        return $mail;
    }

    /**
     * Build email with default template (original behavior)
     */
    private function buildDefault(PortalLogisticeNotification $notification, $user)
    {
        // Determine priority badge color
        $priorityColors = [
            'urgent' => '#dc3545',    // Red
            'normal' => '#0d6efd',     // Blue
            'low' => '#6c757d',        // Gray
        ];
        
        $priorityColor = $priorityColors[$notification->priority] ?? '#0d6efd';
        
        // Format deadline if exists
        $deadlineText = null;
        $deadlineHours = null;
        if ($notification->deadline) {
            $deadlineHours = $notification->hours_remaining;
            if ($deadlineHours !== null) {
                if ($deadlineHours < 0) {
                    $deadlineText = 'منتهي';
                } elseif ($deadlineHours < 24) {
                    $deadlineText = 'متبقي ' . round($deadlineHours) . ' ساعة';
                } else {
                    $deadlineText = 'متبقي ' . round($deadlineHours / 24) . ' يوم';
                }
            }
        }
        
        // Build action URL (full URL if relative path)
        $actionUrl = $notification->action_url;
        if ($actionUrl && !filter_var($actionUrl, FILTER_VALIDATE_URL)) {
            $actionUrl = config('app.url') . $actionUrl;
        }
        
        // Subject line (bilingual)
        $subject = $notification->title_en ? 
            $notification->title . ' | ' . $notification->title_en : 
            $notification->title;
        
        $mail = $this->subject($subject)
            ->view('emails.portal-logistice-notification', [
                'notification' => $notification,
                'user' => $user,
                'priorityColor' => $priorityColor,
                'deadlineText' => $deadlineText,
                'deadlineHours' => $deadlineHours,
                'actionUrl' => $actionUrl,
                'useTemplate' => false,
            ]);
        
        // Attach contractor info PDF if this is a contract approval and PDF exists
        if ($notification->type === PortalLogisticeNotification::TYPE_CONTRACT_APPROVED && $user && $user->contractor_info_pdf_path) {
            $pdfPath = Storage::disk('public')->path($user->contractor_info_pdf_path);
            if (file_exists($pdfPath)) {
                $mail->attach($pdfPath, [
                    'as' => 'contractor_info.pdf',
                    'mime' => 'application/pdf',
                ]);
            }
        }
        
        return $mail;
    }
}
