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
        Schema::table('deliveries', function (Blueprint $table) {
            $table->json('flags')->nullable()->after('remarks');
            $table->enum('integrity_status', ['normal', 'flagged'])->default('normal')->after('flags');
            
            $table->index('integrity_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropIndex(['integrity_status']);
            $table->dropColumn(['flags', 'integrity_status']);
        });
    }
};
