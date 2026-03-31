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
       Schema::create('registration_activities', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->nullable()->unique();
            $table->unsignedBigInteger('user_id')->nullable(); 
            $table->enum('status', ['started', 'in_progress', 'abandoned', 'success'])->default('started');
            $table->string('type'); //qidha or investor
            $table->json('form_data')->nullable();
            $table->string('exit_type')->nullable(); // browser_close, back_navigation...
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registration_activities');
    }
};
