<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE terminology_entries DROP INDEX terminology_entries_standard_id_name_index');

        DB::statement('ALTER TABLE terminology_entries MODIFY name TEXT');
        DB::statement('ALTER TABLE terminology_entries MODIFY brand_name TEXT NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY dosage_form TEXT NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY strength TEXT NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY route TEXT NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY classification TEXT NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY manufacturer TEXT NULL');

        DB::statement('CREATE INDEX terminology_entries_standard_id_name_index ON terminology_entries (standard_id, name(255))');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE terminology_entries DROP INDEX terminology_entries_standard_id_name_index');

        DB::statement('ALTER TABLE terminology_entries MODIFY name VARCHAR(255)');
        DB::statement('ALTER TABLE terminology_entries MODIFY brand_name VARCHAR(255) NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY dosage_form VARCHAR(255) NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY strength VARCHAR(255) NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY route VARCHAR(255) NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY classification VARCHAR(255) NULL');
        DB::statement('ALTER TABLE terminology_entries MODIFY manufacturer VARCHAR(255) NULL');

        DB::statement('CREATE INDEX terminology_entries_standard_id_name_index ON terminology_entries (standard_id, name)');
    }
};
