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
        Schema::create('finances', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('father_name')->nullable();
            $table->string('grand_father_name')->nullable();
            $table->string('last_name');
            $table->date('birth_date');
            $table->string('nationality');
            $table->string('marital_status');
            $table->integer('family_members')->nullable();
            $table->string('id_type');
            $table->string('id_number')->unique();
            $table->date('id_expiry');
            $table->string('phone_number');
            $table->string('whatsapp_number')->nullable();
            $table->string('email')->unique();
            $table->string('city');
            $table->string('district');
            $table->string('home_type');
            $table->string('home_ownership');
            $table->text('full_address');
            $table->string('company_name');
            $table->integer('year_of_work');
            $table->string('total_salary'); // بدون المسافة الزائدة
            $table->string('detailed_job_description');
            $table->string('sources_of_income')->nullable();
            $table->string('installments')->nullable();
            $table->string('home_location')->nullable();
            $table->string('work_location')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finances');
    }
};
