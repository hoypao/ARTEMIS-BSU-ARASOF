<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_status_history', function (Blueprint $table) {
            $table->string('event_code', 48)->nullable();
            $table->index(['application_id', 'event_code', 'history_id'], 'idx_application_history_event');
        });
    }

    public function down(): void
    {
        Schema::table('application_status_history', function (Blueprint $table) {
            $table->dropIndex('idx_application_history_event');
            $table->dropColumn('event_code');
        });
    }
};
