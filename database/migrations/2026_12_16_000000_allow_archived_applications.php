<?php

use App\Services\StudentRecordsSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        StudentRecordsSchema::archivedApplicationStatus();
    }

    public function down(): void
    {
        // Keep the extra enum value so an existing archive cannot be truncated on rollback.
    }
};
