<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndexesForPopularProductsOptimization extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
public function up()
{
    // For items table - only add indexes if they don't exist
    Schema::table('items', function (Blueprint $table) {
        $sm = Schema::getConnection()->getDoctrineSchemaManager();
        $indexes = $sm->listTableIndexes('items');

        if (!isset($indexes['items_store_id_status_index'])) {
            $table->index(['store_id', 'status'], 'items_store_id_status_index');
        }

        if (!isset($indexes['items_stock_status_index'])) {
            $table->index(['stock', 'status'], 'items_stock_status_index');
        }

        if (!isset($indexes['items_avg_rating_status_index'])) {
            $table->index(['avg_rating', 'status'], 'items_avg_rating_status_index');
        }

        if (!isset($indexes['items_order_count_status_index'])) {
            $table->index(['order_count', 'status'], 'items_order_count_status_index');
        }
    });

    // For stores table
    Schema::table('stores', function (Blueprint $table) {
        $sm = Schema::getConnection()->getDoctrineSchemaManager();
        $indexes = $sm->listTableIndexes('stores');

        if (!isset($indexes['stores_zone_module_active_index'])) {
            $table->index(['zone_id', 'module_id', 'active'], 'stores_zone_module_active_index');
        }
    });
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // For items table
        Schema::table('items', function (Blueprint $table) {
            if (Schema::hasIndex('items', 'items_store_id_status_index')) {
                $table->dropIndex('items_store_id_status_index');
            }

            if (Schema::hasIndex('items', 'items_stock_status_index')) {
                $table->dropIndex('items_stock_status_index');
            }

            if (Schema::hasIndex('items', 'items_avg_rating_status_index')) {
                $table->dropIndex('items_avg_rating_status_index');
            }

            if (Schema::hasIndex('items', 'items_order_count_status_index')) {
                $table->dropIndex('items_order_count_status_index');
            }
        });

        // For stores table
        Schema::table('stores', function (Blueprint $table) {
            if (Schema::hasIndex('stores', 'stores_zone_module_active_index')) {
                $table->dropIndex('stores_zone_module_active_index');
            }
        });
    }
}
