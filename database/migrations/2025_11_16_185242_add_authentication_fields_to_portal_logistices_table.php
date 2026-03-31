<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Aziz: adding auth fields so users can actually login - no more guest mode only 🚪
     */
    public function up(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            // Aziz: password field - nullable for existing records, admins will set it later 🔐
            $table->string('password')->nullable()->after('email');
            
            // Aziz: remember token for "remember me" functionality - session management stonks 🍪
            $table->string('remember_token', 100)->nullable()->after('password');
            
            // Aziz: is_active flag - admins can disable accounts without deleting them 🚫
            $table->boolean('is_active')->default(true)->after('remember_token');
            
            // Aziz: track when user last logged in - useful for analytics and security 📊
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            
            // Aziz: indexes for faster login queries - email, phone, national_id all need to be fast 🔍
            $table->index('email', 'idx_portal_logistices_email');
            $table->index('phone', 'idx_portal_logistices_phone');
            $table->index('national_id', 'idx_portal_logistices_national_id');
            $table->index('is_active', 'idx_portal_logistices_is_active');
        });
    }

    /**
     * Reverse the migrations.
     * Aziz: removing auth fields if we need to rollback - hope we never need this tho 😅
     */
    public function down(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->dropIndex('idx_portal_logistices_is_active');
            $table->dropIndex('idx_portal_logistices_national_id');
            $table->dropIndex('idx_portal_logistices_phone');
            $table->dropIndex('idx_portal_logistices_email');
            $table->dropColumn(['password', 'remember_token', 'is_active', 'last_login_at']);
        });
    }
};
