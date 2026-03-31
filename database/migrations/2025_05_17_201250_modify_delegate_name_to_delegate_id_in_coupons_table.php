<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyDelegateNameToDelegateIdInCouponsTable extends Migration
{
    public function up()
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('delegate_name');

            $table->unsignedBigInteger('delegate_id')->nullable();

            $table->foreign('delegate_id')->references('id')->on('delegates')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropForeign(['delegate_id']);
            $table->dropColumn('delegate_id');

            $table->string('delegate_name', 255)->nullable();
        });
    }
}
