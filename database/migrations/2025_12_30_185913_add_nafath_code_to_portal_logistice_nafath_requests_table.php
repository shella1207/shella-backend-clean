<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Aziz: Add nafath_code field to store the 2-digit verification code from Nafath API 🔐
     */
    public function up(): void
    {
        Schema::table('portal_logistice_nafath_requests', function (Blueprint $table) {
            $table->string('nafath_code', 10)->nullable()->after('request_id')->comment('2-digit verification code from Nafath API');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistice_nafath_requests', function (Blueprint $table) {
            $table->dropColumn('nafath_code');
        });
    }
};
