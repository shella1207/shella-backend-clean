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
        Schema::create('portal_logistice_contract_settings', function (Blueprint $table) {
            $table->id();
            $table->string('motor_year', 10)->default('2024')->comment('Motor year for both sell and rental contracts');
            $table->string('motor_model', 255)->default('بايك صيني')->comment('Motor model for both sell and rental contracts');
            $table->string('rental_ownership_percentage', 10)->default('100')->comment('Default ownership percentage in rental contract');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portal_logistice_contract_settings');
    }
};
