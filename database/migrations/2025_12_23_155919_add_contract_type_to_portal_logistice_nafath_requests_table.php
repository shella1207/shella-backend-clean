<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Aziz: Adding contract_type so each contract (selling/rental) has separate Nafath verification 🔐
     */
    public function up(): void
    {
        Schema::table('portal_logistice_nafath_requests', function (Blueprint $table) {
            $table->string('contract_type')->nullable()->after('national_id'); // selling or rental
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistice_nafath_requests', function (Blueprint $table) {
            $table->dropColumn('contract_type');
        });
    }
};
