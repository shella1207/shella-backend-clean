<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Add category_type field to distinguish kitchen categories from store menu categories 🔥
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // aziz: Add category_type to separate kitchen (top-level container) from store_menu (store-specific) categories 🔥
            $table->enum('category_type', ['kitchen', 'store_menu', 'subcategory'])
                  ->default('store_menu')
                  ->after('module_id')
                  ->comment('kitchen = top-level container category, store_menu = store-specific category, subcategory = nested category');
            
            // aziz: Add index for performance when filtering by category type 🔥
            $table->index(['category_type', 'module_id'], 'idx_category_type_module');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_category_type_module');
            $table->dropColumn('category_type');
        });
    }
};
