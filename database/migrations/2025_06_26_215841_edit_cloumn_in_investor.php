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
            $table->string('father_name', 191);
            $table->string('grandfather_name', 191);
            $table->string('national_id', 191);
            $table->date('birth_date');
            $table->string('region', 191);
            $table->string('national_address_email', 191);
            $table->string('bank_name', 191);
            $table->string('iban', 191);
            $table->dropColumn('last_name');
            $table->dropColumn('city');
            $table->dropColumn('module_id');
            $table->dropColumn('zone_id');
            $table->dropColumn('nationality');
            $table->dropColumn('about_me');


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
