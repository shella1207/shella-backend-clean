<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTgaRequestsTable extends Migration
{
    public function up()
    {
        Schema::create('tga_requests', function (Blueprint $table) {
            $table->id();
            $table->string('lable'); // get, create, etc
            $table->string('model'); // Driver, Order, etc
            $table->string('mode'); // development, production, etc
            $table->string('base_url');
            $table->string('endpoint')->nullable(); // Optional: endpoint like /app/contact-info
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->boolean('success')->default(false);
            $table->string('error_code')->nullable(); 
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('tga_requests');
    }
}
