<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * aziz: TITAN OPTIMIZATION - Add composite index on (data_id, data_type) 🔥
     * This will improve storage query performance from 100-300ms to <10ms each
     * Expected impact: ~500-1000ms reduction in total response time for store queries
     */
    public function up(): void
    {
        Schema::table('storages', function (Blueprint $table) {
            // aziz: Composite index for polymorphic relationship queries ⚡
            // Queries: SELECT * FROM storages WHERE data_id IN (?) AND data_type = ?
            $table->index(['data_id', 'data_type'], 'storages_data_id_data_type_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('storages', function (Blueprint $table) {
            $table->dropIndex('storages_data_id_data_type_index');
        });
    }
};
