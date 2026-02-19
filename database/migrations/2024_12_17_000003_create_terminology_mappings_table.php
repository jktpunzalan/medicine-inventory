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
        Schema::create('terminology_mappings', function (Blueprint $table) {
            $table->id();
            
            // Source terminology (e.g., hospital internal code)
            $table->foreignId('source_standard_id')->constrained('terminology_standards')->cascadeOnDelete();
            $table->foreignId('source_entry_id')->nullable()->constrained('terminology_entries')->nullOnDelete();
            $table->string('source_code')->index();
            $table->string('source_name');
            
            // Target terminology (e.g., PNF, ATC, FDA)
            $table->foreignId('target_standard_id')->constrained('terminology_standards')->cascadeOnDelete();
            $table->foreignId('target_entry_id')->nullable()->constrained('terminology_entries')->nullOnDelete();
            $table->string('target_code')->index();
            $table->string('target_name');
            
            // Mapping metadata
            $table->enum('mapping_type', ['exact', 'partial', 'related', 'custom'])->default('exact');
            $table->enum('confidence_level', ['high', 'medium', 'low'])->default('medium');
            $table->enum('mapping_status', ['active', 'pending_review', 'deprecated'])->default('active');
            $table->text('notes')->nullable();
            
            // Linked to our system's Item Masterlist
            $table->string('system_atc_code')->nullable()->index();
            $table->foreign('system_atc_code')->references('atc_code')->on('items')->nullOnDelete();
            
            // Audit fields
            $table->foreignId('mapped_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('mapped_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Composite indexes for efficient lookups
            $table->index(['source_standard_id', 'source_code']);
            $table->index(['target_standard_id', 'target_code']);
            $table->index(['source_standard_id', 'target_standard_id']);
            
            // Unique constraint to prevent duplicate mappings
            $table->unique(['source_standard_id', 'source_code', 'target_standard_id', 'target_code'], 'unique_mapping');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terminology_mappings');
    }
};
