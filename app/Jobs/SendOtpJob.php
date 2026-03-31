<?php

namespace App\Jobs;

use App\Traits\SmsGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * SendOtpJob
 * 
 * Aziz (24yo dev): Async job to send OTP SMS without blocking auth endpoints 🚀
 * This job handles SMS sending after rate limiting and DB updates are done.
 * 
 * Context values: 'phone_verification', 'registration', 'login', 'forgot_password'
 */
class SendOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Phone number to send OTP to
     *
     * @var string
     */
    public $phone;

    /**
     * OTP code to send
     *
     * @var string
     */
    public $otp;

    /**
     * Context for SMS message customization
     *
     * @var string
     */
    public $context;

    /**
     * Create a new job instance.
     *
     * @param string $phone
     * @param string $otp
     * @param string $context
     */
    public function __construct(string $phone, string $otp, string $context = 'general')
    {
        $this->phone = $phone;
        $this->otp = $otp;
        $this->context = $context;
    }

    /**
     * Execute the job.
     * 
     * Aziz: This runs asynchronously, so we can't return errors to the user.
     * We log failures instead - if SMS fails, user can request OTP again.
     */
    public function handle(): void
    {
        try {
            $response = SmsGateway::sendSms($this->phone, $this->otp, $this->context);
            
            if ($response !== 'success') {
                Log::error('SendOtpJob: SMS sending failed', [
                    'phone' => $this->phone,
                    'context' => $this->context,
                    'response' => $response,
                    'otp' => substr($this->otp, 0, 2) . '****' // Log partial OTP for security
                ]);
            } else {
                Log::info('SendOtpJob: SMS sent successfully', [
                    'phone' => $this->phone,
                    'context' => $this->context
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('SendOtpJob: Exception while sending SMS', [
                'phone' => $this->phone,
                'context' => $this->context,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }
    }
}

