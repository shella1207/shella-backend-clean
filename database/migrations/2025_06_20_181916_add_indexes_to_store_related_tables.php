<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddIndexesToStoreRelatedTables extends Migration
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
        Schema::table('stores', function (Blueprint $table) {
            foreach ([
                'status',
                'store_business_model',
                'module_id',
                'delivery',
                'take_away',
                'featured',
                'active',
                'off_day',
                'veg',
                'non_veg',
                'rating',
                'created_at',
                'name',
                'free_delivery'
            ] as $column) {
                $indexName = "stores_{$column}_index";
                if (!$this->indexExists('stores', $indexName)) {
                    $table->index($column, $indexName);
                }
            }
        });

        Schema::table('items', function (Blueprint $table) {
            foreach (['store_id', 'discount'] as $column) {
                $indexName = "items_{$column}_index";
                if (!$this->indexExists('items', $indexName)) {
                    $table->index($column, $indexName);
                }
            }
        });
    }

    public function down()
    {
        Schema::table('stores', function (Blueprint $table) {
            foreach ([
                'status',
                'store_business_model',
                'module_id',
                'delivery',
                'take_away',
                'featured',
                'active',
                'off_day',
                'veg',
                'non_veg',
                'rating',
                'created_at',
                'name',
                'free_delivery'
            ] as $column) {
                $table->dropIndex("stores_{$column}_index");
            }
        });

        Schema::table('items', function (Blueprint $table) {
            foreach (['store_id', 'discount'] as $column) {
                $table->dropIndex("items_{$column}_index");
            }
        });
    }
}
