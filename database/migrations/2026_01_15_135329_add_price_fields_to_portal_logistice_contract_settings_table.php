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
        Schema::table('portal_logistice_contract_settings', function (Blueprint $table) {
            $table->decimal('selling_price', 10, 2)->default(6600.00)->after('rental_ownership_percentage')->comment('Selling contract price in SAR');
            $table->decimal('rental_price', 10, 2)->default(660.00)->after('selling_price')->comment('Monthly rental contract price in SAR');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistice_contract_settings', function (Blueprint $table) {
            $table->dropColumn(['selling_price', 'rental_price']);
        });
    }
};
