<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Add available_days JSON column to items table for storing available days 🔥
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->json('available_days')->nullable()->after('available_time_ends');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('available_days');
        });
    }
};
