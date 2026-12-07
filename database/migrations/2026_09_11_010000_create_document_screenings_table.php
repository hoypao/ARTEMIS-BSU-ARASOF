<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_screenings', function (Blueprint $table) {
            $table->id('screening_id');
            $table->unsignedInteger('document_id')->unique();
            $table->enum('verdict', ['No obvious issue detected', 'Needs Manual Verification', 'Possible inconsistency detected']);
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->json('signals');
            $table->string('file_sha256', 64);
            $table->string('engine', 80)->default('local-structural-v1');
            $table->unsignedInteger('screened_by')->nullable();
            $table->timestamp('screened_at')->useCurrent();
            $table->foreign('document_id')->references('document_id')->on('application_documents')->cascadeOnDelete();
            $table->foreign('screened_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_screenings');
    }
};
