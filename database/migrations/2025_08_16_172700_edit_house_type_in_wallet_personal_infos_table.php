<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
    /**
     * Run the migrations.
     */
{
    public function up()
    {
        Schema::table('wallet_personal_infos', function (Blueprint $table) {
            // First, drop the existing enum column
            $table->dropColumn('house_type');
        });

        Schema::table('wallet_personal_infos', function (Blueprint $table) {
            // Then, add the new string column
            $table->string('house_type')->nullable();
        });
    }

    public function down()
    {
        Schema::table('wallet_personal_infos', function (Blueprint $table) {
            // Drop the string column
            $table->dropColumn('house_type');
        });

        Schema::table('wallet_personal_infos', function (Blueprint $table) {
            // Restore the original enum column
            $table->enum('house_type', ['apartment', 'villa', 'castle', 'ground_floor'])->nullable();
        });
    }
};
