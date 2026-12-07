<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->index(['status', 'submitted_at'], 'idx_applications_status_submitted');
            $table->index(['type_id', 'status', 'submitted_at'], 'idx_applications_type_status_submitted');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex('idx_applications_status_submitted');
            $table->dropIndex('idx_applications_type_status_submitted');
        });
    }
};
