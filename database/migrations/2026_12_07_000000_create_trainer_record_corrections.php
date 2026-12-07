<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_record_corrections', function (Blueprint $table) {
            $table->id();
            $table->enum('record_kind', ['attendance', 'students', 'documents', 'claims']);
            $table->unsignedBigInteger('record_id');
            $table->unsignedInteger('trainer_user_id')->nullable();
            $table->text('return_reason')->nullable();
            $table->unsignedInteger('returned_by')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->string('correction_note', 1000);
            $table->json('previous_values');
            $table->json('corrected_values');
            $table->timestamp('resubmitted_at')->useCurrent();

            $table->index(['record_kind', 'record_id', 'id'], 'trainer_correction_record_index');
            $table->index(['trainer_user_id', 'id'], 'trainer_correction_owner_index');
            $table->foreign('trainer_user_id')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('returned_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_record_corrections');
    }
};
