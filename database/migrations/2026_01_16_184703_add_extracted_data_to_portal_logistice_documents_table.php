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
        Schema::table('portal_logistice_documents', function (Blueprint $table) {
            $table->json('extracted_data')->nullable()->after('rejection_reason')
                ->comment('Structured data extracted from document via OCR (IBAN, email, amount, etc.)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistice_documents', function (Blueprint $table) {
            $table->dropColumn('extracted_data');
        });
    }
};
