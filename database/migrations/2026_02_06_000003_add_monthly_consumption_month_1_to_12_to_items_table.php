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
            $table->decimal('month_1', 12, 2)->nullable()->after('monthly_consumption_last_12_months');
            $table->decimal('month_2', 12, 2)->nullable()->after('month_1');
            $table->decimal('month_3', 12, 2)->nullable()->after('month_2');
            $table->decimal('month_4', 12, 2)->nullable()->after('month_3');
            $table->decimal('month_5', 12, 2)->nullable()->after('month_4');
            $table->decimal('month_6', 12, 2)->nullable()->after('month_5');
            $table->decimal('month_7', 12, 2)->nullable()->after('month_6');
            $table->decimal('month_8', 12, 2)->nullable()->after('month_7');
            $table->decimal('month_9', 12, 2)->nullable()->after('month_8');
            $table->decimal('month_10', 12, 2)->nullable()->after('month_9');
            $table->decimal('month_11', 12, 2)->nullable()->after('month_10');
            $table->decimal('month_12', 12, 2)->nullable()->after('month_11');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn([
                'month_1',
                'month_2',
                'month_3',
                'month_4',
                'month_5',
                'month_6',
                'month_7',
                'month_8',
                'month_9',
                'month_10',
                'month_11',
                'month_12',
            ]);
        });
    }
};
