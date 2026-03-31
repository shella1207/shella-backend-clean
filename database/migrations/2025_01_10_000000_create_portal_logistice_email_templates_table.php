<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePortalLogisticeEmailTemplatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('portal_logistice_email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('notification_type', 50)->unique(); // e.g., 'contract_denied', 'document_rejected'
            $table->string('name', 100); // Human-readable name like "Contract Denial Email"
            $table->string('name_en', 100)->nullable(); // English name
            
            // Email subject (bilingual)
            $table->string('subject', 255)->nullable(); // Arabic subject
            $table->string('subject_en', 255)->nullable(); // English subject
            
            // Email body (bilingual) - supports variables like {user_name}, {contract_id}, {denial_reason}
            $table->text('body')->nullable(); // Arabic body
            $table->text('body_en')->nullable(); // English body
            
            // Template settings
            $table->boolean('is_active')->default(true);
            $table->string('priority', 20)->default('normal'); // urgent, normal, low
            $table->boolean('include_action_button')->default(true);
            $table->string('action_button_text', 100)->nullable(); // Arabic
            $table->string('action_button_text_en', 100)->nullable(); // English
            
            // Optional: Custom styling
            $table->string('header_color', 20)->default('#667eea'); // Header gradient color
            $table->string('priority_color', 20)->nullable(); // Override priority badge color
            
            // Metadata
            $table->text('description')->nullable(); // Admin notes about this template
            $table->text('available_variables')->nullable(); // JSON: list of available variables for this type
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index for faster lookups
            $table->index('notification_type');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('portal_logistice_email_templates');
    }
}
