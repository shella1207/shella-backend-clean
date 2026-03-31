<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * SecurityAlert
 *
 * Mailable class for sending security alerts
 * Implements NASA-level security notification system
 */
class SecurityAlert extends Mailable
{
    use Queueable, SerializesModels;

    public string $event;
    public array $data;
    public string $severity;

    /**
     * Create a new message instance.
     */
    public function __construct(string $event, array $data)
    {
        $this->event = $event;
        $this->data = $data;
        $this->severity = $this->determineSeverity($event);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = "[SECURITY ALERT] {$this->severity} - {$this->event}";
        
        return new Envelope(
            subject: $subject,
            priority: $this->getPriority(),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.security-alert',
            with: [
                'event' => $this->event,
                'data' => $this->data,
                'severity' => $this->severity,
                'timestamp' => now()->format('Y-m-d H:i:s T'),
                'ip_address' => $this->data['ip_address'] ?? 'Unknown',
                'user_agent' => $this->data['user_agent'] ?? 'Unknown',
                'request_url' => $this->data['request_url'] ?? 'Unknown',
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    /**
     * Determine severity level
     */
    private function determineSeverity(string $event): string
    {
        $highSeverityEvents = [
            'sql_injection_attempt',
            'command_injection_attempt',
            'privilege_escalation_attempt',
            'session_hijacking_attempt',
            'threat_detected'
        ];

        $mediumSeverityEvents = [
            'xss_attempt',
            'path_traversal_attempt',
            'file_upload_violation',
            'rapid_login_attempts'
        ];

        if (in_array($event, $highSeverityEvents)) {
            return 'HIGH';
        }

        if (in_array($event, $mediumSeverityEvents)) {
            return 'MEDIUM';
        }

        return 'LOW';
    }

    /**
     * Get email priority based on severity
     */
    private function getPriority(): int
    {
        return match($this->severity) {
            'HIGH' => 1, // Highest priority
            'MEDIUM' => 3, // Normal priority
            'LOW' => 5, // Low priority
            default => 3
        };
    }
}
