<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('performer_profiles', function (Blueprint $table) {
            $table->date('membership_started_at')->nullable()->after('years_active');
            $table->unsignedTinyInteger('active_semesters')->nullable()->after('membership_started_at');
            $table->string('membership_certificate_reference', 150)->nullable()->after('active_semesters');
            $table->date('membership_verified_at')->nullable()->after('membership_certificate_reference');
            $table->unsignedInteger('membership_verified_by')->nullable()->after('membership_verified_at');
            $table->string('member_role', 100)->nullable()->after('membership_verified_by');
            $table->enum('standing_status', ['Needs Verification', 'Good Standing', 'Development Support', 'Inactive'])
                ->default('Needs Verification')
                ->after('member_role');
            $table->text('development_goal')->nullable()->after('standing_status');
            $table->date('next_review_at')->nullable()->after('development_goal');

            $table->foreign('membership_verified_by', 'fk_profile_membership_verifier')
                ->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('rpag_participation_records', function (Blueprint $table) {
            $table->increments('participation_id');
            $table->unsignedInteger('profile_id');
            $table->enum('activity_type', [
                'Regular Training',
                'Special Training',
                'Rehearsal',
                'Seminar / Workshop',
                'Immersion / Outreach',
                'Competition',
                'Performance',
                'Other',
            ]);
            $table->string('title', 180);
            $table->date('activity_date');
            $table->decimal('hours', 6, 2)->nullable();
            $table->string('performer_role', 120)->nullable();
            $table->string('evidence_reference', 180);
            $table->enum('verification_status', ['Pending', 'Verified', 'Rejected'])->default('Pending');
            $table->unsignedInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('recorded_by')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'activity_date'], 'idx_rpag_participation_profile_date');
            $table->index(['profile_id', 'verification_status'], 'idx_rpag_participation_verification');
            $table->foreign('profile_id')->references('profile_id')->on('performer_profiles')->cascadeOnDelete();
            $table->foreign('verified_by')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('recorded_by')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('rpag_progress_reviews', function (Blueprint $table) {
            $table->increments('review_id');
            $table->unsignedInteger('profile_id');
            $table->date('review_date');
            $table->text('progress_summary');
            $table->text('strengths')->nullable();
            $table->text('development_needs');
            $table->text('action_plan');
            $table->date('next_review_at')->nullable();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['profile_id', 'review_date'], 'idx_rpag_review_profile_date');
            $table->foreign('profile_id')->references('profile_id')->on('performer_profiles')->cascadeOnDelete();
            $table->foreign('reviewed_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rpag_progress_reviews');
        Schema::dropIfExists('rpag_participation_records');

        Schema::table('performer_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_profile_membership_verifier');
            $table->dropColumn([
                'membership_started_at',
                'active_semesters',
                'membership_certificate_reference',
                'membership_verified_at',
                'membership_verified_by',
                'member_role',
                'standing_status',
                'development_goal',
                'next_review_at',
            ]);
        });
    }
};
