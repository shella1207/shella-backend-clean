<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add new statuses: 'waiting_for_wire' and 'waiting_for_approval' to payment status enum
     */
    public function up(): void
    {
        // MySQL requires ALTER TABLE to modify ENUM
        \DB::statement("ALTER TABLE portal_logistice_payments MODIFY COLUMN status ENUM('pending', 'sent', 'received', 'reported_missing', 'waiting_for_wire', 'waiting_for_approval') DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the new statuses, but first update any records using them
        \DB::statement("UPDATE portal_logistice_payments SET status = 'pending' WHERE status IN ('waiting_for_wire', 'waiting_for_approval')");
        \DB::statement("ALTER TABLE portal_logistice_payments MODIFY COLUMN status ENUM('pending', 'sent', 'received', 'reported_missing') DEFAULT 'pending'");
    }
};
