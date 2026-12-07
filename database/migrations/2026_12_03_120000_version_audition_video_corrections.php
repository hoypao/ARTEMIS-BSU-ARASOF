<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->boolean('audition_video_correction_requested')->default(false);
            $table->unsignedInteger('audition_video_revision')->default(1);
        });
        Schema::table('application_documents', function (Blueprint $table) {
            $table->timestamp('superseded_at')->nullable();
        });
        Schema::table('audition_ratings', function (Blueprint $table) {
            $table->unsignedInteger('video_revision')->default(1);
            $table->unique(['application_id', 'trainer_id', 'video_revision'], 'uq_audition_trainer_video');
        });
        Schema::table('audition_ratings', function (Blueprint $table) {
            $table->dropUnique('uq_application_trainer');
        });
    }

    public function down(): void
    {
        if (DB::table('applications')->where('audition_video_revision', '>', 1)->exists()) {
            throw new RuntimeException('Keep the migration applied to preserve submitted video revisions and ratings.');
        }
        Schema::table('audition_ratings', function (Blueprint $table) {
            $table->unique(['application_id', 'trainer_id'], 'uq_application_trainer');
        });
        Schema::table('audition_ratings', function (Blueprint $table) {
            $table->dropUnique('uq_audition_trainer_video');
            $table->dropColumn('video_revision');
        });
        Schema::table('application_documents', function (Blueprint $table) {
            $table->dropColumn('superseded_at');
        });
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['audition_video_correction_requested', 'audition_video_revision']);
        });
    }
};
