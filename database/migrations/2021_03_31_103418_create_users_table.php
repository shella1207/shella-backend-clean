<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('f_name', 100)->nullable();
            $table->longText('t_name')->nullable();
            $table->string('l_name', 100)->nullable();
            $table->string('phone', 255)->nullable()->unique();
            $table->string('email', 100)->nullable();
            $table->string('image', 100)->nullable();
            $table->boolean('is_phone_verified')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 100)->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamps();
            $table->string('interest', 255)->nullable();
            $table->string('cm_firebase_token', 255)->nullable();
            $table->boolean('status')->default(1);
            $table->integer('order_count')->default(0);
            $table->string('login_medium', 255)->nullable();
            $table->string('social_id', 255)->nullable();
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->decimal('wallet_balance', 24, 3)->default(0.000);
            $table->decimal('loyalty_point', 24, 3)->default(0.000);
            $table->string('ref_code', 10)->nullable()->unique();
            $table->string('current_language_key', 255)->default('en');
            $table->unsignedBigInteger('ref_by')->nullable();
            $table->string('temp_token', 255)->nullable();
            $table->string('module_ids', 255)->nullable();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->double('km')->nullable();
            $table->boolean('is_2ydha')->default(0);
            $table->boolean('active_2ydha')->default(0);
            $table->float('amount_2ydha')->default(0);
            $table->integer('otp_wallet')->nullable();
            $table->boolean('is_email_verified')->default(0);
            $table->boolean('is_from_pos')->default(0);

//            $table->foreign('zone_id')->references('id')->on('zones')->onDelete('set null');
//            $table->foreign('ref_by')->references('id')->on('users')->onDelete('set null');
//            $table->foreign('package_id')->references('id')->on('packages')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
