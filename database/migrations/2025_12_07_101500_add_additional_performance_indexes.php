<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add additional performance indexes for stores and categories tables
 * 
 * Aziz: Adds composite indexes that optimize common query patterns.
 * Only adds indexes that don't already exist to avoid conflicts.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Stores table - Add composite index for module_id + zone_id + status if missing
        Schema::table('stores', function (Blueprint $table) {
            if (!$this->hasIndex('stores', 'stores_module_zone_status_index')) {
                $table->index(['module_id', 'zone_id', 'status'], 'stores_module_zone_status_index');
            }
            
            // Composite index for module_id + zone_id + active (common query pattern)
            if (!$this->hasIndex('stores', 'stores_module_zone_active_index')) {
                $table->index(['module_id', 'zone_id', 'active'], 'stores_module_zone_active_index');
            }
        });

        // Categories table - Add composite index for module_id + status + position if missing
        Schema::table('categories', function (Blueprint $table) {
            if (!$this->hasIndex('categories', 'categories_module_status_position_index')) {
                $table->index(['module_id', 'status', 'position'], 'categories_module_status_position_index');
            }
            
            // Composite index for module_id + parent_id + status (common query pattern)
            if (!$this->hasIndex('categories', 'categories_module_parent_status_index')) {
                $table->index(['module_id', 'parent_id', 'status'], 'categories_module_parent_status_index');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if ($this->hasIndex('stores', 'stores_module_zone_status_index')) {
                $table->dropIndex('stores_module_zone_status_index');
            }
            if ($this->hasIndex('stores', 'stores_module_zone_active_index')) {
                $table->dropIndex('stores_module_zone_active_index');
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            if ($this->hasIndex('categories', 'categories_module_status_position_index')) {
                $table->dropIndex('categories_module_status_position_index');
            }
            if ($this->hasIndex('categories', 'categories_module_parent_status_index')) {
                $table->dropIndex('categories_module_parent_status_index');
            }
        });
    }

    /**
     * Check if index already exists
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
            // If query fails, assume index doesn't exist
            return false;
        }
    }
};

