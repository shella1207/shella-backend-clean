<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserNotification;
use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Brian2694\Toastr\Facades\Toastr;

class NotificationBombardmentController extends Controller
{
    /**
     * Show notification bombardment interface
     */
    public function index()
    {
        $userStats = [
            'total_users' => User::where('status', 1)->count(),
            'users_with_fcm' => User::whereNotNull('cm_firebase_token')->where('status', 1)->count(),
            'android_users' => User::whereNotNull('cm_firebase_token')->where('status', 1)->where('cm_firebase_token', 'like', '%android%')->count(),
            'ios_users' => User::whereNotNull('cm_firebase_token')->where('status', 1)->where('cm_firebase_token', 'like', '%ios%')->count(),
        ];

        $recentBombardments = UserNotification::where('data', 'like', '%bombardment%')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('admin-views.business-settings.notification-bombardment', compact('userStats', 'recentBombardments'));
    }

    /**
     * Execute notification bombardment
     */
    public function executeBombardment(Request $request)
    {
        $request->validate([
            'platform' => 'required|in:android,ios,all',
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:500',
            'store_url' => 'required|url',
            'bombardment_type' => 'required|in:immediate,staggered',
            'intervals' => 'required_if:bombardment_type,staggered|array',
            'intervals.*' => 'integer|min:1|max:1440' // minutes
        ]);

        try {
            $platform = $request->platform;
            $title = $request->title;
            $message = $request->message;
            $storeUrl = $request->store_url;
            $bombardmentType = $request->bombardment_type;
            $intervals = $request->intervals ?? [5, 15, 30]; // Default: 5min, 15min, 30min

            // Get target users
            $usersQuery = User::whereNotNull('cm_firebase_token')->where('status', 1);
            
            if ($platform !== 'all') {
                // Simple platform detection based on FCM token patterns
                if ($platform === 'android') {
                    $usersQuery->where('cm_firebase_token', 'not like', '%ios%');
                } else {
                    $usersQuery->where('cm_firebase_token', 'like', '%ios%');
                }
            }

            $users = $usersQuery->get();
            $totalUsers = $users->count();

            if ($totalUsers === 0) {
                Toastr::error('No users found with FCM tokens for the selected platform.');
                return back();
            }

            if ($bombardmentType === 'immediate') {
                // Send all notifications immediately
                $this->sendBombardmentNotifications($users, $title, $message, $storeUrl, 'immediate');
                Toastr::success("Bombardment completed! Sent to {$totalUsers} users immediately.");
            } else {
                // Send staggered notifications
                $this->scheduleStaggeredBombardment($users, $title, $message, $storeUrl, $intervals);
                Toastr::success("Staggered bombardment scheduled! Will send to {$totalUsers} users over " . count($intervals) . " intervals.");
            }

            return back();

        } catch (\Exception $e) {
            Log::error('Notification Bombardment Error: ' . $e->getMessage());
            Toastr::error('Error executing bombardment: ' . $e->getMessage());
            return back();
        }
    }

    /**
     * Send bombardment notifications
     */
    private function sendBombardmentNotifications($users, $title, $message, $storeUrl, $type)
    {
        $sentCount = 0;
        $failedCount = 0;

        foreach ($users as $user) {
            try {
                $notificationData = [
                    'title' => $title,
                    'description' => $message,
                    'image' => 'https://shellafood.com/public/assets/admin/img/logo.png',
                    'type' => 'app_update_bombardment'
                ];

                // Send push notification
                Helpers::send_push_notif_to_device(
                    $user->cm_firebase_token,
                    $notificationData,
                    $storeUrl
                );

                // Log notification
                UserNotification::create([
                    'user_id' => $user->id,
                    'data' => json_encode(array_merge($notificationData, [
                        'bombardment_type' => $type,
                        'store_url' => $storeUrl,
                        'sent_at' => now()
                    ])),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                $sentCount++;

            } catch (\Exception $e) {
                $failedCount++;
                Log::error("Failed to send bombardment notification to user {$user->id}: " . $e->getMessage());
            }
        }

        Log::info("Bombardment completed: Sent={$sentCount}, Failed={$failedCount}");
    }

    /**
     * Schedule staggered bombardment
     */
    private function scheduleStaggeredBombardment($users, $title, $message, $storeUrl, $intervals)
    {
        $userChunks = $users->chunk(ceil($users->count() / count($intervals)));
        
        foreach ($intervals as $index => $intervalMinutes) {
            if (isset($userChunks[$index])) {
                $chunkUsers = $userChunks[$index];
                
                // Schedule the notification for this interval
                \App\Jobs\SendBombardmentNotification::dispatch(
                    $chunkUsers,
                    $title,
                    $message,
                    $storeUrl,
                    $intervalMinutes
                )->delay(now()->addMinutes($intervalMinutes));
            }
        }
    }

    /**
     * Get bombardment statistics
     */
    public function getBombardmentStats()
    {
        $stats = [
            'total_bombardments' => UserNotification::where('data', 'like', '%bombardment%')->count(),
            'today_bombardments' => UserNotification::where('data', 'like', '%bombardment%')
                ->whereDate('created_at', today())
                ->count(),
            'success_rate' => $this->calculateSuccessRate(),
            'platform_distribution' => $this->getPlatformDistribution()
        ];

        return response()->json($stats);
    }

    private function calculateSuccessRate()
    {
        $total = UserNotification::where('data', 'like', '%bombardment%')->count();
        $failed = UserNotification::where('data', 'like', '%bombardment%')
            ->where('data', 'like', '%"failed":true%')
            ->count();
        
        return $total > 0 ? round((($total - $failed) / $total) * 100, 2) : 0;
    }

    private function getPlatformDistribution()
    {
        return [
            'android' => UserNotification::where('data', 'like', '%bombardment%')
                ->where('data', 'like', '%android%')
                ->count(),
            'ios' => UserNotification::where('data', 'like', '%bombardment%')
                ->where('data', 'like', '%ios%')
                ->count()
        ];
    }
}
