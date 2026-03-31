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
        Schema::create('app_versions', function (Blueprint $table) {
            $table->id();
            $table->enum('platform', ['android','ios'])->index();
            $table->string('latest_version');        // e.g. "2.3.0"
            $table->string('min_supported_version'); // e.g. "2.1.0"
            $table->text('release_notes')->nullable();
            $table->string('store_url');             // Play/App Store link
            $table->timestamps();
            $table->unique('platform');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_versions');
    }
};
