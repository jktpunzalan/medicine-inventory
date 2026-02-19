<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        // Modify source_type to include 'replacement'
        DB::statement("ALTER TABLE deliveries MODIFY COLUMN source_type ENUM('procurement','petty_cash','donation','replacement') NOT NULL DEFAULT 'procurement'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        // Revert to original enum values
        DB::statement("ALTER TABLE deliveries MODIFY COLUMN source_type ENUM('procurement','petty_cash','donation') NOT NULL DEFAULT 'procurement'");
    }
};
