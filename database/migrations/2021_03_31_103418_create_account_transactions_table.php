<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAccountTransactionsTable extends Migration
{
    public function up()
    {
        Schema::create('account_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('from_type', 255);
            $table->bigInteger('from_id');
            $table->decimal('current_balance', 24, 2);
            $table->decimal('amount', 24, 2);
            $table->string('method', 255);
            $table->string('ref', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('type', 20)->default('collected');
            $table->string('created_by', 20)->default('admin');

//            $table->primary('id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('account_transactions');
    }
}
