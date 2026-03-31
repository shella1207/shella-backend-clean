<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\UserNotification;
use App\CentralLogics\Helpers;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendBombardmentNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $users;
    protected $title;
    protected $message;
    protected $storeUrl;

    /**
     * Create a new job instance.
     */
    public function __construct($users, $title, $message, $storeUrl)
    {
        $this->users = $users;
        $this->title = $title;
        $this->message = $message;
        $this->storeUrl = $storeUrl;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $sentCount = 0;
        $failedCount = 0;

        foreach ($this->users as $user) {
            try {
                $notificationData = [
                    'title' => $this->title,
                    'description' => $this->message,
                    'image' => 'https://shellafood.com/public/assets/admin/img/logo.png',
                    'type' => 'app_update_bombardment'
                ];

                // Send push notification
                Helpers::send_push_notif_to_device(
                    $user->cm_firebase_token,
                    $notificationData,
                    $this->storeUrl
                );

                // Log notification
                UserNotification::create([
                    'user_id' => $user->id,
                    'data' => json_encode(array_merge($notificationData, [
                        'bombardment_type' => 'staggered',
                        'store_url' => $this->storeUrl,
                        'sent_at' => now()
                    ])),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                $sentCount++;

            } catch (\Exception $e) {
                $failedCount++;
                Log::error("Failed to send staggered bombardment notification to user {$user->id}: " . $e->getMessage());
            }
        }

        Log::info("Staggered bombardment completed: Sent={$sentCount}, Failed={$failedCount}");
    }
}
