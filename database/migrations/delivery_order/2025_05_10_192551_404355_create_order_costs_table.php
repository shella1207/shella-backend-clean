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
        Schema::connection($connection)->create('order_costs', function (Blueprint $table) {
            $table->id();
            $table->string('total_cast');
                  $table->string('tax');
                  $table->foreignId('delivery_order_id')->constrained('delivery_orders')->cascadeOnDelete();
                  $table->string('added_cost');
                  
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    $connection  = 'delivery';
        Schema::connection($connection)->dropIfExists('order_costs');
    }
};

        