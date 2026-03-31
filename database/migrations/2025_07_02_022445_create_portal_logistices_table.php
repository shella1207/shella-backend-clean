<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('portal_logistices', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 191);
            $table->string('family_name', 191);
            $table->string('father_name', 191);
            $table->string('grandfather_name', 191);
            $table->string('national_id', 191);
            $table->date('birth_date');
            $table->string('region', 191);
            $table->string('national_address_email', 191);
            $table->string('bank_name', 191);
            $table->string('iban', 191);
            $table->string('phone', 191);
            $table->string('email', 191);
            $table->string('amount');
            $table->tinyInteger('status')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portal_logistices');
    }
};
