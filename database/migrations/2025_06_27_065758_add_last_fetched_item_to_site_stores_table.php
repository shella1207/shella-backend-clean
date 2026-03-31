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
        Schema::table('site_stores', function (Blueprint $table) {
            $table->string('last_fetched_cat')->nullable()->after('is_active');
            $table->string('last_fetched_item')->nullable()->after('last_fetched_cat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_stores', function (Blueprint $table) {
            $table->dropColumn('last_fetched_cat');
            $table->dropColumn('last_fetched_item');
        });
    }
};
