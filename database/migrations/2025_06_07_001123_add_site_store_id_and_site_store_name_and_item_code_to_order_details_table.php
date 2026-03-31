<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->string('site_store_id')->nullable()->after('item_details');
            $table->string('site_store_name')->nullable()->after('site_store_id');
            $table->string('item_code')->nullable()->after('site_store_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->dropColumn(['site_store_id', 'site_store_name', 'item_code']);
        });
    }
};
