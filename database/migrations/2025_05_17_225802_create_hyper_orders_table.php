<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('hyper_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable(); // One-to-one relation
            $table->json('original_cart'); // Array of items, each item being key => value
            $table->json('hyper_carts'); // Array of arrays, each containing cart items
            $table->json('store_totals');
            $table->string('address');
            $table->string('total_original');
            $table->string('total_hyper');
            $table->string('status');
            $table->json('hyper_stores'); // Array of strings
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('hyper_orders');
    }
};
