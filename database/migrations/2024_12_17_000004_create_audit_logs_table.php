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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            
            // User information
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable(); // Store name for historical purposes
            $table->string('user_email')->nullable();
            $table->string('user_role')->nullable();
            
            // Action details
            $table->string('action'); // e.g., 'created', 'updated', 'deleted', 'login', 'logout'
            $table->string('module'); // e.g., 'users', 'items', 'inventory', 'terminology_mappings'
            $table->string('description'); // Human-readable description
            
            // Affected resource
            $table->string('resource_type')->nullable(); // Model class name
            $table->unsignedBigInteger('resource_id')->nullable(); // ID of affected record
            
            // Change tracking
            $table->json('old_values')->nullable(); // Before state
            $table->json('new_values')->nullable(); // After state
            $table->json('metadata')->nullable(); // Additional context (IP, user agent, etc)
            
            // Request details
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->string('method', 10)->nullable(); // GET, POST, etc
            
            $table->timestamp('performed_at');
            $table->timestamps();
            
            // Indexes for efficient querying
            $table->index('user_id');
            $table->index('action');
            $table->index('module');
            $table->index(['resource_type', 'resource_id']);
            $table->index('performed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
