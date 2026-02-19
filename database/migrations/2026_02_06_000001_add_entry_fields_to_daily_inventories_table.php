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
            $table->enum('entry_status', ['normal', 'no_movement', 'missing'])
                  ->default('normal')
                  ->after('status');
            $table->string('delivery_reference_no', 100)->nullable()->after('entry_status');
            $table->string('delivery_source', 150)->nullable()->after('delivery_reference_no');
        });

        // Add indexes for performance
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->index(['atc_code', 'inventory_date'], 'daily_inv_atc_date_idx');
            $table->index('inventory_date', 'daily_inv_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->dropIndex('daily_inv_atc_date_idx');
            $table->dropIndex('daily_inv_date_idx');
            $table->dropColumn(['entry_status', 'delivery_reference_no', 'delivery_source']);
        });
    }
};
