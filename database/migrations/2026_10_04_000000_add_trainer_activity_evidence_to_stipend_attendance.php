<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stipend_attendance_entries', function (Blueprint $table) {
            $table->unsignedInteger('trainer_user_id')->nullable()->after('student_user_id');
            $table->string('activity_name', 180)->nullable()->after('event_id');
            $table->decimal('performance_score', 5, 2)->nullable()->after('hours_rendered');
            $table->text('trainer_remarks')->nullable()->after('performance_score');
            $table->unsignedBigInteger('trainer_document_id')->nullable()->after('trainer_remarks');

            $table->foreign('trainer_user_id', 'fk_stipend_attendance_trainer')
                ->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('trainer_document_id', 'fk_stipend_attendance_document')
                ->references('document_id')->on('trainer_documents')->nullOnDelete();
            $table->index(
                ['trainer_user_id', 'verification_status', 'activity_date'],
                'idx_stipend_attendance_trainer_review'
            );
        });
    }

    public function down(): void
    {
        Schema::table('stipend_attendance_entries', function (Blueprint $table) {
            $table->dropForeign('fk_stipend_attendance_trainer');
            $table->dropForeign('fk_stipend_attendance_document');
            $table->dropIndex('idx_stipend_attendance_trainer_review');
            $table->dropColumn([
                'trainer_user_id',
                'activity_name',
                'performance_score',
                'trainer_remarks',
                'trainer_document_id',
            ]);
        });
    }
};
