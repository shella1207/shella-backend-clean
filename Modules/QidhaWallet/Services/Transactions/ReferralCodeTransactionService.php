<?php

namespace Modules\QidhaWallet\Services\Transactions;

use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletTransactionQidha;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Support\Str;
use App\CentralLogics\CustomerLogic;
use App\CentralLogics\Helpers;
use Mail;

class ReferralCodeTransactionService
{
    
    public function handle(Wallet $wallet): WalletTransactionQidha
    {
        

        return DB::transaction(function () use ($wallet) {
            
            $wallet->coupon_discount_amount =  $this->getDiscountAmount($wallet);
            $wallet->save();
            $referral_commission = $wallet->coupon->referral_commission;
            $user_id = $wallet->coupon->delegate->user->id;
            $this->referrerCodeByDelegate($referral_commission, $user_id);

            // تسجيل العملية
            return WalletTransactionQidha::create([
                'wallet_id'   => $wallet->id,
                'type'        => 'ReferralCode',
                'amount'      =>  $wallet->coupon_discount_amount,
                'description' => 'رصيد مستحق بناءً على كود الإحالة.',
                'transaction_id' => Str::uuid(),

            ]);

            
        });
    }

    public function referrerCodeByDelegate(float $amount, int $user_id)
    {
        $wallet_transaction = CustomerLogic::create_wallet_transaction(
            $user_id,
            $amount,
            'referrer_code_by_delegate',
            null
        );

        if ($wallet_transaction) {
            try {
                Helpers::add_fund_push_notification($user_id);
                if (
                    config('mail.status') &&
                    Helpers::get_mail_status('add_fund_mail_status_user') == '1' &&
                    Helpers::getNotificationStatusData('customer', 'customer_add_fund_to_wallet', 'mail_status')
                ) {
                    Mail::to($wallet_transaction->user->email)->send(
                        new \App\Mail\AddFundToWallet($wallet_transaction)
                    );
                }
            } catch (\Exception $ex) {
                info($ex->getMessage());
            }
        }
    }

    public function getDiscountAmount($wallet)
    {
        if (!$wallet->coupon) {
            return 0;
        }

        $discount = $wallet->coupon->discount ?? 0;
        $discountType = $wallet->coupon->discount_type;

        if ($discountType === 'percent') {
            return round(($wallet->available_balance * $discount) / 100, 2);
        }

        return $discount;
    }
}
