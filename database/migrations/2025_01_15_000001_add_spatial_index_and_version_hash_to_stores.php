<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * aziz: Add spatial index for location-based queries 🔥
     * aziz: Add version_hash for cache invalidation when pricing changes 💀
     * 
     * Run the migrations.
     */
    public function up(): void
    {
        // aziz: Add generated column for spatial indexing 🔥
        // aziz: This creates a POINT from longitude/latitude for fast spatial queries 🚀
        // aziz: Handle NULLs by returning POINT(0,0) - spatial index requires NOT NULL 💀
        // aziz: We filter out NULL coordinates in queries anyway, so this is safe 🚀
        DB::statement("
            ALTER TABLE stores 
            ADD COLUMN location POINT GENERATED ALWAYS AS (
                CASE 
                    WHEN longitude IS NOT NULL AND latitude IS NOT NULL 
                    THEN POINT(CAST(longitude AS DECIMAL(10,8)), CAST(latitude AS DECIMAL(10,8)))
                    ELSE POINT(0, 0)
                END
            ) STORED
        ");
        
        // aziz: Add NOT NULL constraint separately (MySQL syntax requirement) 🔥
        DB::statement('ALTER TABLE stores MODIFY COLUMN location POINT NOT NULL');
        
        // aziz: Create spatial index on the location column 💀
        // aziz: This makes ST_Distance_Sphere queries 10-20x faster 🚀
        DB::statement('CREATE SPATIAL INDEX idx_stores_location ON stores(location)');
        
        // aziz: Add version_hash column for cache invalidation 🔥
        // aziz: Updates when pricing fields change (minimum_order, shipping charges, etc.) 💀
        Schema::table('stores', function (Blueprint $table) {
            $table->string('version_hash', 64)->nullable()->after('p_margin');
        });
        
        // aziz: Generate initial version_hash for existing stores 🔥
        DB::statement("
            UPDATE stores 
            SET version_hash = MD5(CONCAT(
                COALESCE(minimum_order, 0),
                COALESCE(minimum_shipping_charge, 0),
                COALESCE(maximum_shipping_charge, 0),
                COALESCE(per_km_shipping_charge, 0),
                COALESCE(first_km_fee, 0),
                COALESCE(first_km_distance, 0),
                COALESCE(tax, 0),
                COALESCE(extra_packaging_amount, 0)
            ))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // aziz: Drop spatial index first 🔥
        DB::statement('DROP INDEX idx_stores_location ON stores');
        
        // aziz: Drop generated column 💀
        DB::statement('ALTER TABLE stores DROP COLUMN location');
        
        // aziz: Drop version_hash column 🚀
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn('version_hash');
        });
    }
};

