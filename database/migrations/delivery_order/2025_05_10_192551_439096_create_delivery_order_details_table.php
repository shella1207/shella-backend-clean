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
        Schema::connection($connection)->create('delivery_order_details', function (Blueprint $table) {
            $table->id();
            $table->string('name');
                  $table->string('hieght');
                  $table->string('width');
                  $table->string('tall');
                  $table->string('breakabel');
                  $table->string('description');
                  $table->foreignId('delivery_order_id')->constrained('delivery_orders')->cascadeOnDelete();
                  $table->string('number');
                  $table->string('note');
                  $table->string('wieght');
                  $table->string('fast');
                  
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    $connection  = 'delivery';
        Schema::connection($connection)->dropIfExists('delivery_order_details');
    }
};

        