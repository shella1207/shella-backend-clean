<?php

namespace App\Console\Commands;

use App\Models\PortalLogistice;
use App\Models\PortalLogisticeNotification;
use App\Mail\PortalLogisticeNotificationMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class CheckOverdueReceipts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'portal:check-overdue-receipts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for overdue receipt uploads and send notifications';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Checking for overdue receipts...');
        
        // Find contracts where:
        // - Status is approved
        // - Contract type is selling
        // - Receipt not uploaded
        // - Deadline has passed
        $overdueContracts = PortalLogistice::where('contract_type', 'selling')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->whereNull('receipt_uploaded_at')
            ->where('receipt_upload_deadline', '<=', now())
            ->with('user')
            ->get();
        
        // Filter out contracts that already have overdue notification in last 24 hours
        $overdueContracts = $overdueContracts->filter(function($contract) {
            $recentNotification = PortalLogisticeNotification::where('user_id', $contract->user_id)
                ->where('type', PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT)
                ->where('related_contract_id', $contract->id)
                ->where(function($q) {
                    $q->where('description', 'like', '%متأخر%')
                      ->orWhere('description', 'like', '%overdue%');
                })
                ->where('created_at', '>', now()->subDay())
                ->first();
            
            return !$recentNotification;
        });
        
        $count = 0;
        $errors = 0;
        
        foreach ($overdueContracts as $contract) {
            $daysOverdue = now()->diffInDays($contract->receipt_upload_deadline);
            
            // Create notification
            $notification = PortalLogisticeNotification::create([
                'user_id' => $contract->user_id,
                'national_id' => $contract->national_id,
                'type' => PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT,
                'title' => 'تذكير: انتهت مهلة رفع الإيصال',
                'title_en' => 'Reminder: Receipt Upload Deadline Passed',
                'description' => 'انتهت مهلة رفع إيصال السداد للعقد رقم ' . ($contract->contract_number ?? $contract->id) . '. يرجى الرفع في أقرب وقت. (متأخر ' . $daysOverdue . ' يوم)',
                'description_en' => 'Receipt upload deadline has passed for contract #' . ($contract->contract_number ?? $contract->id) . '. Please upload as soon as possible. (' . $daysOverdue . ' days overdue)',
                'priority' => PortalLogisticeNotification::PRIORITY_URGENT,
                'deadline' => $contract->receipt_upload_deadline,
                'status' => PortalLogisticeNotification::STATUS_PENDING,
                'action_url' => '/dashboard/tasks?action=upload_receipt&contract_id=' . $contract->id,
                'related_contract_id' => $contract->id,
            ]);
            
            // Send email
            if ($contract->user && $contract->user->email) {
                try {
                    Mail::to($contract->user->email)->send(new PortalLogisticeNotificationMail($notification));
                    $count++;
                    $this->info("✓ Email sent to {$contract->user->email} for contract #{$contract->id} ({$daysOverdue} days overdue)");
                } catch (\Exception $e) {
                    $errors++;
                    $this->error("✗ Failed to send email to {$contract->user->email} for contract #{$contract->id}: " . $e->getMessage());
                    \Log::error('Failed to send overdue receipt email', [
                        'contract_id' => $contract->id,
                        'user_id' => $contract->user_id,
                        'error' => $e->getMessage()
                    ]);
                }
            } else {
                $this->warn("⚠ No email address for contract #{$contract->id} (user_id: {$contract->user_id})");
            }
        }
        
        $this->info("Processed {$overdueContracts->count()} overdue contracts. Sent {$count} emails. Errors: {$errors}");
        
        return 0;
    }
}
