<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeliveryMenTable extends Migration
{
    public function up()
    {
        Schema::create('delivery_men', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('f_name', 100)->nullable();
            $table->string('l_name', 100)->nullable();
            $table->string('tga_reference', 255)->nullable();
            $table->string('phone', 20)->unique();
            $table->string('email', 100)->nullable();
            $table->string('identity_number', 30)->nullable();
            $table->string('identity_type', 50)->nullable();
            $table->string('identity_image', 255)->nullable();
            $table->string('image', 100)->nullable();
            $table->string('password', 100);
            $table->string('auth_token', 255)->nullable();
            $table->string('fcm_token', 255)->nullable();
            $table->bigInteger('zone_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('active')->default(1);
            $table->tinyInteger('earning')->default(1);
            $table->integer('current_orders')->default(0);
            $table->string('type', 191)->default('zone_wise');
            $table->bigInteger('store_id')->default(0);
            $table->enum('application_status', ['approved', 'denied', 'pending'])->nullable();
            $table->integer('order_count')->unsigned()->default(0);
            $table->integer('assigned_order_count')->unsigned()->default(0);
            $table->bigInteger('vehicle_id')->unsigned()->nullable();

//            $table->primary('id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('delivery_men');
    }
}
