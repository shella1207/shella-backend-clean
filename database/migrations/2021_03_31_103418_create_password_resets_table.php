<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePasswordResetsTable extends Migration
{
    public function up()
    {
        Schema::create('password_resets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('email', 255)->nullable();
            $table->string('token', 255);
            $table->timestamp('created_at')->nullable();
            $table->tinyInteger('otp_hit_count')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->boolean('is_temp_blocked')->default(false);
            $table->timestamp('temp_block_time')->nullable();
            $table->string('created_by', 50)->nullable()->default('user');
            $table->string('phone', 50)->nullable();

//            $table->index('email', 'password_resets_email_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('password_resets');
    }
}
