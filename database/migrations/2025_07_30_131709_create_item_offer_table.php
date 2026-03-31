<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('item_offer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // Add indexes for pivot table optimization
            $table->index('item_id'); 
            $table->index('offer_id');
            $table->unique(['item_id', 'offer_id']);

            // Composite index for common query patterns
            $table->index(['offer_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::table('item_offer', function (Blueprint $table) {
            $table->dropForeign(['item_id']);
            $table->dropForeign(['offer_id']);
        });
        Schema::dropIfExists('item_offer');
    }
};
