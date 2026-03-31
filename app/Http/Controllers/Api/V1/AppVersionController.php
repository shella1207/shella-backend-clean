<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AppVersionController extends Controller
{
    /**
     * Check app version and return update status
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkVersion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'platform' => 'required|in:android,ios',
            'current'  => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $platform = $request->platform;
            $currentVersion = $request->current;

            $versionData = AppVersion::where('platform', $platform)->first();

            if (!$versionData) {
                return response()->json([
                    'action' => 'none',
                    'message' => 'No version data found for platform: ' . $platform
                ], 404);
            }

            // Compare versions using version_compare
            $cmpMin = version_compare($currentVersion, $versionData->min_supported_version);
            $cmpLatest = version_compare($currentVersion, $versionData->latest_version);
            
            // Calculate version difference for smart force update
            $versionDifference = version_compare($versionData->latest_version, $currentVersion);

            // NUCLEAR FORCE UPDATE - Force ALL old versions
            $action = 'force'; // Always force update for old versions
            $updateAvailable = true;

            // Only allow the latest version
            if ($currentVersion === $versionData->latest_version) {
                $action = 'none';
                $updateAvailable = false;
            }

            return response()->json([
                'action' => $action,
                'latest_version' => $versionData->latest_version,
                'min_supported_version' => $versionData->latest_version, // Set to latest to force all old versions
                'current_version' => $currentVersion,
                'release_notes' => $versionData->release_notes,
                'store_url' => $versionData->store_url,
                'update_available' => $updateAvailable,
                'force_update' => $action === 'force',
                'message' => $action === 'force' ? 'Your app version is outdated. Please update immediately.' : 'You are using the latest version.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'action' => 'force', // Even on error, force update
                'message' => 'Update required: ' . $e->getMessage(),
                'force_update' => true
            ], 500);
        }
    }

    /**
     * Get all version data (for admin)
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllVersions()
    {
        try {
            $versions = AppVersion::all();
            return response()->json([
                'success' => true,
                'data' => $versions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching versions: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send update notification to all users with old app versions
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendUpdateNotification(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'platform' => 'required|in:android,ios',
                'target_version' => 'required|string', // Send to users below this version
                'title' => 'required|string',
                'message' => 'required|string',
                'store_url' => 'required|url'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'errors' => $validator->errors()
                ], 400);
            }

            $platform = $request->platform;
            $targetVersion = $request->target_version;
            $title = $request->title;
            $message = $request->message;
            $storeUrl = $request->store_url;

            // Get all users with FCM tokens
            $users = \App\Models\User::whereNotNull('cm_firebase_token')
                ->where('status', 1)
                ->get();

            $sentCount = 0;
            $failedCount = 0;

            foreach ($users as $user) {
                try {
                    // Create notification data with proper structure for system notifications
                    $notificationData = [
                        'title' => $title,
                        'description' => $message,
                        'image' => 'https://shellafood.com/public/assets/admin/img/logo.png',
                        'type' => 'app_update'
                    ];

                    // Send push notification with click action
                    \App\CentralLogics\Helpers::send_push_notif_to_device(
                        $user->cm_firebase_token, 
                        $notificationData,
                        $storeUrl // This will be used as click_action for app store
                    );

                    // Log notification in database
                    \App\Models\UserNotification::create([
                        'user_id' => $user->id,
                        'data' => json_encode($notificationData),
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);

                    $sentCount++;

                } catch (\Exception $e) {
                    $failedCount++;
                    \Log::error("Failed to send update notification to user {$user->id}: " . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Update notifications sent successfully',
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
                'total_users' => $users->count()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error sending update notifications: ' . $e->getMessage()
            ], 500);
        }
    }
}
