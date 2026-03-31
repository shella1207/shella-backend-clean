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
        Schema::table('tga_requests', function (Blueprint $table) {
            $table->string('model_id')->nullable()->after('model');
            $table->renameColumn('lable', 'label');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tga_requests', function (Blueprint $table) {
            $table->dropColumn('model_id');
            $table->renameColumn('label', 'lable');
        });
    }
};
