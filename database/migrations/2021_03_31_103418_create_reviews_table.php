<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReviewsTable extends Migration
{
    public function up()
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('user_id');
            $table->mediumText('comment')->nullable();
            $table->string('attachment', 255)->nullable();
            $table->integer('rating')->default(0);
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('item_campaign_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('module_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->text('reply')->nullable();
            $table->string('review_id', 100)->nullable();
            $table->dateTime('replied_at')->nullable();

//            $table->primary('id');
//            $table->foreign('module_id')->references('id')->on('modules');
        });
    }

    public function down()
    {
        Schema::dropIfExists('reviews');
    }
}
