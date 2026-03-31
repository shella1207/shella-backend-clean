<?php

namespace Modules\QidhaWallet\Services\Transactions;

use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Exception;

class LoyaltyCreditTransactionService
{
    /**
     * تنفيذ عملية إضافة رصيد ولاء إلى المحفظة
     */
    public function handle(Wallet $wallet, float $amount, string $description = null): WalletTransaction
    {
        if ($wallet->status !== 'approved') {
            throw new Exception('لا يمكن إضافة رصيد ولاء إلى محفظة غير مفعّلة.');
        }

        return DB::transaction(function () use ($wallet, $amount, $description) {
            $wallet->balance += $amount;
            $wallet->save();

            return WalletTransaction::create([
                'wallet_id'   => $wallet->id,
                'type'        => 'LoyaltyCredit',
                'amount'      => $amount,
                'description' => $description ?? 'رصيد ولاء',
            ]);
        });
    }
}
