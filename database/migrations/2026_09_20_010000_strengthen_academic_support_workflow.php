<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add the evidence and authority references required by Art. V Sec. 15.
 * Existing rows remain nullable so ARTEMIS exposes legacy gaps instead of
 * inventing approvals, transmittals, or completion evidence.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_monitoring_reports', function (Blueprint $table) {
            $table->string('grade_document_path')->nullable()->after('notes');
            $table->unique(
                ['user_id', 'term', 'academic_year', 'semester'],
                'uq_academic_report_term'
            );
        });

        Schema::table('student_mentorships', function (Blueprint $table) {
            $table->string('oca_transmittal_reference', 180)->nullable()->after('reason');
            $table->string('dean_assignment_reference', 180)->nullable()->after('oca_transmittal_reference');
            $table->text('support_plan')->nullable()->after('dean_assignment_reference');
            $table->date('target_completion_date')->nullable()->after('support_plan');
            $table->text('completion_evidence')->nullable()->after('status');
            $table->unsignedInteger('completed_by')->nullable()->after('assigned_by');
            $table->foreign('completed_by', 'fk_mentorship_completed_by')
                ->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::table('performer_profiles', function (Blueprint $table) {
            $table->string('probation_clearance_reference', 180)->nullable()->after('probation_started_at');
            $table->text('probation_clearance_note')->nullable()->after('probation_clearance_reference');
            $table->unsignedInteger('probation_cleared_by')->nullable()->after('probation_clearance_note');
            $table->timestamp('probation_cleared_at')->nullable()->after('probation_cleared_by');
            $table->foreign('probation_cleared_by', 'fk_profile_probation_cleared_by')
                ->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::table('academic_accommodations', function (Blueprint $table) {
            $table->string('acknowledgement_reference', 180)->nullable()->after('excuse_status');
            $table->text('completion_note')->nullable()->after('catchup_plan');
            $table->timestamp('completed_at')->nullable()->after('completion_note');
        });
    }

    public function down(): void
    {
        Schema::table('academic_accommodations', function (Blueprint $table) {
            $table->dropColumn(['acknowledgement_reference', 'completion_note', 'completed_at']);
        });

        Schema::table('performer_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_profile_probation_cleared_by');
            $table->dropColumn([
                'probation_clearance_reference',
                'probation_clearance_note',
                'probation_cleared_by',
                'probation_cleared_at',
            ]);
        });

        Schema::table('student_mentorships', function (Blueprint $table) {
            $table->dropForeign('fk_mentorship_completed_by');
            $table->dropColumn([
                'oca_transmittal_reference',
                'dean_assignment_reference',
                'support_plan',
                'target_completion_date',
                'completion_evidence',
                'completed_by',
            ]);
        });

        Schema::table('academic_monitoring_reports', function (Blueprint $table) {
            $table->dropUnique('uq_academic_report_term');
            $table->dropColumn('grade_document_path');
        });
    }
};
