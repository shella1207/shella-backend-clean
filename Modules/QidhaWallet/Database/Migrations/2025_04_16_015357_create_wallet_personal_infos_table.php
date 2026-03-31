<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateWalletPersonalInfosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wallet_personal_infos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wallet_id')->index();
            $table->string('first_name');
            $table->string('grandfather_name');
            $table->string('father_name');
            $table->string('last_name');
            $table->date('birth_date')->nullable();
            $table->string('national_id')->nullable();
            $table->enum('marital_status', ['single', 'married', 'absolute'])->nullable();
            $table->tinyInteger('number_of_family_members')->nullable();
            $table->string('identity_card_number')->nullable();
            $table->date('end_date')->nullable();
            $table->string('mobile')->nullable();
            $table->enum('house_type', ['apartment', 'villa', 'castle' ,'ground_floor'])->nullable();
            $table->string('city')->nullable();
            $table->string('neighborhood')->nullable();
            $table->string('name_of_employer')->nullable();
            $table->string('total_salary')->nullable();
            $table->enum('Installments', ['yes', 'no'])->nullable();
            $table->timestamps();
    
            $table->foreign('wallet_id')->references('id')->on('wallets')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wallet_personal_infos');
    }
}
