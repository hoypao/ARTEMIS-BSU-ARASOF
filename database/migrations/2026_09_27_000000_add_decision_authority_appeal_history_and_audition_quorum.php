<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_decision_records', function (Blueprint $table) {
            $table->id('decision_id');
            $table->unsignedInteger('application_id')->unique();
            $table->string('authority_role', 100);
            $table->string('authority_name', 180);
            $table->unsignedInteger('authority_user_id')->nullable();
            $table->string('reference_number', 180);
            $table->date('decision_date');
            $table->string('outcome', 40);
            $table->text('decision_basis_snapshot');
            $table->string('panel_completion_rule', 40)->nullable();
            $table->unsignedSmallInteger('assigned_evaluator_count')->nullable();
            $table->unsignedSmallInteger('completed_evaluator_count')->nullable();
            $table->timestamp('recorded_at')->useCurrent();

            $table->foreign('application_id')->references('application_id')->on('applications')->cascadeOnDelete();
            $table->foreign('authority_user_id')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('admission_appeal_history', function (Blueprint $table) {
            $table->id('history_id');
            $table->unsignedInteger('appeal_id');
            $table->string('from_status', 60)->nullable();
            $table->string('to_status', 60);
            $table->string('action', 40);
            $table->text('note_snapshot')->nullable();
            $table->string('authority_reference', 180)->nullable();
            $table->unsignedInteger('changed_by')->nullable();
            $table->string('actor_role', 80);
            $table->string('actor_name', 180)->nullable();
            $table->timestamp('changed_at')->useCurrent();

            $table->foreign('appeal_id')->references('appeal_id')->on('admission_appeals')->cascadeOnDelete();
            $table->foreign('changed_by')->references('user_id')->on('users')->nullOnDelete();
            $table->index(['appeal_id', 'changed_at'], 'idx_appeal_history_timeline');
        });

        Schema::table('audition_calls', function (Blueprint $table) {
            $table->string('evaluation_completion_rule', 40)->default('all_assigned')->after('publication_note');
            $table->unsignedSmallInteger('minimum_evaluator_count')->nullable()->after('evaluation_completion_rule');
        });
    }

    public function down(): void
    {
        Schema::table('audition_calls', function (Blueprint $table) {
            $table->dropColumn(['evaluation_completion_rule', 'minimum_evaluator_count']);
        });

        Schema::dropIfExists('admission_appeal_history');
        Schema::dropIfExists('application_decision_records');
    }
};
