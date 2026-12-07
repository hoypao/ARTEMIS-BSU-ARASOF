<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cultural_programs', function (Blueprint $table) {
            $table->increments('program_id');
            $table->string('program_code', 50)->unique();
            $table->string('title', 150);
            $table->text('description');
            $table->string('icon', 40);
            $table->string('source_document', 200);
            $table->string('source_reference', 200);
            $table->char('source_sha256', 64);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('cultural_program_interests', function (Blueprint $table) {
            $table->bigIncrements('interest_id');
            $table->unsignedInteger('program_id');
            $table->unsignedInteger('user_id');
            $table->enum('status', ['Interested', 'Withdrawn'])->default('Interested');
            $table->timestamps();
            $table->unique(['program_id', 'user_id']);
            $table->foreign('program_id')->references('program_id')->on('cultural_programs')->cascadeOnDelete();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cultural_program_interests');
        Schema::dropIfExists('cultural_programs');
    }
};
