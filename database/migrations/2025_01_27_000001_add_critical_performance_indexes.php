<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add Critical Performance Indexes Migration
 * 
 * Adds essential database indexes to optimize query performance
 * Focuses on the most frequently accessed tables and common query patterns
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Business Settings - Most critical for dashboard performance
        Schema::table('business_settings', function (Blueprint $table) {
            $table->index('key', 'idx_business_settings_key');
            // Limit value length for composite index to avoid MySQL key length limitation
            $table->index(['key', \DB::raw('value(255)')], 'idx_business_settings_key_value');
        });
        
        // Items table - Optimize product queries
        Schema::table('items', function (Blueprint $table) {
            $table->index(['store_id', 'status'], 'idx_items_store_status');
            $table->index(['category_id', 'status'], 'idx_items_category_status');
            $table->index(['is_popular', 'status'], 'idx_items_popular_status');
            $table->index(['avg_rating', 'status'], 'idx_items_rating_status');
            $table->index(['order_count', 'status'], 'idx_items_order_count_status');
            $table->index(['price', 'status'], 'idx_items_price_status');
            $table->index(['created_at', 'status'], 'idx_items_created_status');
            $table->index(['module_id', 'status'], 'idx_items_module_status');
        });
        
        // Stores table - Optimize store queries
        Schema::table('stores', function (Blueprint $table) {
            $table->index(['zone_id', 'active'], 'idx_stores_zone_active');
            $table->index(['module_id', 'active'], 'idx_stores_module_active');
            $table->index(['avg_rating', 'active'], 'idx_stores_rating_active');
            $table->index(['created_at', 'active'], 'idx_stores_created_active');
            $table->index(['name', 'active'], 'idx_stores_name_active');
        });
        
        // Orders table - Optimize order queries
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'order_status'], 'idx_orders_user_status');
            $table->index(['store_id', 'order_status'], 'idx_orders_store_status');
            $table->index(['created_at', 'order_status'], 'idx_orders_date_status');
            $table->index(['payment_status', 'order_status'], 'idx_orders_payment_status');
            $table->index(['delivery_man_id', 'order_status'], 'idx_orders_delivery_status');
        });
        
        // Categories table - Optimize category queries
        Schema::table('categories', function (Blueprint $table) {
            $table->index(['parent_id', 'status'], 'idx_categories_parent_status');
            $table->index(['module_id', 'status'], 'idx_categories_module_status');
            $table->index(['position', 'status'], 'idx_categories_position_status');
            $table->index(['name', 'status'], 'idx_categories_name_status');
        });
        
        // Users table - Optimize user queries
        Schema::table('users', function (Blueprint $table) {
            $table->index(['phone', 'is_active'], 'idx_users_phone_active');
            $table->index(['email', 'is_active'], 'idx_users_email_active');
            $table->index(['created_at', 'is_active'], 'idx_users_created_active');
        });
        
        // Zones table - Optimize zone queries
        Schema::table('zones', function (Blueprint $table) {
            $table->index(['status', 'name'], 'idx_zones_status_name');
        });
        
        // Modules table - Optimize module queries
        Schema::table('modules', function (Blueprint $table) {
            $table->index(['status', 'module_name'], 'idx_modules_status_name');
        });
        
        // Reviews table - Optimize review queries
        Schema::table('reviews', function (Blueprint $table) {
            $table->index(['item_id', 'rating'], 'idx_reviews_item_rating');
            $table->index(['store_id', 'rating'], 'idx_reviews_store_rating');
            $table->index(['user_id', 'created_at'], 'idx_reviews_user_created');
        });
        
        // Carts table - Optimize cart queries
        Schema::table('carts', function (Blueprint $table) {
            $table->index(['user_id', 'is_guest'], 'idx_carts_user_guest');
            $table->index(['item_id', 'item_type'], 'idx_carts_item_type');
            $table->index(['module_id', 'user_id'], 'idx_carts_module_user');
        });
        
        // Order details table - Optimize order detail queries
        Schema::table('order_details', function (Blueprint $table) {
            $table->index(['order_id', 'item_id'], 'idx_order_details_order_item');
            $table->index(['item_id', 'created_at'], 'idx_order_details_item_created');
        });
        
        // Addresses table - Optimize address queries
        Schema::table('addresses', function (Blueprint $table) {
            $table->index(['user_id', 'is_active'], 'idx_addresses_user_active');
        });
        
        // Banners table - Optimize banner queries
        Schema::table('banners', function (Blueprint $table) {
            $table->index(['status', 'order'], 'idx_banners_status_order');
        });
        
        // Add-ons table - Optimize add-on queries
        Schema::table('add_ons', function (Blueprint $table) {
            $table->index(['item_id', 'status'], 'idx_add_ons_item_status');
            $table->index(['store_id', 'status'], 'idx_add_ons_store_status');
        });
        
        // Coupons table - Optimize coupon queries
        Schema::table('coupons', function (Blueprint $table) {
            $table->index(['status', 'start_date', 'expire_date'], 'idx_coupons_status_dates');
            $table->index(['code', 'status'], 'idx_coupons_code_status');
        });
        
        // Notifications table - Optimize notification queries
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['notifiable_type', 'notifiable_id'], 'idx_notifications_notifiable');
            $table->index(['read_at', 'created_at'], 'idx_notifications_read_created');
        });
        
        // Failed jobs table - Optimize failed job queries
        Schema::table('failed_jobs', function (Blueprint $table) {
            $table->index(['failed_at'], 'idx_failed_jobs_failed_at');
        });
        
        // Password resets table - Optimize password reset queries
        Schema::table('password_resets', function (Blueprint $table) {
            $table->index(['email'], 'idx_password_resets_email');
        });
        
        // Personal access tokens table - Optimize token queries
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->index(['tokenable_type', 'tokenable_id'], 'idx_personal_access_tokens_tokenable');
            $table->index(['expires_at'], 'idx_personal_access_tokens_expires');
        });
    }
    
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Business Settings
        Schema::table('business_settings', function (Blueprint $table) {
            $table->dropIndex('idx_business_settings_key');
            $table->dropIndex('idx_business_settings_key_value');
        });
        
        // Items
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex('idx_items_store_status');
            $table->dropIndex('idx_items_category_status');
            $table->dropIndex('idx_items_popular_status');
            $table->dropIndex('idx_items_rating_status');
            $table->dropIndex('idx_items_order_count_status');
            $table->dropIndex('idx_items_price_status');
            $table->dropIndex('idx_items_created_status');
            $table->dropIndex('idx_items_module_status');
        });
        
        // Stores
        Schema::table('stores', function (Blueprint $table) {
            $table->dropIndex('idx_stores_zone_active');
            $table->dropIndex('idx_stores_module_active');
            $table->dropIndex('idx_stores_rating_active');
            $table->dropIndex('idx_stores_created_active');
            $table->dropIndex('idx_stores_name_active');
        });
        
        // Orders
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_user_status');
            $table->dropIndex('idx_orders_store_status');
            $table->dropIndex('idx_orders_date_status');
            $table->dropIndex('idx_orders_payment_status');
            $table->dropIndex('idx_orders_delivery_status');
        });
        
        // Categories
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_parent_status');
            $table->dropIndex('idx_categories_module_status');
            $table->dropIndex('idx_categories_position_status');
            $table->dropIndex('idx_categories_name_status');
        });
        
        // Users
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_phone_active');
            $table->dropIndex('idx_users_email_active');
            $table->dropIndex('idx_users_created_active');
        });
        
        // Zones
        Schema::table('zones', function (Blueprint $table) {
            $table->dropIndex('idx_zones_status_name');
        });
        
        // Modules
        Schema::table('modules', function (Blueprint $table) {
            $table->dropIndex('idx_modules_status_name');
        });
        
        // Reviews
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('idx_reviews_item_rating');
            $table->dropIndex('idx_reviews_store_rating');
            $table->dropIndex('idx_reviews_user_created');
        });
        
        // Carts
        Schema::table('carts', function (Blueprint $table) {
            $table->dropIndex('idx_carts_user_guest');
            $table->dropIndex('idx_carts_item_type');
            $table->dropIndex('idx_carts_module_user');
        });
        
        // Order details
        Schema::table('order_details', function (Blueprint $table) {
            $table->dropIndex('idx_order_details_order_item');
            $table->dropIndex('idx_order_details_item_created');
        });
        
        // Addresses
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropIndex('idx_addresses_user_active');
        });
        
        // Banners
        Schema::table('banners', function (Blueprint $table) {
            $table->dropIndex('idx_banners_status_order');
        });
        
        // Add-ons
        Schema::table('add_ons', function (Blueprint $table) {
            $table->dropIndex('idx_add_ons_item_status');
            $table->dropIndex('idx_add_ons_store_status');
        });
        
        // Coupons
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropIndex('idx_coupons_status_dates');
            $table->dropIndex('idx_coupons_code_status');
        });
        
        // Notifications
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('idx_notifications_notifiable');
            $table->dropIndex('idx_notifications_read_created');
        });
        
        // Failed jobs
        Schema::table('failed_jobs', function (Blueprint $table) {
            $table->dropIndex('idx_failed_jobs_failed_at');
        });
        
        // Password resets
        Schema::table('password_resets', function (Blueprint $table) {
            $table->dropIndex('idx_password_resets_email');
        });
        
        // Personal access tokens
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->dropIndex('idx_personal_access_tokens_tokenable');
            $table->dropIndex('idx_personal_access_tokens_expires');
        });
    }
};
