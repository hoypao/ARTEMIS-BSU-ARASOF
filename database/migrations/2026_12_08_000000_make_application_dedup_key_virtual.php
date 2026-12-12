<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $column = DB::selectOne(
            'SELECT EXTRA AS generation FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['applications', 'active_dedup_key'],
        );

        if (str_contains($column->generation ?? '', 'VIRTUAL')) {
            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE applications
            DROP INDEX uq_applications_active_dedup,
            DROP COLUMN active_dedup_key,
            ADD COLUMN active_dedup_key VARCHAR(190) AS (
                CASE
                    WHEN status IN ('Pending', 'Under Review', 'Evaluation', 'Incomplete') THEN
                        CONCAT(
                            user_id, '|', type_id, '|',
                            IFNULL(audition_call_id, 0), '|',
                            IFNULL(talent_category_id, 0), '|',
                            IFNULL(pathfit_academic_year, ''), '|',
                            IFNULL(pathfit_semester, '')
                        )
                    ELSE NULL
                END
            ) VIRTUAL,
            ADD UNIQUE KEY uq_applications_active_dedup (active_dedup_key)
        SQL);
    }

    public function down(): void
    {
        // The same constraint stays valid for earlier application code.
    }
};
