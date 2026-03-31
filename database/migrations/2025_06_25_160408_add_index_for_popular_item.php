<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::table('items', function (Blueprint $table) {
            $this->safeAddIndex($table, 'items', 'store_id', 'idx_items_store_id');
            $this->safeAddIndex($table, 'items', 'stock', 'idx_items_stock');
            $this->safeAddIndex($table, 'items', 'avg_rating', 'idx_items_avg_rating');
            $this->safeAddIndex($table, 'items', 'order_count', 'idx_items_order_count');
            $this->safeAddIndex($table, 'items', 'name', 'idx_items_name');
            $this->safeAddIndex($table, 'items', 'created_at', 'idx_items_created_at');
        });

        Schema::table('stores', function (Blueprint $table) {
            $this->safeAddIndex($table, 'stores', 'module_id', 'idx_stores_module_id');
            $this->safeAddIndex($table, 'stores', 'zone_id', 'idx_stores_zone_id');
            $this->safeAddIndex($table, 'stores', 'active', 'idx_stores_active');
        });

        Schema::table('zones', function (Blueprint $table) {
            $this->safeAddIndex($table, 'zones', 'id', 'idx_zones_id');
        });

        Schema::table('modules', function (Blueprint $table) {
            $this->safeAddIndex($table, 'modules', 'id', 'idx_modules_id');
        });

        // Pivot table for zone_module relationship
        Schema::table('module_zone', function (Blueprint $table) {
            $this->safeAddCompositeIndex($table, 'module_zone', ['module_id', 'zone_id'], 'idx_module_zone_module_zone');
        });


        Schema::table('flash_sale_items', function (Blueprint $table) {
            $this->safeAddIndex($table, 'flash_sale_items', 'item_id', 'flash_sale_items_item_id_index');
        });
    }

    public function down()
    {
        Schema::table('items', function (Blueprint $table) {
            $this->safeDropIndex($table, 'items', 'idx_items_store_id');
            $this->safeDropIndex($table, 'items', 'idx_items_stock');
            $this->safeDropIndex($table, 'items', 'idx_items_avg_rating');
            $this->safeDropIndex($table, 'items', 'idx_items_order_count');
            $this->safeDropIndex($table, 'items', 'idx_items_name');
            $this->safeDropIndex($table, 'items', 'idx_items_created_at');
        });

        Schema::table('stores', function (Blueprint $table) {
            $this->safeDropIndex($table, 'stores', 'idx_stores_module_id');
            $this->safeDropIndex($table, 'stores', 'idx_stores_zone_id');
            $this->safeDropIndex($table, 'stores', 'idx_stores_active');
        });

        Schema::table('zones', function (Blueprint $table) {
            $this->safeDropIndex($table, 'zones', 'idx_zones_id');
        });

        Schema::table('modules', function (Blueprint $table) {
            $this->safeDropIndex($table, 'modules', 'idx_modules_id');
        });

        Schema::table('module_zone', function (Blueprint $table) {
            $this->safeDropIndex($table, 'module_zone', 'idx_module_zone_module_zone');
        });


        Schema::table('flash_sale_items', function (Blueprint $table) {
            $this->safeDropIndex($table, 'flash_sale_items', 'flash_sale_items_item_id_index');
        });
    }

    /**
     * Safely add an index if it doesn't exist
     */
    protected function safeAddIndex(Blueprint $table, string $tableName, string $column, string $indexName)
    {
        if (!Schema::hasIndex($tableName, $indexName)) {
            $table->index($column, $indexName);
        }
    }

    /**
     * Safely add a composite index if it doesn't exist
     */
    protected function safeAddCompositeIndex(Blueprint $table, string $tableName, array $columns, string $indexName)
    {
        if (!Schema::hasIndex($tableName, $indexName)) {
            $table->index($columns, $indexName);
        }
    }

    /**
     * Safely drop an index if it exists
     */
    protected function safeDropIndex(Blueprint $table, string $tableName, string $indexName)
    {
        if (Schema::hasIndex($tableName, $indexName)) {
            $table->dropIndex($indexName);
        }
    }
};
