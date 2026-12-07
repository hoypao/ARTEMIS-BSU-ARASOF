<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_maintenance_records', function (Blueprint $table) {
            $table->id('maintenance_id');
            $table->unsignedInteger('equipment_id');
            $table->date('maintenance_date');
            $table->enum('maintenance_type', ['Inspection','Preventive Maintenance','Repair','Calibration','Cleaning','Other']);
            $table->enum('condition_before', ['Good','Needs Repair','Damaged','Lost']);
            $table->enum('condition_after', ['Good','Needs Repair','Damaged','Lost']);
            $table->string('service_provider', 150)->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->string('reference', 150);
            $table->text('notes')->nullable();
            $table->unsignedInteger('recorded_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['equipment_id', 'maintenance_date', 'reference'], 'uq_equipment_maintenance_reference');
            $table->foreign('equipment_id')->references('equipment_id')->on('equipment_items')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_maintenance_records');
    }
};
