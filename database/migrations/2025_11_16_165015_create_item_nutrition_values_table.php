<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /**
     * Run the migrations.
     * 
     * Creates item_nutrition_values table for storing actual nutrition values (calories, protein, etc.)
     * Note: item_nutrition table exists but only links items to nutrition names (pivot table)
     * This table stores the actual VALUES per item
     */
    public function up(): void
    {
        Schema::create('item_nutrition_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->integer('calories')->default(0);
            $table->decimal('protein', 10, 2)->nullable();
            $table->decimal('carbs', 10, 2)->nullable();
            $table->decimal('fat', 10, 2)->nullable();
            $table->decimal('fiber', 10, 2)->nullable();
            $table->timestamps();
            
            $table->unique('item_id'); // One row per item
            $table->index('item_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_nutrition_values');
    }
};
