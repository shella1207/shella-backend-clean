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
        Schema::table('vendor_employees', function (Blueprint $table) {
            $table->unsignedBigInteger('site_store_id')->nullable();
            $table->foreign('site_store_id')->references('id')->on('site_stores')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_employees', function (Blueprint $table) {
            $table->dropColumn('site_store_id');
        });
    }
};
