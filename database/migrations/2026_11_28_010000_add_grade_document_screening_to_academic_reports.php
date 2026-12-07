<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_monitoring_reports', function (Blueprint $table) {
            $table->char('grade_document_sha256', 64)->nullable();
            $table->string('grade_document_check', 32)->nullable();
            $table->json('grade_import')->nullable();
            $table->string('grade_source_reference', 180)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('academic_monitoring_reports', function (Blueprint $table) {
            $table->dropColumn(['grade_document_sha256', 'grade_document_check', 'grade_import', 'grade_source_reference']);
        });
    }
};
