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
     * Creates item_presets table for storing food presets (popular combinations)
     */
    public function up(): void
    {
        Schema::create('item_presets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->string('external_preset_id')->nullable()->unique();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('preset_data'); // JSON with selected variations
            $table->decimal('price', 24, 2)->default(0.00);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            
            $table->index('external_preset_id');
            $table->index('item_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_presets');
    }
};
