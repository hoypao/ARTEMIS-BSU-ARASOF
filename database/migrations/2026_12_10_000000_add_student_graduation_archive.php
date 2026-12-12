<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('graduation_archived_at')->nullable();
            $table->unsignedInteger('graduation_archived_by')->nullable();
            $table->foreign('graduation_archived_by')->references('user_id')->on('users')->nullOnDelete();
            $table->index(['role', 'graduation_archived_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['graduation_archived_by']);
            $table->dropIndex(['role', 'graduation_archived_at']);
            $table->dropColumn(['graduation_archived_at', 'graduation_archived_by']);
        });
    }
};
