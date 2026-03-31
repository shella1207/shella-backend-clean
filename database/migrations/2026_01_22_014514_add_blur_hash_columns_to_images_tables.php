<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds blur_hash columns to tables that have images for BlurHash placeholder support
     */
    public function up(): void
    {
        // Stores table: logo and cover_photo
        // BlurHash strings are typically 20-40 characters (4x4 components = ~36 chars)
        if (Schema::hasTable('stores')) {
            Schema::table('stores', function (Blueprint $table) {
                if (!Schema::hasColumn('stores', 'logo_blur_hash')) {
                    $table->string('logo_blur_hash', 50)->nullable()->after('logo');
                }
                if (!Schema::hasColumn('stores', 'cover_photo_blur_hash')) {
                    $table->string('cover_photo_blur_hash', 50)->nullable()->after('cover_photo');
                }
            });
        }

        // Categories table: image
        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                if (!Schema::hasColumn('categories', 'image_blur_hash')) {
                    $table->string('image_blur_hash', 50)->nullable()->after('image');
                }
            });
        }

        // Banners table: image
        if (Schema::hasTable('banners')) {
            Schema::table('banners', function (Blueprint $table) {
                if (!Schema::hasColumn('banners', 'image_blur_hash')) {
                    $table->string('image_blur_hash', 50)->nullable()->after('image');
                }
            });
        }

        // Items table: image
        if (Schema::hasTable('items')) {
            Schema::table('items', function (Blueprint $table) {
                if (!Schema::hasColumn('items', 'image_blur_hash')) {
                    $table->string('image_blur_hash', 50)->nullable()->after('image');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('stores')) {
            Schema::table('stores', function (Blueprint $table) {
                if (Schema::hasColumn('stores', 'logo_blur_hash')) {
                    $table->dropColumn('logo_blur_hash');
                }
                if (Schema::hasColumn('stores', 'cover_photo_blur_hash')) {
                    $table->dropColumn('cover_photo_blur_hash');
                }
            });
        }

        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                if (Schema::hasColumn('categories', 'image_blur_hash')) {
                    $table->dropColumn('image_blur_hash');
                }
            });
        }

        if (Schema::hasTable('banners')) {
            Schema::table('banners', function (Blueprint $table) {
                if (Schema::hasColumn('banners', 'image_blur_hash')) {
                    $table->dropColumn('image_blur_hash');
                }
            });
        }

        if (Schema::hasTable('items')) {
            Schema::table('items', function (Blueprint $table) {
                if (Schema::hasColumn('items', 'image_blur_hash')) {
                    $table->dropColumn('image_blur_hash');
                }
            });
        }
    }
};
