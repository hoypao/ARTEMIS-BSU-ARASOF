<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_loans', function (Blueprint $table) {
            $table->id('loan_id');
            $table->unsignedInteger('equipment_id');
            $table->string('borrower_name', 150);
            $table->string('borrower_group', 150)->nullable();
            $table->string('purpose', 255);
            $table->date('due_date');
            $table->dateTime('borrowed_at');
            $table->unsignedInteger('released_by')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->unsignedInteger('received_by')->nullable();
            $table->string('return_condition', 20)->nullable();
            $table->string('return_notes', 500)->nullable();
            $table->index(['equipment_id', 'returned_at']);
            $table->foreign('equipment_id')->references('equipment_id')->on('equipment_items')->restrictOnDelete();
            $table->foreign('released_by')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('received_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_loans');
    }
};
