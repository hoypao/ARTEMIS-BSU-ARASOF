<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keep the public/prospective admission-appeal workflow inside OCA.
 *
 * Existing TAO notes and presidential references are deliberately preserved as
 * legacy audit evidence. They are no longer active workflow authority fields.
 */
return new class extends Migration
{
    private const STATUS_OLD = "enum('Submitted','Under Review (OCA)','Evaluation Stage','For Approval (President via TAO)','Approved','Rejected')";
    private const STATUS_NEW = "enum('Submitted','Under Review (OCA)','Evaluation Stage (OCA)','For OCA Decision','Approved','Rejected')";
    private const STATUS_BOTH = "enum('Submitted','Under Review (OCA)','Evaluation Stage','For Approval (President via TAO)','Evaluation Stage (OCA)','For OCA Decision','Approved','Rejected')";

    public function up(): void
    {
        DB::unprepared('ALTER TABLE `admission_appeals` MODIFY `status` ' . self::STATUS_BOTH . " NOT NULL DEFAULT 'Submitted'");
        DB::update("UPDATE admission_appeals SET status = 'Evaluation Stage (OCA)' WHERE status = 'Evaluation Stage'");
        DB::update("UPDATE admission_appeals SET status = 'For OCA Decision' WHERE status = 'For Approval (President via TAO)'");
        DB::unprepared('ALTER TABLE `admission_appeals` MODIFY `status` ' . self::STATUS_NEW . " NOT NULL DEFAULT 'Submitted'");

        Schema::table('admission_appeals', function (Blueprint $table) {
            $table->string('oca_screening_reference', 180)->nullable()->after('oca_screened_at');
            $table->string('oca_evaluation_reference', 180)->nullable()->after('oca_screening_reference');
            $table->unsignedInteger('oca_evaluated_by')->nullable()->after('oca_evaluation_reference');
            $table->timestamp('oca_evaluated_at')->nullable()->after('oca_evaluated_by');
            $table->string('oca_decision_reference', 180)->nullable()->after('oca_evaluated_at');
            $table->date('oca_decision_date')->nullable()->after('oca_decision_reference');
            $table->unsignedInteger('oca_decided_by')->nullable()->after('oca_decision_date');

            $table->foreign('oca_evaluated_by', 'fk_appeal_oca_evaluated_by')
                ->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('oca_decided_by', 'fk_appeal_oca_decided_by')
                ->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('admission_appeals', function (Blueprint $table) {
            $table->dropForeign('fk_appeal_oca_evaluated_by');
            $table->dropForeign('fk_appeal_oca_decided_by');
            $table->dropColumn([
                'oca_evaluation_reference',
                'oca_screening_reference',
                'oca_evaluated_by',
                'oca_evaluated_at',
                'oca_decision_reference',
                'oca_decision_date',
                'oca_decided_by',
            ]);
        });

        DB::unprepared('ALTER TABLE `admission_appeals` MODIFY `status` ' . self::STATUS_BOTH . " NOT NULL DEFAULT 'Submitted'");
        DB::update("UPDATE admission_appeals SET status = 'Evaluation Stage' WHERE status = 'Evaluation Stage (OCA)'");
        DB::update("UPDATE admission_appeals SET status = 'For Approval (President via TAO)' WHERE status = 'For OCA Decision'");
        DB::unprepared('ALTER TABLE `admission_appeals` MODIFY `status` ' . self::STATUS_OLD . " NOT NULL DEFAULT 'Submitted'");
    }
};
