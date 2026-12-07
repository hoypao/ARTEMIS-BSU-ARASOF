<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_items', function (Blueprint $table) {
            $table->string('property_number', 100)->nullable()->unique('uq_equipment_property_number')->after('item_name');
        });

        Schema::table('procurement_requests', function (Blueprint $table) {
            $table->string('pr_reference', 100)->nullable()->after('ppmp_reference');
            $table->string('approval_reference', 150)->nullable()->after('pr_reference');
            $table->string('delivery_reference', 150)->nullable()->after('approval_reference');
        });

        Schema::table('resource_share_requests', function (Blueprint $table) {
            $table->string('request_reference', 150)->nullable()->after('purpose');
            $table->enum('condition_on_release', ['Good','Needs Repair','Damaged','Lost'])->nullable()->after('status');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        Schema::table('equipment_loss_reports', function (Blueprint $table) {
            $table->string('report_reference', 150)->nullable()->after('description');
            $table->enum('resolution_condition', ['Good','Needs Repair','Damaged','Lost'])->nullable()->after('resolution_notes');
            $table->timestamp('resolved_at')->nullable()->after('resolution_condition');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_loss_reports', function (Blueprint $table) {
            $table->dropColumn(['report_reference', 'resolution_condition', 'resolved_at']);
        });

        Schema::table('resource_share_requests', function (Blueprint $table) {
            $table->dropColumn(['request_reference', 'condition_on_release', 'approved_at']);
        });

        Schema::table('procurement_requests', function (Blueprint $table) {
            $table->dropColumn(['pr_reference', 'approval_reference', 'delivery_reference']);
        });

        Schema::table('equipment_items', function (Blueprint $table) {
            $table->dropUnique('uq_equipment_property_number');
            $table->dropColumn('property_number');
        });
    }
};
