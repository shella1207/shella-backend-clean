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
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->string('model', 100)->nullable()->after('amount')->comment('Vehicle/model name');
            $table->year('year')->nullable()->after('model')->comment('Year of the vehicle/model');
            $table->decimal('percentage', 5, 2)->nullable()->after('year')->comment('Percentage (pourcentage) for the contract');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->dropColumn(['model', 'year', 'percentage']);
        });
    }
};
