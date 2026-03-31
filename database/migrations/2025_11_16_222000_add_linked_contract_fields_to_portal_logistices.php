<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Aziz: add fields to link selling contracts to rental contracts - each selling must have a rental 📄
     */
    public function up(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            // Aziz: link selling contract to its rental contract (selling -> rental) 🔗
            $table->unsignedBigInteger('linked_rental_contract_id')->nullable()->after('contract_type')->comment('ID of linked rental contract (for selling contracts)');
            
            // Aziz: link rental contract back to selling contract (rental -> selling) 🔗
            $table->unsignedBigInteger('linked_selling_contract_id')->nullable()->after('linked_rental_contract_id')->comment('ID of linked selling contract (for rental contracts)');
            
            // Aziz: indexes for faster lookups 🔍
            $table->index('linked_rental_contract_id', 'idx_linked_rental_contract');
            $table->index('linked_selling_contract_id', 'idx_linked_selling_contract');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->dropIndex('idx_linked_selling_contract');
            $table->dropIndex('idx_linked_rental_contract');
            $table->dropColumn(['linked_rental_contract_id', 'linked_selling_contract_id']);
        });
    }
};


