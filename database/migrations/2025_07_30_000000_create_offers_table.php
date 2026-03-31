<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('name')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->float('discount_max', 4, 2)->nullable();
            $table->string('banner')->nullable();
            $table->timestamps();

            // Add indexes for frequently queried columns
            $table->index('reference');
            $table->index('start_date');
            $table->index('end_date');
            $table->index(['start_date', 'end_date']);
            $table->index('name');
        });
    }

    public function down()
    {
        Schema::dropIfExists('offers');
    }
};
