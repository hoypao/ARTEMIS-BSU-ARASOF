<?php

namespace App\Http\Controllers {
    // Exercise the real transition without sending email to an applicant.
    function send_email(...$arguments): bool { return true; }
}
namespace {
// Local integration checks on the existing ARTEMIS dataset. No DDL, file uploads or committed changes.
use App\Http\Controllers\{TrainingController, StudentArchiveController, AuditionWorkerController, AdminDashboardController};
use App\Services\{TrainingAttendance as T, StipendBudget as B, AuditionScore};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (PHP_SAPI !== 'cli') exit(1);
if ($argc !== 3 || $argv[1] !== '--rollback' || !preg_match('/^APP-\d{4}-\d+$/D', $argv[2])) {
    fwrite(STDERR, "Local fixture records only. This check makes temporary writes and may advance auto-increment counters.\n"
        ."Usage: php scripts/check-panel-recommendations.php --rollback APP-YYYY-NNN\n");
    exit(2);
}
$applicationCode = $argv[2];
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['session.driver' => 'array', 'mail.default' => 'array']);
if (!app()->environment('local') || config('database.default') !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'artemis_db'
    || !in_array(DB::connection()->getConfig('host'), ['localhost', '127.0.0.1'], true)
    || DB::connection()->getConfig('unix_socket')
    || getDB() !== DB::connection()->getPdo()
    || DB::select("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND engine <> 'InnoDB'")) {
    throw new RuntimeException('Requires the local, transactional ARTEMIS installation.');
}
foreach (['training_sessions', 'training_roster', 'training_cancellations', 'student_archive_actions',
    'stipend_budget_revisions', 'stipend_disbursements', 'audition_intelligence_assessments', 'audition_ratings'] as $table) {
    if (!Schema::hasTable($table)) throw new RuntimeException("Provision $table first.");
}

function verifyPanel(bool $pass, string $check): void
{
    if (!$pass) throw new RuntimeException("FAIL $check");
    echo "PASS $check\n";
}
function deniedPanel(Closure $run, int $status, string $check): void
{
    try {
        $run();
        $code = 200;
    } catch (ValidationException $e) {
        $code = 422;
    } catch (HttpException $e) {
        $code = $e->getStatusCode();
    }
    verifyPanel($code === $status, $check);
}
$call = static function (array $args) {
    $req = Request::create('/training', 'POST', $args);
    $req->setLaravelSession(session()->driver());
    $req->headers->set('Accept', 'application/json');
    return $req;
};
$login = fn ($who) => session(['user' => (array) $who]);
$admin = DB::table('users')->where('role', 'admin')->where('status', 'active')->first(['user_id','role']);
$trainer = DB::table('users as u')->join('performer_profiles as p', 'p.trainer_id', '=', 'u.user_id')
    ->where('p.active_member', 1)->where('u.status', 'active')->where('u.role', 'trainer')
    ->orderBy('u.user_id')->first(['u.user_id','u.role']);
$payment = DB::table('stipend_disbursements')->where('status', 'Evidence Review')->first();
$a = DB::table('applications')->where('application_code', $applicationCode)->first();
if (!$admin || !$trainer || !$payment || !$a) {
    throw new RuntimeException('Requires an OCA officer, assigned trainer, stipend in Evidence Review and a sample application.');
}
$assessment = DB::table('audition_intelligence_assessments')->where('application_id', $a->application_id);
$i = $assessment->first();
if (!$i || !$i->consent_at || !$i->dance_video_document_id || !$i->video_duration_seconds) {
    throw new RuntimeException('Choose a consented dance fixture with an existing assessment.');
}
$f = AuditionScore::finish(json_decode($i->video_findings, true, flags: JSON_THROW_ON_ERROR), $i->video_duration_seconds);
if (($f['discipline'] ?? null) !== 'Dance' || $f['aiScore'] === null) {
    throw new RuntimeException('The selected fixture needs five supported dance criteria.');
}
Illuminate\Support\Facades\Queue::fake();
$snapshot = fn () => hash('sha256', json_encode(DB::table('audition_ratings')->orderBy('rating_id')->get(), JSON_THROW_ON_ERROR));
$original = $snapshot();
$count = fn () => collect(['training_sessions','training_roster','student_archive_actions','stipend_budget_revisions',
    'training_cancellations','jobs'])->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
$before = $count();
DB::beginTransaction();
try {
    $login($trainer);
    $tc = app(TrainingController::class);
    $group = T::groups()->keys()->first();
    $new = function (int $day) use ($tc, $call, $group) {
        Carbon::setTestNow("2026-12-$day 15:00:00");
        $tc->create($call(['title' => 'Rollback attendance check', 'group' => $group, 'venue' => 'Room',
            'session_date' => today()->toDateString(), 'starts_at' => '15:00', 'ends_at' => '17:00', 'break_minutes' => 10]));
        $id = T::sessions()->whereDate('session_date', today())->where('title', 'Rollback attendance check')->max('id');
        request()->query->set('session_id', $id);
        return $id;
    };
    $id = $new(14);
    $r = T::workspace()['roster']->first();
    $uid = $r->user_id;
    $student = DB::table('users')->where('user_id', $uid)->first(['user_id','role','id_number','qr_token']);
    $scan = fn ($mode, $session) => $tc->scan($call(['mode' => $mode, 'token' => $student->qr_token]), $session);
    $update = fn ($action, $session, $extra = []) => $tc->update($call(['action' => $action, 'entry' => $r->id] + $extra), $session);
    $hist = fn ($session) => T::history($uid)->firstWhere('session_id', $session);
    verifyPanel($hist($id)->label === 'Expected', 'Roster starts expected');
    $scan('in', $id);
    deniedPanel(fn () => $scan('in', $id), 422, 'Duplicate time in rejected');
    Carbon::setTestNow('2026-12-14 17:02:00');
    $scan('out', $id);
    deniedPanel(fn () => $scan('out', $id), 422, 'Duplicate time out rejected');
    $update('close', $id, ['confirmed' => 1]);
    verifyPanel((bool) T::sessions()->find($id)->certified_at && $hist($id)->label === 'Attended', 'Trainer certified and student attended');
    deniedPanel(fn () => $update('verify', $id), 403, 'Trainer cannot verify hours');
    $login($admin);
    $update('verify', $id);
    verifyPanel(T::verifiedForClaims([$uid])->get($uid)->firstWhere('session_id', $id)->minutes === 110
        && $hist($id)->attendance_verified_at && $hist($id)->minutes === 110, 'OCA and student agree on 110 verified minutes after break');
    verifyPanel(DB::table('training_roster')->where(['session_id' => $id, 'user_id' => $uid])->count() === 1, 'Single roster entry');
    $login($trainer);
    $other = $new(15);
    $scan('in', $other);
    $cancel = fn () => $update('cancel', $other, ['confirmed' => 1, 'reason' => 'Room unavailable']);
    deniedPanel($cancel, 403, 'Trainer cannot cancel');
    $login($admin);
    $cancel();
    deniedPanel(fn () => $scan('out', $other), 422, 'Cancelled roster locked');
    verifyPanel($hist($other)->label === 'Cancelled' && $hist($other)->minutes === 0 && $hist($other)->scan_in
        && !T::verifiedForClaims([$uid])->get($uid)->firstWhere('session_id', $other), 'Cancellation retains scan with no absence or stipend');
    $login($trainer);
    $absent = $new(15);
    Carbon::setTestNow('2026-12-15 17:02:00');
    $update('close', $absent, ['confirmed' => 1]);
    $workspace = T::workspace();
    verifyPanel($hist($absent)->label === 'Absent' && $workspace['roster']->firstWhere('user_id', $uid)->label === 'Absent', 'Rescheduled training counts unscanned student absent on close');
    $events = $workspace['trainingEvents']->keyBy('trainingId');
    verifyPanel($events[$other]['absent'] === 0 && $events[$other]['attended'] === 0
        && $events[$absent]['absent'] === $events[$absent]['members'] && $events[$id]['attended'] === 1,
        'Training event summaries agree with the roster');
    $login(['user_id' => $uid, 'role' => 'student']);
    deniedPanel(fn () => $scan('in', $id), 403, 'Student cannot scan as staff');
    $archive = app(StudentArchiveController::class);
    $args = ['student_id' => $uid, 'sr_code' => $student->id_number, 'action' => 'archive'];
    $confirm = fn () => $archive->update($call($args + ['confirm_graduation' => 1]));
    deniedPanel($confirm, 403, 'Student cannot confirm graduation');
    $login($admin);
    deniedPanel(fn () => $archive->update($call($args)), 422, 'Graduation confirmation required');
    $archive->update($call(['sr_code' => '00-00000', 'confirm_graduation' => 1] + $args));
    $member = fn () => T::members()->where('p.user_id', $uid)->exists();
    verifyPanel($member(), 'Wrong SR code cannot archive');
    $confirm();
    $confirm();
    verifyPanel(!$member() && DB::table('student_archive_actions')->count() === $before['student_archive_actions'] + 1, 'Repeat archive records one action and excludes active membership');
    $login(['user_id' => $uid, 'role' => 'student']);
    $blocked = app(App\Http\Middleware\EnsureRole::class)->handle($call([]), fn () => response('open'), 'student');
    verifyPanel($blocked->isRedirect(route('login')), 'Archived student session loses portal access');
    $login($admin);
    $view = new ReflectionMethod(AdminDashboardController::class, 'studentArchiveData');
    $history = $view->invoke(app(AdminDashboardController::class), Request::create('/', 'GET', ['sr_code' => $student->id_number]))['archiveRecords'];
    verifyPanel($history['applications']->isNotEmpty() && $history['evaluations']->isNotEmpty() && $history['assessments']->isNotEmpty()
        && $history['training']->firstWhere('session_id', $id)->minutes === 110 && $history['membership']
        && $history['payments']->count() === DB::table('stipend_disbursements as d')->join('applications as a', 'a.application_id', '=', 'd.application_id')->where('a.user_id', $uid)->count(),
        'Archive exposes preserved applications, evaluations, membership, training and matching payment history');
    $archive->update($call(['action' => 'restore'] + $args));
    verifyPanel($member(), 'Restore returns eligible student to active list');
    $year = 2026;
    $initial = B::report($year);
    DB::table('stipend_budget_revisions')->insert(['budget_year' => $year, 'campus' => B::CAMPUS,
        'revision' => ($initial['current']->revision ?? 0) + 1, 'allocation' => 10000, 'reference' => 'Rollback calculation',
        'officer_id' => $admin->user_id, 'recorded_at' => now()]);
    $row = DB::table('stipend_disbursements')->where('application_id', $payment->application_id);
    $row->update(['status' => 'Released', 'computed_amount' => 600, 'payment_reference' => null, 'payment_date' => '2026-09-02']);
    verifyPanel(B::report($year)['released'] === $initial['released'], 'Missing payment reference excluded');
    $row->update(['payment_reference' => 'Rollback verification']);
    $result = B::report($year);
    verifyPanel($result['allocation'] === 1000000 && $result['released'] === $initial['released'] + 60000 && $result['rate'] === round($result['released'] * 100 / $result['allocation'], 2)
        && $result['remaining'] === $result['allocation'] - $result['released'], 'Yearly released amount, balance and utilization');
    $row->update(['payment_date' => '2025-09-02']);
    verifyPanel(B::report($year)['released'] === $initial['released'] && B::amounts(0, 60000, 0)['rate'] === null
        && B::amounts(null, 0, 0)['rate'] === null, 'Prior year excluded, zero and missing budget safe');
    $f['videoRevision'] = (int) $a->audition_video_revision;
    $f['videoDocumentId'] = (int) $i->dance_video_document_id;
    $store = fn ($status, $data) => $assessment->update(['video_status' => $status, 'video_findings' => json_encode($data, JSON_THROW_ON_ERROR)]);
    $store(AuditionScore::COMPLETE, $f);
    $panel = audition_evaluation_completion(getDB(), $a->application_id);
    verifyPanel($panel['rule'] === 'automatic_dance' && $panel['requiredCount'] === 0 && $panel['automaticScore'] === $f['aiScore'], 'Video revision and evidence qualify for automatic evaluation');
    $export = app(App\Http\Controllers\AdminReportController::class)->export(Request::create('/', 'GET', ['type' => 'applications']));
    ob_start();
    $export->sendContent();
    $csv = ob_get_clean();
    $line = collect(explode("\n", $csv))->first(fn ($line) => str_starts_with($line, $a->application_code.','));
    verifyPanel(str_contains($csv, 'automatic_dance_score_out_of_100') && !str_contains($csv, 'video_findings')
        && !str_contains($csv, $f['submittedSha256']) && str_ends_with(trim($line), ','.$f['aiScore']),
        'OCA CSV reports the automatic rating without exporting private video findings');
    // Simulate a new revision without touching a single historical trainer rating.
    DB::beginTransaction();
    try {
        $appRow = DB::table('applications')->where('application_id', $a->application_id);
        $rev = $f['videoRevision'] + 1;
        $appRow->update(['audition_video_revision' => $rev, 'current_stage' => 2, 'status' => 'Under Review']);
        $stale = audition_evaluation_completion(getDB(), $a->application_id);
        verifyPanel(!$stale['complete'] && !$stale['completedCount'], 'Old AI and trainer results excluded on a new revision');
        $store(AuditionScore::COMPLETE, ['videoRevision' => $rev] + $f);
        $advance = function () use ($a, $rev) {
            $req = Request::create('/applications/review', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'],
                json_encode(['application_id' => $a->application_id, 'video_revision' => $rev, 'action' => 'advance']));
            $req->setLaravelSession(session()->driver());
            return app(App\Http\Controllers\ApplicationController::class)->review($req)->getData(true);
        };
        $screening = $advance();
        $decision = $advance();
        verifyPanel(($screening['stage'] ?? null) === 3 && ($decision['stage'] ?? null) === 4
            && $decision['panelCompletion']['completedCount'] === 0 && $appRow->value('status') === 'Evaluation',
            'Automatic score allows OCA screening through to decision with zero trainer scores, no admission');
    } finally {
        DB::rollBack();
    }
    $store(AuditionScore::ERROR, ['aiScoringStatus' => 'Unavailable', 'aiScore' => null, 'rubricScores' => []] + $f);
    $retry = fn () => app(AuditionWorkerController::class)->retry($call(['application_id' => $a->application_id, 'video_revision' => $f['videoRevision']]))->getStatusCode();
    $login($trainer);
    deniedPanel($retry, 403, 'Trainer cannot queue OCA retry');
    $login($admin);
    verifyPanel($retry() === 202 && $retry() === 409, 'OCA retry accepted once and duplicate rejected with simulated queue');
    Illuminate\Support\Facades\Queue::assertPushed(App\Jobs\ReviewAuditionVideo::class, 1);
} finally {
    DB::rollBack();
    Carbon::setTestNow();
    verifyPanel($before === $count() && $original === $snapshot(), 'Rollback confirmed and all saved trainer scores unchanged');
}
}
