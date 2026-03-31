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
        Schema::create('items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('image', 30)->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('category_ids', 255)->nullable();
            $table->text('variations')->nullable();
            $table->string('add_ons', 255)->nullable();
            $table->string('attributes', 255)->nullable();
            $table->decimal('p_margin', 8, 2)->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->decimal('price', 24, 2)->default(0.00);
            $table->tinyInteger('cat_exclude')->default(0);
            $table->tinyInteger('store_exclude')->default(0);
            $table->decimal('tax', 24, 2)->default(0.00);
            $table->unsignedBigInteger('tax_class_id')->nullable();
            $table->string('tax_cal', 255)->default('default');
            $table->string('tax_type', 20)->default('percent');
            $table->decimal('discount', 24, 2)->default(0.00);
            $table->string('discount_type', 255)->default('percent');
            $table->string('available_time_starts', 20)->nullable();
            $table->time('available_time_ends')->nullable();
            $table->tinyInteger('veg')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('store_id');
            $table->integer('order_count')->default(0);
            $table->double('avg_rating', 16, 14)->default(0.00000000000000);
            $table->integer('rating_count')->default(0);
            $table->string('rating', 255)->nullable();
            $table->unsignedBigInteger('module_id');
            $table->integer('stock')->nullable()->default(0);
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->longText('images')->nullable();
            $table->text('food_variations')->nullable();
            $table->string('slug', 255)->nullable();
            $table->tinyInteger('recommended')->default(0);
            $table->tinyInteger('organic')->default(0);
            $table->tinyInteger('is_approved')->default(1);
            $table->tinyInteger('is_halal')->default(0);
            $table->tinyInteger('is_addet')->default(0);
            $table->double('organal_price')->nullable();
            $table->double('percent_added')->nullable();
            $table->longText('youtube')->nullable();
            $table->longText('carfour_id')->nullable();
            $table->longText('panda_id')->nullable();
            $table->integer('ramez_id')->nullable();
            $table->float('admin_earn')->nullable();
            $table->text('choice_options')->nullable();
            $table->unsignedBigInteger('maximum_cart_quantity')->nullable();

            $table->timestamps();

            // Foreign key constraints
//            $table->foreign('module_id')->references('id')->on('modules')->onDelete('cascade');
//            $table->foreign('tax_class_id')->references('id')->on('tax_classes')->onDelete('cascade');
//            $table->foreign('store_id')->references('id')->on('stores')->onDelete('cascade');
//            $table->foreign('unit_id')->references('id')->on('units')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
