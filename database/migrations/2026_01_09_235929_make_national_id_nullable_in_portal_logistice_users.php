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
        Schema::table('portal_logistice_users', function (Blueprint $table) {
            // Drop existing unique index on national_id
            $table->dropUnique(['national_id']);
            // Make national_id nullable
            $table->string('national_id')->nullable()->change();
            // Add nullable unique index (allows multiple NULLs but unique for non-null values)
            $table->unique('national_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistice_users', function (Blueprint $table) {
            // Drop nullable unique index
            $table->dropUnique(['national_id']);
            // Make national_id not nullable
            $table->string('national_id')->nullable(false)->change();
            // Add back non-nullable unique index
            $table->unique('national_id');
        });
    }
};
