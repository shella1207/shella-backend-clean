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
            $table->index('user_id', 'orders_user_id_index');
            $table->index('order_status', 'orders_order_status_index');
            $table->index(['user_id', 'id'], 'orders_user_id_id_index');
            $table->index('dm_tips', 'orders_dm_tips_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_user_id_index');
            $table->dropIndex('orders_order_status_index');
            $table->dropIndex('orders_user_id_id_index');
            $table->dropIndex('orders_dm_tips_index');
        });
    }
};
