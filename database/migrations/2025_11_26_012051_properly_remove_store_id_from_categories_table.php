<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * aziz: Properly remove store_id column from categories table 🔥
     * The previous migration failed because it tried to drop a non-existent foreign key.
     * Categories should be global (module-level) and linked to stores via category_store pivot table.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // aziz: Check if foreign key exists before trying to drop it (safety first) 🔍
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'categories' 
                AND COLUMN_NAME = 'store_id'
                AND CONSTRAINT_NAME != 'PRIMARY'
            ");
            
            // Drop foreign keys if they exist
            foreach ($foreignKeys as $fk) {
                $table->dropForeign($fk->CONSTRAINT_NAME);
            }
            
            // Now safely drop the column
            $table->dropColumn('store_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedBigInteger('store_id')->nullable()->after('id');
        });
    }
};
