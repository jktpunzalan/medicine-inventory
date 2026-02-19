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
        Schema::create('procurement_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('procurement_batch_id');
            $table->string('item_id', 20);
            $table->string('medicine_name_snapshot');
            $table->string('unit');
            $table->decimal('on_hand_snapshot', 12, 2)->nullable();
            $table->decimal('avg_monthly_consumption_snapshot', 12, 2)->nullable();
            $table->decimal('prev_month_consumption_snapshot', 12, 2)->nullable();
            $table->integer('quantity_needed');
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->unique(['procurement_batch_id', 'item_id'], 'procurement_batch_item_unique');
            $table->index(['procurement_batch_id', 'created_at']);

            $table->foreign('procurement_batch_id')->references('id')->on('procurement_batches')->onDelete('cascade');
            $table->foreign('item_id')->references('atc_code')->on('items');
            $table->foreign('created_by')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('procurement_lines');
    }
};
