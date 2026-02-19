<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_lines', function (Blueprint $table) {
            $table->enum('outcome_status', ['pending', 'awarded', 'failed'])
                ->default('pending')
                ->after('total_cost');
            $table->date('decision_date')->nullable()->after('outcome_status');
            $table->date('end_date')->nullable()->after('decision_date');
            $table->integer('awarded_quantity')->nullable()->after('end_date');
            $table->string('outcome_notes', 500)->nullable()->after('awarded_quantity');

            $table->index(['procurement_batch_id', 'outcome_status']);
        });
    }

    public function down(): void
    {
        Schema::table('procurement_lines', function (Blueprint $table) {
            $table->dropIndex(['procurement_batch_id', 'outcome_status']);
            $table->dropColumn([
                'outcome_status',
                'decision_date',
                'end_date',
                'awarded_quantity',
                'outcome_notes',
            ]);
        });
    }
};
