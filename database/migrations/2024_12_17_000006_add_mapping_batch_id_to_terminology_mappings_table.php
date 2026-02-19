<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terminology_mappings', function (Blueprint $table) {
            $table->uuid('mapping_batch_id')->nullable()->after('target_entry_id');
            $table->index('mapping_batch_id');
        });

        DB::table('terminology_mappings')
            ->select(['id'])
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('terminology_mappings')
                        ->where('id', $row->id)
                        ->update(['mapping_batch_id' => (string) Str::uuid()]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('terminology_mappings', function (Blueprint $table) {
            $table->dropIndex(['mapping_batch_id']);
            $table->dropColumn('mapping_batch_id');
        });
    }
};
