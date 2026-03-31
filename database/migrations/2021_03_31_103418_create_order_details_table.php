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
        Schema::create('order_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->decimal('price', 24, 2)->default(0.00);
            $table->text('item_details')->nullable();
            $table->text('variation')->nullable();
            $table->text('add_ons')->nullable();
            $table->decimal('discount_on_item', 24, 2)->nullable();
            $table->string('discount_type', 20)->default('amount');
            $table->integer('quantity')->default(1);
            $table->decimal('tax_amount', 24, 2)->default(1.00);
            $table->string('variant', 255)->nullable();
            $table->unsignedBigInteger('item_campaign_id')->nullable();
            $table->decimal('total_add_on_price', 24, 2)->default(0.00);
            $table->timestamps();

            // Foreign key constraints
//            $table->foreign('item_id')->references('id')->on('items')->onDelete('set null');
//            $table->foreign('order_id')->references('id')->on('orders')->onDelete('set null');
//            $table->foreign('item_campaign_id')->references('id')->on('item_campaigns')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_details');
    }
};
