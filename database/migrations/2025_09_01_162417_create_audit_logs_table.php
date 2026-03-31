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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip_address');
            $table->text('user_agent');
            $table->timestamp('timestamp');
            $table->json('data');
            $table->string('session_id');
            $table->string('request_id');
            $table->string('severity')->default('info');
            $table->string('url')->nullable();
            $table->string('method')->nullable();
            $table->integer('status_code')->nullable();
            $table->float('execution_time')->nullable();
            $table->bigInteger('memory_usage')->nullable();
            $table->bigInteger('peak_memory')->nullable();
            $table->timestamps();
            
            // Indexes for performance and querying
            $table->index(['user_id', 'timestamp']);
            $table->index(['action', 'timestamp']);
            $table->index(['ip_address', 'timestamp']);
            $table->index(['severity', 'timestamp']);
            $table->index(['timestamp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
