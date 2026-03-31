<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * aziz: Add spatial index and composite index for location queries 🔥
     * aziz: This dramatically speeds up ST_Distance_Sphere calculations 💀
     * 
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            // aziz: Add composite index on (latitude, longitude) for bounding box queries 🔥
            // aziz: This helps with WHERE BETWEEN queries before ST_Distance_Sphere 🚀
            $table->index(['latitude', 'longitude'], 'idx_stores_location');
        });
        
        // aziz: Add index on store_schedule for the JOIN optimization 🔥
        // aziz: This speeds up the LEFT JOIN in scopeWithOpen 💀
        DB::statement('CREATE INDEX idx_store_schedule_lookup ON store_schedule(store_id, day, opening_time, closing_time)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropIndex('idx_stores_location');
        });
        
        DB::statement('DROP INDEX IF EXISTS idx_store_schedule_lookup ON store_schedule');
    }
};
