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
        Schema::create('portal_logistice_nafath_requests', function (Blueprint $table) {
            $table->uuid('request_id')->primary();
            $table->string('national_id');
            $table->string('status')->default('pending');
            $table->string('first_name_ar')->nullable();
            $table->string('first_name_en')->nullable();
            $table->string('middle_name_ar')->nullable();
            $table->string('middle_name_en')->nullable();
            $table->string('third_name_ar')->nullable();
            $table->string('third_name_en')->nullable();
            $table->string('last_name_ar')->nullable();
            $table->string('last_name_en')->nullable();
            $table->string('signed_file_path')->nullable();
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portal_logistice_nafath_requests');
    }
};
