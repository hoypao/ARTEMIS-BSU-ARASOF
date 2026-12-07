<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Human-governed intelligent audition evidence.
 *
 * Automated outputs are deliberately stored separately from trainer ratings
 * and OCA decisions. They may organize evidence, but cannot approve or reject
 * an applicant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_talent_declarations', function (Blueprint $table) {
            $table->id('declaration_id');
            $table->unsignedInteger('application_id');
            $table->unsignedInteger('category_id');
            $table->enum('proficiency_level', ['Beginner', 'Intermediate', 'Advanced', 'Expert'])->default('Intermediate');
            $table->boolean('is_primary')->default(false);
            $table->string('source', 60)->default('Student Declared');
            $table->decimal('confidence', 5, 2)->nullable();
            $table->text('evidence_excerpt')->nullable();
            $table->timestamps();

            $table->foreign('application_id')->references('application_id')->on('applications')->cascadeOnDelete();
            $table->foreign('category_id')->references('category_id')->on('talent_categories')->cascadeOnDelete();
            $table->unique(['application_id', 'category_id'], 'uq_application_talent_declaration');
            $table->index(['application_id', 'is_primary'], 'idx_application_talent_primary');
        });

        Schema::create('audition_intelligence_assessments', function (Blueprint $table) {
            $table->id('assessment_id');
            $table->unsignedInteger('application_id')->unique();
            $table->unsignedInteger('resume_document_id')->nullable();
            $table->unsignedInteger('headshot_document_id')->nullable();
            $table->unsignedInteger('dance_video_document_id')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->string('resume_status', 60)->default('Needs Human Review');
            $table->json('resume_findings')->nullable();
            $table->string('presentation_status', 60)->default('Not Applicable');
            $table->json('presentation_findings')->nullable();
            $table->string('video_status', 60)->default('Not Applicable');
            $table->decimal('video_duration_seconds', 9, 2)->nullable();
            $table->json('video_findings')->nullable();
            $table->string('system_recommendation', 80)->default('Needs Human Review');
            $table->decimal('confidence', 5, 2)->nullable();
            $table->string('engine', 160)->default('local-evidence-v1');
            $table->string('model_version', 160)->nullable();
            $table->boolean('human_decision_required')->default(true);
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamps();

            $table->foreign('application_id', 'fk_aia_application')->references('application_id')->on('applications')->cascadeOnDelete();
            $table->foreign('resume_document_id', 'fk_aia_resume')->references('document_id')->on('application_documents')->nullOnDelete();
            $table->foreign('headshot_document_id', 'fk_aia_headshot')->references('document_id')->on('application_documents')->nullOnDelete();
            $table->foreign('dance_video_document_id', 'fk_aia_video')->references('document_id')->on('application_documents')->nullOnDelete();
        });

        Schema::table('audition_ratings', function (Blueprint $table) {
            $table->json('rubric_scores')->nullable()->after('score');
            $table->string('intelligence_review', 60)->nullable()->after('remarks');
            $table->timestamp('intelligence_reviewed_at')->nullable()->after('intelligence_review');
        });
    }

    public function down(): void
    {
        Schema::table('audition_ratings', function (Blueprint $table) {
            $table->dropColumn(['rubric_scores', 'intelligence_review', 'intelligence_reviewed_at']);
        });
        Schema::dropIfExists('audition_intelligence_assessments');
        Schema::dropIfExists('application_talent_declarations');
    }
};
