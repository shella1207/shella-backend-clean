<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Add dietary JSON column to items table for storing dietary information 🔥
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->json('dietary')->nullable()->after('is_halal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('dietary');
        });
    }
};
