<?php

namespace App\Services;

use App\Models\User;
use App\Models\WalletRecipient;
use App\CentralLogics\CustomerLogic;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Services\Transactions\DebitTransactionService;
use Carbon\Carbon;

/**
 * WalletTransferService
 * 
 * Aziz - Service class for handling peer-to-peer wallet transfers 💸
 * Handles validation, execution, and notifications for money transfers between users
 * 
 * Features:
 * - Validate recipient exists and is active
 * - Check sender balance (regular wallet or Qidha)
 * - Respect Qidha spending limits (daily + per transaction)
 * - Execute transfers with database transactions
 * - Send push notifications
 * - Save recipients for future transfers
 */
class WalletTransferService
{
    protected $debitTransactionService;

    public function __construct()
    {
        $this->debitTransactionService = new DebitTransactionService();
    }

    /**
     * Validate recipient by phone number
     * 
     * Aziz - Check if recipient exists, is active, and not same as sender 🔍
     * 
     * @param string $phone
     * @param int $senderId
     * @return array
     */
    public function validateRecipient(string $phone, int $senderId): array
    {
        // Find user by phone
        $recipient = User::where('phone', $phone)->first();

        if (!$recipient) {
            return [
                'success' => false,
                'message' => 'هذا الرقم غير مسجل في النظام',
                'error_code' => 'USER_NOT_FOUND'
            ];
        }

        // Check if trying to send to self
        if ($recipient->id == $senderId) {
            return [
                'success' => false,
                'message' => 'لا يمكنك التحويل لنفسك',
                'error_code' => 'CANNOT_TRANSFER_TO_SELF'
            ];
        }

        // Check if recipient is active
        if ($recipient->status != 1) {
            return [
                'success' => false,
                'message' => 'هذا المستخدم غير نشط',
                'error_code' => 'USER_INACTIVE'
            ];
        }

        return [
            'success' => true,
            'user' => [
                'id' => $recipient->id,
                'name' => $recipient->f_name . ' ' . $recipient->l_name,
                'phone' => $recipient->phone,
                'image' => $recipient->image_full_url,
                'status' => 'active'
            ]
        ];
    }

    /**
     * Validate sender has sufficient balance
     * 
     * Aziz - Check if sender can afford the transfer 💰
     * 
     * @param User $sender
     * @param float $amount
     * @param string $paymentSource ('wallet' or 'wallet_qidha')
     * @return array
     */
    public function validateSenderBalance(User $sender, float $amount, string $paymentSource): array
    {
        if ($paymentSource == 'wallet') {
            // Check regular wallet balance
            if ($sender->wallet_balance < $amount) {
                return [
                    'success' => false,
                    'message' => 'الرصيد غير كافي في المحفظة العادية',
                    'error_code' => 'INSUFFICIENT_BALANCE',
                    'available_balance' => (float) $sender->wallet_balance,
                    'required_amount' => $amount
                ];
            }
        } else if ($paymentSource == 'wallet_qidha') {
            // Check Qidha wallet
            $wallet = Wallet::where('user_id', $sender->id)->first();

            if (!$wallet) {
                return [
                    'success' => false,
                    'message' => 'محفظة قيدها غير موجودة',
                    'error_code' => 'QIDHA_WALLET_NOT_FOUND'
                ];
            }

            if ($wallet->status != 'Active') {
                return [
                    'success' => false,
                    'message' => 'محفظة قيدها غير مفعلة',
                    'error_code' => 'QIDHA_WALLET_INACTIVE',
                    'wallet_status' => $wallet->status
                ];
            }

            // Check purchase limit (per transaction)
            if ($wallet->purchase_limit < $amount) {
                return [
                    'success' => false,
                    'message' => 'لقد تجاوزت الحد الأعلى المسموح للتحويل الواحد',
                    'error_code' => 'PURCHASE_LIMIT_EXCEEDED',
                    'purchase_limit' => (float) $wallet->purchase_limit,
                    'requested_amount' => $amount
                ];
            }

            // Check total available balance
            $totalAvailable = $wallet->available_balance + ($wallet->credit_limit - $wallet->used_balance);
            
            if ($totalAvailable < $amount) {
                return [
                    'success' => false,
                    'message' => 'الرصيد غير كافي في محفظة قيدها',
                    'error_code' => 'INSUFFICIENT_QIDHA_BALANCE',
                    'available_balance' => (float) $totalAvailable,
                    'required_amount' => $amount
                ];
            }

            // Check daily spending limit (24-hour rolling window)
            $debitTransactions = $wallet->transactions()
                ->where('type', 'Debit')
                ->where('created_at', '>=', Carbon::now()->subHours(24))
                ->get();

            $totalSpent = $debitTransactions->sum('amount');

            if (($totalSpent + $amount) > $wallet->purchase_limit) {
                $remaining = $wallet->purchase_limit - $totalSpent;
                
                return [
                    'success' => false,
                    'message' => 'لقد تجاوزت الحد اليومي المسموح خلال 24 ساعة',
                    'error_code' => 'DAILY_LIMIT_EXCEEDED',
                    'daily_limit' => (float) $wallet->purchase_limit,
                    'already_spent' => (float) $totalSpent,
                    'remaining' => (float) max(0, $remaining),
                    'requested_amount' => $amount
                ];
            }
        }

        return ['success' => true];
    }

    /**
     * Execute peer-to-peer transfer
     * 
     * Aziz - The main transfer logic with full validation and DB transaction 🚀
     * 
     * @param User $sender
     * @param string $recipientPhone
     * @param float $amount
     * @param string $paymentSource
     * @param bool $saveRecipient
     * @param string|null $recipientNickname
     * @return array
     */
    public function executeTransfer(
        User $sender,
        string $recipientPhone,
        float $amount,
        string $paymentSource,
        bool $saveRecipient = false,
        ?string $recipientNickname = null,
        ?string $message = null
    ): array {
        
        // Step 1: Validate recipient
        $recipientValidation = $this->validateRecipient($recipientPhone, $sender->id);
        if (!$recipientValidation['success']) {
            return $recipientValidation;
        }

        $recipient = User::where('phone', $recipientPhone)->first();

        // Step 2: Validate sender balance
        $balanceValidation = $this->validateSenderBalance($sender, $amount, $paymentSource);
        if (!$balanceValidation['success']) {
            return $balanceValidation;
        }

        // Step 3: Execute transfer in database transaction
        try {
            $transactionId = Str::uuid()->toString();
            
            DB::transaction(function () use (
                $sender,
                $recipient,
                $amount,
                $paymentSource,
                $saveRecipient,
                $recipientNickname,
                $transactionId,
                $message
            ) {
                
                // Debit sender
                if ($paymentSource == 'wallet') {
                    // Debit from regular wallet
                    $sender->wallet_balance -= $amount;
                    $sender->save();
                    
                    // Create wallet transaction record
                    CustomerLogic::create_wallet_transaction(
                        user_id: $sender->id,
                        amount: $amount,
                        transaction_type: 'peer_transfer_sent',
                        referance: "Transfer to {$recipient->phone}",
                        message: $message
                    );
                    
                } else if ($paymentSource == 'wallet_qidha') {
                    // Debit from Qidha wallet
                    $wallet = Wallet::where('user_id', $sender->id)->first();
                    
                    $this->debitTransactionService->handle(
                        wallet: $wallet,
                        amount: $amount,
                        description: "تحويل أموال إلى {$recipient->f_name}",
                        order_id: null
                    );
                    
                    // Also create record in wallet_transactions for history
                    CustomerLogic::create_wallet_transaction(
                        user_id: $sender->id,
                        amount: $amount,
                        transaction_type: 'peer_transfer_sent',
                        referance: "Transfer to {$recipient->phone} via Qidha",
                        message: $message
                    );
                }

                // Credit recipient (always to regular wallet)
                $recipient->wallet_balance += $amount;
                $recipient->save();
                
                // Create wallet transaction record for recipient
                CustomerLogic::create_wallet_transaction(
                    user_id: $recipient->id,
                    amount: $amount,
                    transaction_type: 'peer_transfer_received',
                    referance: "Received from {$sender->phone}",
                    message: $message
                );

                // Save recipient if requested
                if ($saveRecipient) {
                    WalletRecipient::updateOrCreate(
                        [
                            'user_id' => $sender->id,
                            'recipient_phone' => $recipient->phone
                        ],
                        [
                            'recipient_name' => $recipientNickname,
                            'last_transfer_amount' => $amount,
                            'last_transfer_date' => now(),
                        ]
                    );
                    
                    // Increment total transfers
                    WalletRecipient::where('user_id', $sender->id)
                        ->where('recipient_phone', $recipient->phone)
                        ->increment('total_transfers');
                }
            });

            // Step 4: Send notifications (outside transaction)
            $this->sendNotifications($sender, $recipient, $amount, $message);

            // Step 5: Return success response
            // Refresh both sender and recipient to get latest balances
            $sender->refresh();
            $recipient->refresh();
            
            return [
                'success' => true,
                'message' => 'تم التحويل بنجاح',
                'data' => [
                    'transaction_id' => $transactionId,
                    'amount' => (float) $amount,
                    'recipient' => [
                        'name' => $recipient->f_name . ' ' . $recipient->l_name,
                        'phone' => $recipient->phone
                    ],
                    'sender_new_balance' => $paymentSource == 'wallet' 
                        ? (float) $sender->wallet_balance 
                        : (float) ($sender->walletQidha->available_balance ?? 0),
                    'recipient_new_balance' => (float) $recipient->wallet_balance,
                    'transfer_fee' => 0.00, // Currently no transfer fees
                    'payment_source' => $paymentSource,
                    'created_at' => now()->format('Y-m-d H:i:s')
                ]
            ];

        } catch (\Exception $e) {
            \Log::error('Transfer failed: ' . $e->getMessage(), [
                'sender_id' => $sender->id,
                'recipient_phone' => $recipientPhone,
                'amount' => $amount,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => 'فشل التحويل، يرجى المحاولة مرة أخرى',
                'error_code' => 'TRANSFER_FAILED',
                'error_details' => $e->getMessage()
            ];
        }
    }

    /**
     * Send push notifications to sender and recipient
     * 
     * Aziz - Notify both users about the transfer 📲
     * Now includes message if provided 💬
     * 
     * @param User $sender
     * @param User $recipient
     * @param float $amount
     * @param string|null $message
     * @return void
     */
    protected function sendNotifications(User $sender, User $recipient, float $amount, ?string $message = null): void
    {
        try {
            // Notification to sender
            $senderNotification = [
                'title' => 'تم التحويل بنجاح',
                'description' => "تم تحويل {$amount} ريال إلى {$recipient->f_name}",
                'order_id' => '',
                'image' => '',
                'type' => 'wallet_transfer_sent'
            ];
            
            if ($sender->cm_firebase_token) {
                Helpers::send_push_notif_to_device($sender->cm_firebase_token, $senderNotification);
            }

            // Notification to recipient - include message if provided
            // Aziz - Format: "happy eid user a sent you 100 riyal" style 💬
            $recipientDescription = $message 
                ? "{$message} {$sender->f_name} أرسل لك {$amount} ريال"
                : "{$sender->f_name} أرسل لك {$amount} ريال";
            
            $recipientNotification = [
                'title' => 'تم استلام تحويل',
                'description' => $recipientDescription,
                'order_id' => '',
                'image' => '',
                'type' => 'wallet_transfer_received',
                'message' => $message // Include message in notification data
            ];
            
            if ($recipient->cm_firebase_token) {
                Helpers::send_push_notif_to_device($recipient->cm_firebase_token, $recipientNotification);
            }

            // Aziz - Save notification to database so user can see it in notifications 💾
            \DB::table('user_notifications')->insert([
                'data' => json_encode($recipientNotification),
                'user_id' => $recipient->id,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);

        } catch (\Exception $e) {
            // Aziz - Don't fail the transfer if notification fails, just log it 🤷‍♂️
            \Log::error('Failed to send transfer notifications: ' . $e->getMessage());
        }
    }

    /**
     * Get saved recipients for a user
     * 
     * @param int $userId
     * @return array
     */
    public function getSavedRecipients(int $userId): array
    {
        $recipients = WalletRecipient::where('user_id', $userId)
            ->orderBy('last_transfer_date', 'desc')
            ->get();

        $data = $recipients->map(function ($recipient) {
            return $recipient->toApiResponse();
        });

        return [
            'success' => true,
            'data' => $data
        ];
    }

    /**
     * Add a saved recipient
     * 
     * @param int $userId
     * @param string $recipientPhone
     * @param string|null $recipientName
     * @return array
     */
    public function addSavedRecipient(int $userId, string $recipientPhone, ?string $recipientName = null): array
    {
        // Validate recipient exists
        $validation = $this->validateRecipient($recipientPhone, $userId);
        if (!$validation['success']) {
            return $validation;
        }

        // Check if already saved
        $existing = WalletRecipient::where('user_id', $userId)
            ->where('recipient_phone', $recipientPhone)
            ->first();

        if ($existing) {
            return [
                'success' => false,
                'message' => 'هذا المستلم محفوظ مسبقاً',
                'error_code' => 'RECIPIENT_ALREADY_SAVED'
            ];
        }

        // Create saved recipient
        $savedRecipient = WalletRecipient::create([
            'user_id' => $userId,
            'recipient_phone' => $recipientPhone,
            'recipient_name' => $recipientName,
        ]);

        return [
            'success' => true,
            'message' => 'تم حفظ المستلم بنجاح',
            'data' => $savedRecipient->toApiResponse()
        ];
    }

    /**
     * Delete a saved recipient
     * 
     * @param int $userId
     * @param int $recipientId
     * @return array
     */
    public function deleteSavedRecipient(int $userId, int $recipientId): array
    {
        $recipient = WalletRecipient::where('id', $recipientId)
            ->where('user_id', $userId)
            ->first();

        if (!$recipient) {
            return [
                'success' => false,
                'message' => 'المستلم غير موجود',
                'error_code' => 'RECIPIENT_NOT_FOUND'
            ];
        }

        $recipient->delete();

        return [
            'success' => true,
            'message' => 'تم حذف المستلم بنجاح'
        ];
    }
}

