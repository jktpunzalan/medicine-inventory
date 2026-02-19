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
        Schema::create('procurement_batches', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->enum('status', ['draft', 'finalized'])->default('draft');
            $table->dateTime('started_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('finalized_by')->nullable();
            $table->dateTime('finalized_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('finalized_by')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('procurement_batches');
    }
};
