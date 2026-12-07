<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preserve the Manual's eligibility review as auditable evidence rather than
 * treating a free-text remark as proof that every criterion was checked.
 *
 * Existing rows deliberately remain unverified. That is more truthful than
 * backfilling approvals that ARTEMIS did not previously record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_appeals', function (Blueprint $table) {
            $table->boolean('achievement_evidence_verified')->default(false)->after('school_statement_path');
            $table->boolean('secondary_completion_verified')->default(false)->after('achievement_evidence_verified');
            $table->boolean('good_conduct_verified')->default(false)->after('secondary_completion_verified');
            $table->boolean('documents_verified')->default(false)->after('good_conduct_verified');
            $table->string('campus_tao_reference', 180)->nullable()->after('documents_verified');
            $table->unsignedInteger('oca_screened_by')->nullable()->after('campus_tao_reference');
            $table->timestamp('oca_screened_at')->nullable()->after('oca_screened_by');

            $table->foreign('oca_screened_by', 'fk_appeal_oca_screened_by')
                ->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('admission_appeals', function (Blueprint $table) {
            $table->dropForeign('fk_appeal_oca_screened_by');
            $table->dropColumn([
                'achievement_evidence_verified',
                'secondary_completion_verified',
                'good_conduct_verified',
                'documents_verified',
                'campus_tao_reference',
                'oca_screened_by',
                'oca_screened_at',
            ]);
        });
    }
};
