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


class CreditTransactionService
{
    /**
     * تنفيذ عملية إضافة رصيد لمحفظة قيدها، وتحويل الزائد إلى المحفظة العادية
     */
    public function handle(Wallet $wallet, float $amount, $description): WalletTransactionQidha
    {
        return DB::transaction(function () use ($wallet, $amount , $description) {

            $originalUsed = $wallet->used_balance;

            // إذا كان الشحن أكبر من المستخدم فعلاً
            if ($originalUsed < $amount) {

                $overcharge = $amount - $originalUsed;

                // استرجاع المستخدم فقط
                $wallet->available_balance += $originalUsed;
                $wallet->used_balance = 0;
                $wallet->save();

                // تحويل الزائد إلى المحفظة العادية
                $this->addOvercharge($overcharge, $wallet->user_id);

                // تسجيل فقط المبلغ الذي تم إضافته إلى محفظة قيدها
                return WalletTransactionQidha::create([
                    'wallet_id'      => $wallet->id,
                    'type'           => 'Credit',
                    'amount'         => $originalUsed,
                    'description'    => $description,
                    'transaction_id' => Str::uuid(),
                ]);

            } elseif($originalUsed != 0) {
                // إذا المبلغ بالكامل يذهب لمحفظة قيدها
                $wallet->used_balance -= $amount;
                $wallet->available_balance += $amount;
                $wallet->save();

                return WalletTransactionQidha::create([
                    'wallet_id'      => $wallet->id,
                    'type'           => 'Credit',
                    'amount'         => $amount,
                    'description'    => $description,
                    'transaction_id' => Str::uuid(),
                ]);
            }
        });
    }

    /**
     * تحويل المبلغ الزائد إلى المحفظة العادية للمستخدم
     */
    public function addOvercharge(float $amount, int $user_id)
    {
        $wallet_transaction = CustomerLogic::create_wallet_transaction(
            $user_id,
            $amount,
            'add_over_charge_from_qidha',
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
}
