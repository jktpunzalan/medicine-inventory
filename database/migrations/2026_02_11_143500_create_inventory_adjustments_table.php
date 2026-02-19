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
        Schema::create('inventory_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('atc_code');
            $table->date('adjustment_date');
            $table->enum('adjustment_type', ['increase', 'decrease', 'correction']);
            $table->decimal('quantity', 10, 2);
            $table->decimal('before_on_hand', 10, 2);
            $table->decimal('after_on_hand', 10, 2);
            $table->string('reason');
            $table->text('notes')->nullable();
            $table->string('reference_type')->nullable(); // e.g., 'daily_inventory', 'delivery', 'manual'
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('approved');
            $table->timestamps();

            $table->foreign('atc_code')->references('atc_code')->on('items');
            $table->index(['atc_code', 'adjustment_date']);
            $table->index('status');
            $table->index('created_at');
        });

        // Add is_superseded to daily_inventories for marking duplicates
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->boolean('is_superseded')->default(false)->after('review_notes');
            $table->index('is_superseded');
        });

        // Add is_voided to deliveries for soft voiding
        Schema::table('deliveries', function (Blueprint $table) {
            $table->boolean('is_voided')->default(false)->after('integrity_status');
            $table->foreignId('voided_by')->nullable()->after('is_voided')->constrained('users');
            $table->timestamp('voided_at')->nullable()->after('voided_by');
            $table->string('void_reason')->nullable()->after('voided_at');
            $table->index('is_voided');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropIndex(['is_voided']);
            $table->dropForeign(['voided_by']);
            $table->dropColumn(['is_voided', 'voided_by', 'voided_at', 'void_reason']);
        });

        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->dropIndex(['is_superseded']);
            $table->dropColumn('is_superseded');
        });

        Schema::dropIfExists('inventory_adjustments');
    }
};
