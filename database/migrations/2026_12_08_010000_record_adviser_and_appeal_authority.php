<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('excuse_letter_requests', function (Blueprint $table) {
            $table->enum('adviser_decision', ['Pending', 'Approved', 'Returned'])->nullable();
            $table->timestamp('adviser_decided_at')->nullable();
            $table->text('adviser_note')->nullable();
        });

        Schema::create('excuse_letter_adviser_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->references('request_id')->on('excuse_letter_requests')->cascadeOnDelete();
            $table->string('adviser_email', 254);
            $table->enum('decision', ['Approved', 'Returned']);
            $table->text('note')->nullable();
            $table->timestamp('decided_at');
        });

        Schema::table('admission_appeals', function (Blueprint $table) {
            $table->string('vpaa_endorsement_reference', 150)->nullable();
            $table->string('president_approval_reference', 150)->nullable();
            $table->string('tao_handoff_reference', 150)->nullable();
            $table->date('tao_handoff_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('admission_appeals', function (Blueprint $table) {
            $table->dropColumn(['vpaa_endorsement_reference', 'president_approval_reference', 'tao_handoff_reference', 'tao_handoff_date']);
        });
        Schema::dropIfExists('excuse_letter_adviser_reviews');
        Schema::table('excuse_letter_requests', function (Blueprint $table) {
            $table->dropColumn(['adviser_decision', 'adviser_decided_at', 'adviser_note']);
        });
    }
};
