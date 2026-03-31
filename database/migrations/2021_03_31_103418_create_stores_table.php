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
        Schema::create('stores', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 255);
            $table->string('phone', 20)->unique();
            $table->string('email', 100)->nullable();
            $table->string('logo', 255)->nullable();
            $table->string('latitude', 255)->nullable();
            $table->string('longitude', 255)->nullable();
            $table->text('address')->nullable();
            $table->text('place_id')->nullable();
            $table->decimal('minimum_order', 24, 2)->default(0.00);
            $table->decimal('comission', 24, 2)->nullable();
            $table->tinyInteger('schedule_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('vendor_id');
            $table->timestamps();
            $table->tinyInteger('free_delivery')->default(0);
            $table->string('rating', 255)->nullable();
            $table->string('cover_photo', 255)->nullable();
            $table->tinyInteger('delivery')->default(1);
            $table->tinyInteger('take_away')->default(1);
            $table->tinyInteger('item_section')->default(1);
            $table->decimal('tax', 24, 2)->default(0.00);
            $table->double('deliveryfee_tax', 8, 2)->default(0.00);
            $table->string('tax_cal', 255);
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->tinyInteger('reviews_section')->default(1);
            $table->string('off_day', 191);
            $table->string('gst', 191)->nullable();
            $table->tinyInteger('self_delivery_system')->default(0);
            $table->tinyInteger('pos_system')->default(0);
            $table->decimal('minimum_shipping_charge', 24, 2)->default(0.00);
            $table->string('delivery_time', 100)->nullable();
            $table->tinyInteger('veg')->default(1);
            $table->tinyInteger('non_veg')->default(1);
            $table->integer('order_count')->default(0);
            $table->integer('total_order')->default(0);
            $table->unsignedBigInteger('module_id');
            $table->integer('order_place_to_schedule_interval')->nullable()->default(0);
            $table->tinyInteger('featured')->default(0);
            $table->double('per_km_shipping_charge', 16, 3)->default(0.000);
            $table->tinyInteger('prescription_order')->default(0);
            $table->string('slug', 255)->nullable();
            $table->double('maximum_shipping_charge', 23, 3)->nullable();
            $table->tinyInteger('cutlery')->default(0);
            $table->string('meta_title', 100)->nullable();
            $table->string('meta_description', 100)->nullable();
            $table->string('meta_image', 100)->nullable();
            $table->tinyInteger('announcement')->default(0);
            $table->string('announcement_message', 255)->nullable();
            $table->enum('store_business_model', ['none', 'commission', 'subscription', 'unsubs'])->default('commission');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->text('footer_text')->nullable();
            $table->tinyInteger('active')->default(1);
            $table->longText('pickup_zone_id')->nullable();
            $table->text('comment')->nullable();
            $table->tinyInteger('is_subscription')->default(0);
            $table->longText('category_idsss')->nullable();
            $table->tinyInteger('busy')->default(0);
            $table->longText('registration_number')->nullable();
            $table->text('registration_name')->nullable();
            $table->decimal('p_margin', 5, 2)->nullable()->default(0.00);

            // Foreign key constraints
//           $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
//            $table->foreign('zone_id')->references('id')->on('zones')->onDelete('set null');
//            $table->foreign('module_id')->references('id')->on('modules')->onDelete('cascade');
//            $table->foreign('package_id')->references('id')->on('packages')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
