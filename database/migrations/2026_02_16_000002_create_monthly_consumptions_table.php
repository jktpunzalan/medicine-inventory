<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_consumptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->string('atc_code', 20);
            $table->decimal('monthly_consumption', 12, 2)->default(0);
            $table->string('remarks', 255)->nullable();
            $table->foreignId('uploaded_batch_id')->nullable()->constrained('monthly_consumption_upload_batches')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->foreign('atc_code')->references('atc_code')->on('items')->cascadeOnDelete();
            $table->unique(['year', 'month', 'atc_code']);
            $table->index(['year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_consumptions');
    }
};
