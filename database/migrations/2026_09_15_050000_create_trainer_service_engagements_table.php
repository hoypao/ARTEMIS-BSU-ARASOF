<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_service_engagements', function (Blueprint $table) {
            $table->id('engagement_id');
            $table->unsignedInteger('trainer_user_id');
            $table->string('contract_reference', 150);
            $table->string('service_mode', 100);
            $table->string('service_place', 150);
            $table->date('start_date');
            $table->date('end_date');
            $table->text('training_plan');
            $table->string('external_consent_reference', 150)->nullable();
            $table->string('dtr_iawaar_reference', 150)->nullable();
            $table->string('performance_review_reference', 150)->nullable();
            $table->string('approval_reference', 150);
            $table->enum('status', ['For Approval','Approved','Active','Completed','Terminated'])->default('For Approval');
            $table->text('termination_note')->nullable();
            $table->unsignedInteger('recorded_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['trainer_user_id','contract_reference'], 'uq_trainer_contract_reference');
            $table->foreign('trainer_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_service_engagements');
    }
};
