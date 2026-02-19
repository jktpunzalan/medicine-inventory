<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop the foreign key constraint from daily_inventories first
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->dropForeign(['item_id']);
            $table->dropUnique(['item_id', 'inventory_date']);
        });

        // Drop the items table
        Schema::dropIfExists('items');

        // Recreate items table with ATC code as primary key
        Schema::create('items', function (Blueprint $table) {
            $table->string('atc_code', 20)->primary(); // ATC Code as primary key
            $table->string('item_code')->unique(); // Keep for backward compatibility
            $table->text('molecule'); // Generic name (can be long)
            $table->string('route')->nullable(); // Route of administration
            $table->text('technical_specification'); // Full specification
            $table->text('name'); // Full display name (can be very long)
            $table->text('description')->nullable();
            
            // Hierarchical levels from reference table
            $table->text('level_1')->nullable(); // e.g., NERVOUS SYSTEM (can be long)
            $table->text('level_2')->nullable(); // e.g., ANALGESICS
            $table->text('level_3')->nullable(); // e.g., ANTIPYRETICS
            $table->text('level_4')->nullable(); // e.g., Aniline derivatives
            
            $table->string('category')->nullable(); // Derived from levels
            $table->string('unit')->default('Piece'); // Unit of measure
            $table->decimal('reorder_level', 10, 2)->default(100);
            $table->decimal('critical_level', 10, 2)->default(50);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('molecule');
            $table->index('is_active');
        });

        // Recreate the foreign key in daily_inventories with new structure
        Schema::table('daily_inventories', function (Blueprint $table) {
            // Rename item_id to atc_code and change type
            $table->string('atc_code', 20)->after('id');
        });

        // Copy data if exists (for migration safety)
        // Note: This requires manual data migration if you have existing data
        
        // Add foreign key constraint
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->foreign('atc_code')
                  ->references('atc_code')
                  ->on('items')
                  ->onDelete('cascade');
            $table->unique(['atc_code', 'inventory_date']);
        });

        // Drop old item_id column
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->dropColumn('item_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This migration is not easily reversible due to primary key change
        // Manual intervention required if rollback is needed
        throw new Exception('This migration cannot be automatically reversed. Manual database restoration required.');
    }
};
