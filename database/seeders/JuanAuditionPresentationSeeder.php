<?php

namespace Database\Seeders;

use App\Services\AuditionIntelligenceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

/**
 * Creates one non-destructive Stage 1 audition scenario for Juan Dela Cruz.
 *
 * The record is intentionally left pending so the presenter can demonstrate:
 * Registration -> OCA Screening -> Trainer Evaluation -> OCA Decision -> Result Released.
 */
class JuanAuditionPresentationSeeder extends Seeder
{
    private const APPLICATION_CODE = 'APP-DEMO-JUAN-AUD';
    private const CALL_CODE = 'AUD-DEMO-JUAN-26';

    public function run(): void
    {
        \App\Support\FixtureDatabaseGuard::ensure();

        $existing = DB::table('applications')
            ->where('application_code', self::APPLICATION_CODE)
            ->first();

        if ($existing) {
            $this->command?->warn(self::APPLICATION_CODE.' already exists at Stage '.$existing->current_stage.'. No record was changed.');
            return;
        }

        $juan = DB::table('users')->where('email', '23-75900@g.batstate-u.edu.ph')->first();
        $admin = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->first();
        $trainer = DB::table('users')->where('email', 'trainer@batstate-u.edu.ph')->first();
        $typeId = DB::table('application_types')->where('code', 'audition_recruitment')->value('type_id');

        if (!$juan || !$admin || !$trainer || !$typeId) {
            throw new RuntimeException('The Juan, OCA Admin, Trainer, or Audition application reference account is missing.');
        }

        $categories = DB::table('talent_categories')
            ->whereIn('name', [
                'Contemporary Dance (BatStateU Dance Company)',
                'Folkloric Dance (Diwayanis Dance Theater)',
                'Choir (Adlibitum Chorus)',
            ])
            ->get(['category_id', 'name']);
        $categoriesByName = $categories->keyBy('name');
        $primaryCategory = $categoriesByName->get('Contemporary Dance (BatStateU Dance Company)');

        if (!$primaryCategory || $categories->count() !== 3) {
            throw new RuntimeException('The required demo talent categories are missing.');
        }

        $sourceDir = base_path('output/artemis-student-upload-pack');
        $sources = [
            'resume' => $sourceDir.'/01_DEMO_Performer_Resume.docx',
            'headshot' => $sourceDir.'/02_DEMO_Presentation_Photo.png',
            'video' => $sourceDir.'/03_DEMO_Dance_Video_61s.mp4',
        ];
        foreach ($sources as $source) {
            if (!File::isFile($source)) {
                throw new RuntimeException('Run the student upload-pack builder first. Missing file: '.$source);
            }
        }

        $createdPaths = [];

        try {
            DB::transaction(function () use ($juan, $admin, $trainer, $typeId, $categories, $categoriesByName, $primaryCategory, $sources, &$createdPaths): void {
                $callId = DB::table('audition_calls')->where('call_code', self::CALL_CODE)->value('audition_call_id');

                if (!$callId) {
                    $callId = DB::table('audition_calls')->insertGetId([
                        'call_code' => self::CALL_CODE,
                        'title' => '[DEMO] Juan Dela Cruz Contemporary Dance Audition',
                        'rpag_group' => 'Contemporary Dance (BatStateU Dance Company)',
                        'talent_category_id' => $primaryCategory->category_id,
                        'status' => 'Published',
                        'request_note' => 'Presentation-ready audition call created for the Juan Dela Cruz Stage 1 to 5 demonstration.',
                        'approval_reference' => 'DEMO-OCA-AUDITION-CALL-2026-01',
                        'registration_opens_at' => now()->subDay()->setTime(8, 0),
                        'registration_closes_at' => now()->addDays(14)->setTime(17, 0),
                        'audition_at' => now()->addDays(21)->setTime(9, 0),
                        'venue' => 'OCA Cultural Hall',
                        'publication_note' => 'Published for an end-to-end presentation of the controlled audition workflow.',
                        'evaluation_completion_rule' => 'all_assigned',
                        'minimum_evaluator_count' => 1,
                        'created_by' => $admin->user_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $history = [
                        [null, 'Draft', 'OCA recorded the need for a contemporary dance audition.'],
                        ['Draft', 'Endorsed for Approval', 'OCA completed the internal call review.'],
                        ['Endorsed for Approval', 'Approved', 'OCA approval reference recorded for this demonstration.'],
                        ['Approved', 'Published', 'Registration opened to Student Artists.'],
                    ];
                    foreach ($history as $index => [$from, $to, $note]) {
                        DB::table('audition_call_history')->insert([
                            'audition_call_id' => $callId,
                            'from_status' => $from,
                            'to_status' => $to,
                            'note' => $note,
                            'changed_by' => $admin->user_id,
                            'changed_at' => now()->subMinutes(4 - $index),
                        ]);
                    }
                }

                DB::table('audition_call_evaluators')->updateOrInsert(
                    ['audition_call_id' => $callId, 'trainer_id' => $trainer->user_id],
                    ['assigned_by' => $admin->user_id, 'assigned_at' => now()]
                );

                $applicationId = DB::table('applications')->insertGetId([
                    'application_code' => self::APPLICATION_CODE,
                    'user_id' => $juan->user_id,
                    'type_id' => $typeId,
                    'audition_call_id' => $callId,
                    'talent_category_id' => $primaryCategory->category_id,
                    'status' => 'Pending',
                    'current_stage' => 1,
                    'details' => 'Presentation test: Juan is applying for Contemporary Dance. Uploaded evidence also declares Folkloric Dance and Choir experience for human confirmation.',
                    'submitted_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('application_status_history')->insert([
                    'application_id' => $applicationId,
                    'stage' => 1,
                    'status' => 'Pending',
                    'remarks' => 'Application submitted for the published contemporary dance audition.',
                    'changed_by' => $juan->user_id,
                    'changed_at' => now(),
                ]);

                $declarations = [
                    'Contemporary Dance (BatStateU Dance Company)' => ['Advanced', 1],
                    'Folkloric Dance (Diwayanis Dance Theater)' => ['Advanced', 0],
                    'Choir (Adlibitum Chorus)' => ['Intermediate', 0],
                ];
                foreach ($declarations as $name => [$level, $isPrimary]) {
                    DB::table('application_talent_declarations')->insert([
                        'application_id' => $applicationId,
                        'category_id' => $categoriesByName->get($name)->category_id,
                        'proficiency_level' => $level,
                        'is_primary' => $isPrimary,
                        'source' => 'Student Declared',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $destinationDir = ARTEMIS_UPLOAD_PATH.'/'.$juan->user_id.'/'.self::APPLICATION_CODE;
                File::ensureDirectoryExists($destinationDir);
                $documentSpecs = [
                    'resume' => ['Unstructured Performer Résumé', 'juan-demo-performer-resume.docx', 'docx'],
                    'headshot' => ['Dancer Professional Presentation Photo', 'juan-demo-presentation-photo.png', 'png'],
                    'video' => ['Dance Audition Video', 'juan-demo-dance-video-61s.mp4', 'mp4'],
                ];
                $documentIds = [];
                $storedPaths = [];

                foreach ($documentSpecs as $key => [$documentType, $fileName, $extension]) {
                    $destination = $destinationDir.'/'.$fileName;
                    File::copy($sources[$key], $destination);
                    $createdPaths[] = $destination;
                    $relativePath = 'uploads/documents/'.$juan->user_id.'/'.self::APPLICATION_CODE.'/'.$fileName;
                    $documentIds[$key] = DB::table('application_documents')->insertGetId([
                        'application_id' => $applicationId,
                        'document_type' => $documentType,
                        'file_name' => $fileName,
                        'file_path' => $relativePath,
                        'file_type' => $extension,
                        'uploaded_at' => now(),
                    ]);
                    $storedPaths[$key] = $destination;
                }

                $service = app(AuditionIntelligenceService::class);
                $resume = $service->analyzeResume(
                    $storedPaths['resume'],
                    $categories->map(static fn ($category): array => [
                        'category_id' => (int) $category->category_id,
                        'name' => (string) $category->name,
                    ])->all(),
                    'Contemporary and folkloric dance performer with choir experience.'
                );
                $presentation = $service->inspectHeadshot($storedPaths['headshot']);
                $video = $service->inspectDanceVideo($storedPaths['video']);

                DB::table('audition_intelligence_assessments')->insert([
                    'application_id' => $applicationId,
                    'resume_document_id' => $documentIds['resume'],
                    'headshot_document_id' => $documentIds['headshot'],
                    'dance_video_document_id' => $documentIds['video'],
                    'consent_at' => now(),
                    'resume_status' => $resume['status'],
                    'resume_findings' => json_encode($resume['findings'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'presentation_status' => $presentation['status'],
                    'presentation_findings' => json_encode($presentation['findings'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'video_status' => $video['status'],
                    'video_duration_seconds' => $video['duration'],
                    'video_findings' => json_encode($video['findings'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'system_recommendation' => 'Ready for Human Evaluation',
                    'confidence' => $resume['confidence'],
                    'engine' => $resume['engine'],
                    'model_version' => $resume['modelVersion'],
                    'human_decision_required' => 1,
                    'analyzed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($createdPaths as $path) {
                File::delete($path);
            }
            throw $exception;
        }

        $this->command?->info(self::APPLICATION_CODE.' created for Juan Dela Cruz at Stage 1 (Registration).');
        $this->command?->info('Assigned evaluator: Ramon Villanueva. No rating or final decision has been recorded.');
    }
}
