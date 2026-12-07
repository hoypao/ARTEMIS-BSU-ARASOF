<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE faculty_noncompliance_complaints MODIFY status ENUM('Submitted','OCA Review','Endorsed to Dean','Dean Review','Invalid - Closed','Under Investigation','Written Warning Issued','Referred to Chancellor','Grievance Board','Decision Communicated','Resolved') NOT NULL DEFAULT 'Submitted'");

        Schema::table('faculty_noncompliance_complaints', function (Blueprint $table) {
            $table->string('complainant_name', 150)->nullable()->after('rpag_group');
            $table->text('evidence_reference')->nullable()->after('description');
            $table->text('witness_statements')->nullable()->after('evidence_reference');
            $table->text('oca_review_notes')->nullable()->after('witness_statements');
            $table->string('endorsement_reference', 100)->nullable()->after('oca_review_notes');
            $table->timestamp('endorsed_at')->nullable()->after('endorsement_reference');
            $table->enum('validity_decision', ['Pending', 'Valid', 'Invalid'])->default('Pending')->after('endorsed_at');
            $table->text('validity_notes')->nullable()->after('validity_decision');
            $table->timestamp('validity_decided_at')->nullable()->after('validity_notes');
            $table->text('investigation_findings')->nullable()->after('validity_decided_at');
            $table->timestamp('investigated_at')->nullable()->after('investigation_findings');
            $table->string('warning_reference', 100)->nullable()->after('investigated_at');
            $table->timestamp('warning_issued_at')->nullable()->after('warning_reference');
            $table->string('chancellor_referral_reference', 100)->nullable()->after('warning_issued_at');
            $table->timestamp('chancellor_referred_at')->nullable()->after('chancellor_referral_reference');
            $table->text('grievance_board_details')->nullable()->after('chancellor_referred_at');
            $table->text('final_decision')->nullable()->after('grievance_board_details');
            $table->text('disciplinary_action')->nullable()->after('final_decision');
            $table->timestamp('decision_communicated_at')->nullable()->after('disciplinary_action');
            $table->timestamp('oca_informed_at')->nullable()->after('decision_communicated_at');
            $table->unsignedInteger('updated_by')->nullable()->after('filed_by');
            $table->timestamp('updated_at')->nullable()->after('created_at');
            $table->foreign('updated_by')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('faculty_noncompliance_history', function (Blueprint $table) {
            $table->id('history_id');
            $table->unsignedInteger('complaint_id');
            $table->unsignedInteger('actor_id')->nullable();
            $table->string('action', 100);
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('complaint_id')->references('complaint_id')->on('faculty_noncompliance_complaints')->cascadeOnDelete();
            $table->foreign('actor_id')->references('user_id')->on('users')->nullOnDelete();
            $table->index(['complaint_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_noncompliance_history');

        DB::table('faculty_noncompliance_complaints')
            ->whereIn('status', ['OCA Review', 'Endorsed to Dean', 'Under Investigation'])
            ->update(['status' => 'Dean Review']);
        DB::table('faculty_noncompliance_complaints')
            ->whereIn('status', ['Invalid - Closed', 'Decision Communicated'])
            ->update(['status' => 'Resolved']);
        DB::table('faculty_noncompliance_complaints')
            ->where('status', 'Referred to Chancellor')
            ->update(['status' => 'Grievance Board']);

        Schema::table('faculty_noncompliance_complaints', function (Blueprint $table) {
            $table->dropForeign(['updated_by']);
            $table->dropColumn([
                'complainant_name', 'evidence_reference', 'witness_statements',
                'oca_review_notes', 'endorsement_reference', 'endorsed_at',
                'validity_decision', 'validity_notes', 'validity_decided_at',
                'investigation_findings', 'investigated_at', 'warning_reference',
                'warning_issued_at', 'chancellor_referral_reference',
                'chancellor_referred_at', 'grievance_board_details',
                'final_decision', 'disciplinary_action',
                'decision_communicated_at', 'oca_informed_at', 'updated_by',
                'updated_at',
            ]);
        });

        DB::statement("ALTER TABLE faculty_noncompliance_complaints MODIFY status ENUM('Submitted','Dean Review','Written Warning Issued','Grievance Board','Resolved') NOT NULL DEFAULT 'Submitted'");
    }
};
