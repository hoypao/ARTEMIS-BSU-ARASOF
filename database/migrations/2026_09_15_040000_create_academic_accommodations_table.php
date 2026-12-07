    <?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_accommodations', function (Blueprint $table) {
            $table->id('accommodation_id');
            $table->unsignedInteger('student_user_id');
            $table->unsignedInteger('event_id')->nullable();
            $table->string('communication_reference', 150);
            $table->date('notice_date');
            $table->date('competition_date');
            $table->string('vcaa_reference', 150)->nullable();
            $table->string('chancellor_reference', 150);
            $table->string('dean_transmittal_reference', 150);
            $table->enum('excuse_status', ['For Transmittal','Transmitted','Acknowledged','Completed'])->default('For Transmittal');
            $table->text('catchup_plan');
            $table->unsignedInteger('recorded_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['student_user_id','competition_date','communication_reference'], 'uq_academic_accommodation_notice');
            $table->foreign('student_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('event_id')->references('event_id')->on('events')->nullOnDelete();
            $table->foreign('recorded_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_accommodations');
    }
};
