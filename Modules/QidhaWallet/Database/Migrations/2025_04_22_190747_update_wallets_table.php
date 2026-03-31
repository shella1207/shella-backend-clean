<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class UpdateWalletsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wallets', function (Blueprint $table) {
            if (Schema::hasColumn('wallets', 'balance')) {
                $table->dropColumn('balance');
            }
        });

        if (Schema::hasColumn('wallets', 'status')) {
            DB::statement("ALTER TABLE wallets DROP COLUMN status");
        }

        Schema::table('wallets', function (Blueprint $table) {
            $table->decimal('credit_limit', 10, 2);
            $table->decimal('available_balance', 10, 2)->default(0);
            $table->decimal('used_balance', 10, 2)->default(0);
            $table->unsignedTinyInteger('usage_percentage_limit')->default(75);
            $table->enum('status', ['Pending', 'Active', 'Locked', 'Rejected'])->default('Pending');
            $table->unsignedTinyInteger('auto_lock_day')->default(2);
            $table->date('manual_unlock_expiry_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn([
                'credit_limit',
                'available_balance',
                'used_balance',
                'usage_percentage_limit',
                'status',
                'auto_lock_day',
                'manual_unlock_expiry_date'
            ]);

            $table->decimal('balance', 12, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
        });
    }
}
