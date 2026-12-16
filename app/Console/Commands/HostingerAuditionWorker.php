<?php

namespace App\Console\Commands;

use App\Services\AuditionIntelligenceService;
use App\Services\PerformerIdentityCheck;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/** Pull private videos over HTTPS. No inbound laptop port or remote database access. */
final class HostingerAuditionWorker extends Command
{
    protected $signature = 'artemis:hostinger-worker
        {--once : Check the queue once and exit}
        {--verify-files : Compare hosted application and appeal files against the local source}
        {--preview= : Analyze one existing audition without saving, then exit without taking queued work}
        {--performer-check= : Run the face check on one approved audition}
        {--performer-recheck : Recheck an already recorded, insufficient-frame face result}';

    protected $description = 'Score pending online ARTEMIS auditions on this laptop';

    private const PORTAL = 'https://artemis-portal.online';
    private const API = '/admin/audition-worker/';
    private CookieJar $cookies;
    private ?string $directoryPassword = null;
    private string $token;
    private string $ocaEmail;
    private string $ocaPassword;

    public function handle(AuditionIntelligenceService $intelligence): int
    {
        if (!$this->input->isInteractive() || !$this->laravel->isLocal()) {
            $this->error('Run this command interactively on the ARTEMIS laptop.');
            return self::FAILURE;
        }
        $preview = $this->option('preview');
        if ($this->input->hasParameterOption('--preview') && trim((string) $preview) === '') {
            $this->error('Enter an application code for a read-only preview.');
            return self::FAILURE;
        }

        $performer = $this->option('performer-check');
        $recheck = (bool) $this->option('performer-recheck');
        if (($recheck && $performer === null) || ($this->input->hasParameterOption('--performer-check')
            && (trim((string) $performer) === '' || $preview !== null || $this->option('verify-files')))) {
            $this->error('Enter one approved application code for the performer check.');
            return self::FAILURE;
        }

        config([
            'artemis.audition_intelligence.video_ai_provider' => 'ollama',
            'artemis.audition_intelligence.video_ai_enabled' => true,
            'artemis.audition_intelligence.ollama_url' => 'http://127.0.0.1:11434',
        ]);
        $this->info('ARTEMIS | Online audition worker | artemis-portal.online');
        try {
            if ($performer !== null) {
                if (!app(PerformerIdentityCheck::class)->available()) {
                    throw new RuntimeException('The local face comparison models are unavailable.');
                }
                $this->login();
                $task = $this->post('preview', ['application' => trim($performer),
                    'performer_only' => true, 'performer_recheck' => $recheck])->json();
                if ($recheck && ($task['performer_recheck'] ?? false) !== true) {
                    throw new RuntimeException('The portal did not authorize the performer recheck.');
                }
                $this->processPerformerCheck($task);
                return self::SUCCESS;
            }
            $this->login();
            $this->checkDecoder();
            if ($this->option('verify-files')) {
                $this->verifyFiles();
            }
            if ($preview !== null) {
                $this->checkModel();
                $task = $this->post('preview', [
                    'application' => trim($preview),
                    'performer_identity_ready' => app(PerformerIdentityCheck::class)->available(),
                ])->json();
                if (($task['preview'] ?? null) !== true) {
                    throw new RuntimeException('The portal did not confirm read-only preview mode.');
                }
                $this->process($task, $intelligence);
                return self::SUCCESS;
            }
            $this->info('Keep this window open. Ctrl+C stops the worker.');
            $ready = false;
            do {
                try {
                    // Do not claim work when the local model is offline.
                    $this->checkModel();
                    $response = $this->post('claim', [
                        'performer_identity_ready' => app(PerformerIdentityCheck::class)->available(),
                    ]);
                    if (!$response->noContent()) {
                        $this->process($response->json(), $intelligence);
                    }
                    if (!$ready || !$response->noContent()) {
                        $this->status('Connected. Listening for new online auditions.');
                        $ready = true;
                    }
                } catch (ConnectionException $error) {
                    $ready = false;
                    $this->status($error->getMessage() === 'Vision model unavailable.'
                        ? 'Waiting for the configured Ollama vision model.' : 'Connection to ARTEMIS or Ollama interrupted.');
                    if ($this->option('once')) {
                        return self::FAILURE;
                    }
                    $this->line('Retrying in 20 seconds.');
                }
                if ($this->option('once')) {
                    return self::SUCCESS;
                }
                sleep(20);
            } while (true);
        } catch (Throwable $error) {
            $this->status($error instanceof RuntimeException && !$error instanceof ConnectionException
                ? $error->getMessage()
                : 'The worker stopped. Check the network, Ollama and the ARTEMIS login, then restart.');
            return self::FAILURE;
        } finally {
            unset($this->directoryPassword, $this->ocaPassword);
        }
    }

    private function verifyFiles(): void
    {
        $files = [];
        foreach (DB::table('application_documents')->get(['document_id', 'file_path']) as $document) {
            $files['/applications/documents/'.$document->document_id] = resolve_artemis_document_path($document->file_path);
        }
        $appealFields = [
            'certificates' => 'certificates_path',
            'recommendation' => 'recommendation_letter_path',
            'school-statement' => 'school_statement_path',
        ];
        foreach (DB::table('admission_appeals')->get(['appeal_id', ...array_values($appealFields)]) as $appeal) {
            foreach ($appealFields as $kind => $column) {
                if ($appeal->$column) {
                    $files["/admission-appeals/{$appeal->appeal_id}/documents/{$kind}"] = resolve_artemis_document_path($appeal->$column);
                }
            }
        }
        foreach (DB::table('performer_profiles')->whereNotNull('photo_path')->pluck('photo_path') as $photo) {
            if (preg_match('~^(?:uploads/profile_photos|assets/images)/[a-zA-Z0-9_/-]+\.(?:png|jpe?g|webp)$~iD', $photo)) {
                $files['/'.$photo] = public_path($photo);
            }
        }
        $this->status('Checking '.count($files).' hosted files against their local SHA-256 hashes.');
        $matches = 0;
        foreach ($files as $url => $path) {
            $response = $this->portal()->get($url);
            if ($path && is_file($path) && $response->ok() && hash_file('sha256', $path) === hash('sha256', $response->body())) {
                $matches++;
            } else {
                $this->status('File mismatch for '.$url.' (HTTP '.$response->status().').');
            }
            unset($response);
        }
        $this->status('Identical hosted files: '.$matches.'/'.count($files));
    }

    private function checkDecoder(): void
    {
        $ffmpeg = config('artemis.audition_intelligence.ffmpeg_path') ?: 'ffmpeg';
        try {
            (new Process([$ffmpeg, '-version'], timeout: 10))->mustRun();
        } catch (Throwable $error) {
            throw new RuntimeException('FFmpeg is unavailable. Check the local decoder before starting the scoring worker.', previous: $error);
        }
    }

    private function checkModel(): void
    {
        $models = Http::withoutRedirecting()->timeout(6)->get('http://127.0.0.1:11434/api/tags')->json('models');
        $model = config('artemis.audition_intelligence.video_ai_model');
        if (!is_array($models) || !in_array($model, array_column($models, 'name'), true)) {
            throw new ConnectionException('Vision model unavailable.');
        }
    }

    private function portal(): PendingRequest
    {
        $client = Http::baseUrl(self::PORTAL)->withOptions(['cookies' => $this->cookies])
            ->withoutRedirecting()->connectTimeout(12)->timeout(120);
        return $this->directoryPassword === null ? $client
            : $client->withBasicAuth('artemisaccess', $this->directoryPassword);
    }

    private function login(): void
    {
        $this->cookies = new CookieJar();
        // Optional credentials are scoped to this launch. Clear before starting any media tools.
        $email = getenv('ARTEMIS_WORKER_OCA_EMAIL');
        $password = getenv('ARTEMIS_WORKER_OCA_PASSWORD');
        foreach (['ARTEMIS_WORKER_OCA_EMAIL', 'ARTEMIS_WORKER_OCA_PASSWORD'] as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }
        $this->directoryPassword = null;
        $form = $this->portal()->get('/login');
        while ($form->status() === 401) {
            $this->status('Waiting for the site password in this window.');
            $this->directoryPassword = (string) $this->secret('Site password for artemisaccess (typing stays hidden)', false);
            if ($this->directoryPassword === '') {
                throw new RuntimeException('No site password entered. Worker stopped.');
            }
            $form = $this->portal()->get('/login');
            if ($form->status() === 401) {
                $this->warn('Incorrect site password. Try again or press Ctrl+C to exit.');
            }
        }
        $csrf = $this->loginFormToken($form);
        $this->status('ARTEMIS sign-in page available.');
        $email = $email ?: $this->ask('ARTEMIS OCA email');
        $password = $password ?: $this->secret('ARTEMIS OCA password (typing stays hidden)', false);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$password) {
            throw new RuntimeException('An OCA email and password are required.');
        }
        // Keep credentials in this worker process for a single bounded session renewal.
        $this->ocaEmail = $email;
        $this->ocaPassword = $password;
        unset($password);
        $this->authenticateOca($csrf);
        $this->status('OCA signed in. Dashboard loaded.');
    }

    private function loginFormToken(Response $form): string
    {
        if (!$form->ok() || !preg_match('/name="csrf_token"\s+value="([^"]+)"/', $form->body(), $matches)) {
            throw new RuntimeException('Could not open the login form. HTTP '.$form->status());
        }
        if (str_contains($form->body(), 'class="g-recaptcha"')) {
            throw new RuntimeException('The live sign-in form requires interactive verification.');
        }

        return $matches[1];
    }

    private function authenticateOca(string $csrf): void
    {
        $login = $this->portal()->asForm()->post('/login', [
            'csrf_token' => $csrf, 'email' => $this->ocaEmail, 'password' => $this->ocaPassword,
        ]);
        $destination = rtrim((string) parse_url($login->header('Location'), PHP_URL_PATH), '/');
        if (!$login->redirect() || $destination !== '/admin/dashboard') {
            $reason = match (true) {
                $login->status() === 419 => 'Portal session expired.',
                $login->status() === 429 => 'Portal rate limit reached.',
                $destination === '/login' => 'The portal did not accept the OCA login.',
                $login->redirect() => 'The sign-in response did not lead to the OCA dashboard.',
                default => 'The portal could not process sign-in.',
            };
            throw new RuntimeException($reason.' HTTP '.$login->status());
        }
        $dashboard = $this->portal()->get('/admin/dashboard');
        if (!$dashboard->ok()) {
            throw new RuntimeException('OCA signed in but the dashboard failed to load.');
        }
        $this->useSessionToken($this->portal()->acceptJson()->get(self::API.'session'));
    }

    private function useSessionToken(Response $session): void
    {
        if (!$session->ok() || !is_string($session->json('csrf'))) {
            throw new RuntimeException('The ARTEMIS worker endpoint is unavailable. HTTP '.$session->status());
        }
        $this->token = $session->json('csrf');
    }

    private function redirectsToLogin(Response $response): bool
    {
        return $response->redirect()
            && rtrim((string) parse_url($response->header('Location'), PHP_URL_PATH), '/') === '/login';
    }

    private function renewClaimSession(): void
    {
        $session = $this->portal()->acceptJson()->get(self::API.'session');
        if ($session->serverError() || $session->status() === 429) {
            throw new ConnectionException('Portal temporarily unavailable.');
        }
        if ($this->redirectsToLogin($session)) {
            $this->cookies = new CookieJar();
            $this->authenticateOca($this->loginFormToken($this->portal()->get('/login')));
            return;
        }
        $this->useSessionToken($session);
    }

    private function post(string $action, array $data, bool $canRenewClaim = true): Response
    {
        // Only replay a claim rejected by session middleware before it can reserve a job.
        for ($attempt = 1; ; $attempt++) {
            try {
                $response = $this->portal()->acceptJson()->withHeaders([
                    'X-CSRF-TOKEN' => $this->token,
                ])->post(self::API.$action, $data);
                if (!$response->serverError() && $response->status() !== 429) {
                    break;
                }
            } catch (ConnectionException $error) {
                if ($attempt >= 3 || $action !== 'complete') {
                    throw $error;
                }
            }
            if ($attempt >= 3 || $action !== 'complete') {
                throw new ConnectionException('Portal temporarily unavailable.');
            }
            sleep(10 * $attempt);
        }
        if ($action === 'claim' && $canRenewClaim && ($response->status() === 419 || $this->redirectsToLogin($response))) {
            $this->renewClaimSession();
            return $this->post($action, $data, canRenewClaim: false);
        }
        if (!$response->successful() || (!$response->noContent() && !is_array($response->json()))) {
            throw new RuntimeException('Worker request failed during '.$action.' (HTTP '.$response->status().'). Restart to reconnect.');
        }
        return $response;
    }

    private function process(array $task, AuditionIntelligenceService $intelligence): void
    {
        $preview = !empty($task['preview']);
        $this->status($preview ? 'Checking an existing video without saving a score.' : 'Reviewing a new submission.');
        $path = tempnam(sys_get_temp_dir(), 'artemis-audition-');
        if ($path === false) {
            throw new RuntimeException('Cannot create a temporary video file.');
        }
        try {
            $ok = $this->portal()->sink($path)->get('/applications/documents/'.(int) $task['document'])->ok();
            if (!$ok || !hash_equals($task['digest'], hash_file('sha256', $path))) {
                throw new RuntimeException('The private download did not match the submitted video.');
            }
            $this->status('Private video downloaded. SHA-256 verified. Running local analysis.');
            $result = $intelligence->inspectDanceVideo($path, true, $task['discipline'], $task['criteria'], $task['start']);
            $findings = $result['findings'];
            if ($task['discipline'] === 'Dance' && ($findings['provider'] ?? null) !== 'ollama') {
                $reason = str_contains($findings['processingError'] ?? '', 'cannot be decoded') || !$result['duration']
                    ? 'unreadable' : 'unavailable';
                throw new RuntimeException('The local vision model did not return evidence.');
            }
            if (!hash_equals($task['digest'], hash_file('sha256', $path))) {
                throw new RuntimeException('The file changed during review.');
            }
            $identity = empty($task['performer_reference']) ? null : $this->checkPerformer($task, $path);
        } catch (Throwable $error) {
            if ($preview) {
                throw $error;
            }
            $response = $this->post('complete', ['lease' => $task['lease'], 'retry' => true, 'reason' => $reason ?? 'download']);
            $this->status('Could not analyze the file. Server response: '.$response->json('status'));
            return;
        } finally {
            unlink($path);
        }
        $payload = ['lease' => $task['lease'], 'findings' => $findings];
        if (isset($identity)) {
            $payload['performer_identity'] = $identity;
        }
        $saved = $this->post('complete', $payload);
        $scores = $saved->json('criteria');
        if (is_array($scores) && ($scores != ($findings['rubricScores'] ?? []) || $saved->json('score') != $findings['aiScore'])) {
            throw new RuntimeException('The portal and laptop scores differ. Check their scoring versions.');
        }
        if ($preview && $identity !== null) {
            if ($saved->json('performer_identity') !== $identity) {
                throw new RuntimeException('The portal did not confirm the preview face result.');
            }
            $this->reportPerformerCheck($identity);
        }
        $this->status(($preview ? 'Preview only. ' : 'Online review. ').$saved->json('status')
            .(is_array($scores) ? ' | '.count($scores).'/5 criteria | '.($saved->json('score') ?? 'No total') : ''));
        foreach ($scores ?? [] as $name => $score) {
            $this->line('  '.ucfirst(str_replace('_', ' ', $name)).' '.$score.'/20');
        }
    }

    private function processPerformerCheck(array $task): void
    {
        if (($task['performer_only'] ?? false) !== true || empty($task['performer_reference'])) {
            throw new RuntimeException('The portal did not authorize an identity-only check.');
        }
        $video = tempnam(sys_get_temp_dir(), 'artemis-audition-');
        if ($video === false) {
            throw new RuntimeException('Cannot create a temporary video file.');
        }
        try {
            $download = $this->portal()->sink($video)->get('/applications/documents/'.(int) $task['document']);
            if (!$download->ok() || !hash_equals($task['digest'], (string) hash_file('sha256', $video))) {
                throw new RuntimeException('The private download did not match the submitted video.');
            }
            $identity = $this->checkPerformer($task, $video);
            if (in_array($identity['reason'], ['reference_changed', 'worker_unavailable'], true)) {
                throw new RuntimeException('The worker could not use the approved video and photo. No result was saved.');
            }
        } finally {
            unlink($video);
        }

        $receipt = $this->post('complete', ['lease' => $task['lease'], 'performer_identity' => $identity])->json();
        if (PerformerIdentityCheck::normalize($receipt) !== $identity) {
            throw new RuntimeException('The portal did not confirm the face comparison result.');
        }
        $this->reportPerformerCheck($receipt);
    }

    private function reportPerformerCheck(array $result): void
    {
        $this->status("Performer check | {$result['status']} | {$result['reason']} | {$result['samples']} usable frames");
    }

    private function checkPerformer(array $task, string $video): array
    {
        $photo = tempnam(sys_get_temp_dir(), 'artemis-reference-');
        if ($photo === false) {
            return PerformerIdentityCheck::unable('worker_unavailable');
        }
        try {
            $response = $this->portal()->sink($photo)->get(self::API.'performer-reference/'.$task['lease']);
            if (!$response->ok() || !hash_equals($task['performer_reference'], hash_file('sha256', $photo))) {
                return PerformerIdentityCheck::unable('reference_changed');
            }
            return app(PerformerIdentityCheck::class)->compare($video, $photo, $task['start'] ?? null);
        } catch (Throwable) {
            return PerformerIdentityCheck::unable('worker_unavailable');
        } finally {
            unlink($photo);
        }
    }

    private function status(string $message): void
    {
        $line = now()->format('Y-m-d H:i:s').' '.$message;
        $this->line($line);
        file_put_contents(storage_path('logs/hostinger-auditions.log'), $line.PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
