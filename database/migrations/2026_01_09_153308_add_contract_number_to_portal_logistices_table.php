<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->unsignedInteger('contract_number')->nullable()->after('id');
        });

        // Backfill existing contracts with sequential numbers per user
        $users = DB::table('portal_logistices')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->distinct()
            ->get();

        foreach ($users as $user) {
            $contracts = DB::table('portal_logistices')
                ->where('user_id', $user->user_id)
                ->orderBy('created_at', 'asc')
                ->get();

            $contractNumber = 1;
            foreach ($contracts as $contract) {
                DB::table('portal_logistices')
                    ->where('id', $contract->id)
                    ->update(['contract_number' => $contractNumber]);
                $contractNumber++;
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->dropColumn('contract_number');
        });
    }
};
