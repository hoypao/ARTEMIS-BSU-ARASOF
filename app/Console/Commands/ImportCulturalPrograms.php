<?php

namespace App\Console\Commands;

use App\Support\CulturalProgramReference;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportCulturalPrograms extends Command
{
    protected $signature = 'artemis:import-cultural-programs {--apply : Insert missing source-backed training components}';
    protected $description = 'Import the five HULMAHAN training components from the supplied manual, without making dated events';

    public function handle(): int
    {
        $programs = CulturalProgramReference::all();
        $this->table(['Code', 'Training component', 'Schedule'], array_map(
            fn ($program) => [$program['program_code'], $program['title'], 'Not announced'], $programs
        ));
        $this->line(CulturalProgramReference::REFERENCE);
        if (!$this->option('apply')) {
            $this->info('Preview only. No events, attendance, or memberships are created.');
            return self::SUCCESS;
        }
        $source = base_path(CulturalProgramReference::DOCUMENT);
        if (!is_file($source) || !hash_equals(CulturalProgramReference::SHA256, hash_file('sha256', $source))) {
            $this->error('The supplied manual is missing or its fingerprint changed. Review the source before importing.');
            return self::FAILURE;
        }
        $inserted = DB::transaction(function () use ($programs): int {
            $count = 0;
            foreach ($programs as $program) {
                $count += DB::table('cultural_programs')->insertOrIgnore($program + [
                    'source_document' => CulturalProgramReference::DOCUMENT,
                    'source_reference' => CulturalProgramReference::REFERENCE,
                    'source_sha256' => CulturalProgramReference::SHA256,
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            return $count;
        });
        $this->info("Inserted {$inserted} training components. Existing programs and all operational records are unchanged.");
        return self::SUCCESS;
    }
}
