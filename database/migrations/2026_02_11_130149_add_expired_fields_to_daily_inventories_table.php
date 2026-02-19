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
            $table->unsignedInteger('expired_quantity')->default(0)->after('issued_quantity');
            $table->string('expired_remarks', 255)->nullable()->after('expired_quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->dropColumn(['expired_quantity', 'expired_remarks']);
        });
    }
};
