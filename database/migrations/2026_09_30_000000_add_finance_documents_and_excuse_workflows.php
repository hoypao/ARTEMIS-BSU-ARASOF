<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Evidence-led support records for Manual Art. V, VI, and IX.
 *
 * Amounts are calculated only from attendance rows verified by OCA. The
 * tables deliberately keep verification, authority, and payment references
 * separate so a calculation can never be presented as an approval or payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_documents', function (Blueprint $table) {
            $table->id('document_id');
            $table->unsignedInteger('trainer_user_id');
            $table->unsignedBigInteger('engagement_id')->nullable();
            $table->string('period_label', 80);
            $table->enum('document_type', ['Contract', 'Training Plan', 'DTR', 'IAWAAR', 'Performance Review', 'Credentials', 'Other']);
            $table->string('original_name');
            $table->string('storage_path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->enum('verification_status', ['Submitted', 'Verified', 'Returned'])->default('Submitted');
            $table->text('review_note')->nullable();
            $table->unsignedInteger('uploaded_by');
            $table->unsignedInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('trainer_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('engagement_id')->references('engagement_id')->on('trainer_service_engagements')->nullOnDelete();
            $table->foreign('uploaded_by')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('verified_by')->references('user_id')->on('users')->nullOnDelete();
            $table->index(['trainer_user_id', 'period_label'], 'idx_trainer_docs_period');
        });

        Schema::create('trainer_service_attendance', function (Blueprint $table) {
            $table->id('attendance_id');
            $table->unsignedInteger('trainer_user_id');
            $table->unsignedBigInteger('engagement_id');
            $table->date('service_date');
            $table->string('activity', 180);
            $table->decimal('hours_rendered', 6, 2);
            $table->string('evidence_reference', 180);
            $table->enum('verification_status', ['Submitted', 'Verified', 'Returned'])->default('Submitted');
            $table->text('review_note')->nullable();
            $table->unsignedInteger('submitted_by');
            $table->unsignedInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('trainer_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('engagement_id')->references('engagement_id')->on('trainer_service_engagements')->cascadeOnDelete();
            $table->foreign('submitted_by')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('verified_by')->references('user_id')->on('users')->nullOnDelete();
            $table->unique(['engagement_id', 'evidence_reference'], 'uq_trainer_attendance_reference');
            $table->index(['trainer_user_id', 'service_date', 'verification_status'], 'idx_trainer_attendance_review');
        });

        Schema::create('honorarium_claims', function (Blueprint $table) {
            $table->id('claim_id');
            $table->unsignedInteger('trainer_user_id');
            $table->unsignedBigInteger('engagement_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('hourly_rate', 8, 2);
            $table->decimal('verified_hours', 8, 2)->default(0);
            $table->decimal('gross_amount', 12, 2)->default(0);
            $table->enum('status', ['Submitted', 'OCA Verified', 'For Payment', 'Paid', 'Returned', 'Cancelled'])->default('Submitted');
            $table->string('request_reference', 180)->unique();
            $table->string('verification_reference', 180)->nullable();
            $table->string('payment_reference', 180)->nullable();
            $table->date('payment_date')->nullable();
            $table->text('review_note')->nullable();
            $table->unsignedInteger('requested_by');
            $table->unsignedInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('trainer_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('engagement_id')->references('engagement_id')->on('trainer_service_engagements')->cascadeOnDelete();
            $table->foreign('requested_by')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('verified_by')->references('user_id')->on('users')->nullOnDelete();
            $table->unique(['trainer_user_id', 'engagement_id', 'period_start', 'period_end'], 'uq_trainer_claim_period');
        });

        Schema::create('stipend_attendance_entries', function (Blueprint $table) {
            $table->id('attendance_id');
            $table->unsignedInteger('application_id');
            $table->unsignedInteger('student_user_id');
            $table->unsignedInteger('event_id')->nullable();
            $table->date('activity_date');
            $table->enum('activity_type', ['Training', 'Performance', 'Competition', 'OCA Service']);
            $table->decimal('hours_rendered', 6, 2);
            $table->string('evidence_reference', 180);
            $table->enum('verification_status', ['Submitted', 'Verified', 'Returned'])->default('Verified');
            $table->text('review_note')->nullable();
            $table->unsignedInteger('recorded_by');
            $table->unsignedInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('application_id')->references('application_id')->on('applications')->cascadeOnDelete();
            $table->foreign('student_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('event_id')->references('event_id')->on('events')->nullOnDelete();
            $table->foreign('recorded_by')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('verified_by')->references('user_id')->on('users')->nullOnDelete();
            $table->unique(['application_id', 'evidence_reference'], 'uq_stipend_attendance_reference');
        });

        Schema::create('stipend_disbursements', function (Blueprint $table) {
            $table->id('disbursement_id');
            $table->unsignedInteger('application_id')->unique();
            $table->decimal('rate_per_hour', 8, 2)->default(60.00);
            $table->decimal('verified_hours', 8, 2)->default(0);
            $table->decimal('computed_amount', 12, 2)->default(0);
            $table->enum('status', ['Evidence Review', 'OCA Verified', 'For Release', 'Released', 'Returned'])->default('Evidence Review');
            $table->string('committee_reference', 180)->nullable();
            $table->string('authority_reference', 180)->nullable();
            $table->string('payment_reference', 180)->nullable();
            $table->date('payment_date')->nullable();
            $table->text('review_note')->nullable();
            $table->unsignedInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('application_id')->references('application_id')->on('applications')->cascadeOnDelete();
            $table->foreign('verified_by')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('excuse_letter_requests', function (Blueprint $table) {
            $table->id('request_id');
            $table->string('request_code', 24)->unique();
            $table->unsignedInteger('student_user_id');
            $table->unsignedInteger('event_id');
            $table->string('class_details', 255);
            $table->text('student_note')->nullable();
            $table->enum('status', ['Submitted', 'OCA Review', 'Approved', 'Returned', 'Rejected', 'Cancelled'])->default('Submitted');
            $table->text('oca_note')->nullable();
            $table->unsignedBigInteger('accommodation_id')->nullable();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->foreign('student_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('event_id')->references('event_id')->on('events')->cascadeOnDelete();
            $table->foreign('accommodation_id')->references('accommodation_id')->on('academic_accommodations')->nullOnDelete();
            $table->foreign('reviewed_by')->references('user_id')->on('users')->nullOnDelete();
            $table->unique(['student_user_id', 'event_id', 'class_details'], 'uq_excuse_request_class');
            $table->index(['status', 'created_at'], 'idx_excuse_request_queue');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('excuse_letter_requests');
        Schema::dropIfExists('stipend_disbursements');
        Schema::dropIfExists('stipend_attendance_entries');
        Schema::dropIfExists('honorarium_claims');
        Schema::dropIfExists('trainer_service_attendance');
        Schema::dropIfExists('trainer_documents');
    }
};
