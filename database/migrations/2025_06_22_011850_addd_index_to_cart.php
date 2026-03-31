<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $database = DB::getDatabaseName();
        $result = DB::select("
            SELECT COUNT(1) AS count
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?
        ", [$database, $table, $indexName]);

        return $result[0]->count > 0;
    }

    public function up()
    {
        // === carts ===
        Schema::table('carts', function (Blueprint $table) {
            if (!$this->indexExists('carts', 'idx_carts_item_type')) {
                $table->index(['item_id', 'item_type'], 'idx_carts_item_type');
            }
            if (!$this->indexExists('carts', 'idx_carts_user_guest_module')) {
                $table->index(['user_id', 'is_guest', 'module_id'], 'idx_carts_user_guest_module');
            }
            
        });

        // === items ===
        Schema::table('items', function (Blueprint $table) {
            if (!$this->indexExists('items', 'idx_items_store_id')) {
                $table->index('store_id', 'idx_items_store_id');
            }
            if (!$this->indexExists('items', 'idx_items_module_id')) {
                $table->index('module_id', 'idx_items_module_id');
            }
            
        });

        // === categories ===
        Schema::table('categories', function (Blueprint $table) {
            if (!$this->indexExists('categories', 'idx_categories_id')) {
                $table->index('id', 'idx_categories_id');
            }
        });

        // === add_ons ===
        Schema::table('add_ons', function (Blueprint $table) {
            if (!$this->indexExists('add_ons', 'idx_add_ons_id')) {
                $table->index('id', 'idx_add_ons_id');
            }
            if (!$this->indexExists('add_ons', 'idx_add_ons_status')) {
                $table->index('status', 'idx_add_ons_status');
            }
        });

        // === flash_sale_items ===
        Schema::table('flash_sale_items', function (Blueprint $table) {
            if (!$this->indexExists('flash_sale_items', 'idx_flash_sale_items_item_id')) {
                $table->index('item_id', 'idx_flash_sale_items_item_id');
            }
        });

        // === stores ===
        Schema::table('stores', function (Blueprint $table) {
            if (!$this->indexExists('stores', 'idx_stores_id')) {
                $table->index('id', 'idx_stores_id');
            }
            if (!$this->indexExists('stores', 'idx_stores_zone_id')) {
                $table->index('zone_id', 'idx_stores_zone_id');
            }
        });

        // === nutrition ===
        Schema::table('nutritions', function (Blueprint $table) {
            if (!$this->indexExists('nutritions', 'idx_nutritions_id')) {
                $table->index('id', 'idx_nutritions_id');
            }
        });

        // === allergies ===
        Schema::table('allergies', function (Blueprint $table) {
            if (!$this->indexExists('allergies', 'idx_allergies_id')) {
                $table->index('id', 'idx_allergies_id');
            }
        });

        // === generic_names ===
        Schema::table('generic_names', function (Blueprint $table) {
            if (!$this->indexExists('generic_names', 'idx_generic_names_id')) {
                $table->index('id', 'idx_generic_names_id');
            }
        });
    }

    public function down()
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropIndex('idx_carts_item_type');
            $table->dropIndex('idx_carts_user_guest_module');
            $table->dropIndex('idx_carts_variation');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex('idx_items_store_id');
            $table->dropIndex('idx_items_module_id');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_id');
        });

        Schema::table('add_ons', function (Blueprint $table) {
            $table->dropIndex('idx_add_ons_id');
            $table->dropIndex('idx_add_ons_status');
        });

        Schema::table('flash_sale_items', function (Blueprint $table) {
            $table->dropIndex('idx_flash_sale_items_item_id');
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropIndex('idx_stores_id');
            $table->dropIndex('idx_stores_zone_id');
        });

        Schema::table('nutrition', function (Blueprint $table) {
            $table->dropIndex('idx_nutrition_id');
        });

        Schema::table('allergies', function (Blueprint $table) {
            $table->dropIndex('idx_allergies_id');
        });

        Schema::table('generic_names', function (Blueprint $table) {
            $table->dropIndex('idx_generic_names_id');
        });
    }
};
