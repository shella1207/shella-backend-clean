<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Add index on created_at to fix /api/v1/stores/latest timeout 🔥
     * aziz: The latest() query was doing full table scan on 300+ stores without index 💀
     */
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->index('created_at', 'idx_stores_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropIndex('idx_stores_created_at');
        });
    }
};
