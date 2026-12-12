<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $lastExistingId = DB::table('qeo_measurements')->max('measurement_id');

        Schema::table('qeo_measurements', function (Blueprint $table) {
            $table->enum('verification_status', ['Pending', 'Verified', 'Legacy'])->default('Pending');
            $table->unsignedInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreign('verified_by')->references('user_id')->on('users')->nullOnDelete();
        });

        if ($lastExistingId !== null) {
            DB::table('qeo_measurements')->where('measurement_id', '<=', $lastExistingId)
                ->update(['verification_status' => 'Legacy']);
        }
    }

    public function down(): void
    {
        Schema::table('qeo_measurements', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn(['verification_status', 'verified_by', 'verified_at']);
        });
    }
};
