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
        Schema::table('investors', function (Blueprint $table) {
            $table->boolean('is_completed')->default(false);
            $table->string('email')->nullable()->change();
            $table->string('phone')->nullable()->change();
            $table->decimal('amount', 10, 2)->nullable()->change();
            $table->string('father_name')->nullable()->change();
            $table->string('grandfather_name')->nullable()->change();
            $table->string('national_id')->nullable()->change();
            $table->date('birth_date')->nullable()->change();
            $table->string('region')->nullable()->change();
            $table->string('national_address_email')->nullable()->change();
            $table->string('bank_name')->nullable()->change();
            $table->string('iban')->nullable()->change();
        });


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('investors', function (Blueprint $table) {
            //
        });
    }
};
