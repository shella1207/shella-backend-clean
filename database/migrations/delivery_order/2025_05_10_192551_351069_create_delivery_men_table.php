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
        Schema::connection($connection)->create('delivery_men', function (Blueprint $table) {
            $table->id();
            $table->string('fname');
                  $table->string('lname');
                  $table->foreignId('delivery_company_id')->constrained('delivery_companies')->cascadeOnDelete();
                  $table->string('status');
                  $table->time('work_time');
                  
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    $connection  = 'delivery';
        Schema::connection($connection)->dropIfExists('delivery_men');
    }
};

        