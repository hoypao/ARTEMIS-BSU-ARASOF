<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qeo_measurements', function (Blueprint $table) {
            $table->id('measurement_id');
            $table->unsignedTinyInteger('objective_number');
            $table->date('measurement_date');
            $table->unsignedInteger('numerator');
            $table->unsignedInteger('denominator')->nullable();
            $table->string('evidence_reference', 150);
            $table->text('notes')->nullable();
            $table->unsignedInteger('recorded_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['objective_number', 'measurement_date', 'evidence_reference'], 'uq_qeo_measurement_evidence');
            $table->foreign('recorded_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qeo_measurements');
    }
};
