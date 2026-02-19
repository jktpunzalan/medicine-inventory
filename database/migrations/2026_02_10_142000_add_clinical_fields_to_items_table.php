<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->enum('clinical_criticality', ['life_saving', 'essential', 'supportive'])
                ->default('essential')
                ->after('category');
            $table->text('clinical_notes')->nullable()->after('clinical_criticality');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['clinical_criticality', 'clinical_notes']);
        });
    }
};
