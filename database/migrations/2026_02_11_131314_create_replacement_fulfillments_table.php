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
        Schema::create('replacement_fulfillments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('replacement_request_id');
            $table->unsignedBigInteger('delivery_id');
            $table->string('item_id');
            $table->unsignedInteger('quantity_applied');
            $table->date('fulfillment_date');
            $table->unsignedInteger('lag_days')->default(0);
            $table->timestamps();

            $table->foreign('replacement_request_id')->references('id')->on('replacement_requests')->onDelete('cascade');
            $table->foreign('delivery_id')->references('id')->on('deliveries')->onDelete('cascade');
            $table->foreign('item_id')->references('atc_code')->on('items')->onDelete('cascade');
            $table->index(['item_id', 'fulfillment_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('replacement_fulfillments');
    }
};
