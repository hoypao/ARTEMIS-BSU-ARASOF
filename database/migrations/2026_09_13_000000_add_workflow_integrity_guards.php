<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('audition_calls', function (Blueprint $table) {
            $table->unsignedInteger('talent_category_id')->nullable()->after('rpag_group');
            $table->foreign('talent_category_id', 'fk_audition_call_talent_category')
                ->references('category_id')->on('talent_categories')->nullOnDelete();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->unsignedInteger('talent_category_id')->nullable()->after('audition_call_id');
            $table->foreign('talent_category_id', 'fk_application_talent_category')
                ->references('category_id')->on('talent_categories')->nullOnDelete();
        });

        // Final applications deliberately produce NULL, allowing a student to
        // apply again in a later call/period while preventing duplicate active
        // submissions for every key that the current schema can represent.
        // MariaDB supports foreign keys with SET NULL on the source columns
        // when this generated column is virtual.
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
                ) VIRTUAL,
            ADD UNIQUE KEY uq_applications_active_dedup (active_dedup_key)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE benefit_records
            ADD UNIQUE KEY uq_benefit_application_type (application_id, benefit_type),
            ADD COLUMN active_dedup_key VARCHAR(190)
                AS (
                    CASE
                        WHEN status = 'Active' THEN
                            CONCAT(
                                user_id, '|', benefit_type, '|', academic_year, '|',
                                IFNULL(semester, '')
                            )
                        ELSE NULL
                    END
                ) PERSISTENT,
            ADD UNIQUE KEY uq_benefits_active_period (active_dedup_key)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE admission_appeals
            ADD COLUMN active_dedup_key VARCHAR(190)
                AS (
                    CASE
                        WHEN status NOT IN ('Approved', 'Rejected') THEN
                            CONCAT(
                                LOWER(TRIM(email)), '|', LOWER(TRIM(campus)), '|',
                                LOWER(TRIM(IFNULL(discipline, '')))
                            )
                        ELSE NULL
                    END
                ) PERSISTENT,
            ADD UNIQUE KEY uq_admission_appeals_active (active_dedup_key)
        SQL);

        Schema::table('event_attendance', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('conduct_acknowledged_at');
        });

        Schema::create('event_checkin_attempts', function (Blueprint $table) {
            $table->id('attempt_id');
            $table->unsignedInteger('event_id')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('checked_by')->nullable();
            $table->string('token_fingerprint', 64)->nullable();
            $table->enum('outcome', ['Accepted', 'Duplicate', 'Rejected']);
            $table->string('reason', 255);
            $table->timestamp('attempted_at')->useCurrent();

            $table->foreign('event_id')->references('event_id')->on('events')->nullOnDelete();
            $table->foreign('user_id')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('checked_by')->references('user_id')->on('users')->nullOnDelete();
            $table->index(['event_id', 'outcome', 'attempted_at'], 'idx_event_checkin_audit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_checkin_attempts');

        Schema::table('event_attendance', function (Blueprint $table) {
            $table->dropColumn('notes');
        });

        DB::statement('ALTER TABLE admission_appeals DROP INDEX uq_admission_appeals_active, DROP COLUMN active_dedup_key');
        DB::statement('ALTER TABLE benefit_records DROP INDEX uq_benefits_active_period, DROP COLUMN active_dedup_key, DROP INDEX uq_benefit_application_type');
        DB::statement('ALTER TABLE applications DROP INDEX uq_applications_active_dedup, DROP COLUMN active_dedup_key');

        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign('fk_application_talent_category');
            $table->dropColumn('talent_category_id');
        });

        Schema::table('audition_calls', function (Blueprint $table) {
            $table->dropForeign('fk_audition_call_talent_category');
            $table->dropColumn('talent_category_id');
        });
    }
};
