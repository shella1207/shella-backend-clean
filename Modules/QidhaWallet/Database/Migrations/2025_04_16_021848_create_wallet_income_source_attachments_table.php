<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateWalletIncomeSourceAttachmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wallet_income_source_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wallet_income_source_id')->index();
            $table->string('file_path');
            $table->timestamps();

            $table->foreign('wallet_income_source_id')
                ->references('id')
                ->on('wallet_income_sources')
                ->onDelete('cascade');
                });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wallet_income_source_attachments');
    }
}
