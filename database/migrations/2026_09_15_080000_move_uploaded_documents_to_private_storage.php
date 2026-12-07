<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

return new class extends Migration {
    public function up(): void
    {
        $this->moveTree(public_path('uploads/documents'), storage_path('app/private/uploads/documents'));
    }

    public function down(): void
    {
        $this->moveTree(storage_path('app/private/uploads/documents'), public_path('uploads/documents'));
    }

    private function moveTree(string $sourceRoot, string $destinationRoot): void
    {
        if (!is_dir($sourceRoot)) return;

        File::ensureDirectoryExists($destinationRoot, 0750, true);
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) continue;
            $source = $file->getPathname();
            $relative = ltrim(substr($source, strlen(rtrim($sourceRoot, '/\\'))), '/\\');
            if ($relative === '' || str_contains($relative, '..')) {
                throw new RuntimeException('Unsafe document path encountered during private-storage migration.');
            }

            $destination = rtrim($destinationRoot, '/\\') . DIRECTORY_SEPARATOR . $relative;
            File::ensureDirectoryExists(dirname($destination), 0750, true);
            if (is_file($destination)) {
                if (hash_file('sha256', $source) !== hash_file('sha256', $destination)) {
                    throw new RuntimeException('A different private document already exists at ' . $relative . '.');
                }
                File::delete($source);
                continue;
            }

            if (!File::move($source, $destination)) {
                throw new RuntimeException('Failed to move document into private storage: ' . $relative . '.');
            }
        }
    }
};
