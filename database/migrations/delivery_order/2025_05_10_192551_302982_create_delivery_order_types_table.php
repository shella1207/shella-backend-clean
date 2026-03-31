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
        Schema::connection($connection)->create('delivery_order_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
                  
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    $connection  = 'delivery';
        Schema::connection($connection)->dropIfExists('delivery_order_types');
    }
};

        