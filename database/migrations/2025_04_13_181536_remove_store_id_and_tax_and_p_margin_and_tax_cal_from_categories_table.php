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
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('p_margin');
            $table->dropColumn('tax');
            $table->dropColumn('tax_cal');
            $table->dropForeign('categories_store_id_foreign');
            $table->dropColumn('store_id');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->float('tax')->nullable();
            $table->string('p_margin')->nullable();
            $table->string('tax_cal')->default('default');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->foreign('store_id', 'fk_categories_store')
                ->references('id')->on('stores')->onDelete('cascade');
        });
    }
};
