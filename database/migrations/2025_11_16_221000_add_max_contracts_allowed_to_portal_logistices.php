<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Aziz: add max_contracts_allowed field to limit how many contracts a user can create 📊
     */
    public function up(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->integer('max_contracts_allowed')->nullable()->default(null)->after('is_active')->comment('Maximum number of contracts user can create (NULL = unlimited)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->dropColumn('max_contracts_allowed');
        });
    }
};


