<?php
$trainerAuditionStages = application_progress_stages('audition_recruitment');
$trainerProfile = [
    'profileName' => $fullName,
    'profileEmail' => $trainer['email'] ?? '',
    'profileRole' => 'Trainer',
    'profileInitials' => $initials,
];
$trainerNotifications = array_values($auditionReplacementAlerts);
foreach ($trainerAnnouncements as $announcement) {
    $trainerNotifications[] = [
        'id' => 'announcement-' . (int) $announcement['announcement_id'],
        'dialog' => 'trainerNotice' . (int) $announcement['announcement_id'],
        'category' => $announcement['is_urgent'] ? 'Urgent announcement' : 'Announcement',
        'icon' => $announcement['is_urgent'] ? 'alert-circle' : 'bell',
        'color' => $announcement['is_urgent'] ? '#EF4444' : '#3B82F6',
        'msg' => $announcement['title'],
        'time' => time_ago($announcement['created_at']),
    ];
}
$pendingAuditions = array_filter($auditionApplications, static fn (array $application): bool =>
    $application['queue_state'] === 'action'
    && !isset($auditionReplacementAlerts[$application['application_id']]));
$pendingAuditionCount = count($pendingAuditions);
if ($pendingAuditionCount > 0) {
    $latestPendingAudition = current($pendingAuditions);
    $trainerNotifications[] = [
        'id' => 'pending-audition-ratings',
        'records' => array_column($pendingAuditions, 'application_id'),
        'tab' => 'auditions',
        'category' => 'Audition rating',
        'icon' => 'star',
        'color' => '#F59E0B',
        'msg' => $pendingAuditionCount . ' audition ' . ($pendingAuditionCount === 1 ? 'rating requires' : 'ratings require') . ' your attention.',
        'time' => !empty($latestPendingAudition['submitted_at']) ? time_ago($latestPendingAudition['submitted_at']) : 'Now',
    ];
}
$pendingEndorsements = array_filter($memberApplications, static fn (array $application): bool => $application['can_endorse']);
$pendingEndorsementCount = count($pendingEndorsements);
$serviceCategories = [
    'students' => ['Student attendance', 'users', $trainerStudentActivities, 'attendance_id'],
    'attendance' => ['My service hours', 'clock-3', $trainerAttendance, 'attendance_id'],
    'documents' => ['Documents', 'folder-lock', $trainerDocuments, 'document_id'],
    'claims' => ['Payment requests', 'wallet', $trainerHonorariumClaims, 'claim_id'],
];
$returnedServiceRecords = [];
foreach ($serviceCategories as $category => [$label, $icon, $records, $id]) {
    $returnedServiceRecords[$category] = array_values(array_filter($records, static fn ($record) =>
        ($record['verification_status'] ?? $record['status']) === 'Returned'
        && ($record['can_correct'] ?? true) && !($record['has_verified_stipend'] ?? false)));
}
$returnedServiceCount = array_sum(array_map('count', $returnedServiceRecords));
if ($pendingEndorsementCount > 0) {
    $latestPendingEndorsement = current($pendingEndorsements);
    $trainerNotifications[] = [
        'id' => 'pending-member-endorsements',
        'records' => array_column($pendingEndorsements, 'application_id'),
        'tab' => 'applications',
        'category' => 'Endorsement',
        'icon' => 'file-check-2',
        'color' => '#3B82F6',
        'msg' => $pendingEndorsementCount . ' member ' . ($pendingEndorsementCount === 1 ? 'application needs' : 'applications need') . ' your endorsement.',
        'time' => !empty($latestPendingEndorsement['submitted_at']) ? time_ago($latestPendingEndorsement['submitted_at']) : 'Now',
    ];
}
$pendingAttendance = array_filter($trainerAttendance, static fn (array $entry): bool => $entry['verification_status'] === 'Submitted');
$pendingAttendanceCount = count($pendingAttendance);
if ($pendingAttendanceCount > 0) {
    $trainerNotifications[] = [
        'id' => 'pending-service-attendance',
        'records' => array_column($pendingAttendance, 'attendance_id'),
        'tab' => 'records',
        'category' => 'Service attendance',
        'icon' => 'clock-3',
        'color' => '#8B5CF6',
        'msg' => $pendingAttendanceCount . ' service ' . ($pendingAttendanceCount === 1 ? 'entry is' : 'entries are') . ' awaiting OCA verification.',
        'time' => 'Service Records',
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
<link rel="manifest" href="<?= APP_URL ?>/manifest.json">
<link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/images/bsulogo.jpg">
<meta name="theme-color" content="#B11226">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/tailwind.css">
<script src="<?= APP_URL ?>/assets/js/lucide.js"></script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern.css?v=<?= filemtime(public_path('assets/css/modern.css')) ?>">
<script src="<?= APP_URL ?>/assets/js/shell-scroll.js" defer></script>
<script src="<?= APP_URL ?>/assets/js/modern.js?v=<?= filemtime(public_path('assets/js/modern.js')) ?>" defer></script>
@include('partials.section_navigation')
<style>
  /* `clip` rather than `hidden`: both stop sideways scrolling, but `hidden`
     makes html/body a scroll container, which silently kills position:sticky
     for every descendant — the top bar just scrolls away with the content.
     `clip` has no scrollport, so the floating bar actually sticks. */
  html, body { overflow-x: clip; }
  * { scrollbar-width: none; -ms-overflow-style: none; }
  ::-webkit-scrollbar { display: none; width: 0; height: 0; }
  body { font-family: 'Inter', system-ui, sans-serif; background:#F7F5F2; }
  .dash-input:focus { border-color:#B11226; }
</style>
<link rel="stylesheet" href="{{ asset('assets/css/admin-workspace.css') }}?v={{ filemtime(public_path('assets/css/admin-workspace.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/admin-overview.css') }}?v={{ filemtime(public_path('assets/css/admin-overview.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/trainer-evaluations.css') }}?v={{ filemtime(public_path('assets/css/trainer-evaluations.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/workspace-topbar.css') }}?v={{ filemtime(public_path('assets/css/workspace-topbar.css')) }}">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/trainer-evidence.css?v=<?= filemtime(public_path('assets/css/trainer-evidence.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/application-review-progress.css?v=<?= filemtime(public_path('assets/css/application-review-progress.css')) ?>">
<link rel="stylesheet" href="{{ asset('assets/css/application-review-dialog.css') }}?v={{ filemtime(public_path('assets/css/application-review-dialog.css')) }}">
<script defer src="{{ asset('assets/js/jsQR.js') }}"></script>
<link rel="stylesheet" href="{{ asset('assets/css/student-records.css') }}?v={{ filemtime(public_path('assets/css/student-records.css')) }}">
<script defer src="{{ asset('assets/js/student-records.js') }}?v={{ filemtime(public_path('assets/js/student-records.js')) }}"></script>
</head>
<body class="admin-liquid trainer-liquid" data-notification-scope="trainer:<?= (int) (current_user()['user_id'] ?? 0) ?>">
@include('partials.loading_screen')
<div id="scrollProgressBar"></div>

<div class="min-h-screen flex bg-background">
  @include('partials.workspace_sidebar', [
    'sidebarIsTrainer' => true, 'sidebarSubtitle' => 'Trainer Workspace',
    'sidebarSessionLabel' => 'Secure trainer session', 'sidebarLabel' => 'Trainer workspace',
    'sidebarProfile' => ['profileId' => 'trainer'] + $trainerProfile,
    'sidebarGroups' => [
      ['label' => 'Overview', 'items' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
      ]],
      ['label' => 'Applications & auditions', 'icon' => 'folder-open', 'items' => [
        ['key' => 'applications', 'label' => 'Member Applications', 'icon' => 'files'],
        ['key' => 'auditions', 'label' => 'Assigned Evaluations', 'icon' => 'clipboard-check'],
      ]],
      ['label' => 'Trainer records', 'icon' => 'clipboard-list', 'items' => [
        ['key' => 'evaluation', 'label' => 'My Evaluation', 'icon' => 'clipboard-pen-line'],
        ['key' => 'events', 'label' => 'Events', 'icon' => 'calendar-days'],
        ['key' => 'training', 'label' => 'Training Attendance', 'icon' => 'scan-line'],
        ['key' => 'records', 'label' => 'Service Records', 'icon' => 'receipt-text'],
      ]],
    ],
  ])

  <!-- Main Content -->
  <div class="shell-main flex-1 flex flex-col min-h-screen">
    <x-workspace-topbar title="Trainer Dashboard">
      <x-slot:context>Trainer workspace</x-slot:context>

      @include('partials.workspace_notifications', [
        'notifItems' => $trainerNotifications, 'centerLabel' => 'Trainer activity center',
        'liveVideoNotifications' => true,
        'scopeLabel' => 'Your assignments and announcements', 'scopeIcon' => 'inbox',
      ])
      <div class="lg:hidden">
        @include('partials.role_profile_menu', ['profileId' => 'trainerMobile'] + $trainerProfile)
      </div>
    </x-workspace-topbar>

    <main class="admin-content-frame flex-1 p-4 sm:p-6 lg:p-8 pb-24 lg:pb-8 flex flex-col gap-4 sm:gap-6">
      <?php if ($flashSuccess = flash_get('success')): ?>
        <div class="rounded-2xl p-4 border text-sm font-medium" style="background:#DCFCE7; border-color:#22C55E; color:#15803D;"><?= e($flashSuccess) ?></div>
      <?php endif; ?>
      <?php if ($flashError = flash_get('error')): ?>
        <div class="rounded-2xl p-4 border text-sm font-medium" style="background:#FEE2E2; border-color:#EF4444; color:#B91C1C;"><?= e($flashError) ?></div>
      <?php endif; ?>

      <!-- DASHBOARD TAB -->
      <div class="tab-panel admin-command-center flex flex-col gap-4 sm:gap-6" data-panel="dashboard">
        @include('partials.trainer_workspace_overview')

        @include('partials.trainer_application_analytics')

        <section id="trainerMembers" class="modern-card trainer-module-surface bg-white rounded-2xl border border-gray-100 overflow-hidden" aria-labelledby="trainerMembersTitle">
          <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100">
            <h3 id="trainerMembersTitle" class="font-semibold text-sm" style="color:#1a1a2e;">RPAG members</h3><span class="workspace-count">{{ count($members) }}</span>
          </div>
          <?php if (!$members): ?>
            <div class="p-8 text-center text-sm text-gray-400">No RPAG members are assigned to you yet.</div>
          <?php else: ?>
            <div class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead><tr style="background:#F9FAFB;">
                  <th class="text-left px-5 py-2.5 font-medium text-gray-500 text-xs">Name</th>
                  <th class="text-left px-5 py-2.5 font-medium text-gray-500 text-xs">ID Number</th>
                  <th class="text-left px-5 py-2.5 font-medium text-gray-500 text-xs">Course</th>
                  <th class="text-left px-5 py-2.5 font-medium text-gray-500 text-xs">Troupe</th>
                  <th class="text-left px-5 py-2.5 font-medium text-gray-500 text-xs">Years Active</th>
                  <th class="text-left px-5 py-2.5 font-medium text-gray-500 text-xs">Status</th>
                </tr></thead>
                <tbody>
                  <?php foreach ($members as $m): ?>
                  <tr class="border-t border-gray-50">
                    <td data-label="Name" class="px-5 py-3 font-medium" style="color:#1a1a2e;"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></td>
                    <td data-label="ID Number" class="px-5 py-3 text-gray-500"><?= e($m['id_number'] ?? '—') ?></td>
                    <td data-label="Course" class="px-5 py-3 text-gray-500"><?= e($m['course'] ?? '—') ?></td>
                    <td data-label="Troupe" class="px-5 py-3 text-gray-500"><?= e($m['troupe_name'] ?? '—') ?></td>
                    <td data-label="Years Active" class="px-5 py-3 text-gray-500"><?= $m['years_active'] !== null ? (int) $m['years_active'] : '—' ?></td>
                    <td data-label="Status" class="px-5 py-3">
                      <?php if ($m['active_member']): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium" style="background:#DCFCE7; color:#16A34A;">Active</span>
                      <?php else: ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium" style="background:#F3F4F6; color:#6B7280;">Inactive</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>

      <!-- APPLICATIONS TAB -->
      <div class="tab-panel hidden flex-col gap-4 sm:gap-6" data-panel="applications">
        @include('partials.trainer_member_applications')
      </div>

      <!-- EVALUATION TAB -->
      <div class="tab-panel hidden flex-col gap-4 sm:gap-6" data-panel="evaluation">
        <section class="trainer-module-surface trainer-evaluation-card" aria-labelledby="trainerLevelTitle">
          <x-trainer-module-heading icon="award" heading-id="trainerLevelTitle" title="Trainer level evaluation"
            description="See your OCA evaluation, recommended level, and recorded hourly rate." />
          <div class="trainer-evaluation-body">
          <?php if (!$latestEvaluation): ?>
            <div class="text-center text-sm text-gray-400 py-6">OCA hasn't recorded a Trainer Level Equivalency evaluation for you yet.</div>
          <?php else: ?>
            <div class="inline-flex flex-wrap items-center gap-2 mb-4 px-3 py-2 rounded-xl text-xs" style="background:#F9FAFB;color:#596171;"><i data-lucide="palette" class="w-3.5 h-3.5" style="color:#B11226;"></i><strong style="color:#1a1a2e;"><?= e($latestEvaluation['discipline'] ?: 'Discipline not recorded') ?></strong><span>&middot; Evaluated {{ format_date($latestEvaluation['created_at']) }}</span></div>
            <div class="trainer-evaluation-summary grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm mb-5">
              <div><div class="text-gray-500 text-xs mb-0.5">Total Score</div><div class="font-semibold" style="color:#1a1a2e;"><?= (int) $latestEvaluation['total_score'] ?> / 25</div></div>
              <div><div class="text-gray-500 text-xs mb-0.5">Recommended Level</div><div class="font-semibold" style="color:#1a1a2e;"><?= e($latestEvaluation['recommended_level']) ?></div></div>
              <div><div class="text-gray-500 text-xs mb-0.5">Salary Grade</div><div class="font-semibold" style="color:#1a1a2e;">SG-<?= (int) $latestEvaluation['recommended_salary_grade'] ?></div></div>
              <div><div class="text-gray-500 text-xs mb-0.5">Hourly rate on record</div><div class="font-semibold" style="color:#1a1a2e;"><?= $latestEvaluation['hourly_rate'] !== null ? '₱' . number_format((float) $latestEvaluation['hourly_rate'], 2) : 'Awaiting OCA rate' ?></div></div>
            </div>
            <div class="trainer-metric-grid grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
              <div class="trainer-metric text-center p-3 rounded-xl" style="background:#F9FAFB;">
                <div class="trainer-metric-icon"><i data-lucide="briefcase-business" class="w-4 h-4"></i></div><div class="text-lg font-bold" style="color:#1a1a2e;"><?= (int) $latestEvaluation['score_experience'] ?><span>/5</span></div>
                <div class="text-[11px] text-gray-500">Experience</div><div class="trainer-score-track"><span style="width:<?= min(100, max(0, (int) $latestEvaluation['score_experience'] * 20)) ?>%"></span></div>
              </div>
              <div class="trainer-metric text-center p-3 rounded-xl" style="background:#F9FAFB;">
                <div class="trainer-metric-icon"><i data-lucide="medal" class="w-4 h-4"></i></div><div class="text-lg font-bold" style="color:#1a1a2e;"><?= (int) $latestEvaluation['score_recognition'] ?><span>/5</span></div>
                <div class="text-[11px] text-gray-500">Recognition</div><div class="trainer-score-track"><span style="width:<?= min(100, max(0, (int) $latestEvaluation['score_recognition'] * 20)) ?>%"></span></div>
              </div>
              <div class="trainer-metric text-center p-3 rounded-xl" style="background:#F9FAFB;">
                <div class="trainer-metric-icon"><i data-lucide="hand-heart" class="w-4 h-4"></i></div><div class="text-lg font-bold" style="color:#1a1a2e;"><?= (int) $latestEvaluation['score_contributions'] ?><span>/5</span></div>
                <div class="text-[11px] text-gray-500">Contributions</div><div class="trainer-score-track"><span style="width:<?= min(100, max(0, (int) $latestEvaluation['score_contributions'] * 20)) ?>%"></span></div>
              </div>
              <div class="trainer-metric text-center p-3 rounded-xl" style="background:#F9FAFB;">
                <div class="trainer-metric-icon"><i data-lucide="graduation-cap" class="w-4 h-4"></i></div><div class="text-lg font-bold" style="color:#1a1a2e;"><?= (int) $latestEvaluation['score_skills'] ?><span>/5</span></div>
                <div class="text-[11px] text-gray-500">Skills</div><div class="trainer-score-track"><span style="width:<?= min(100, max(0, (int) $latestEvaluation['score_skills'] * 20)) ?>%"></span></div>
              </div>
              <div class="trainer-metric text-center p-3 rounded-xl" style="background:#F9FAFB;">
                <div class="trainer-metric-icon"><i data-lucide="badge-check" class="w-4 h-4"></i></div><div class="text-lg font-bold" style="color:#1a1a2e;"><?= (int) $latestEvaluation['score_credentials'] ?><span>/5</span></div>
                <div class="text-[11px] text-gray-500">Credentials</div><div class="trainer-score-track"><span style="width:<?= min(100, max(0, (int) $latestEvaluation['score_credentials'] * 20)) ?>%"></span></div>
              </div>
            </div>
            <div class="trainer-hours-form flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pt-4 border-t border-gray-100">
              <div><strong class="block text-sm" style="color:#1a1a2e;">Service hours and honorarium</strong><p class="text-xs text-gray-500 mt-1">Record hours with your DTR or IAWAAR reference. Verified hours feed your payment request.</p></div>
              <div class="trainer-inline-actions">
                <button type="button" data-tab-link="records" data-trainer-service="claims" class="review-toggle">Payment requests <i data-lucide="arrow-up-right" aria-hidden="true"></i></button>
                <button type="button" data-tab-link="records" data-trainer-service="attendance" class="workspace-action">Open My service hours <i data-lucide="arrow-right" aria-hidden="true"></i></button>
              </div>
            </div>
            @if (count($evaluations) > 1)
              <details class="mt-4 border-t border-gray-100 pt-4">
                <summary class="cursor-pointer text-sm font-semibold">Previous evaluations</summary>
                <ul class="mt-3 space-y-2 text-sm">
                  @foreach (array_slice($evaluations, 1) as $evaluation)
                    <li class="rounded-xl bg-gray-50 px-3 py-2">
                      <strong>{{ format_date($evaluation['created_at']) }}</strong>
                      <span class="block text-gray-600">{{ $evaluation['discipline'] ?: 'Discipline not recorded' }} &middot; {{ $evaluation['recommended_level'] }} &middot; {{ (int) $evaluation['total_score'] }}/25</span>
                    </li>
                  @endforeach
                </ul>
              </details>
            @endif
          <?php endif; ?>
          </div>
        </section>
      </div>

      <!-- SERVICE RECORDS TAB -->
      @php $trainingData = \App\Services\TrainingAttendance::workspace(); @endphp
      <div class="tab-panel hidden flex-col gap-4 sm:gap-6" data-panel="events">
        @include('partials.trainer_events', $trainingData)
      </div>
      <div class="tab-panel hidden flex-col gap-4 sm:gap-6" data-panel="training">
        @include('partials.training_report', $trainingData)
      </div>
      <div class="tab-panel hidden flex-col gap-4 sm:gap-6" data-panel="records">
        <button type="button" data-tab-link="events" class="ar-benefit-link"><i data-lucide="calendar-days"></i> Events</button>
        <button type="button" data-tab-link="training" class="ar-benefit-link"><i data-lucide="scan-line"></i> Training attendance</button>
        @include('partials.trainer_finance_records')
      </div>

      <!-- AUDITIONS TAB -->
      <div class="tab-panel hidden flex-col gap-4 sm:gap-6" data-panel="auditions">
        @push('trainerDialogs')
        <dialog id="trainerCallSchedule" class="trainer-dialog reference-dialog" aria-labelledby="assignedCallsHeading">
          <header class="dialog-heading">
            <div><h2 id="assignedCallsHeading">Schedule &amp; call references</h2><p>{{ count($assignedAuditionCalls) }} assigned</p></div>
            <button type="button" data-dialog-close aria-label="Close schedule"><i data-lucide="x"></i></button>
          </header>
          <div class="trainer-calls-body">
            <?php if (!$assignedAuditionCalls): ?>
              <div class="rounded-xl border border-dashed border-gray-200 px-4 py-6 text-center text-xs text-gray-500">No audition calls are assigned to you.</div>
            <?php else: ?>
              <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                <?php foreach ($assignedAuditionCalls as $call): ?>
                  <?php $remainingRatings = (int) $call['pending_rating_count']; ?>
                  <article class="rounded-xl border border-gray-200 p-4" style="background:rgba(249,250,251,.72);">
                    <div class="flex items-start justify-between gap-3">
                      <div class="min-w-0"><div class="text-[10px] font-semibold uppercase tracking-wider text-gray-500"><?= e($call['call_code']) ?></div><h4 class="text-sm font-semibold mt-0.5 truncate" style="color:#1a1a2e;"><?= e($call['title']) ?></h4><p class="text-xs text-gray-500 mt-0.5"><?= e($call['rpag_group'] ?: 'RPAG/group not specified') ?></p></div>
                      <span class="flex-shrink-0 px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background:<?= $call['status'] === 'Published' ? '#DCFCE7' : '#F3F4F6' ?>;color:<?= $call['status'] === 'Published' ? '#15803D' : '#596171' ?>;"><?= e($call['status']) ?></span>
                    </div>
                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-3 text-xs">
                      <div><dt class="text-gray-500">Audition schedule</dt><dd class="font-medium mt-0.5" style="color:#1a1a2e;"><?= e(format_date($call['audition_at'], 'M j, Y g:i A')) ?></dd></div>
                      <div><dt class="text-gray-500">Venue</dt><dd class="font-medium mt-0.5" style="color:#1a1a2e;"><?= e($call['venue'] ?: 'Not set') ?></dd></div>
                      <div><dt class="text-gray-500">My workload</dt><dd class="font-medium mt-0.5" style="color:#1a1a2e;"><?= $remainingRatings ?> awaiting &middot; <?= (int) $call['rated_count'] ?> recorded</dd></div>
                    </dl>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </dialog>
        @endpush

        <section class="trainer-module-surface trainer-assigned-evaluations" aria-labelledby="assignedEvaluationsHeading">
          <x-trainer-module-heading icon="clipboard-check" heading-id="assignedEvaluationsHeading" title="Assigned applicant reviews"
            description="Review performance evidence and send your rating and recommendation to OCA.">
            <button type="button" class="review-toggle" data-dialog-open aria-haspopup="dialog" aria-controls="trainerCallSchedule"><i data-lucide="calendar-days" aria-hidden="true"></i> Call schedule</button>
          </x-trainer-module-heading>
          <div class="trainer-queue-tools">
            <label><i data-lucide="search"></i><input type="search" id="trainerEvaluationSearch" aria-label="Search assigned applicants" placeholder="Search by name, ID or audition call"></label>
            <div role="group" aria-label="MY ACTION QUEUE"><button type="button" class="<?= $auditionPendingCount > 0 ? '' : 'is-active' ?>" data-evaluation-filter="all">All <span>{{ count($auditionApplications) }}</span></button><button type="button" class="<?= $auditionPendingCount > 0 ? 'is-active' : '' ?>" data-evaluation-filter="action">Needs rating <span>{{ $auditionPendingCount }}</span></button><button type="button" data-evaluation-filter="recorded">Recorded <span>{{ $auditionRecordedCount }}</span></button><button type="button" data-evaluation-filter="waiting">Waiting <span>{{ $auditionWaitingCount }}</span></button></div>
          </div>
        <?php if (!$auditionApplications): ?>
          <div class="trainer-queue-empty"><i data-lucide="clipboard-x"></i><strong>No assigned applications</strong><p>Applications will appear after OCA assigns you to an audition call.</p></div>
        <?php else: ?>
          <div class="trainer-rating-list flex flex-col gap-4">
            <?php foreach ($auditionApplications as $a): ?>
            <?php
              $intelligence = $a['intelligence'] ?? null;
              $resumeFindings = $intelligence['resume_findings'] ?? [];
              $detectedTalents = is_array($resumeFindings) ? ($resumeFindings['detectedTalents'] ?? []) : [];
              $videoFindings = is_array($intelligence['video_findings'] ?? null) ? $intelligence['video_findings'] : [];
              $musicReview = !empty($videoFindings['discipline']) && $videoFindings['discipline'] !== 'Dance';
              $usesPerformanceRubric = $intelligence && ($musicReview || (int) $a['is_dance_application'] === 1);
              $suggestions = \App\Services\AuditionIntelligenceService::supportedRubricSuggestions($videoFindings, $intelligence['video_duration_seconds'] ?? null);
              $rubricScores = is_array($a['rubric_scores'] ?? null) ? $a['rubric_scores'] : [];
              $reviewKey = $a['application_id'];
              $auditionDocumentRoute = 'applications.documents.view';
            ?>
            <article id="review-{{ $reviewKey }}" class="trainer-rating-card" data-evaluation-state="<?= e($a['queue_state']) ?>" data-evaluation-search="<?= e(mb_strtolower(implode(' ', [$a['first_name'], $a['last_name'], $a['id_number'], $a['application_code'], $a['audition_call_code'], $a['audition_call_title'], $a['talent_categories']]))) ?>">
              <div class="evaluation-applicant">
                <span class="applicant-identity">
                  <strong class="applicant-name">{{ $a['first_name'] }} {{ $a['last_name'] }}</strong>
                  <span class="applicant-reference">{{ $a['audition_call_title'] ?: ($a['talent_categories'] ?: 'Audition application') }} · {{ $a['application_code'] }}</span>
                </span>
                <strong class="evaluation-state">{{ $a['trainer_action_label'] }}</strong>
                <button type="button" class="review-toggle" data-dialog-open aria-haspopup="dialog" aria-controls="auditionReview{{ $reviewKey }}" aria-label="Review {{ $a['first_name'] }} {{ $a['last_name'] }}, {{ $a['application_code'] }}">{{ $a['queue_state'] === 'action' ? 'Open review' : 'View details' }} <i data-lucide="arrow-up-right" aria-hidden="true"></i></button>
              </div>
              @if (!$musicReview && $usesPerformanceRubric && count($suggestions) === 5)
                @php
                    $referenceVideo = collect($a['audition_documents'])->first(fn ($doc) => str_contains($doc['document_type'], 'Video'));
                  @endphp
                @if ($referenceVideo)
                  <button type="button" class="reference-open" data-reference-open="reference-{{ $reviewKey }}" aria-haspopup="dialog">Compare a separate rating</button>
                  @push('trainerDialogs')
                    @include('partials.dance_reference')
                  @endpush
                @endif
              @endif
            </article>
            @push('trainerDialogs')
            <dialog id="auditionReview{{ $reviewKey }}" class="trainer-dialog audition-dialog review-dialog" aria-labelledby="reviewTitle{{ $reviewKey }}">
              <x-review-dialog-header :heading-id="'reviewTitle'.$reviewKey"
                :title="trim($a['first_name'].' '.$a['last_name'])"
                :subtitle="($a['audition_call_title'] ?: 'Audition review').' · '.$a['application_code']">
                <nav class="review-switcher" aria-label="Applicants in filtered queue" hidden>
                  <button type="button" data-review-step="-1" aria-label="Previous applicant" title="Previous applicant"><i data-lucide="chevron-left"></i></button>
                  <span data-review-position></span>
                  <button type="button" data-review-step="1" aria-label="Next applicant" title="Next applicant"><i data-lucide="chevron-right"></i></button>
                </nav>
                <button type="button" class="review-dialog-close" data-dialog-close aria-label="Close review"><i data-lucide="x" aria-hidden="true"></i></button>
              </x-review-dialog-header>
              @include('partials.application_review_progress', [
                  'progressStage' => $a['progress_stage'],
                  'progressStatus' => $a['status'],
                  'progressTotal' => count($trainerAuditionStages),
              ])
              <div class="review-dialog-switch trainer-review-switch" role="group" aria-label="Review panels">
                <button type="button" data-review-pane="evidence" aria-pressed="true" aria-controls="trainerReviewEvidence{{ $reviewKey }}"><i data-lucide="files" aria-hidden="true"></i> Evidence</button>
                <button type="button" data-review-pane="evaluation" aria-pressed="false" aria-controls="trainerReviewEvaluation{{ $reviewKey }}"><i data-lucide="clipboard-check" aria-hidden="true"></i> Trainer evaluation</button>
              </div>
              <div class="review-dialog-layout">
                <section class="review-dialog-pane" id="trainerReviewEvidence{{ $reviewKey }}" aria-labelledby="trainerReviewEvidenceTitle{{ $reviewKey }}">
                  <x-review-dialog-pane-heading :heading-id="'trainerReviewEvidenceTitle'.$reviewKey" icon="files">Application evidence</x-review-dialog-pane-heading>
                  <div class="review-dialog-scroll evaluation-evidence" role="region" tabindex="0" aria-label="Submitted evidence">
                  @php
                    $videoDoc = collect($a['audition_documents'])->first(fn ($doc) => str_contains($doc['document_type'], 'Video'));
                    $drivePreview = \App\Services\AuditionDriveVideo::previewUrl($videoFindings['sourceUrl'] ?? null);
                    $driveUrl = $drivePreview ? $videoFindings['sourceUrl'] : null;
                    $videoUrl = $videoDoc ? route($auditionDocumentRoute, ['documentId' => $videoDoc['document_id']]) : $driveUrl;
                  @endphp
                  <div class="review-dialog-media">
                    <div class="review-dialog-media-heading">
                      <h4>Audition video</h4>
                      @if ($videoUrl)
                        <a class="review-dialog-media-link" target="_blank" rel="noopener noreferrer" href="{{ $videoUrl }}">{{ $videoDoc ? 'Open video' : 'Open on Drive' }} <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
                      @endif
                    </div>
                    @if ($videoDoc)
                      <video controls playsinline preload="none" aria-label="Audition video for {{ $a['first_name'] }} {{ $a['last_name'] }}" src="{{ $videoUrl }}"></video>
                      <p class="review-dialog-video-note" data-video-error role="status" hidden>Video playback is unavailable. Use Open video to try the submitted file.</p>
                    @elseif ($drivePreview)
                      <iframe data-drive-preview="{{ $drivePreview }}" title="Audition video on Google Drive" allow="fullscreen" referrerpolicy="no-referrer"></iframe>
                      <p class="review-dialog-video-note">If Drive cannot play the video, check the sharing settings or request an MP4 upload.</p>
                    @else
                      <p class="review-dialog-video-note">No performance video attached.</p>
                    @endif
                  </div>

                  <div class="trainer-evidence-tabs" role="tablist" aria-label="Evidence details">
                    <button type="button" role="tab" id="trainerAiTab{{ $reviewKey }}" aria-selected="true" aria-controls="trainerAiPanel{{ $reviewKey }}">
                      <i data-lucide="scan-line" aria-hidden="true"></i> AI notes
                    </button>
                    <button type="button" role="tab" id="trainerFilesTab{{ $reviewKey }}" aria-selected="false" aria-controls="trainerFilesPanel{{ $reviewKey }}" tabindex="-1">
                      <i data-lucide="files" aria-hidden="true"></i> Supporting files
                    </button>
                  </div>
                  <div class="trainer-evidence-pane" role="tabpanel" id="trainerAiPanel{{ $reviewKey }}" aria-labelledby="trainerAiTab{{ $reviewKey }}" tabindex="0">
                    @if ($videoDoc || $videoFindings || $driveUrl)
                      @include('partials.trainer_dance_video_review', [
                          'inlineTrainerReview' => true,
                      ])
                    @else
                      <p class="trainer-video-status">No AI video observations are available for this application.</p>
                    @endif
                  </div>
                  <div class="trainer-evidence-pane trainer-supporting-evidence" role="tabpanel" id="trainerFilesPanel{{ $reviewKey }}" aria-labelledby="trainerFilesTab{{ $reviewKey }}" tabindex="0" hidden>
                    @include('partials.trainer_supporting_evidence')
                  </div>
                  </div>
                </section>
                <section class="review-dialog-pane evaluation-marking" id="trainerReviewEvaluation{{ $reviewKey }}" aria-labelledby="trainerReviewEvaluationTitle{{ $reviewKey }}">
                  <x-review-dialog-pane-heading :heading-id="'trainerReviewEvaluationTitle'.$reviewKey" icon="clipboard-check">Trainer evaluation</x-review-dialog-pane-heading>
                  <div class="review-dialog-scroll trainer-evaluation-fields" role="region" tabindex="0" aria-label="Rubric and evaluator notes">
                    @if ($a['trainer_action_tone'] !== 'action')
                      <p class="trainer-progress-guidance"><i data-lucide="info" aria-hidden="true"></i>{{ $a['trainer_action_text'] }}</p>
                    @endif
              <?php if ($a['rating_id'] !== null): ?>
                <div class="trainer-rating-summary" aria-label="Recorded rating summary">
                  <div><span>Score</span><strong><?= $a['score'] !== null ? e(number_format((float) $a['score'], 2)) . ' / 100' : 'Not provided' ?></strong></div>
                  <div><span>Recommendation</span><strong><?= e($a['decision']) ?></strong></div>
                  <div><span>Date rated</span><strong><?= e(format_date($a['rated_at'])) ?></strong></div>
                </div>
              <?php endif; ?>
              <?php if ($a['rating_lock_reason']): ?>
                <div class="trainer-rating-gate"><i data-lucide="lock-keyhole"></i><div><span>Evaluation form unavailable</span><p><?= e($a['rating_lock_reason']) ?></p></div></div>
              <?php else: ?>
              <form method="POST" action="<?= e(APP_URL) ?>/trainer/audition/rate" class="trainer-mutation-form trainer-rating-form" id="trainerRatingForm{{ $reviewKey }}">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="application_id" value="<?= (int) $a['application_id'] ?>">
                <input type="hidden" name="video_revision" value="{{ (int) $a['audition_video_revision'] }}">
                <?php if ($usesPerformanceRubric): ?>
                @if (($intelligence['video_status'] ?? null) === \App\Jobs\ReviewAuditionVideo::PENDING)
                  <input type="hidden" name="pending_video_review" value="{{ \Illuminate\Support\Facades\Crypt::encryptString('audition-video:'.$a['application_id'].':'.current_user()['user_id'].':'.$a['audition_video_revision']) }}">
                @endif
                @php
                  $criteria = \App\Services\AuditionIntelligenceService::performanceRubric($musicReview);
                  $initialScores = array_intersect_key($a['rating_id'] === null ? $suggestions : $rubricScores, $criteria);
                  $initialScores = array_filter($initialScores, 'is_numeric');
                  $scoresNeeded = count($criteria) - count($initialScores);
                  $total = $scoresNeeded === 0 ? round(array_sum($initialScores), 2) : null;
                @endphp
                <div class="trainer-rubric-grid" data-dance-rubric>
                  <div class="trainer-rubric-heading">
                    <h4>{{ $musicReview ? 'Music scores' : 'Dance scores' }}</h4>
                    <span aria-live="polite" data-rubric-total @if ($scoresNeeded) data-needs-scores @endif>
                      {{ $scoresNeeded ? $scoresNeeded.' '.($scoresNeeded === 1 ? 'score' : 'scores').' to enter' : "Total {$total}/100" }}
                    </span>
                  </div>
                  <div class="trainer-rubric-columns" aria-hidden="true"><span>Criterion</span><span>Latest AI suggestion</span><span>Trainer score /20</span></div>
                  @foreach ($criteria as $criterion => $criterionLabel)
                    @php $criterionId = 'rubric-'.$reviewKey.'-'.$criterion; @endphp
                    <label class="trainer-rubric-row">
                      <span id="{{ $criterionId }}-label">{{ $criterionLabel }}</span>
                      <small id="{{ $criterionId }}-source" data-score-source>{{ isset($suggestions[$criterion]) ? 'AI '.$suggestions[$criterion].'/20' : 'No AI suggestion' }}</small>
                      <input type="number" name="rubric_{{ $criterion }}" data-rubric-score data-ai-score="{{ $suggestions[$criterion] ?? '' }}" min="0" max="20" step="0.01" value="{{ $initialScores[$criterion] ?? '' }}" placeholder="—"
                        aria-labelledby="{{ $criterionId }}-label" aria-describedby="{{ $criterionId }}-source" required>
                    </label>
                  @endforeach
                  <input type="hidden" name="score" value="{{ $total ?? '' }}" data-rubric-score-total>
                </div>
                <?php else: ?>
                <div class="w-full sm:w-28">
                  <label class="block text-xs font-medium text-gray-500 mb-1">Score (optional, 0&ndash;100)</label>
                  <input type="number" step="0.01" min="0" max="100" name="score" value="<?= e($a['score'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm dash-input focus:outline-none">
                </div>
                <?php endif; ?>
                <?php if ($usesPerformanceRubric): ?>
                <label class="trainer-intelligence-review"><input type="checkbox" name="intelligence_review" value="Needs Better Evidence" data-evidence-flag @checked($a['intelligence_review'] === 'Needs Better Evidence')> Flag an evidence issue for OCA</label>
                <?php elseif ($intelligence): ?>
                <div class="trainer-intelligence-review">
                  <label class="block text-xs font-medium text-gray-500 mb-1">Compare with advisory analysis</label>
                  <select name="intelligence_review" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm dash-input focus:outline-none" required>
                    <option value="">Select review...</option>
                    <?php foreach (['Confirmed', 'Partially Confirmed', 'Disagreed', 'Needs Better Evidence'] as $reviewOption): ?><option value="<?= e($reviewOption) ?>" <?= $a['intelligence_review'] === $reviewOption ? 'selected' : '' ?>><?= e($reviewOption) ?></option><?php endforeach; ?>
                  </select>
                </div>
                <?php endif; ?>
                <div class="flex-1 w-full">
                  <label class="block text-xs font-medium text-gray-500 mb-1" for="evaluationNotes{{ $reviewKey }}">Evaluator notes <span data-note-hint></span></label>
                  <textarea id="evaluationNotes{{ $reviewKey }}" name="remarks" rows="2" placeholder="Record observable strengths, concerns, or requested evidence" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm dash-input focus:outline-none resize-y"><?= e($a['remarks'] ?? '') ?></textarea>
                </div>
              </form>
              <?php endif; ?>
                  </div>
                  @unless ($a['rating_lock_reason'])
                    <footer class="review-dialog-actions">
                      <div class="trainer-review-recommendation">
                        <label for="trainerRecommendation{{ $reviewKey }}">Recommendation</label>
                        <select id="trainerRecommendation{{ $reviewKey }}" name="decision" form="trainerRatingForm{{ $reviewKey }}" required>
                          <option value="">Select Pass or Fail</option>
                          <option value="Pass" @selected($a['decision'] === 'Pass')>Pass</option>
                          <option value="Fail" @selected($a['decision'] === 'Fail')>Fail</option>
                        </select>
                      </div>
                      <button type="submit" form="trainerRatingForm{{ $reviewKey }}" data-loading-label="Saving..." class="review-dialog-primary-action"><?= $a['rating_id'] !== null ? 'Update Evaluation' : 'Submit Evaluation' ?></button>
                    </footer>
                  @endunless
                </section>
              </div>
            </dialog>
            @endpush
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
          <nav class="evaluation-pages" aria-label="Applicant list pages" hidden>
            <span data-page-range aria-live="polite"></span>
            <button type="button" data-page-step="-1">Previous</button><button type="button" data-page-step="1">Next</button>
          </nav>
          <div id="trainerEvaluationNoResults" class="trainer-queue-empty hidden"><i data-lucide="search-x"></i><strong>No matching assigned application</strong><p>Try another search or filter.</p></div>
        </section>
      </div>

      @foreach($trainerAnnouncements as $announcement)
<dialog id="trainerNotice{{ $announcement['announcement_id'] }}" class="trainer-dialog reference-dialog" aria-labelledby="trainerNoticeTitle{{ $announcement['announcement_id'] }}">
  <header class="dialog-heading">
    <div>
      <h2 id="trainerNoticeTitle{{ $announcement['announcement_id'] }}">{{ $announcement['title'] }}</h2>
      <p>{{ date('F j, Y', strtotime($announcement['created_at'])) }} · {{ $announcement['audience'] }}</p>
    </div>
    <button type="button" data-dialog-close aria-label="Close announcement"><i data-lucide="x"></i></button>
  </header>
  <p class="trainer-calls-body whitespace-pre-line">{{ $announcement['content'] }}</p>
</dialog>
@endforeach
@stack('trainerDialogs')
<script src="{{ asset('assets/js/dance-reference.js') }}?v={{ filemtime(public_path('assets/js/dance-reference.js')) }}" defer></script>
    </main>

    <!-- Mobile Bottom Navigation -->
    <nav class="shell-mobilenav float-glass float-shadow lg:hidden fixed z-30" aria-label="Trainer workspace">
      <div class="flex items-stretch">
        <button type="button" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="dashboard" aria-current="page">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all" style="background:#FEE2E2;"><i data-lucide="home" class="w-4 h-4 transition-all" style="color:#B11226;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#B11226;">Dashboard</span>
        </button>
        <button type="button" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="applications">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="file-text" class="w-4 h-4 transition-all" style="color:#4B5563;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Applications</span>
        </button>
        <button type="button" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="auditions" aria-label="Auditions, assigned evaluations">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="clipboard-check" class="w-4 h-4 transition-all" style="color:#4B5563;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Auditions</span>
        </button>
        <button type="button" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="evaluation" aria-label="My level evaluation">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="award" class="w-4 h-4 transition-all" style="color:#4B5563;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">My Level</span>
        </button>
        <button type="button" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="records">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="receipt-text" class="w-4 h-4 transition-all" style="color:#4B5563;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Records</span>
        </button>
      </div>
    </nav>
  </div>
</div>

<script src="<?= APP_URL ?>/assets/js/application-review-progress.js?v=<?= filemtime(public_path('assets/js/application-review-progress.js')) ?>"></script>
<script>
  lucide.createIcons();

  // Tab switching
  var titles = { dashboard: 'Trainer Dashboard', applications: "My Members' Applications", evaluation: 'My Evaluation', events: 'Events', training: 'Training Attendance', records: 'Service Records', auditions: 'Assigned Evaluations' };
  function setTab(tab) {
    if (tab === 'training' && document.querySelector('[data-attendance-report][data-stale]')) {
      location.assign(@json(\App\Services\TrainingAttendance::reportUrl($trainingData['training']?->id)));
      return;
    }
    if (!Object.hasOwn(titles, tab)) return;
    if (tab !== 'auditions') document.querySelectorAll('.evaluation-evidence video').forEach(video => video.pause());
    document.querySelectorAll('.tab-panel').forEach(function (p) {
      var active = p.dataset.panel === tab;
      p.classList.toggle('hidden', !active);
      p.classList.toggle('flex', active);
    });
    document.querySelectorAll('.dash-nav-btn').forEach(function (b) {
      var active = b.dataset.tab === tab;
      if (active) {
        b.setAttribute('data-active', 'true');
        b.setAttribute('aria-current', 'page');
        var group = b.closest('.admin-nav-disclosure');
        if (group) group.open = true;
      } else {
        b.removeAttribute('data-active');
        b.removeAttribute('aria-current');
      }
    });
    document.querySelectorAll('.mobile-nav-btn').forEach(function (b) {
      var active = b.dataset.tab === tab;
      if (active) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current');
      var iconWrap = b.querySelector('.mobile-nav-icon-wrap');
      if (iconWrap) {
        iconWrap.style.background = active ? '#FEE2E2' : 'transparent';
        var icon = iconWrap.querySelector('svg, i');
        if (icon) icon.style.color = active ? '#B11226' : '#4B5563';
      }
      var label = b.querySelector('.mobile-nav-label');
      if (label) label.style.color = active ? '#B11226' : '#4B5563';
    });
    var titleEl = document.getElementById('pageTitleDesktop');
    if (titleEl) titleEl.textContent = titles[tab];
    var mobileTitleEl = document.getElementById('pageTitleMobile');
    if (mobileTitleEl) mobileTitleEl.textContent = titles[tab];

    const url = new URL(window.location.href);
    url.searchParams.delete('tab');
    url.searchParams.delete('video_review');
    window.history.replaceState({ ...window.history.state, trainerTab: tab }, '', url);
  }
  document.querySelectorAll('.dash-nav-btn').forEach(function (b) { b.addEventListener('click', function () { setTab(b.dataset.tab); }); });
  document.querySelectorAll('.mobile-nav-btn').forEach(function (b) { b.addEventListener('click', function () { setTab(b.dataset.tab); }); });
  document.querySelectorAll('[data-tab-link]').forEach(function (button) {
    button.addEventListener('click', function () {
      const tab = button.dataset.tabLink;
      setTab(tab);
      if (button.dataset.trainerService) showService(button.dataset.trainerService);
      if (button.hasAttribute('data-trainer-action-queue')) {
        if (tab === 'applications') openMemberEndorsementQueue();
        if (tab === 'auditions') {
          evaluationSearch.value = '';
          document.querySelector('[data-evaluation-filter="action"]').click();
        }
      }
      const target = document.getElementById(button.dataset.trainerTarget || '');
      if (target) {
        target.querySelector('button')?.focus({preventScroll: true});
        target.scrollIntoView({block: 'start'});
        return;
      }
      const title = [document.getElementById('pageTitleDesktop'), document.getElementById('pageTitleMobile')]
        .find(element => element?.getClientRects().length);
      title?.focus({ preventScroll: true });
      window.scrollTo({ top: 0, behavior: 'instant' });
    });
  });

  // Notification tasks are derived from the same pending records as the nav badges.
  document.querySelectorAll('[data-notification-tab]').forEach(function (item) {
    item.addEventListener('click', function () {
      var tab = item.dataset.notificationTab;
      setTab(tab);
      var recordPrefix;
      if (tab === 'auditions') {
        evaluationSearch.value = '';
        document.querySelector('[data-evaluation-filter="action"]').click();
        recordPrefix = 'review-';
      } else if (tab === 'applications') {
        if (!memberSearch) return;
        openMemberEndorsementQueue();
        recordPrefix = 'trainer-member-application-';
      } else if (tab === 'records') {
        showService('attendance');
        recordPrefix = 'trainer-attendance-';
      }
      const recordIds = item.dataset.recordIds.split(',').filter(Boolean);
      highlightNotificationTargets(recordIds.map(id => document.getElementById(recordPrefix + id)));
    });
  });
  // Assigned-evaluation search and status filters keep the trainer's action
  // queue focused without hiding the application workflow from the server.
  var evaluationSearch = document.getElementById('trainerEvaluationSearch');
  var evaluationFilter = <?= json_encode($auditionPendingCount > 0 ? 'action' : 'all') ?>;
  const serviceButtons = Array.from(document.querySelectorAll('[data-service]'));
  function showService(key) {
    if (!serviceButtons.some(button => button.dataset.service === key)) return;
    serviceButtons.forEach(button => {
      const selected = button.dataset.service === key;
      button.setAttribute('aria-pressed', String(selected));
      document.getElementById(button.getAttribute('aria-controls')).hidden = !selected;
    });
    sessionStorage.setItem('trainerServiceCategory', key);
  }
  serviceButtons.forEach(button => button.addEventListener('click', () => showService(button.dataset.service)));
  showService(@json(session('trainer_service_category')) || sessionStorage.getItem('trainerServiceCategory'));
  document.querySelectorAll('.record-file input[type=file]').forEach(input => {
    const caption = input.closest('label').querySelector('b');
    const prompt = caption.textContent;
    input.addEventListener('change', () => { caption.textContent = input.files[0]?.name || prompt; });
  });

  const applicantRows = Array.from(document.querySelectorAll('.trainer-rating-card'));
  const pageSize = 8;
  const pager = document.querySelector('.evaluation-pages');
  const filters = document.querySelectorAll('[data-evaluation-filter]');
  let queuePage = 0;
  let matchedRows = [];
  function filterTrainerEvaluations() {
    const query = evaluationSearch.value.trim().toLowerCase();
    matchedRows = applicantRows.filter(row =>
      (evaluationFilter === 'all' || row.dataset.evaluationState === evaluationFilter) &&
      row.dataset.evaluationSearch.includes(query));
    const start = queuePage * pageSize;
    const shown = new Set(matchedRows.slice(start, start + pageSize));
    applicantRows.forEach(row => {
      row.hidden = !shown.has(row);
    });
    filters.forEach(button => {
      const active = button.dataset.evaluationFilter === evaluationFilter;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', String(active));
    });
    document.getElementById('trainerEvaluationNoResults').classList.toggle('hidden', matchedRows.length > 0 || !applicantRows.length);
    pager.hidden = matchedRows.length <= pageSize;
    pager.querySelector('[data-page-range]').textContent = matchedRows.length ? (start + 1) + '–' + Math.min(start + pageSize, matchedRows.length) + ' of ' + matchedRows.length : '';
    pager.querySelector('[data-page-step="-1"]').disabled = queuePage === 0;
    pager.querySelector('[data-page-step="1"]').disabled = start + pageSize >= matchedRows.length;
  }
  evaluationSearch.addEventListener('input', () => { queuePage = 0; filterTrainerEvaluations(); });
  filters.forEach(button => button.addEventListener('click', () => {
    evaluationFilter = button.dataset.evaluationFilter;
    queuePage = 0;
    filterTrainerEvaluations();
  }));
  pager.querySelectorAll('button').forEach(button => button.addEventListener('click', () => {
    queuePage += Number(button.dataset.pageStep);
    filterTrainerEvaluations();
    applicantRows.find(row => !row.hidden)?.querySelector('[data-dialog-open]').focus();
  }));
  filterTrainerEvaluations();

  const analyticsDialog = document.getElementById('trainerAnalytics');
  const analyticsMonth = document.getElementById('analyticsMonth');
  const analyticsRows = Array.from(analyticsDialog?.querySelectorAll('li[data-status]') || []);
  const typeBars = Array.from(document.querySelectorAll('.analytics-bars button'));
  function matchesAnalyticsMonth(row) {
    return !analyticsMonth?.value || row.dataset.month === analyticsMonth.value;
  }
  function updateAnalyticsMonth() {
    const rows = analyticsRows.filter(matchesAnalyticsMonth);
    const counts = { status: new Map(), type: new Map() };
    for (const row of rows) {
      for (const group of Object.keys(counts)) {
        const label = row.dataset[group];
        counts[group].set(label, (counts[group].get(label) || 0) + 1);
      }
    }
    const segments = [];
    let running = 0;
    document.querySelectorAll('.analytics-legend button').forEach(button => {
      const count = counts.status.get(button.dataset.analyticsValue) || 0;
      button.hidden = count === 0;
      button.querySelector('b').textContent = count;
      if (count) {
        const color = button.querySelector('i').style.getPropertyValue('--status-color');
        const start = running;
        running += count;
        segments.push(color + ' ' + (100 * start / rows.length) + '% ' + (100 * running / rows.length) + '%');
      }
    });
    const ring = document.querySelector('.analytics-ring');
    ring.style.setProperty('--segments', segments.length ? 'conic-gradient(' + segments.join(', ') + ')' : '#ece7e9');
    ring.querySelector('strong').textContent = rows.length;
    ring.setAttribute('aria-label', 'View all ' + rows.length + ' member applications for the selected period');
    const typeCount = button => counts.type.get(button.dataset.analyticsValue) || 0;
    for (const button of [...typeBars].sort((a, b) => typeCount(b) - typeCount(a))) {
      const count = typeCount(button);
      const percent = rows.length ? 100 * count / rows.length : 0;
      button.hidden = count === 0;
      button.querySelector('b').textContent = count;
      button.querySelector('small').textContent = '(' + Math.round(percent) + '%)';
      button.querySelector('i > i').style.width = percent + '%';
      button.parentElement.append(button);
    }
    analyticsDialog.querySelectorAll('[data-breakdown-filter]').forEach(label => {
      const groupCounts = counts[label.dataset.breakdownFilter];
      for (const option of label.querySelector('select').options) {
        if (option.value) option.textContent = option.value + ' (' + (groupCounts.get(option.value) || 0) + ')';
      }
    });
    analyticsDialog.querySelector('[data-breakdown-period]').textContent = analyticsMonth.selectedOptions[0].textContent;
  }
  analyticsMonth?.addEventListener('change', updateAnalyticsMonth);
  if (analyticsMonth?.value) updateAnalyticsMonth();
  function filterAnalytics(group, value) {
    let count = 0;
    analyticsRows.forEach(row => {
      row.hidden = !matchesAnalyticsMonth(row) || (Boolean(value) && row.dataset[group] !== value);
      if (!row.hidden) count++;
    });
    analyticsDialog.querySelector('[data-breakdown-count]').textContent = count + (count === 1 ? ' application' : ' applications');
    analyticsDialog.querySelector('[data-breakdown-empty]').hidden = count > 0;
  }
  analyticsDialog?.querySelectorAll('[data-breakdown-filter]').forEach(label => {
    label.querySelector('select').addEventListener('change', event => filterAnalytics(label.dataset.breakdownFilter, event.target.value));
  });

  const trainerApplicationStages = @json(application_progress_stages_by_type());
  function openTrainerDialog(button, focusStep) {
    const dialog = document.getElementById(button.getAttribute('aria-controls'));
    if (button.dataset.analyticsGroup) {
      const group = button.dataset.analyticsGroup;
      const value = button.dataset.analyticsValue || '';
      dialog.querySelectorAll('[data-breakdown-filter]').forEach(label => {
        label.hidden = label.dataset.breakdownFilter !== group;
        if (!label.hidden) label.querySelector('select').value = value;
      });
      filterAnalytics(group, value);
    }
    const switcher = dialog.querySelector('.review-switcher');
    if (switcher) {
      const index = matchedRows.indexOf(button.closest('.trainer-rating-card'));
      switcher.hidden = index < 0 || matchedRows.length < 2;
      if (!switcher.hidden) {
        switcher.querySelector('[data-review-position]').textContent = (index + 1) + ' / ' + matchedRows.length;
        switcher.querySelectorAll('[data-review-step]').forEach(step => {
          const target = matchedRows[index + Number(step.dataset.reviewStep)];
          step.disabled = !target;
          step.onclick = () => {
            dialog.querySelector('video')?.pause();
            dialog.close();
            openTrainerDialog(target.querySelector('[data-dialog-open]'), step.dataset.reviewStep);
          };
        });
      }
    }
    const progress = dialog.querySelector('[data-review-stage]');
    if (progress && !progress.querySelector('.review-progress-step')) {
      const type = dialog.dataset.applicationType || 'audition_recruitment';
      const stages = trainerApplicationStages[type] || trainerApplicationStages.default;
      renderApplicationReviewProgress(progress, stages, progress.dataset.reviewStage, progress.dataset.reviewStatus, type);
    }
    const notificationButton = button.closest('.workspace-notifications')?.querySelector('#notifBtn');
    notificationButton?.focus({ preventScroll: true });
    dialog.showModal();
    if (notificationButton) highlightNotificationTargets([document.getElementById(dialog.getAttribute('aria-labelledby'))], false);
    if (dialog.classList.contains('audition-dialog')) {
      dialog.querySelector('[data-review-pane="evidence"]').click();
      dialog.querySelector('.trainer-evidence-tabs [role="tab"]').click();
    }
    const video = dialog.querySelector('.evaluation-evidence video');
    if (video && video.preload === 'none') {
      video.preload = 'metadata';
      video.load();
    }
    const drivePreview = dialog.querySelector('[data-drive-preview]');
    if (drivePreview) drivePreview.src = drivePreview.dataset.drivePreview;
    dialog.scrollTop = 0;
    dialog.querySelector('.dialog-content')?.scrollTo({ top: 0 });
    dialog.querySelector('.evaluation-evidence')?.scrollTo({ top: 0 });
    dialog.querySelector('.trainer-evaluation-fields')?.scrollTo({ top: 0 });
    const nextFocus = focusStep && switcher?.querySelector('[data-review-step="' + focusStep + '"]:enabled');
    (nextFocus || dialog.querySelector('[data-dialog-close]')).focus({preventScroll: true});
  }
  document.querySelectorAll('[data-dialog-open]').forEach(button => {
    button.addEventListener('click', () => openTrainerDialog(button));
  });
  document.querySelectorAll('.trainer-dialog').forEach(dialog => {
    dialog.addEventListener('close', () => {
      if (dialog.open) return;
      dialog.querySelector('video')?.pause();
      dialog.querySelector('[data-drive-preview]')?.removeAttribute('src');
    });
    dialog.querySelector('[data-dialog-close]').addEventListener('click', () => dialog.close());
  });
  document.querySelectorAll('.trainer-review-switch').forEach(switcher => {
    const dialog = switcher.closest('dialog');
    const buttons = Array.from(switcher.querySelectorAll('button'));
    buttons.forEach(button => button.addEventListener('click', () => {
      const pane = button.dataset.reviewPane;
      dialog.dataset.activeReviewPane = pane;
      buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
      if (pane === 'evaluation') dialog.querySelector('video')?.pause();
    }));
  });
  document.querySelectorAll('.trainer-evidence-tabs').forEach(tablist => {
    const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
    function selectEvidenceTab(selected) {
      tabs.forEach(tab => {
        const active = selected === tab;
        const panel = document.getElementById(tab.getAttribute('aria-controls'));
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
        panel.hidden = !active;
      });
    }
    tabs.forEach(tab => tab.addEventListener('click', () => selectEvidenceTab(tab)));
    tablist.addEventListener('keydown', event => {
      const current = tabs.indexOf(document.activeElement);
      if (current < 0) return;
      let next;
      if (event.key === 'Home') next = tabs[0];
      else if (event.key === 'End') next = tabs.at(-1);
      else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        const step = event.key === 'ArrowLeft' ? -1 : 1;
        next = tabs[(tabs.length + current + step) % tabs.length];
      }
      if (!next) return;
      event.preventDefault();
      selectEvidenceTab(next);
      next.focus();
    });
  });
  const memberSearch = document.getElementById('memberApplicationSearch');
  [evaluationSearch, memberSearch].filter(Boolean).forEach(input => input.setAttribute('aria-keyshortcuts', '/'));
  document.addEventListener('keydown', event => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey || event.isComposing ||
        document.querySelector('dialog[open]') || event.target.closest('input, textarea, select, [contenteditable]')) return;
    const search = document.querySelector('.tab-panel:not(.hidden) input[type="search"]');
    if (search) {
      event.preventDefault();
      search.focus();
    }
  });
  const memberStatus = document.getElementById('memberApplicationStatus');
  const memberRows = Array.from(document.querySelectorAll('[data-member-row]'));
  const memberFilters = Array.from(document.querySelectorAll('[data-member-filter]'));
  let memberFilter = 'all';
  function setMemberFilter(filter) {
    memberFilter = filter;
    memberFilters.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.memberFilter === filter)));
    filterMemberApplications();
  }
  function openMemberEndorsementQueue() {
    if (!memberSearch) return;
    memberSearch.value = '';
    memberStatus.value = '';
    setMemberFilter('action');
  }
  function filterMemberApplications() {
    const query = memberSearch.value.toLowerCase().trim();
    const status = memberStatus.value;
    let visibleCount = 0;
    memberRows.forEach(row => {
      row.hidden = !row.textContent.toLowerCase().includes(query)
        || (status !== '' && row.dataset.status !== status)
        || (memberFilter === 'action' && row.dataset.needsEndorsement !== 'yes');
      if (!row.hidden) visibleCount++;
    });
    document.getElementById('memberApplicationCount').textContent = visibleCount + (visibleCount === 1 ? ' application' : ' applications');
    const empty = document.getElementById('memberSearchEmpty');
    empty.hidden = visibleCount > 0;
    empty.textContent = query || status
      ? 'No member applications match your search and filters.'
      : 'No member applications need an endorsement.';
  }
  memberFilters.forEach(button => button.addEventListener('click', () => setMemberFilter(button.dataset.memberFilter)));
  memberSearch?.addEventListener('input', filterMemberApplications);
  memberStatus?.addEventListener('change', filterMemberApplications);

  document.querySelectorAll('.evaluation-evidence').forEach(function (section) {
    var video = section.querySelector('video');
    const errorMessage = section.querySelector('[data-video-error]');
    if (!video || !errorMessage) return;
    video.addEventListener('error', function () {
      video.hidden = true;
      errorMessage.hidden = false;
    });
    section.addEventListener('click', function (event) {
      var link = event.target.closest('[data-video-time]');
      if (video.error || !link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      var seconds = Number(link.dataset.videoTime);
      if (!Number.isFinite(seconds) || seconds < 0) return;
      event.preventDefault();
      video.currentTime = seconds;
      video.focus({ preventScroll: true });
      section.scrollTop = 0;
      video.play().catch(function () { /* The player remains available for manual playback. */ });
    });
  });

  document.querySelectorAll('[data-dance-rubric]').forEach(function (rubric) {
    var inputs = Array.from(rubric.querySelectorAll('[data-rubric-score]'));
    var form = rubric.closest('form');
    var notes = form.elements.remarks;
    var flag = form.querySelector('[data-evidence-flag]');
    function updateRubricTotal() {
      var changed = false;
      var scoresNeeded = 0;
      inputs.forEach(function (input) {
        var ai = input.dataset.aiScore;
        var row = input.closest('label');
        var label = row.querySelector('[data-score-source]');
        var valid = input.validity.valid;
        var edited = valid && ai !== '' && input.valueAsNumber !== Number(ai);
        label.textContent = ai === '' ? 'No AI suggestion' : 'AI ' + ai + '/20';
        if (!valid) {
          scoresNeeded++;
          row.dataset.scoreState = 'needed';
        } else if (edited) {
          row.dataset.scoreState = 'trainer';
        } else if (ai !== '') {
          row.dataset.scoreState = 'ai';
        } else {
          row.dataset.scoreState = 'trainer';
        }
        changed = changed || edited;
      });
      notes.required = changed || flag.checked;
      form.querySelector('[data-note-hint]').textContent = changed ? '· Explain the difference from AI' : flag.checked ? '· Describe the evidence issue' : '';
      var complete = scoresNeeded === 0;
      var total = complete ? Number(inputs.reduce(function (sum, input) { return sum + input.valueAsNumber; }, 0).toFixed(2)) : null;
      var status = rubric.querySelector('[data-rubric-total]');
      status.textContent = complete ? 'Total ' + total + '/100' : scoresNeeded + (scoresNeeded === 1 ? ' score to enter' : ' scores to enter');
      status.toggleAttribute('data-needs-scores', !complete);
      rubric.querySelector('[data-rubric-score-total]').value = complete ? total : '';
    }
    inputs.forEach(function (input) { input.addEventListener('input', updateRubricTotal); });
    flag.addEventListener('change', updateRubricTotal);
    updateRubricTotal();
  });

  // Prevent accidental duplicate mutations while the server processes a form.
  document.querySelectorAll('.trainer-mutation-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) return;
      var button = event.submitter;
      if (!button || button.disabled) return;
      // Let the browser capture the successful submitter before changing its
      // disabled state. Disabling synchronously can cancel native submission
      // in Chromium and leaves the user with a loading button but no request.
      window.setTimeout(function () {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        if (button.dataset.loadingLabel) button.textContent = button.dataset.loadingLabel;
      }, 0);
    });
  });

  // Consume incoming tab links once and remember the current tab across refreshes.
  const workspaceParams = new URLSearchParams(window.location.search);
  const requestedTab = workspaceParams.get('tab');
  const reviewId = workspaceParams.get('video_review');
  const initialTab = [requestedTab, window.history.state?.trainerTab].find(tab => Object.hasOwn(titles, tab));
  setTab(initialTab || 'dashboard');
  if (requestedTab === 'auditions' && /^\d+$/.test(reviewId || '')) {
    const trigger = document.querySelector('button.review-toggle[aria-controls="auditionReview' + reviewId + '"]');
    if (trigger) openTrainerDialog(trigger);
  }
  const retryCorrection = @json(session('trainer_correction_record'));
  if (initialTab === 'records' && retryCorrection) {
    const trigger = Array.from(document.querySelectorAll('[data-trainer-correction]'))
      .find(button => button.dataset.trainerCorrection === retryCorrection);
    if (trigger) openTrainerDialog(trigger);
  }
  const endorsementDetails = @json(session('trainer_endorsement_retry') ?? session('trainer_endorsement_result'));
  if (initialTab === 'applications' && endorsementDetails) {
    const trigger = document.querySelector('[aria-controls="memberApplicationDetails' + Number(endorsementDetails) + '"]');
    if (trigger) openTrainerDialog(trigger);
  }

</script>
</body>
</html>
