<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminWalletsTable extends Migration
{
    public function up()
    {
        Schema::create('admin_wallets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('admin_id');
            $table->decimal('total_commission_earning', 24, 2)->default(0.00);
            $table->decimal('digital_received', 24, 2)->default(0.00);
            $table->decimal('manual_received', 24, 2)->default(0.00);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->decimal('delivery_charge', 24, 3)->default(0.000);

//            $table->primary('id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('admin_wallets');
    }
}
