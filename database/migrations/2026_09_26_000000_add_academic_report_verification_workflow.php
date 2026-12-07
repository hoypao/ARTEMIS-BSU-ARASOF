<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_monitoring_reports', function (Blueprint $table) {
            $table->enum('verification_status', ['Submitted', 'Verified', 'Returned'])
                ->default('Submitted')->after('grade_document_path');
            $table->text('verification_notes')->nullable()->after('verification_status');
            $table->unsignedInteger('verified_by')->nullable()->after('verification_notes');
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->index(['user_id', 'verification_status'], 'idx_academic_report_verification');
            $table->foreign('verified_by', 'fk_academic_report_verifier')
                ->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('academic_monitoring_reports', function (Blueprint $table) {
            $table->dropForeign('fk_academic_report_verifier');
            $table->dropIndex('idx_academic_report_verification');
            $table->dropColumn(['verification_status', 'verification_notes', 'verified_by', 'verified_at']);
        });
    }
};
