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
        Schema::create('inventory_audit_logs', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('daily_inventory_id')
                ->constrained('daily_inventories')
                ->cascadeOnDelete();
            
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            
            $table->enum('action', [
                'create',
                'update',
                'flag',
                'block',
                'submit_for_review',
                'approve',
                'reject',
                'resolve'
            ]);
            
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->text('reason')->nullable();
            
            $table->timestamps();

            // Indexes for efficient querying
            $table->index('daily_inventory_id');
            $table->index('actor_user_id');
            $table->index('created_at');
            $table->index(['daily_inventory_id', 'created_at']);
            $table->index('action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_audit_logs');
    }
};
