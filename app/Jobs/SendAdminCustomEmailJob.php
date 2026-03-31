<?php

namespace App\Jobs;

use App\Mail\AdminCustomEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * SendAdminCustomEmailJob
 * 
 * Queued job to send admin custom emails in CLI context (bypasses PHP-FPM SMTP auth restrictions)
 * This job runs in CLI context via queue workers, where SMTP authentication works correctly.
 */
class SendAdminCustomEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [30, 60]; // Retry after 30s, then 60s

    public $subject;
    public $body;
    public $recipientEmail;
    public $adminId;
    public $templateId;

    /**
     * Create a new job instance.
     *
     * @param string $subject
     * @param string $body
     * @param string $recipientEmail
     * @param int|null $adminId
     * @param int|null $templateId
     */
    public function __construct(string $subject, string $body, string $recipientEmail, ?int $adminId = null, ?int $templateId = null)
    {
        $this->subject = $subject;
        $this->body = $body;
        $this->recipientEmail = $recipientEmail;
        $this->adminId = $adminId;
        $this->templateId = $templateId;
    }

    /**
     * Execute the job.
     * This runs in CLI context via queue worker, so SMTP auth should work.
     */
    public function handle(): void
    {
        try {
            Log::info('SendAdminCustomEmailJob: Starting email send (CLI context)', [
                'recipient' => $this->recipientEmail,
                'subject' => $this->subject,
                'template_id' => $this->templateId,
                'admin_id' => $this->adminId,
            ]);

            $mailable = new AdminCustomEmail($this->subject, $this->body, $this->recipientEmail);
            
            // Send synchronously - we're already in CLI context via queue worker
            Mail::to($this->recipientEmail)->send($mailable);

            Log::info('SendAdminCustomEmailJob: Email sent successfully', [
                'recipient' => $this->recipientEmail,
                'subject' => $this->subject,
                'template_id' => $this->templateId,
                'admin_id' => $this->adminId,
            ]);
        } catch (\Exception $e) {
            Log::error('SendAdminCustomEmailJob: Failed to send email', [
                'recipient' => $this->recipientEmail,
                'subject' => $this->subject,
                'error' => $e->getMessage(),
                'error_class' => get_class($e),
                'admin_id' => $this->adminId,
            ]);
            
            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendAdminCustomEmailJob: Job failed after all retries', [
            'recipient' => $this->recipientEmail,
            'subject' => $this->subject,
            'error' => $exception->getMessage(),
            'admin_id' => $this->adminId,
        ]);
    }
}
