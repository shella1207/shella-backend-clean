<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Add badges and tags JSON columns to stores table 🔥
     */
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->json('badges')->nullable()->after('announcement_message');
            $table->json('tags')->nullable()->after('badges');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['badges', 'tags']);
        });
    }
};
