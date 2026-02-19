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
            $table->unsignedInteger('for_replacement_quantity')->default(0)->after('expired_remarks');
            $table->string('for_replacement_remarks', 255)->nullable()->after('for_replacement_quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_inventories', function (Blueprint $table) {
            $table->dropColumn(['for_replacement_quantity', 'for_replacement_remarks']);
        });
    }
};
