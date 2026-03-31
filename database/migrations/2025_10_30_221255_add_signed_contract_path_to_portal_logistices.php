<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->string('signed_contract_path')->nullable()->after('contract_type');
        });
    }

    public function down(): void
    {
        Schema::table('portal_logistices', function (Blueprint $table) {
            $table->dropColumn('signed_contract_path');
        });
    }
};
