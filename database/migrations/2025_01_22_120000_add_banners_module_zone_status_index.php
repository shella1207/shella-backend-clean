<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add composite index to banners table for module_id + zone_id + status queries
 * 
 * Optimizes BusinessSettingsService::hasBanners() queries for 10M-user scalability.
 * This index significantly improves performance for existence checks on banners
 * filtered by module_id, zone_id, and status.
 * 
 * Pattern: Follows the same safe index-checking pattern as other performance migrations.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            // Check if index already exists before adding (prevents conflicts)
            if (!$this->hasIndex('banners', 'idx_banners_module_zone_status')) {
                $table->index(['module_id', 'zone_id', 'status'], 'idx_banners_module_zone_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            if ($this->hasIndex('banners', 'idx_banners_module_zone_status')) {
                $table->dropIndex('idx_banners_module_zone_status');
            }
        });
    }

    /**
     * Check if index already exists
     * 
     * @param string $table Table name
     * @param string $indexName Index name
     * @return bool
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $databaseName = $connection->getDatabaseName();
        
        try {
            $result = $connection->selectOne(
                "SELECT COUNT(*) as count 
                 FROM information_schema.statistics 
                 WHERE table_schema = ? 
                 AND table_name = ? 
                 AND index_name = ?",
                [$databaseName, $table, $indexName]
            );
            
            return $result->count > 0;
        } catch (\Exception $e) {
            // If query fails, assume index doesn't exist (safe to add)
            return false;
        }
    }
};









