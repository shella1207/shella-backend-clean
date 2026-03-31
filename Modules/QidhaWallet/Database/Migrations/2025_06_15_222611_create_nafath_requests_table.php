<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateNafathRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('nafath_requests', function (Blueprint $table) {
            $table->uuid('request_id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('national_id');
            $table->string('status')->default('pending');
            $table->string('signed_file_path')->nullable();
            $table->string('first_name_ar')->nullable();
            $table->string('first_name_en')->nullable();
            $table->string('middle_name_ar')->nullable();
            $table->string('middle_name_en')->nullable();
            $table->string('third_name_ar')->nullable();
            $table->string('third_name_en')->nullable();
            $table->string('last_name_ar')->nullable();
            $table->string('last_name_en')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('nafath_requests');
    }
}
