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
        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('driver_type');
            $table->string('status')->nullable();
            $table->integer('module_id');
            $table->integer('zone_id');
            $table->string('area');
            $table->string('vehicle_type');
            $table->string('id_type');
            $table->string('id_number');
            $table->string('id_image')->nullable(); // لحفظ صورة الهوية
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workers');
    }
};
