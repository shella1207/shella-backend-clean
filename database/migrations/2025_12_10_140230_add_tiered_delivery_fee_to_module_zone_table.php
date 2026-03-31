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
     * Aziz (24): Adding tiered delivery fee support for module-zone level 🚀
     */
    public function up(): void
    {
        Schema::table('module_zone', function (Blueprint $table) {
            if (!Schema::hasColumn('module_zone', 'first_km_fee')) {
                $table->double('first_km_fee', 23, 2)->nullable()->after('maximum_shipping_charge');
            }
            if (!Schema::hasColumn('module_zone', 'first_km_distance')) {
                $table->double('first_km_distance', 8, 2)->nullable()->after('first_km_fee');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('module_zone', function (Blueprint $table) {
            if (Schema::hasColumn('module_zone', 'first_km_fee')) {
                $table->dropColumn('first_km_fee');
            }
            if (Schema::hasColumn('module_zone', 'first_km_distance')) {
                $table->dropColumn('first_km_distance');
            }
        });
    }
};
