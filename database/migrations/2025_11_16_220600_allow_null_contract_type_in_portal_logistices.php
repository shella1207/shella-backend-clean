<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Aziz: allow NULL for contract_type so we can distinguish user accounts (NULL) from contracts (selling/rental) 🎯
     */
    public function up(): void
    {
        // Aziz: modify contract_type to allow NULL - user accounts will have NULL, contracts will have 'selling' or 'rental' 📄
        DB::statement("ALTER TABLE portal_logistices MODIFY COLUMN contract_type ENUM('selling', 'rental') NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Aziz: revert back to NOT NULL with default 'selling' 🔄
        DB::statement("ALTER TABLE portal_logistices MODIFY COLUMN contract_type ENUM('selling', 'rental') NOT NULL DEFAULT 'selling'");
    }
};


