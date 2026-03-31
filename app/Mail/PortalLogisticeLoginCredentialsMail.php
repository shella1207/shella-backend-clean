<?php

namespace App\Mail;

use App\Models\PortalLogisticeUser;
use App\Models\PortalLogisticeEmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
/**
 * Portal Logistics Login Credentials Email
 * 
 * Sends login credentials to newly created users
 * Supports database template customization if available
 * NOTE: Sends synchronously (not queued) to ensure immediate delivery
 */
class PortalLogisticeLoginCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $password;
    public $loginIdentifier;
    public $emailTemplate;

    /**
     * Create a new message instance.
     *
     * @param PortalLogisticeUser $user
     * @param string $password Plain text password (before hashing)
     */
    public function __construct(PortalLogisticeUser $user, string $password)
    {
        $this->user = $user;
        $this->password = $password;
        
        // Determine login identifier (email, phone, or national_id)
        if ($user->email) {
            $this->loginIdentifier = $user->email;
        } elseif ($user->phone) {
            $this->loginIdentifier = $user->phone;
        } else {
            $this->loginIdentifier = $user->national_id;
        }

        // Get database template if available
        $this->emailTemplate = PortalLogisticeEmailTemplate::getTemplateForType('user_login_credentials');
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        // Use database template if available, otherwise use default
        if ($this->emailTemplate) {
            return $this->buildFromTemplate();
        }
        
        return $this->buildDefault();
    }

    /**
     * Build email from database template
     */
    private function buildFromTemplate()
    {
        $template = $this->emailTemplate;
        
        // Replace variables in subject and body
        $subject = $template->subject 
            ? $this->replaceVariables($template->subject)
            : 'بيانات تسجيل الدخول | Login Credentials';
            
        $subjectEn = $template->subject_en 
            ? $this->replaceVariables($template->subject_en)
            : null;
            
        $body = $template->body 
            ? $this->replaceVariables($template->body)
            : null;
            
        $bodyEn = $template->body_en 
            ? $this->replaceVariables($template->body_en)
            : null;

        // Build action URL (login URL) - use frontend URL
        $loginUrl = 'https://portallogisticejoin-as-investor.com/login';

        // Final subject (bilingual if both exist)
        $finalSubject = $subjectEn ? $subject . ' | ' . $subjectEn : $subject;
        
        $mail = $this->subject($finalSubject)
            ->view('emails.portal-logistice-login-credentials', [
                'user' => $this->user,
                'password' => $this->password,
                'loginIdentifier' => $this->loginIdentifier,
                'template' => $template,
                'emailSubject' => $subject,
                'emailSubjectEn' => $subjectEn,
                'emailBody' => $body,
                'emailBodyEn' => $bodyEn,
                'headerColor' => $template->header_color ?? '#667eea',
                'loginUrl' => $loginUrl,
                'useTemplate' => true,
            ]);
        
        // Attach contractor info PDF if exists
        if ($this->user->contractor_info_pdf_path) {
            $pdfPath = Storage::disk('public')->path($this->user->contractor_info_pdf_path);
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
    private function buildDefault()
    {
        $subject = 'بيانات تسجيل الدخول | Login Credentials';
        
        $mail = $this->subject($subject)
            ->view('emails.portal-logistice-login-credentials', [
                'user' => $this->user,
                'password' => $this->password,
                'loginIdentifier' => $this->loginIdentifier,
                'useTemplate' => false,
            ]);
        
        // Attach contractor info PDF if exists
        if ($this->user->contractor_info_pdf_path) {
            $pdfPath = Storage::disk('public')->path($this->user->contractor_info_pdf_path);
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
     * Replace variables in template text
     */
    private function replaceVariables(string $text): string
    {
        $loginUrl = 'https://portallogisticejoin-as-investor.com/login';
        
        $variables = [
            '{user_name}' => $this->user->full_name ?? ($this->user->first_name . ' ' . $this->user->family_name),
            '{login_identifier}' => $this->loginIdentifier,
            '{password}' => $this->password,
            '{login_url}' => $loginUrl,
            '{user_email}' => $this->user->email ?? 'N/A',
            '{user_phone}' => $this->user->phone ?? 'N/A',
            '{user_national_id}' => $this->user->national_id ?? 'N/A',
        ];

        return str_replace(array_keys($variables), array_values($variables), $text);
    }
}
