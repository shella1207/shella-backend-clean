<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('d_m_vehicles', function (Blueprint $table) {
            $table->index(['status', 'starting_coverage_area', 'maximum_coverage_area'], 'uniq_dm_vehicles_status_coverage_idx');
        });
    }

    public function down()
    {
        Schema::table('d_m_vehicles', function (Blueprint $table) {
            $table->dropIndex('uniq_dm_vehicles_status_coverage_idx');
        });
    }
};
