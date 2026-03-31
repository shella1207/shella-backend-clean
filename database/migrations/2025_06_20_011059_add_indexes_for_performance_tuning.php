<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->index('name');
            $table->index('status');
            $table->index('position');
            $table->index('parent_id');
            $table->index(['position', 'status']);
            $table->index(['parent_id', 'status']); // لتحسين childes
            $table->index('module_id'); // إذا كنت تستخدم module_id
        });

        Schema::table('items', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('status');
            $table->index('order_count');
            $table->index(['category_id', 'status']); // لتحسين استعلام المنتجات حسب التصنيف والحالة
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->index('zone_id');
        });

        Schema::table('business_settings', function (Blueprint $table) {
            $table->index('key');
        });

        Schema::table('priority_lists', function (Blueprint $table) {
            $table->index('name');
            $table->index('type');
            $table->index(['name', 'type']); // لتحسين الاستعلام المشترك
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['status']);
            $table->dropIndex(['position']);
            $table->dropIndex(['parent_id']);
            $table->dropIndex(['position', 'status']);
            $table->dropIndex(['parent_id', 'status']);
            $table->dropIndex(['module_id']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['order_count']);
            $table->dropIndex(['category_id', 'status']);
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropIndex(['zone_id']);
        });

        Schema::table('business_settings', function (Blueprint $table) {
            $table->dropIndex(['key']);
        });

        Schema::table('priority_lists', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['type']);
            $table->dropIndex(['name', 'type']);
        });
    }
};
