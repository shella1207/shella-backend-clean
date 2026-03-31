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
        Schema::table('items', function (Blueprint $table) {
            if (!Schema::hasColumn('items', 'tax_class_id')) {
                $table->unsignedBigInteger('tax_class_id')->nullable()->after('tax');
                $table->foreign('tax_class_id')->references('id')->on('tax_classes')->onDelete('set null');
            }

            if (!Schema::hasColumn('items', 'profit_class_id')) {
                $table->unsignedBigInteger('profit_class_id')->nullable()->after('tax_class_id');
                $table->foreign('profit_class_id')->references('id')->on('profit_classes')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropForeign(['tax_class_id']);
            $table->dropForeign(['profit_class_id']);
            $table->dropColumn(['tax_class_id', 'profit_class_id']);
        });
    }
};
