<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AlterTypeEnumInTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {    
        DB::statement("ALTER TABLE wallet_transaction_qidhas MODIFY type ENUM('Debit', 'Credit', 'Refund', 'LoyaltyCredit', 'InitialCharge', 'ReferralCode')");
    }

    
    

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
         DB::statement("ALTER TABLE wallet_transaction_qidhas MODIFY type ENUM('Debit', 'Credit', 'Refund', 'LoyaltyCredit', 'InitialCharge')");

    }
}
