<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Create user_favorites table for polymorphic favorites 🔥
     */
    public function up(): void
    {
        Schema::create('user_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->morphs('favoritable'); // Creates favoritable_type and favoritable_id
            $table->timestamps();
            
            // Prevent duplicate favorites
            $table->unique(['user_id', 'favoritable_type', 'favoritable_id'], 'unique_user_favorite');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_favorites');
    }
};
