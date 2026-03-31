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

        $result = DB::selectOne("
            SELECT COUNT(1) as count
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?
        ", [$database, $table, $indexName]);

        return isset($result->count) && $result->count > 0;
    }

    public function up()
    {
        Schema::table('items', function (Blueprint $table) {
            if (!$this->indexExists('items', 'items_store_id_index')) {
                $table->index('store_id', 'items_store_id_index');
            }
            // if (!$this->indexExists('items', 'items_store_type_index')) {
            //     $table->index(['store_id', 'type'], 'items_store_type_index');
            // }
            // if (!$this->indexExists('items', 'items_store_recommended_index')) {
            //     $table->index(['store_id', 'is_recomended'], 'items_store_recommended_index');
            // }
        });

        Schema::table('module_zone', function (Blueprint $table) {
            if (!$this->indexExists('module_zone', 'module_zone_module_id_zone_id_index')) {
                $table->index(['module_id', 'zone_id'], 'module_zone_module_id_zone_id_index');
            }
        });

        Schema::table('stores', function (Blueprint $table) {
            if (!$this->indexExists('stores', 'stores_zone_id_index')) {
                $table->index('zone_id', 'stores_zone_id_index');
            }
            if ($this->indexExists('stores', 'stores_off_day_index')) {
                $table->dropIndex('stores_off_day_index');
            }
        });

        Schema::table('reviews', function (Blueprint $table) {
            if (!$this->indexExists('reviews', 'reviews_item_id_index')) {
                $table->index('item_id', 'reviews_item_id_index');
            }
        });
    }

    public function down()
    {
        Schema::table('items', function (Blueprint $table) {
            if ($this->indexExists('items', 'items_store_id_index')) {
                $table->dropIndex('items_store_id_index');
            }
            // if ($this->indexExists('items', 'items_store_type_index')) {
            //     $table->dropIndex('items_store_type_index');
            // }
            // if ($this->indexExists('items', 'items_store_recommended_index')) {
            //     $table->dropIndex('items_store_recommended_index');
            // }
        });

        Schema::table('module_zone', function (Blueprint $table) {
            if ($this->indexExists('module_zone', 'module_zone_module_id_zone_id_index')) {
                $table->dropIndex('module_zone_module_id_zone_id_index');
            }
        });

        Schema::table('stores', function (Blueprint $table) {
            if ($this->indexExists('stores', 'stores_zone_id_index')) {
                $table->dropIndex('stores_zone_id_index');
            }
            // off_day index remains dropped
        });

        Schema::table('reviews', function (Blueprint $table) {
            if ($this->indexExists('reviews', 'reviews_item_id_index')) {
                $table->dropIndex('reviews_item_id_index');
            }
        });
    }
};
