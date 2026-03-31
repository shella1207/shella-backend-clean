<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title', 255)->nullable();
            $table->string('type', 255);
            $table->string('image', 255)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->string('data', 255);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('zone_id');
            $table->unsignedBigInteger('module_id');
            $table->tinyInteger('featured')->default(0);
            $table->string('default_link', 255)->nullable();
            $table->string('created_by', 255)->default('admin');

            // Foreign key constraints
//            $table->foreign('module_id')->references('id')->on('modules')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
