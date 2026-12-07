<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('source_key', 100)->nullable()->unique();
            $table->text('source_url')->nullable();
            $table->text('source_note')->nullable();
            $table->date('event_end_date')->nullable();
            $table->enum('registration_mode', ['internal', 'external', 'closed'])->default('internal');
            $table->text('registration_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropUnique(['source_key']);
            $table->dropColumn(['source_key','source_url','source_note','event_end_date','registration_mode','registration_note']);
        });
    }
};
