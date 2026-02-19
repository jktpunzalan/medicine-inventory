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
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('app_quantity', 12, 2)->nullable()->after('unit');
            $table->decimal('on_hand', 12, 2)->nullable()->after('app_quantity');
            $table->decimal('monthly_consumption_last_12_months', 12, 2)->nullable()->after('on_hand');
            $table->decimal('average_consumption', 12, 2)->nullable()->after('monthly_consumption_last_12_months');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn([
                'app_quantity',
                'on_hand',
                'monthly_consumption_last_12_months',
                'average_consumption',
            ]);
        });
    }
};
