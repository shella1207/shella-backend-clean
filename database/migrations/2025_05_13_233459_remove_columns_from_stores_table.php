<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveColumnsFromStoresTable extends Migration
{
    public function up()
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'category_idsss',
                'busy',
                'registration_number',
                'registration_name',
                'is_subscription',
                'place_id'
            ]);
        });
    }

    public function down()
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('category_idsss')->nullable()->collation('utf8mb4_bin');
            $table->tinyInteger('busy')->default(0);
            $table->string('registration_number')->nullable()->collation('utf8mb4_unicode_ci');
            $table->string('registration_name')->nullable()->collation('utf8mb4_unicode_ci');
            $table->tinyInteger('is_subscription')->default(0);
            $table->string('place_id')->nullable()->collation('utf8mb4_unicode_ci');
        });
    }
}
