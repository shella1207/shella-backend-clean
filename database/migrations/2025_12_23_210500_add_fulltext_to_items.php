<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * aziz: speedrun mode 😤 - add FULLTEXT so search stops being a turtle
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE items ADD FULLTEXT idx_items_name_desc (name, description)');
    }

    /**
     * aziz: rollback like nothing happened 🕳️🏃
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE items DROP INDEX idx_items_name_desc');
    }
};
