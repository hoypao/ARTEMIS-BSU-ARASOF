<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audition_calls', function (Blueprint $table) {
            $table->id('audition_call_id');
            $table->string('call_code', 30)->unique();
            $table->string('title', 180);
            $table->string('rpag_group', 150)->nullable();
            $table->string('status', 40)->default('Draft');
            $table->text('request_note')->nullable();
            $table->string('approval_reference', 180)->nullable();
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->dateTime('audition_at')->nullable();
            $table->string('venue', 180)->nullable();
            $table->text('publication_note')->nullable();
            $table->unsignedInteger('created_by');
            $table->timestamps();

            $table->foreign('created_by')->references('user_id')->on('users')->restrictOnDelete();
            $table->index(['status', 'registration_opens_at', 'registration_closes_at'], 'idx_audition_call_registration');
        });

        Schema::create('audition_call_history', function (Blueprint $table) {
            $table->id('history_id');
            $table->unsignedBigInteger('audition_call_id');
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('note')->nullable();
            $table->unsignedInteger('changed_by');
            $table->timestamp('changed_at')->useCurrent();

            $table->foreign('audition_call_id')->references('audition_call_id')->on('audition_calls')->cascadeOnDelete();
            $table->foreign('changed_by')->references('user_id')->on('users')->restrictOnDelete();
        });

        Schema::create('audition_call_evaluators', function (Blueprint $table) {
            $table->id('assignment_id');
            $table->unsignedBigInteger('audition_call_id');
            $table->unsignedInteger('trainer_id');
            $table->unsignedInteger('assigned_by');
            $table->timestamp('assigned_at')->useCurrent();

            $table->unique(['audition_call_id', 'trainer_id'], 'uq_audition_call_trainer');
            $table->foreign('audition_call_id')->references('audition_call_id')->on('audition_calls')->cascadeOnDelete();
            $table->foreign('trainer_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('assigned_by')->references('user_id')->on('users')->restrictOnDelete();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->unsignedBigInteger('audition_call_id')->nullable()->after('type_id');
            $table->foreign('audition_call_id')->references('audition_call_id')->on('audition_calls')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['audition_call_id']);
            $table->dropColumn('audition_call_id');
        });
        Schema::dropIfExists('audition_call_evaluators');
        Schema::dropIfExists('audition_call_history');
        Schema::dropIfExists('audition_calls');
    }
};
