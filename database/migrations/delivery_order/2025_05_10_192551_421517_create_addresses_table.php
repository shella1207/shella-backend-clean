<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
         $connection  = 'delivery';
        Schema::connection($connection)->create('addresses', function (Blueprint $table) {
            $table->id();
            $table->string('phone');
                  $table->string('email');
                  $table->string('city');
                  $table->string('area');
                  $table->string('street');
                  $table->string('home');
                  $table->string('floor');
                  $table->string('name');
                  $table->foreignId('delivery_order_id')->constrained('delivery_orders')->cascadeOnDelete();
                  $table->string('station_number');
                  $table->string('note');
                  $table->string('time_attending');
                  
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    $connection  = 'delivery';
        Schema::connection($connection)->dropIfExists('addresses');
    }
};

        