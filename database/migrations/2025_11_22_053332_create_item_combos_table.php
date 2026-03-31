<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Create item_combos table for combo meals 🔥
     */
    public function up(): void
    {
        Schema::create('item_combos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->json('items'); // [{"item_id": 1, "quantity": 1}, {"item_id": 2, "quantity": 2}]
            $table->decimal('original_price', 10, 2); // Sum of all items' prices
            $table->decimal('combo_price', 10, 2); // Discounted combo price
            $table->decimal('savings', 10, 2)->default(0); // original_price - combo_price
            $table->string('image')->nullable();
            $table->boolean('status')->default(true); // Active/Inactive
            $table->integer('module_id')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('store_id')->references('id')->on('stores')->onDelete('cascade');
            $table->foreign('module_id')->references('id')->on('modules')->onDelete('set null');

            // Indexes
            $table->index('store_id');
            $table->index('status');
            $table->index('module_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_combos');
    }
};
