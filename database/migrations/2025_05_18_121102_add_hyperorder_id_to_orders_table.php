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
        Schema::table('orders', function (Blueprint $table) {
            // Add the hyperorder_id column as unsigned big integer, nullable
            $table->unsignedBigInteger('hyperorder_id')->nullable();

            // Add the foreign key constraint
            $table->foreign('hyperorder_id')
                ->references('id')
                ->on('hyper_orders')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Drop the foreign key constraint first
            $table->dropForeign(['hyperorder_id']);

            // Drop the unique index
            $table->dropUnique(['hyperorder_id']);

            // Drop the column
            $table->dropColumn('hyperorder_id');
        });
    }

};
