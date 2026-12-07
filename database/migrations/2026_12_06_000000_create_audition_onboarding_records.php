<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audition_onboarding_records', function (Blueprint $table) {
            $table->unsignedInteger('application_id')->primary();
            $table->string('evaluation_reference', 150)->nullable();
            $table->date('orientation_date')->nullable();
            $table->string('performer_profile_reference', 150)->nullable();
            $table->string('certificate_reference', 150)->nullable();
            $table->date('certificate_issued_on')->nullable();
            $table->unsignedInteger('recorded_by')->nullable();
            $table->unsignedInteger('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();

            $table->foreign('application_id')->references('application_id')->on('applications')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('confirmed_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audition_onboarding_records');
    }
};
