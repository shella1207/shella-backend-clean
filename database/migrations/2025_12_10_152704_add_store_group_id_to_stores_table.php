<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Add store_group_id to stores table to link stores to their brand group 🔥
     */
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->unsignedBigInteger('store_group_id')->nullable()->after('vendor_id');
            $table->foreign('store_group_id')->references('id')->on('store_groups')->onDelete('set null');
            $table->index('store_group_id'); // aziz: Index for performance 🔥
        });
        
        // aziz: Auto-group existing stores by name + vendor_id (optional - can be done manually) 💀
        // aziz: This creates groups for stores with same name and vendor
        // aziz: Commented out - run manually via artisan command if needed
        /*
        DB::statement("
            INSERT INTO store_groups (name, vendor_id, module_id, status, created_at, updated_at)
            SELECT DISTINCT 
                s.name,
                s.vendor_id,
                s.module_id,
                1,
                NOW(),
                NOW()
            FROM stores s
            WHERE s.vendor_id IS NOT NULL
            GROUP BY s.name, s.vendor_id, s.module_id
            HAVING COUNT(*) > 1
        ");
        
        DB::statement("
            UPDATE stores s
            INNER JOIN store_groups sg ON s.name = sg.name 
                AND s.vendor_id = sg.vendor_id 
                AND s.module_id = sg.module_id
            SET s.store_group_id = sg.id
        ");
        */
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropForeign(['store_group_id']);
            $table->dropIndex(['store_group_id']);
            $table->dropColumn('store_group_id');
        });
    }
};
