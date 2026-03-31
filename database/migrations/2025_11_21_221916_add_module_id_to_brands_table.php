<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Add module_id to brands table so brands can be filtered by module 🔥
     */
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->bigInteger('module_id')->nullable()->after('status');
            $table->foreign('module_id')->references('id')->on('modules')->onDelete('set null');
        });
        
        // Update existing brands: Set module_id based on items that use them
        // If brand has items, use the module_id from those items
        // Otherwise, default to module 3 (ecommerce)
        DB::statement("
            UPDATE brands b
            SET module_id = COALESCE(
                (SELECT DISTINCT i.module_id 
                 FROM items i 
                 WHERE i.brand_id = b.id 
                 LIMIT 1),
                3  -- Default to module 3 (ecommerce) if no items found
            )
            WHERE module_id IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropForeign(['module_id']);
            $table->dropColumn('module_id');
        });
    }
};
