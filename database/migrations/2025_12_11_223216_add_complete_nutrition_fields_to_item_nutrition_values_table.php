<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add complete nutrition fields to item_nutrition_values table
 * 
 * Based on API analysis - Store 241 returns all these fields in nutrition_facts array
 * aziz: Adding all the missing nutrition fields so we can save EVERYTHING from the API 🔥
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('item_nutrition_values', function (Blueprint $table) {
            // aziz: Adding all nutrition fields that the API returns 🔥
            $table->decimal('sodium', 10, 2)->nullable()->after('fiber'); // mg
            $table->decimal('total_sugars', 10, 2)->nullable()->after('sodium'); // g
            $table->decimal('added_sugars', 10, 2)->nullable()->after('total_sugars'); // g
            $table->decimal('saturated_fat', 10, 2)->nullable()->after('added_sugars'); // g
            $table->decimal('trans_fat', 10, 2)->nullable()->after('saturated_fat'); // g
            $table->decimal('cholesterol', 10, 2)->nullable()->after('trans_fat'); // mg
            $table->decimal('salt', 10, 2)->nullable()->after('cholesterol'); // g
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_nutrition_values', function (Blueprint $table) {
            $table->dropColumn([
                'sodium',
                'total_sugars',
                'added_sugars',
                'saturated_fat',
                'trans_fat',
                'cholesterol',
                'salt',
            ]);
        });
    }
};
