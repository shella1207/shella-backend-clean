<?php

namespace Modules\QidhaWallet\Services\Transactions;

use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletTransactionQidha;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class DebitTransactionService
{
    public function handle(Wallet $wallet, float $amount, string $description = null, $order_id = null): WalletTransactionQidha
    {
        // Validate wallet status
        if ($wallet->status !== 'Active') {
            throw new \Exception('المحفظة غير مفعلة أو مقفلة. لا يمكن إجراء معاملة.');
        }

        // Calculate total available balance (including credit limit)
        $availableBalance = $wallet->available_balance + $wallet->coupon_discount_amount;
        $remainingCredit = $wallet->credit_limit - $wallet->used_balance;
        $totalAvailable = $availableBalance + $remainingCredit;
        
        // Validate sufficient balance (must include credit limit)
        if ($totalAvailable < $amount) {
            throw new \Exception('الرصيد غير كافي. الرصيد المتاح: ' . $totalAvailable . ' المبلغ المطلوب: ' . $amount);
        }

        return DB::transaction(function () use ($wallet, $amount, $description, $order_id) {
            $originalAmount = $amount;
            $usedFromAvailable = 0;

            // خصم من الكوبون
            if ($wallet->coupon_discount_amount > 0) {
                $fromCoupon = min($wallet->coupon_discount_amount, $amount);
                $wallet->coupon_discount_amount -= $fromCoupon;
                $amount -= $fromCoupon;
            }

            // خصم من الرصيد المتاح
            if ($amount > 0 && $wallet->available_balance > 0) {
                $fromAvailable = min($wallet->available_balance, $amount);
                $wallet->available_balance -= $fromAvailable;
                $amount -= $fromAvailable;
                $usedFromAvailable = $fromAvailable;
            }

            // خصم من الحد الائتماني إذا كان الرصيد المتاح غير كافي
            if ($amount > 0) {
                $remainingCredit = $wallet->credit_limit - $wallet->used_balance;
                $fromCredit = min($remainingCredit, $amount);
                $wallet->used_balance += $fromCredit;
                $amount -= $fromCredit;
            }

            // تحديث الرصيد المستخدم (تم تحديثه أعلاه للائتمان)
            $wallet->used_balance += $usedFromAvailable;

            // حفظ المحفظة
            if (!$wallet->save()) {
                throw new \Exception('فشل في حفظ بيانات المحفظة بعد الخصم.');
            }

            // إنشاء المعاملة
            $transaction = WalletTransactionQidha::create([
                'wallet_id'      => $wallet->id,
                'type'           => 'Debit',
                'transaction_id' => Str::uuid(),
                'amount'         => $originalAmount,
                'description'    => $description,
                'order_id'       => $order_id,
            ]);

            if (!$transaction) {
                throw new \Exception('فشل إنشاء سجل المعاملة.');
            }

            return $transaction;
        });
    }
}
