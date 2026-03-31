<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * aziz: Ensure latitude/longitude columns are indexed for distance queries 🔥
     * aziz: This migration is idempotent - checks if indexes exist before creating 💀
     * aziz: Composite index on (latitude, longitude) helps with ST_Distance_Sphere queries 🚀
     * 
     * Run the migrations.
     */
    public function up(): void
    {
        // aziz: Check if composite index already exists 🔥
        $indexes = DB::select("
            SELECT COUNT(*) as count 
            FROM information_schema.statistics 
            WHERE table_schema = DATABASE() 
            AND table_name = 'stores' 
            AND index_name = 'idx_stores_location'
        ");
        
        $indexExists = ($indexes[0]->count ?? 0) > 0;
        
        if (!$indexExists) {
            // aziz: Add composite index on (latitude, longitude) for bounding box queries 🔥
            // aziz: This helps with WHERE BETWEEN queries before ST_Distance_Sphere 🚀
            Schema::table('stores', function (Blueprint $table) {
                $table->index(['latitude', 'longitude'], 'idx_stores_location');
            });
        }
        
        // aziz: Note: Individual indexes on latitude/longitude are not needed 🔥
        // aziz: The composite index covers both columns when used together 💀
        // aziz: ST_Distance_Sphere queries already use the spatial index on location POINT column 🚀
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // aziz: Only drop if index exists (idempotent) 🔥
        $indexes = DB::select("
            SELECT COUNT(*) as count 
            FROM information_schema.statistics 
            WHERE table_schema = DATABASE() 
            AND table_name = 'stores' 
            AND index_name = 'idx_stores_location'
        ");
        
        $indexExists = ($indexes[0]->count ?? 0) > 0;
        
        if ($indexExists) {
            Schema::table('stores', function (Blueprint $table) {
                $table->dropIndex('idx_stores_location');
            });
        }
    }
};
