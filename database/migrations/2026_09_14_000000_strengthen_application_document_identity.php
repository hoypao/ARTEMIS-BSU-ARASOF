<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const REQUEST_FORM = 'Request for Culture and Arts Presentation and Intermission Form (BatStateU-FO-OCA-04)';

    public function up(): void
    {
        DB::statement('ALTER TABLE application_documents MODIFY document_type VARCHAR(191) NULL');

        // Restore the canonical label on rows previously truncated by the old
        // VARCHAR(80) column. The deterministic workflow path identifies the
        // document without changing any unrelated uploaded record.
        DB::table('application_documents')
            ->where('file_path', 'like', '%/workflow-request-form.pdf')
            ->update(['document_type' => self::REQUEST_FORM]);

        DB::statement(
            'ALTER TABLE application_documents
             ADD UNIQUE KEY uq_application_document_path (application_id, file_path)'
        );
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE application_documents DROP INDEX uq_application_document_path');
        DB::statement('UPDATE application_documents SET document_type = LEFT(document_type, 80) WHERE CHAR_LENGTH(document_type) > 80');
        DB::statement('ALTER TABLE application_documents MODIFY document_type VARCHAR(80) NULL');
    }
};
