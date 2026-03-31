<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds external_store_id (for hungerstation_id) and rating_count columns to stores table
     */
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('external_store_id')->nullable()->unique()->after('id');
            $table->integer('rating_count')->default(0)->after('rating');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['external_store_id', 'rating_count']);
        });
    }
};
