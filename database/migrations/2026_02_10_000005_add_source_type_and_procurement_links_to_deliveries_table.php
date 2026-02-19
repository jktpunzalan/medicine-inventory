<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->enum('source_type', ['procurement', 'petty_cash', 'donation'])
                ->default('procurement')
                ->after('delivery_source');

            $table->unsignedBigInteger('procurement_batch_id')->nullable()->after('source_type');
            $table->unsignedBigInteger('procurement_line_id')->nullable()->after('procurement_batch_id');

            $table->foreign('procurement_batch_id')
                ->references('id')
                ->on('procurement_batches')
                ->nullOnDelete();

            $table->foreign('procurement_line_id')
                ->references('id')
                ->on('procurement_lines')
                ->nullOnDelete();

            $table->index(['source_type', 'delivery_date']);
        });

        DB::statement("UPDATE deliveries SET source_type = CASE
            WHEN delivery_source IS NULL THEN 'procurement'
            WHEN LOWER(delivery_source) LIKE '%petty%cash%' THEN 'petty_cash'
            WHEN LOWER(delivery_source) LIKE '%donation%' THEN 'donation'
            WHEN LOWER(delivery_source) LIKE '%procurement%' THEN 'procurement'
            ELSE 'procurement'
        END");
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropIndex(['source_type', 'delivery_date']);

            $table->dropForeign(['procurement_line_id']);
            $table->dropForeign(['procurement_batch_id']);

            $table->dropColumn(['procurement_line_id', 'procurement_batch_id', 'source_type']);
        });
    }
};
