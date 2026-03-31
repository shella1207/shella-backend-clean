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
        Schema::create('translations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('translationable_type', 255)->collation('utf8mb4_unicode_ci');
            $table->bigInteger('translationable_id')->unsigned();
            $table->string('locale', 255)->collation('utf8mb4_unicode_ci');
            $table->string('key', 255)->nullable()->collation('utf8mb4_unicode_ci');
            $table->text('value')->nullable()->collation('utf8mb4_unicode_ci');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

//        Schema::table('translations', function (Blueprint $table) {
//            $table->index('translationable_id', 'translations_translationable_id_index');
//            $table->index('locale', 'translations_locale_index');
//        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
