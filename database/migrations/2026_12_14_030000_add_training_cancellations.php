<?php

use App\Services\StudentRecordsSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        StudentRecordsSchema::trainingCancellations();
    }

    public function down(): void
    {
        // Never convert historical cancellations into absences on rollback.
    }
};
