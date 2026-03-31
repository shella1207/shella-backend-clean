<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations: convert off_day column to JSON format.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->json('off_day_tmp')->nullable();
        });

        DB::table('stores')->select('id', 'off_day')->orderBy('id')->chunkById(100, function ($stores) {
            foreach ($stores as $store) {
                $daysCsv = $store->off_day;
                $daysArr = [];
                if (!empty($daysCsv)) {
                    foreach (explode(',', $daysCsv) as $day) {
                        $day = trim($day);
                        if (is_numeric($day)) {
                            $daysArr[] = (int) $day;
                        }
                    }
                }
                DB::table('stores')
                    ->where('id', $store->id)
                    ->update(['off_day_tmp' => json_encode($daysArr)]);
            }
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn('off_day');
            $table->renameColumn('off_day_tmp', 'off_day');
        });
    }
};
