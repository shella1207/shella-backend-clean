<?php

namespace Modules\QidhaWallet\Services\Transactions;

use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletTransactionQidha;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Support\Str;


class InitialChargeTransactionService
{
    /**
     * تنفيذ التعبئة الأولية لرصيد المحفظة
     */
    public function handle(Wallet $wallet) 
    {
        
             WalletTransactionQidha::create([
                'wallet_id'   => $wallet->id,
                'type'        => 'InitialCharge',
                'amount'      => $wallet->credit_limit,
                'transaction_id'      => Str::uuid(),
                'description' =>  'اضافة رصيد عند قبول محفظة',
            ]);
    }
}
