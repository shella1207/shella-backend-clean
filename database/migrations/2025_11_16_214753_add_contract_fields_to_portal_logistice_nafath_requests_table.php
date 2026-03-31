<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Aziz: adding contract fields to nafath_requests table - contracts live here now 📄
     */
    public function up(): void
    {
        Schema::table('portal_logistice_nafath_requests', function (Blueprint $table) {
            // Aziz: contract-specific fields - each nafath request can become a contract 📝
            $table->enum('contract_type', ['selling', 'rental'])->nullable()->after('signed_file_path');
            $table->decimal('amount', 15, 2)->nullable()->after('contract_type');
            $table->tinyInteger('contract_status')->nullable()->after('amount')->comment('NULL = pending, 1 = approved, 0 = denied');
            $table->date('birth_date')->nullable()->after('contract_status');
            $table->string('region')->nullable()->after('birth_date');
            $table->string('national_address_email')->nullable()->after('region');
            $table->string('bank_name')->nullable()->after('national_address_email');
            $table->string('iban')->nullable()->after('bank_name');
            $table->string('phone')->nullable()->after('iban');
            $table->string('email')->nullable()->after('phone');
            
            // Aziz: indexes for faster lookups 🔍
            $table->index('contract_type', 'idx_nafath_contract_type');
            $table->index('contract_status', 'idx_nafath_contract_status');
            $table->index('national_id', 'idx_nafath_national_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistice_nafath_requests', function (Blueprint $table) {
            $table->dropIndex('idx_nafath_contract_type');
            $table->dropIndex('idx_nafath_contract_status');
            $table->dropIndex('idx_nafath_national_id');
            
            $table->dropColumn([
                'contract_type',
                'amount',
                'contract_status',
                'birth_date',
                'region',
                'national_address_email',
                'bank_name',
                'iban',
                'phone',
                'email',
            ]);
        });
    }
};
