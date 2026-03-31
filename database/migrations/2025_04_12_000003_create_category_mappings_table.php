<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('category_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_store_id')->constrained('site_stores')->onDelete('cascade');
            $table->foreignId('category_id')->nullable()->constrained()->onDelete('set null');
            $table->string('external_category_id');
            $table->string('external_category_name');
            $table->string('slug')->unique();
            $table->json('metadata')->nullable();
            $table->float('similarity_score')->nullable();
            $table->timestamps();

            // Unique constraint to prevent duplicate mappings
            $table->unique(['site_store_id', 'external_category_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('category_mappings');
    }
};
