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
        Schema::connection($connection)->create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_man_id')->constrained('delivery_men')->cascadeOnDelete();
                  $table->string('take_car');
                  $table->foreignId('car_detail_id')->constrained('car_details')->cascadeOnDelete();
                  $table->string('note');
                  $table->foreignId('delivery_order_type_id')->constrained('delivery_order_types')->cascadeOnDelete();
                  $table->string('distance');
                  $table->string('order_code');
                  $table->foreignId('delivery_company_id')->constrained('delivery_companies')->cascadeOnDelete();
                  $table->string('expected_price');
                  $table->string('status');
                  
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    $connection  = 'delivery';
        Schema::connection($connection)->dropIfExists('delivery_orders');
    }
};

        