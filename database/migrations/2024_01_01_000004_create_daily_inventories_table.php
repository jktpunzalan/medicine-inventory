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
        Schema::create('daily_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained(); // who submitted
            $table->date('inventory_date');
            $table->decimal('opening_stock', 10, 2)->default(0);
            $table->decimal('received_quantity', 10, 2)->default(0);
            $table->decimal('issued_quantity', 10, 2)->default(0);
            $table->decimal('closing_stock', 10, 2);
            $table->decimal('physical_count', 10, 2)->nullable(); // actual count
            $table->decimal('variance', 10, 2)->default(0); // physical_count - closing_stock
            $table->text('remarks')->nullable();
            $table->enum('status', ['draft', 'submitted', 'reviewed'])->default('submitted');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            // Ensure one entry per item per date
            $table->unique(['item_id', 'inventory_date']);
            $table->index(['inventory_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_inventories');
    }
};
