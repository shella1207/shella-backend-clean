<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /**
     * Run the migrations.
     * Aziz (24): Adding tiered delivery fee support - first X km flat fee, then per km charge 🔥
     */
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (!Schema::hasColumn('stores', 'first_km_fee')) {
                $table->decimal('first_km_fee', 24, 2)->nullable()->default(0.00)->after('per_km_shipping_charge');
            }
            if (!Schema::hasColumn('stores', 'first_km_distance')) {
                $table->decimal('first_km_distance', 8, 2)->nullable()->default(0.00)->after('first_km_fee');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (Schema::hasColumn('stores', 'first_km_fee')) {
                $table->dropColumn('first_km_fee');
            }
            if (Schema::hasColumn('stores', 'first_km_distance')) {
                $table->dropColumn('first_km_distance');
            }
        });
    }
};
