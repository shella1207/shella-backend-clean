<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add performance indexes to orders table
 * 
 * Aziz: These indexes optimize the get_running_orders endpoint which was taking 7.5 seconds.
 * Indexes on user_id, order_status, and is_guest will significantly speed up queries.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Index on user_id (most frequently filtered column)
            if (!$this->hasIndex('orders', 'orders_user_id_index')) {
                $table->index('user_id', 'orders_user_id_index');
            }
            
            // Index on order_status (frequently used in WHERE clauses)
            if (!$this->hasIndex('orders', 'orders_order_status_index')) {
                $table->index('order_status', 'orders_order_status_index');
            }
            
            // Index on is_guest (used in filtering)
            if (!$this->hasIndex('orders', 'orders_is_guest_index')) {
                $table->index('is_guest', 'orders_is_guest_index');
            }
            
            // Composite index for common query pattern: user_id + order_status + is_guest
            // This covers the exact query pattern in get_running_orders()
            if (!$this->hasIndex('orders', 'orders_user_status_guest_index')) {
                $table->index(['user_id', 'order_status', 'is_guest'], 'orders_user_status_guest_index');
            }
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
            $table->dropIndex('orders_is_guest_index');
            $table->dropIndex('orders_user_status_guest_index');
        });
    }

    /**
     * Check if index already exists
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $databaseName = $connection->getDatabaseName();
        
        $result = $connection->selectOne(
            "SELECT COUNT(*) as count 
             FROM information_schema.statistics 
             WHERE table_schema = ? 
             AND table_name = ? 
             AND index_name = ?",
            [$databaseName, $table, $indexName]
        );
        
        return $result->count > 0;
    }
};

