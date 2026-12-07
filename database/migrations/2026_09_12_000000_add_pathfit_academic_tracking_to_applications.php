<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('pathfit_subject_code', 50)->nullable()->after('pathfit_faculty_id');
            $table->string('pathfit_section', 100)->nullable()->after('pathfit_subject_code');
            $table->enum('pathfit_semester', ['1st', '2nd', 'Summer'])->nullable()->after('pathfit_section');
            $table->string('pathfit_academic_year', 20)->nullable()->after('pathfit_semester');
            $table->enum('pathfit_grade_transmittal_status', ['Not Ready', 'Pending', 'Transmitted'])
                ->default('Not Ready')->after('pathfit_academic_year');
            $table->timestamp('pathfit_grade_transmitted_at')->nullable()->after('pathfit_grade_transmittal_status');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'pathfit_subject_code',
                'pathfit_section',
                'pathfit_semester',
                'pathfit_academic_year',
                'pathfit_grade_transmittal_status',
                'pathfit_grade_transmitted_at',
            ]);
        });
    }
};
