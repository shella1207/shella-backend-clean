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
        Schema::table('profit_classes', function (Blueprint $table) {
            $table->dropForeign('profit_classes_store_id_foreign');
            $table->dropColumn(['store_exclude', 'store_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profit_classes', function (Blueprint $table) {
            $table->boolean('store_exclude');
            $table->foreignId('store_id')->constrained('stores')->onDelete('cascade');
        });
    }
};
