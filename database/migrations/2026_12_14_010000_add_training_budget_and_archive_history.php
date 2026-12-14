<?php

use App\Services\StudentRecordsSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        StudentRecordsSchema::training();
        StudentRecordsSchema::archive();
        StudentRecordsSchema::budgets();
    }

    // Keep historical records on a code rollback.
    public function down(): void
    {
    }
};
