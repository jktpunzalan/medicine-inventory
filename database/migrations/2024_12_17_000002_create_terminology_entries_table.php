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
        Schema::create('terminology_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_id')->constrained('terminology_standards')->cascadeOnDelete();
            $table->string('code')->index(); // The terminology code (e.g., ATC code, FDA reg no)
            $table->string('name'); // Generic/molecule name
            $table->string('brand_name')->nullable();
            $table->string('dosage_form')->nullable();
            $table->string('strength')->nullable();
            $table->string('route')->nullable();
            $table->text('description')->nullable();
            $table->string('classification')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('registration_number')->nullable(); // For FDA CPR
            $table->date('registration_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->json('additional_fields')->nullable(); // Flexible storage for standard-specific fields
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            // Composite index for fast lookups
            $table->index(['standard_id', 'code']);
            $table->index(['standard_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terminology_entries');
    }
};
