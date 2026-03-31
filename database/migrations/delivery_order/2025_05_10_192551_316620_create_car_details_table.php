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
        Schema::connection($connection)->create('car_details', function (Blueprint $table) {
            $table->id();
            $table->string('name');
                  $table->string('type');
                  $table->string('company_manifactoried');
                  $table->string('note');
                  
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    $connection  = 'delivery';
        Schema::connection($connection)->dropIfExists('car_details');
    }
};

        