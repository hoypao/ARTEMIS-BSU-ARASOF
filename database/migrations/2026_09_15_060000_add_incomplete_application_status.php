<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Incomplete is a temporary, non-final state owned by the Student
        // Artist. It lets OCA request corrected evidence without rejecting the
        // application or losing the stage where the deficiency was found.
        DB::statement("ALTER TABLE applications MODIFY status ENUM('Pending','Under Review','Evaluation','Incomplete','Approved','Rejected') NOT NULL DEFAULT 'Pending'");

        // An application awaiting corrections is still active, so it must keep
        // participating in the natural-key duplicate guard.
        DB::statement('ALTER TABLE applications DROP INDEX uq_applications_active_dedup, DROP COLUMN active_dedup_key');
        DB::statement(<<<'SQL'
            ALTER TABLE applications
            ADD COLUMN active_dedup_key VARCHAR(190)
                AS (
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
                ) PERSISTENT,
            ADD UNIQUE KEY uq_applications_active_dedup (active_dedup_key)
        SQL);
    }

    public function down(): void
    {
        DB::statement("UPDATE applications SET status='Under Review' WHERE status='Incomplete'");
        DB::statement('ALTER TABLE applications DROP INDEX uq_applications_active_dedup, DROP COLUMN active_dedup_key');
        DB::statement(<<<'SQL'
            ALTER TABLE applications
            ADD COLUMN active_dedup_key VARCHAR(190)
                AS (
                    CASE
                        WHEN status IN ('Pending', 'Under Review', 'Evaluation') THEN
                            CONCAT(
                                user_id, '|', type_id, '|',
                                IFNULL(audition_call_id, 0), '|',
                                IFNULL(talent_category_id, 0), '|',
                                IFNULL(pathfit_academic_year, ''), '|',
                                IFNULL(pathfit_semester, '')
                            )
                        ELSE NULL
                    END
                ) PERSISTENT,
            ADD UNIQUE KEY uq_applications_active_dedup (active_dedup_key)
        SQL);
        DB::statement("ALTER TABLE applications MODIFY status ENUM('Pending','Under Review','Evaluation','Approved','Rejected') NOT NULL DEFAULT 'Pending'");
    }
};
