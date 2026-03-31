<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wallet_recipients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('User who saved this recipient');
            $table->string('recipient_phone', 20)->comment('Phone number of recipient');
            $table->string('recipient_name', 255)->nullable()->comment('Optional nickname for recipient');
            $table->decimal('last_transfer_amount', 24, 3)->nullable()->comment('Last amount sent');
            $table->timestamp('last_transfer_date')->nullable()->comment('Last transfer timestamp');
            $table->unsignedInteger('total_transfers')->default(0)->comment('Total number of transfers');
            $table->timestamps();
            
            // Foreign key constraint
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Unique constraint: user can't save same phone twice
            $table->unique(['user_id', 'recipient_phone'], 'unique_user_recipient');
            
            // Index for faster lookups
            $table->index('user_id', 'idx_user_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wallet_recipients');
    }
};
