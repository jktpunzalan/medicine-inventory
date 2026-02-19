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
        Schema::create('replacement_requests', function (Blueprint $table) {
            $table->id();
            $table->string('item_id')->index();
            $table->date('request_date');
            $table->unsignedInteger('quantity_requested');
            $table->unsignedInteger('quantity_fulfilled')->default(0);
            $table->enum('status', ['open', 'partial', 'fulfilled', 'cancelled'])->default('open');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->timestamps();

            $table->foreign('item_id')->references('atc_code')->on('items')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['item_id', 'status', 'request_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('replacement_requests');
    }
};
