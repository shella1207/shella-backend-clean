<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * aziz: Create store_groups table to group stores with same brand/name 🔥
     * aziz: This allows customers to see ONE store entry but items from all locations 💀
     */
    public function up(): void
    {
        Schema::create('store_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // aziz: Brand/store name (e.g., "Kudu", "كودو") 🔥
            $table->string('name_ar')->nullable(); // aziz: Arabic name
            $table->string('name_en')->nullable(); // aziz: English name
            $table->string('slug')->nullable(); // aziz: URL-friendly slug
            $table->string('logo')->nullable(); // aziz: Brand logo
            $table->string('cover_photo')->nullable(); // aziz: Brand cover photo
            $table->text('description')->nullable(); // aziz: Brand description
            $table->integer('module_id')->nullable(); // aziz: Module this brand belongs to
            $table->integer('vendor_id')->nullable(); // aziz: Vendor who owns this brand
            $table->boolean('status')->default(1); // aziz: Active status
            $table->timestamps();
            
            // aziz: Indexes for performance 🔥
            $table->index('module_id');
            $table->index('vendor_id');
            $table->index('status');
            $table->index('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_groups');
    }
};
