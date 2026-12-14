<?php

use App\Services\StudentRecordsSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        StudentRecordsSchema::qrVerifications();
    }

    // Preserve the OCA audit history on a code rollback.
    public function down(): void
    {
    }
};
