<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_monitoring_reports', function (Blueprint $table) {
            $table->string('grade_ai_status', 20)->nullable();
            $table->json('grade_ai_findings')->nullable();
            $table->index('grade_document_sha256', 'idx_academic_grade_digest');
        });
    }

    public function down(): void
    {
        Schema::table('academic_monitoring_reports', function (Blueprint $table) {
            $table->dropIndex('idx_academic_grade_digest');
            $table->dropColumn(['grade_ai_status', 'grade_ai_findings']);
        });
    }
};
