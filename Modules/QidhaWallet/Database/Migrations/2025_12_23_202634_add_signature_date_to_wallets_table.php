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
        Schema::table('wallets', function (Blueprint $table) {
            // aziz: adding signature_date column for wallet signature tracking 🔥
            if (!Schema::hasColumn('wallets', 'signature_date')) {
                $table->date('signature_date')->nullable()->after('signature_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            // aziz: properly dropping the column on rollback 💀
            if (Schema::hasColumn('wallets', 'signature_date')) {
                $table->dropColumn('signature_date');
            }
        });
    }
};
