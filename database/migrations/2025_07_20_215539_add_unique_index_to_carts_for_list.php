<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->index(['user_id', 'is_guest', 'module_id'], 'uniq_carts_user_guest_module_idx');
        });
    }

    public function down()
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropIndex('uniq_carts_user_guest_module_idx');
        });
    }
};
