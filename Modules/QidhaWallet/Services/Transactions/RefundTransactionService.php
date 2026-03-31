<?php

namespace Modules\QidhaWallet\Services\Transactions;

use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletTransactionQidha;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class RefundTransactionService
{
    public function handle(Wallet $wallet, float $amount, $order_id): WalletTransactionQidha
    {
        return DB::transaction(function () use ($wallet, $amount, $order_id) {

            // Validate refund amount
            if ($amount <= 0) {
                throw new Exception("The refund amount must be greater than zero.");
            }

            // Check if there's enough used balance to refund
            if ($wallet->used_balance < $amount) {
                throw new Exception("The refund amount exceeds the used balance.");
            }

            // Apply refund to wallet
            $wallet->available_balance += $amount;
            $wallet->used_balance -= $amount;
            $wallet->save();

            // Log the refund transaction
            return WalletTransactionQidha::create([
                'wallet_id'      => $wallet->id,
                'type'           => 'Refund',
                'amount'         => $amount,
                'description'    => "A refund of {$amount} has been applied.",
                'transaction_id' => Str::uuid(),
                'order_id'       => $order_id,
            ]);
        });
    }
}
