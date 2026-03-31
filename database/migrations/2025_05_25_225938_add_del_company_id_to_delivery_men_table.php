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
        Schema::table('delivery_men', function (Blueprint $table) {
            $table->unsignedBigInteger('delivery_company_id')->nullable();
            $table->foreign('delivery_company_id')->references('id')->on('delivery_companies')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            $table->dropForeign(['delivery_company_id']);
            $table->dropColumn('delivery_company_id');
        });
    }

};
