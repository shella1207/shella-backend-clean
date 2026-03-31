<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Add indexes to stores table
        Schema::table('stores', function (Blueprint $table) {
            // Composite index for zone_id, active, open
            $table->index(['zone_id', 'active'], 'uniq_stores_zone_active_open_idx');
            // Index for name
            $table->index('name', 'uniq_stores_name_idx');
            // Index for free_delivery
            $table->index('free_delivery', 'uniq_stores_free_delivery_idx');
            // Index for module_id
            $table->index('module_id', 'uniq_stores_module_id_idx');
        });

        // Add indexes to items table
        Schema::table('items', function (Blueprint $table) {
            // Composite index for store_id, category_id, discount
            $table->index(['store_id', 'category_id', 'discount'], 'uniq_items_store_category_discount_idx');
        });

        // Add indexes to reviews table
        Schema::table('reviews', function (Blueprint $table) {
            // Composite index for item_id, rating
            $table->index(['item_id', 'rating'], 'uniq_reviews_item_rating_idx');
        });

        // Add indexes to categories table
        Schema::table('categories', function (Blueprint $table) {
            // Composite index for id, parent_id, status
            $table->index(['id', 'parent_id', 'status'], 'uniq_categories_id_parent_status_idx');
        });
    }

    public function down()
    {
        // Drop indexes from stores table
        Schema::table('stores', function (Blueprint $table) {
            $table->dropIndex('uniq_stores_zone_active_open_idx');
            $table->dropIndex('uniq_stores_name_idx');
            $table->dropIndex('uniq_stores_free_delivery_idx');
            $table->dropIndex('uniq_stores_module_id_idx');
        });

        // Drop indexes from items table
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex('uniq_items_store_category_discount_idx');
        });

        // Drop indexes from reviews table
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('uniq_reviews_item_rating_idx');
        });

        // Drop indexes from categories table
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('uniq_categories_id_parent_status_idx');
        });
    }
};
