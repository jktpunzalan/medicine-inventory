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
        Schema::create('terminology_standards', function (Blueprint $table) {
            $table->id();
            $table->string('standard_name'); // e.g., "Philippine National Formulary", "FDA CPR"
            $table->string('standard_code')->unique(); // e.g., "PNF", "FDA_CPR", "ATC"
            $table->text('description')->nullable();
            $table->string('version')->nullable(); // Version/year of the standard
            $table->string('source_file')->nullable(); // Original uploaded file path
            $table->string('file_type')->nullable(); // csv, xlsx, etc
            $table->integer('total_records')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable(); // Additional info about the standard
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terminology_standards');
    }
};
