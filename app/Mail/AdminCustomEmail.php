<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminCustomEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $subject;
    public $body;
    public $recipientEmail;

    /**
     * Create a new message instance.
     *
     * @param string $subject
     * @param string $body
     * @param string $recipientEmail
     */
    public function __construct($subject, $body, $recipientEmail = null)
    {
        $this->subject = $subject;
        $this->body = $body;
        $this->recipientEmail = $recipientEmail;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject($this->subject)
                    ->view('emails.admin-custom-email')
                    ->with([
                        'subject' => $this->subject,
                        'body' => $this->body,
                    ]);
    }
}
