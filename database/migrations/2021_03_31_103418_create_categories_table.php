<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCategoriesTable extends Migration
{
    public function up()
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('image', 255)->default('def.png');
            $table->unsignedInteger('parent_id')->nullable();
            $table->unsignedInteger('position');
            $table->boolean('status')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->unsignedBigInteger('module_id');
            $table->string('slug', 255)->nullable();
            $table->boolean('featured')->default(false);
            $table->boolean('isCarrefour')->default(false);
            $table->text('CarrefourId')->nullable();
            $table->unsignedBigInteger('panda_id')->nullable();

//            $table->primary('id');
//            $table->foreign('module_id')->references('id')->on('modules');
        });
    }

    public function down()
    {
        Schema::dropIfExists('categories');
    }
}
