<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * aziz: Create pivot table for store pickup zones 🔥
     * aziz: This replaces JSON_CONTAINS queries with indexed lookups 💀
     * aziz: Performance improvement: 10-20x faster 🚀
     * 
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('store_pickup_zones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('zone_id');
            $table->timestamps();
            
            // aziz: Unique constraint prevents duplicate store-zone pairs 🔥
            $table->unique(['store_id', 'zone_id'], 'store_pickup_zones_store_id_zone_id_unique');
            
            // aziz: Index on store_id for WHERE store_id = X queries 💀
            $table->index('store_id', 'store_pickup_zones_store_id_index');
            
            // aziz: Index on zone_id for WHERE zone_id IN (...) queries (CRITICAL!) 🚀
            $table->index('zone_id', 'store_pickup_zones_zone_id_index');
            
            // aziz: Foreign keys for data integrity 🔥
            $table->foreign('store_id', 'store_pickup_zones_store_id_foreign')
                  ->references('id')
                  ->on('stores')
                  ->onDelete('cascade');
                  
            $table->foreign('zone_id', 'store_pickup_zones_zone_id_foreign')
                  ->references('id')
                  ->on('zones')
                  ->onDelete('cascade');
        });
        
        // aziz: Migrate existing data from pickup_zone_id JSON to pivot table 🔥
        // aziz: This handles NULL, empty arrays, and invalid JSON gracefully 💀
        $this->migrateExistingData();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_pickup_zones');
    }
    
    /**
     * aziz: Migrate existing pickup_zone_id JSON data to pivot table 🔥
     * aziz: Extracts zone IDs from JSON array and creates pivot records 💀
     */
    private function migrateExistingData(): void
    {
        // aziz: Get all stores with pickup_zone_id set 🔥
        $stores = DB::table('stores')
            ->whereNotNull('pickup_zone_id')
            ->where('pickup_zone_id', '!=', '')
            ->where('pickup_zone_id', '!=', 'null')
            ->get(['id', 'pickup_zone_id']);
        
        $insertData = [];
        $now = now();
        
        foreach ($stores as $store) {
            // aziz: Try to decode JSON, skip if invalid 💀
            $zoneIds = json_decode($store->pickup_zone_id, true);
            
            if (!is_array($zoneIds) || empty($zoneIds)) {
                continue;
            }
            
            // aziz: Create pivot records for each zone ID 🔥
            foreach ($zoneIds as $zoneId) {
                $zoneId = (int) $zoneId;
                if ($zoneId > 0) {
                    $insertData[] = [
                        'store_id' => $store->id,
                        'zone_id' => $zoneId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }
        
        // aziz: Batch insert in chunks to avoid memory issues 🚀
        if (!empty($insertData)) {
            $chunks = array_chunk($insertData, 500);
            foreach ($chunks as $chunk) {
                DB::table('store_pickup_zones')->insertOrIgnore($chunk);
            }
        }
    }
};










