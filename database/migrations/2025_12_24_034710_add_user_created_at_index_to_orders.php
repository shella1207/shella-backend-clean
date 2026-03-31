<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add composite index (user_id, created_at) to orders table
 * 
 * Optimizes pattern: Order::where('user_id', $id)->latest()
 * Found in 183+ locations across InsightEngine, CustomerAnalytics, RecomputeUserAnalyticsJob, etc.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Check if index already exists
            $indexExists = false;
            try {
                $indexes = \DB::select("SHOW INDEX FROM orders WHERE Key_name = 'idx_orders_user_created'");
                $indexExists = count($indexes) > 0;
            } catch (\Exception $e) {
                // Index doesn't exist, continue
            }
            
            if (!$indexExists) {
                // Composite index for user order history queries
                // Covers: where('user_id', $id)->latest() / orderBy('created_at', 'desc')
                $table->index(['user_id', 'created_at'], 'idx_orders_user_created');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_user_created');
        });
    }
};
