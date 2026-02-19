<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_batch_id')->constrained()->onDelete('cascade');
            $table->string('item_id', 20);
            $table->decimal('forecast_monthly', 12, 2)->nullable();
            $table->decimal('rop', 12, 2)->nullable();
            $table->decimal('suggested_order_qty', 12, 2)->nullable();
            $table->timestamps();

            $table->index(['procurement_batch_id', 'item_id']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_snapshots');
    }
};
