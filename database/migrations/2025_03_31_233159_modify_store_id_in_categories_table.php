<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::disableForeignKeyConstraints();

        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedBigInteger('store_id')->nullable()->change();
        });

        // ثانياً: إضافة الفورين كي بعد التأكد من وجود الجدول stores
        Schema::table('categories', function (Blueprint $table) {
            $table->foreign('store_id')
                  ->references('id')
                  ->on('stores')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down()
    {
        Schema::table('categories', function (Blueprint $table) {
            // Remove the foreign key constraint
            $table->dropForeign(['store_id']);
        });
    }
};
