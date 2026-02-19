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
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->enum('variance_status', [
                'normal',
                'flagged',
                'blocked',
                'pending_review',
                'approved',
                'rejected'
            ])->default('normal')->after('variance');
            
            $table->decimal('variance_percent', 8, 2)->nullable()->after('variance_status');
            
            $table->json('flags')->nullable()->after('variance_percent');
            
            $table->foreignId('reviewed_by')->nullable()->after('flags')
                ->constrained('users')->nullOnDelete();
            
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            
            $table->text('review_notes')->nullable()->after('reviewed_at');

            // Add index for filtering by variance_status
            $table->index('variance_status');
            $table->index(['variance_status', 'inventory_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->dropIndex(['variance_status']);
            $table->dropIndex(['variance_status', 'inventory_date']);
            
            $table->dropForeign(['reviewed_by']);
            
            $table->dropColumn([
                'variance_status',
                'variance_percent',
                'flags',
                'reviewed_by',
                'reviewed_at',
                'review_notes',
            ]);
        });
    }
};
