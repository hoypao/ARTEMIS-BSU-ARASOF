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
<script src="<?= APP_URL ?>/assets/js/chart.umd.min.js?v=4.5.1"></script>
<script src="<?= APP_URL ?>/assets/js/jsQR.js"></script>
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
     for every descendant — the top bar just scrolled away with the content.
     `clip` has no scrollport, so the floating bar actually sticks. */
  html, body { overflow-x: clip; }

  /* No native scrollbar anywhere on this page — not just html/body, but every
     inner scroller too: the sidebar nav, modal bodies, and the wide tables that
     scroll sideways inside their cards. Unprefixed, so it covers containers
     added later without anyone having to remember this rule.

     Scrolling itself is untouched — wheel, trackpad, touch, and keyboard all
     behave exactly as before; only the bar is painted away, with
     #scrollProgressBar left as the page-level depth cue. */
  * { scrollbar-width: none; -ms-overflow-style: none; }
  ::-webkit-scrollbar { display: none; width: 0; height: 0; }

  body { font-family: 'Inter', system-ui, sans-serif; background:#F7F5F2; }
  .adm-input:focus { border-color:#B11226; }
  h1, h2, h3, h4, h5, h6 { font-family: inherit; letter-spacing: -0.01em; }

  /* Sidebar nav — smooth hover + left accent bar on the active item */
  /* Modal pop-in — replays automatically each time an element goes from display:none to visible */
  @keyframes modalBackdropIn { from { opacity: 0; } to { opacity: 1; } }
  @keyframes modalPanelIn { from { opacity: 0; transform: translateY(16px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
  .modal-backdrop-anim { animation: modalBackdropIn 0.25s ease-out both; }
  .modal-panel-anim { animation: modalPanelIn 0.3s var(--ease-out-soft) both; }

  @media (prefers-reduced-motion: reduce) {
    .modal-backdrop-anim, .modal-panel-anim { animation: none !important; }
  }

</style>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin-workspace.css?v=<?= filemtime(public_path('assets/css/admin-workspace.css')) ?>">
<script defer src="{{ asset('assets/js/admin-student-archive.js') }}?v={{ filemtime(public_path('assets/js/admin-student-archive.js')) }}"></script>
<link rel="stylesheet" href="<?= e(APP_URL) ?>/assets/css/cultural-programs.css?v=<?= filemtime(public_path('assets/css/cultural-programs.css')) ?>">
<script src="<?= APP_URL ?>/assets/js/admin-workspace.js?v=<?= filemtime(public_path('assets/js/admin-workspace.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/application-review.css?v=<?= filemtime(public_path('assets/css/application-review.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin-overview.css?v=<?= filemtime(public_path('assets/css/admin-overview.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/audition-details.css?v=<?= filemtime(public_path('assets/css/audition-details.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/workspace-topbar.css?v=<?= filemtime(public_path('assets/css/workspace-topbar.css')) ?>">
<script src="<?= APP_URL ?>/assets/js/admin-overview.js?v=<?= filemtime(public_path('assets/js/admin-overview.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/application-review-progress.css?v=<?= filemtime(public_path('assets/css/application-review-progress.css')) ?>">
<link rel="stylesheet" href="{{ asset('assets/css/application-review-dialog.css') }}?v={{ filemtime(public_path('assets/css/application-review-dialog.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/student-records.css') }}?v={{ filemtime(public_path('assets/css/student-records.css')) }}">
<script defer src="{{ asset('assets/js/student-records.js') }}?v={{ filemtime(public_path('assets/js/student-records.js')) }}"></script>
</head>
<body class="admin-liquid" data-notification-scope="admin:<?= (int) (current_user()['user_id'] ?? 0) ?>">
<?php
  $adminDisplayName = trim(($admin['first_name'] ?? '') . ' ' . ($admin['last_name'] ?? '')) ?: 'OCA Administrator';
  $adminInitials = strtoupper(substr((string)($admin['first_name'] ?? 'O'), 0, 1) . substr((string)($admin['last_name'] ?? 'A'), 0, 1));
  $adminProfile = [
      'profileName' => $adminDisplayName,
      'profileEmail' => $admin['email'],
      'profileRole' => $adminRoleLabel,
      'profileInitials' => $adminInitials,
  ];
?>
@include('partials.loading_screen')
<div id="scrollProgressBar"></div>

<div class="min-h-screen flex bg-background">
  @include('partials.workspace_sidebar', [
    'sidebarIsTrainer' => false, 'sidebarSubtitle' => 'Culture & Arts Office',
    'sidebarSessionLabel' => 'OCA authorized session', 'sidebarLabel' => 'OCA administration modules',
    'sidebarGroups' => config('admin_workspace.groups'),
    'sidebarProfile' => ['profileId' => 'admin'] + $adminProfile,
  ])

  <!-- Main -->
  <div class="shell-main flex-1 flex flex-col min-h-screen">
    <x-workspace-topbar title="Admin Dashboard">
      <x-slot:context><span id="adminCurrentGroup">Overview</span></x-slot:context>
      <x-slot:mobileContext>OCA</x-slot:mobileContext>

      @include('partials.workspace_notifications', [
        'notifItems' => $notifItems, 'centerLabel' => 'OCA activity center',
        'liveVideoNotifications' => true,
        'scopeLabel' => 'Current module and audition alerts', 'scopeIcon' => 'filter',
      ])
      <div class="lg:hidden">
        @include('partials.role_profile_menu', ['profileId' => 'adminMobile'] + $adminProfile)
      </div>
    </x-workspace-topbar>

    <main class="admin-content-frame flex-1 p-4 sm:p-6 lg:p-8 pb-24 lg:pb-8">

      <!-- DASHBOARD -->
      @php
        $budgetSnapshot = \App\Services\StipendBudget::report($budgetYear);
        $adminSectionPaths = [
          'events' => route('admin.events.index', [], false),
          'finance' => route('admin.stipends.index', $budgetYearPath, false),
          'kpi' => route('admin.qeo.index', [], false),
        ];
      @endphp
      <div class="admin-section admin-command-center flex flex-col gap-5" data-section="dashboard">
        @include('partials.admin_dashboard_overview')
      </div>

      <!-- APPLICATIONS -->
      <div class="admin-section applications-workspace hidden flex-col gap-5" data-section="applications">
        <section class="admin-page-hero">
          <div class="admin-page-hero-copy"><span class="admin-page-hero-icon"><i data-lucide="files"></i></span><div><span class="admin-page-eyebrow">Application operations</span><h2 id="appsSectionTitle">Student Artist applications</h2><p>Review submissions, evidence, and service targets in one controlled workspace.</p></div></div>
          <div class="admin-page-hero-side"><i data-lucide="shield-check"></i><span><strong>OCA decision required</strong>System guidance supports review; authorized personnel record the outcome.</span></div>
        </section>
        <div class="applications-overview" aria-label="Application service monitoring">
          <article class="applications-metric"><span class="applications-metric-icon is-blue"><i data-lucide="inbox"></i></span><div><strong>{{ $dashboardOpenCount }}</strong><span>Open queue</span><small>Needs a decision</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon <?= $workflowOptimization['overdueCount'] > 0 ? 'is-red' : 'is-green' ?>"><i data-lucide="alarm-clock"></i></span><div><strong><?= (int) $workflowOptimization['overdueCount'] ?></strong><span>Past target</span><small>Internal monitoring</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon is-amber"><i data-lucide="timer"></i></span><div><strong><?= (int) $workflowOptimization['dueSoonCount'] ?></strong><span>Due soon</span><small>Within one day</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon is-violet"><i data-lucide="chart-line"></i></span><div><strong><?= $workflowOptimization['averageTurnaroundDays'] === null ? '&mdash;' : e($workflowOptimization['averageTurnaroundDays']) ?></strong><span>Avg. turnaround</span><small>Decided records, days</small></div></article>
        </div>

        <section class="applications-register">
          <header class="applications-register-head">
            <div><span class="admin-page-eyebrow">Application register</span><h3>Review queue</h3><p id="appsCount"><?= $statTotal ?> applications found</p></div>
            <div class="applications-register-tools">
              <label class="applications-search" for="searchInputMobile"><i data-lucide="search"></i><input id="searchInputMobile" placeholder="Search name, ID, or type..."></label>
              <button type="button" id="clearModuleBtn" class="applications-clear hidden"><i data-lucide="x"></i><span>Clear module</span></button>
              <label class="applications-filter" for="statusFilterSelect"><i data-lucide="list-filter"></i><select id="statusFilterSelect"><?php foreach (['All','Pending','Under Review','Evaluation','Incomplete','Approved','Rejected'] as $s): ?><option><?= e($s) ?></option><?php endforeach; ?></select></label>
              <button type="button" id="exportCsvBtn" class="applications-export"><i data-lucide="download"></i><span>Export</span></button>
            </div>
          </header>
          <div id="appsMobileList" class="applications-mobile-list"></div>
          <div class="applications-table-wrap">
            <table class="applications-table">
              <thead><tr><th>Application</th><th>Student Artist</th><th>Student ID</th><th>Type</th><th>Submitted</th><th>Status</th><th>Service target</th><th><span class="sr-only">Actions</span></th></tr></thead>
              <tbody id="appsTableBody"></tbody>
            </table>
          </div>
        </section>
        <details class="admin-bantog-setup"><summary><span><i data-lucide="users-round"></i>BANTOG evaluator setup</span><i data-lucide="chevron-down"></i></summary>
        <div class="modern-card bg-white rounded-2xl border border-gray-100 p-5" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
          <h3 class="font-semibold text-sm mb-1" style="color:#1a1a2e;">BANTOG Evaluator Panel</h3><p class="text-xs text-gray-600 mb-4">Manage the annual panel for endorsement. Include the required OCA, Student Affairs, student council, and external representatives.</p>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
            <div><label for="evaluatorNameInput" class="text-xs text-gray-600 block mb-1">Name</label><input id="evaluatorNameInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. Dr. Charmaine Rose I. Triviño"></div>
            <div><label for="evaluatorPositionInput" class="text-xs text-gray-600 block mb-1">Position</label><input id="evaluatorPositionInput" list="evaluatorPositionList" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. External Evaluator">
              <datalist id="evaluatorPositionList">
                <option value="Head of Culture and Arts Office">
                <option value="Director for Culture and Arts Office">
                <option value="Director for Student Affairs and Services">
                <option value="University Student Council Representative">
                <option value="External Evaluator">
              </datalist>
            </div>
            <div><label for="evaluatorYearInput" class="text-xs text-gray-600 block mb-1">Academic Year</label><input id="evaluatorYearInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. 2026-2027"></div>
          </div>
          <button type="button" id="saveEvaluatorBtn" class="modern-btn px-4 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity flex items-center justify-center gap-2" style="background:#B11226;"><i data-lucide="plus" class="w-4 h-4"></i> Add Evaluator</button>
          <div class="overflow-x-auto mt-4 border-t border-gray-100 pt-4">
            <table class="w-full text-sm">
              <thead><tr style="background:#F9FAFB;"><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Name</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Position</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Academic Year</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Action</th></tr></thead>
              <tbody id="evaluatorsTableBody"></tbody>
            </table>
          </div>
        </div>        </details>
      </div>

      <!-- AUDITION CALLS -->
      @include('partials.admin_audition_calls')

      <!-- TRAINERS -->
      <div class="admin-section trainers-workspace hidden flex-col gap-5" data-section="trainers">
        <section class="admin-page-hero">
          <div class="admin-page-hero-copy"><span class="admin-page-hero-icon"><i data-lucide="graduation-cap"></i></span><div><span class="admin-page-eyebrow">Trainer administration</span><h2>Trainer evaluation and service records</h2><p>Review qualifications, approved rates, service engagements, attendance, and honorarium claims.</p></div></div>
          <div class="trainer-hero-actions">
            <div class="admin-page-hero-side"><i data-lucide="scale"></i><span><strong>Human validation required</strong>Computed levels and amounts support review; they do not replace approval or contract authority.</span></div>
            <button type="button" id="openTrainerAccountDialog" class="admin-page-primary-action" aria-haspopup="dialog" aria-controls="trainerAccountDialog">
              <i data-lucide="user-round-plus" aria-hidden="true"></i> Add trainer
            </button>
          </div>
        </section>
        <?php
          $approvedTrainerRateCount = count(array_filter($trainerEvaluations, fn ($row) => $row['hourly_rate'] !== null));
          $activeTrainerEngagementCount = count(array_filter($trainerServiceEngagements, fn ($row) => in_array($row['status'], ['Approved','Active'], true)));
        ?>
        <section class="applications-overview trainer-overview" aria-label="Trainer administration summary">
          <article class="applications-metric"><span class="applications-metric-icon is-blue"><i data-lucide="users-round"></i></span><div><strong id="trainerAccountCount"><?= count($trainers) ?></strong><span>Trainer accounts</span><small>Available for assignment</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon is-violet"><i data-lucide="clipboard-check"></i></span><div><strong id="trainerEvaluationCount"><?= count($trainerEvaluations) ?></strong><span>Evaluations</span><small>Recorded qualification reviews</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon is-green"><i data-lucide="badge-check"></i></span><div><strong id="trainerApprovedRateCount"><?= $approvedTrainerRateCount ?></strong><span>Approved rates</span><small>Ready for hour-based claims</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon is-amber"><i data-lucide="briefcase-business"></i></span><div><strong><?= $activeTrainerEngagementCount ?></strong><span>Active services</span><small>Approved or active engagements</small></div></article>
        </section>
        <dialog id="trainerAccountDialog" class="rpag-add-dialog trainer-account-dialog" aria-labelledby="trainerAccountTitle">
          <header class="rpag-add-dialog-header">
            <div class="rpag-add-dialog-title">
              <span class="rpag-add-dialog-icon"><i data-lucide="user-round-plus" aria-hidden="true"></i></span>
              <div><h3 id="trainerAccountTitle">Add trainer</h3><p>Create a sign-in for the trainer dashboard.</p></div>
            </div>
            <button type="button" class="rpag-add-close" data-trainer-account-close aria-label="Close Add trainer"><i data-lucide="x" aria-hidden="true"></i></button>
          </header>
          <form id="trainerAccountForm" method="post" action="{{ route('admin.trainer-accounts') }}">
            @csrf
            <div class="rpag-add-dialog-body">
              <div class="trainer-account-fields">
                <label>First name<input name="first_name" autocomplete="section-trainer given-name" required maxlength="100" autofocus></label>
                <label>Last name<input name="last_name" autocomplete="section-trainer family-name" required maxlength="100"></label>
                <label class="trainer-account-wide">Trainer email<input name="email" type="email" autocomplete="off" required maxlength="150"></label>
                <label class="trainer-account-wide">Initial password<input name="password" type="password" autocomplete="section-trainer new-password" required minlength="12" maxlength="72" aria-describedby="trainerAccountPasswordHint"><small id="trainerAccountPasswordHint">Use at least 12 characters.</small></label>
              </div>
              <p id="trainerAccountFeedback" class="rpag-add-feedback" role="alert" hidden></p>
            </div>
            <footer class="rpag-add-dialog-footer">
              <button type="button" class="rpag-add-secondary" data-trainer-account-close>Cancel</button>
              <button type="submit" class="rpag-add-primary"><span>Create trainer account</span></button>
            </footer>
          </form>
        </dialog>
        <div class="trainer-admin-grid">
          <div class="modern-card trainer-admin-card">
            <header class="trainer-admin-card-head"><span><i data-lucide="clipboard-pen-line"></i></span><div><small>Qualification</small><h3 id="trainerEvaluationHeading" tabindex="-1">New evaluation</h3><p>The rubric score determines the recommended level.</p></div></header>
            <div class="flex flex-col gap-3">
              <div id="trainerAccountSelection"><label for="trainerAccountInput" class="text-xs text-gray-600 block mb-1">Trainer Account</label><select id="trainerAccountInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"><option value="">Select an active trainer&hellip;</option><?php foreach ($trainers as $trainerOption): ?><option value="<?= (int) $trainerOption['user_id'] ?>"><?= e($trainerOption['first_name'] . ' ' . $trainerOption['last_name']) ?></option><?php endforeach; ?></select><p class="text-[10px] text-gray-500 mt-1">Linking the account makes this evaluation visible on the trainer's dashboard.</p></div>
              <p id="trainerEvaluationName" class="hidden text-sm font-semibold text-gray-800"></p>
              <div>
                <label for="trainerDisciplineInput" class="text-xs text-gray-600 block mb-1">Discipline</label>
                <input id="trainerDisciplineInput" maxlength="150" list="trainerDisciplineList" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. Folkloric Dance (Diwayanis Dance Theater)">
                <datalist id="trainerDisciplineList"><?php foreach ($talentCategoriesList as $c): ?><option value="<?= e($c['name']) ?>"><?php endforeach; ?></datalist>
              </div>
              <?php foreach (ARTEMIS_TRAINER_RUBRIC_CRITERIA as $key => $label): ?>
              <div>
                <div class="flex items-center justify-between mb-1"><label for="trainerScore_<?= e($key) ?>" class="text-xs text-gray-500"><?= e($label) ?></label><span class="text-xs font-semibold" style="color:#B11226;" id="trainerScoreVal_<?= e($key) ?>">3</span></div>
                <input type="range" min="1" max="5" value="3" id="trainerScore_<?= e($key) ?>" class="trainer-score-slider w-full" data-key="<?= e($key) ?>">
              </div>
              <?php endforeach; ?>
              <div class="flex flex-wrap items-center gap-3">
                <button type="button" id="evaluateTrainerBtn" class="modern-btn px-4 py-2.5 rounded-xl text-sm font-semibold text-white disabled:opacity-60 flex items-center gap-2" style="background:#B11226;"><i data-lucide="save" class="w-4 h-4" aria-hidden="true"></i><span>Save evaluation</span></button>
                <button type="button" id="cancelTrainerEvaluationEdit" class="hidden px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold">Cancel edit</button>
              </div>
              <div id="trainerResultBox" role="status" class="hidden bg-red-50 border border-red-100 rounded-xl p-3 text-xs" style="color:#7a0d1a;"></div>
            </div>
          </div>

          <div class="modern-card trainer-admin-card trainer-reference-card">
            <header class="trainer-admin-card-head"><span><i data-lucide="scale"></i></span><div><small>Reference</small><h3>Qualification levels</h3><p>Trainer qualification guide</p></div></header>
            <div class="flex flex-col gap-2 text-xs">
              <?php foreach (ARTEMIS_TRAINER_LEVELS as $name => $level): ?>
              <div class="border border-gray-100 rounded-xl p-3">
                <div class="flex items-center justify-between"><span class="font-semibold" style="color:#1a1a2e;"><?= e($name) ?></span><span class="text-gray-600">SG <?= (int) $level['salary_grade'] ?> &middot; Score <?= (int) $level['min_score'] ?>&ndash;<?= (int) $level['max_score'] ?></span></div>
                <p class="text-gray-500 mt-1"><?= e($level['education']) ?> &middot; <?= e($level['experience']) ?></p>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="modern-card trainer-section-card">
          <header class="trainer-section-head"><div><span class="admin-page-eyebrow">Trainer register</span><h3>Evaluation history &amp; approved rates</h3><p>Record the approved hourly rate used for verified service claims.</p></div><i data-lucide="badge-dollar-sign"></i></header>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead><tr style="background:#F9FAFB;"><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Trainer</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Discipline</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Score</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Level</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Approved Rate</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Action</th></tr></thead>
              <tbody id="trainerEvalTableBody"></tbody>
            </table>
          </div>
        </div>

        <div class="modern-card trainer-section-card trainer-section-padded">
          <header class="trainer-section-head"><div><span class="admin-page-eyebrow">Service records</span><h3>Contracts &amp; service compliance</h3><p>Record authority, schedule, training plan, attendance evidence, and performance review.</p></div><i data-lucide="file-signature"></i></header>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label for="engTrainerInput" class="text-xs text-gray-600 block mb-1">Trainer</label><select id="engTrainerInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><option value="">Select&hellip;</option><?php foreach ($trainers as $trainer): ?><option value="<?= (int) $trainer['user_id'] ?>"><?= e($trainer['first_name'].' '.$trainer['last_name']) ?></option><?php endforeach; ?></select></div>
            <div><label for="engContractInput" class="text-xs text-gray-600 block mb-1">Contract Reference</label><input id="engContractInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div><label for="engApprovalInput" class="text-xs text-gray-600 block mb-1">Approval Reference</label><input id="engApprovalInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div><label for="engStatusInput" class="text-xs text-gray-600 block mb-1">Status</label><select id="engStatusInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><option>For Approval</option><option>Approved</option><option>Active</option><option>Completed</option><option>Terminated</option></select></div>
            <div><label for="engModeInput" class="text-xs text-gray-600 block mb-1">Service Mode</label><input id="engModeInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm" placeholder="Contract of Service"></div>
            <div><label for="engPlaceInput" class="text-xs text-gray-600 block mb-1">Service Place</label><input id="engPlaceInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div><label for="engStartInput" class="text-xs text-gray-600 block mb-1">Start Date</label><input type="date" id="engStartInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div><label for="engEndInput" class="text-xs text-gray-600 block mb-1">End Date</label><input type="date" id="engEndInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div class="sm:col-span-2"><label for="engPlanInput" class="text-xs text-gray-600 block mb-1">Training Plan</label><textarea id="engPlanInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></textarea></div>
            <div><label for="engConsentInput" class="text-xs text-gray-600 block mb-1">External Consent Ref.</label><input id="engConsentInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div><label for="engDtrInput" class="text-xs text-gray-600 block mb-1">DTR / IAWAAR Ref.</label><input id="engDtrInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div><label for="engReviewInput" class="text-xs text-gray-600 block mb-1">Performance Review Ref.</label><input id="engReviewInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div><label for="engTerminationInput" class="text-xs text-gray-600 block mb-1">Termination Basis</label><input id="engTerminationInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
          </div>
          <button type="button" id="saveTrainerEngagementBtn" class="modern-btn mt-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-white" style="background:#B11226;">Record Engagement</button>
          <div class="overflow-x-auto mt-5"><table class="w-full text-sm"><thead><tr class="bg-gray-50"><th class="text-left px-3 py-2 text-xs text-gray-500">Trainer</th><th class="text-left px-3 py-2 text-xs text-gray-500">Contract / Period</th><th class="text-left px-3 py-2 text-xs text-gray-500">Mode / Place</th><th class="text-left px-3 py-2 text-xs text-gray-500">Status</th><th class="text-left px-3 py-2 text-xs text-gray-500">Evidence</th></tr></thead><tbody><?php if (!$trainerServiceEngagements): ?><tr><td colspan="5" class="px-3 py-5 text-center text-xs text-gray-500">No trainer service engagements recorded.</td></tr><?php else: ?><?php foreach ($trainerServiceEngagements as $engagement): ?><tr id="trainer-engagement-<?= (int) $engagement['engagement_id'] ?>" class="border-t border-gray-100"><td class="px-3 py-2 text-xs font-semibold"><?= e($engagement['trainer_name']) ?></td><td class="px-3 py-2 text-xs text-gray-600"><?= e($engagement['contract_reference']) ?><span class="block text-gray-400"><?= e(format_date($engagement['start_date'],'M j, Y')) ?> &ndash; <?= e(format_date($engagement['end_date'],'M j, Y')) ?></span></td><td class="px-3 py-2 text-xs text-gray-600"><?= e($engagement['service_mode']) ?><span class="block text-gray-400"><?= e($engagement['service_place']) ?></span></td><td class="px-3 py-2 text-xs text-gray-600"><?= e($engagement['status']) ?></td><td class="px-3 py-2 text-xs text-gray-600">Approval: <?= e($engagement['approval_reference']) ?><span class="block text-gray-400">DTR: <?= e($engagement['dtr_iawaar_reference'] ?: 'Pending') ?> &middot; Review: <?= e($engagement['performance_review_reference'] ?: 'Pending') ?></span></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></div>
        </div>

        @include('partials.admin_trainer_payment_records')

        <div class="modern-card trainer-section-card trainer-section-padded">
          <header class="trainer-section-head"><div><span class="admin-page-eyebrow">Other honoraria</span><h3>Resource persons, facilitators &amp; judges</h3><p>Record one-time honoraria separately from regular trainer contracts.</p></div><i data-lucide="hand-coins"></i></header>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
            <div><label for="honorariumNameInput" class="text-xs text-gray-600 block mb-1">Name</label><input id="honorariumNameInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. Maria Santos"></div>
            <div>
              <label for="honorariumRoleInput" class="text-xs text-gray-600 block mb-1">Role</label>
              <select id="honorariumRoleInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <option value="Resource Person">Resource Person</option>
                <option value="Facilitator">Facilitator</option>
                <option value="Judge">Judge</option>
              </select>
            </div>
            <div><label for="honorariumActivityInput" class="text-xs text-gray-600 block mb-1">Activity</label><input id="honorariumActivityInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. BANTOG Awards Night"></div>
            <div><label for="honorariumDateInput" class="text-xs text-gray-600 block mb-1">Activity Date</label><input type="date" id="honorariumDateInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="honorariumAmountInput" class="text-xs text-gray-600 block mb-1">Amount (Php)</label><input type="number" step="0.01" min="0" id="honorariumAmountInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. 2000"></div>
          </div>
          <button type="button" id="saveHonorariumBtn" class="modern-btn px-4 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity flex items-center justify-center gap-2" style="background:#B11226;"><i data-lucide="plus" class="w-4 h-4"></i> Add Honorarium Record</button>
          <div class="overflow-x-auto mt-4 border-t border-gray-100 pt-4">
            <table class="w-full text-sm">
              <thead><tr style="background:#F9FAFB;"><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Name</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Role</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Activity</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Date</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Amount</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Action</th></tr></thead>
              <tbody id="honorariaTableBody"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- STUDENT STIPENDS -->
      <div class="admin-section hidden flex-col gap-5" data-section="training">
        @php $trainingData = \App\Services\TrainingAttendance::workspace(); @endphp
        @include('partials.training_report', $trainingData)
      </div>
      <div class="admin-section finance-workspace hidden flex-col gap-5" data-section="finance">
        @include('partials.admin_finance_policy')
      </div>

      <!-- TALENT MATCH -->
      <div class="admin-section talent-match-workspace hidden flex-col gap-5" data-section="talent">
        <section class="admin-page-hero rpag-workspace-hero" aria-labelledby="rpagRosterTitle">
          <div class="admin-page-hero-copy">
            <span class="admin-page-hero-icon"><i data-lucide="users-round" aria-hidden="true"></i></span>
            <div>
              <span class="admin-page-eyebrow">RPAG Members &amp; Talent</span>
              <h2 id="rpagRosterTitle">Member roster</h2>
              <p>Review onboarding and manage RPAG membership.</p>
            </div>
          </div>
          <button type="button" id="openRpagAddMember" class="rpag-add-primary" aria-haspopup="dialog"><i data-lucide="user-round-plus" aria-hidden="true"></i>Add member</button>
        </section>

        <section class="talent-match-overview" aria-label="RPAG member summary">
          <div><span class="talent-overview-icon is-active"><i data-lucide="user-check"></i></span><p><strong id="talentActiveCount">0</strong><span>Active members</span></p></div>
          <div><span class="talent-overview-icon is-profile"><i data-lucide="badge-check"></i></span><p><strong id="talentEstablishedCount">0</strong><span>Established members</span></p></div>
          <div><span class="talent-overview-icon is-review"><i data-lucide="file-warning"></i></span><p><strong id="talentVerificationCount">0</strong><span>Need verification</span></p></div>
          <div><span class="talent-overview-icon is-discipline"><i data-lucide="shapes"></i></span><p><strong id="talentDisciplineCount">0</strong><span>Discipline matches</span></p></div>
        </section>

        <div id="rpagOnboardingQueue">@include('partials.admin_rpag_onboarding_queue')</div>
        @include('partials.admin_rpag_onboarding')

        <div class="talent-match-toolbar">
          <div class="talent-mode-switch" role="tablist" aria-label="RPAG talent workspace view">
            <button type="button" id="talentMemberMode" class="is-active" role="tab" aria-label="Member records" aria-selected="true" data-talent-mode="members"><i data-lucide="users-round" aria-hidden="true"></i><span>Members</span></button>
            <button type="button" id="talentFitMode" role="tab" aria-label="Talent recommendations" aria-selected="false" data-talent-mode="fit"><i data-lucide="sparkles" aria-hidden="true"></i><span>Talent fit</span></button>
          </div>
          <div class="talent-match-search"><i data-lucide="search" aria-hidden="true"></i><label class="sr-only" for="talentMatchSearch">Search RPAG members</label><input id="talentMatchSearch" type="search" placeholder="Search name, ID, or group&hellip;"></div>
          <label class="talent-match-filter"><span class="sr-only">Membership</span><select id="talentMatchStatus" aria-label="Filter by membership"><option value="Active" selected>Active members</option><option value="All">All members</option><option value="Inactive">Inactive members</option></select></label>
          <span class="talent-match-result-count" id="talentMatchResultCount" role="status">0 profiles</span>
          <p id="talentModeDescription" class="talent-mode-description hidden">OCA reviews the suggested disciplines and confirms placement.</p>
        </div>

        <div id="talentMatchList" class="talent-match-grid"></div>
        <dialog id="rpagAddMemberDialog" class="rpag-add-dialog" aria-labelledby="rpagAddMemberTitle">
          <header class="rpag-add-dialog-header">
            <div class="rpag-add-dialog-title">
              <span class="rpag-add-dialog-icon"><i data-lucide="user-round-plus" aria-hidden="true"></i></span>
              <div><h3 id="rpagAddMemberTitle">Add RPAG member</h3><p>Select a student to see their RPAG status.</p></div>
            </div>
            <button type="button" class="rpag-add-close" data-rpag-add-close aria-label="Close Add RPAG member"><i data-lucide="x" aria-hidden="true"></i></button>
          </header>
          <form id="rpagAddMemberForm" method="post" action="{{ route('admin.rpag-members.store', [], false) }}">
            @csrf
            <div class="rpag-add-dialog-body">
              <div class="rpag-add-lookup">
                <div class="rpag-form-grid">
                  <label for="rpagStudentSearch">
                    <span>Student name or number</span>
                    <input id="rpagStudentSearch" type="search" maxlength="60" autocomplete="off" autofocus role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="rpagStudentOptions" placeholder="Search students">
                  </label>
                </div>
                <input type="hidden" name="student_number">
                <div id="rpagStudentMatches" class="rpag-student-matches" hidden>
                  <ul id="rpagStudentOptions" role="listbox" aria-label="Matching students"></ul>
                  <p id="rpagStudentEmpty" hidden></p>
                </div>
                <p id="rpagStudentSearchStatus" class="sr-only" role="status"></p>
              </div>
              <section id="rpagAddRecommendation" class="rpag-add-recommendation" aria-labelledby="rpagAddRecommendationTitle">
                <span class="rpag-add-recommendation-icon"><i data-lucide="sparkles" aria-hidden="true"></i></span>
                <div>
                  <h4 id="rpagAddRecommendationTitle">RPAG recommendation</h4>
                  <div aria-live="polite">
                    <p id="rpagRecommendationStudent" class="rpag-add-student" hidden></p>
                    <p id="rpagRecommendationHeading" class="rpag-add-result" hidden></p>
                    <p id="rpagRecommendationDescription">Choose a matching student to check their audition and membership records.</p>
                    <ul id="rpagRecommendationEvidence" hidden></ul>
                  </div>
                  <a id="rpagRecommendationAction" hidden></a>
                </div>
              </section>
              <details id="rpagExistingMembership" class="rpag-add-fields" hidden>
                <summary>Record an existing membership</summary>
                <p>Use the issued CE-OCA-01 certificate or official OCA registry reference.</p>
                <fieldset disabled>
                  <div class="rpag-form-grid">
                    <label class="rpag-form-wide"><span>RPAG group</span><input name="troupe_name" required maxlength="150"></label>
                    <label><span>Certification / registry reference</span><input name="membership_certificate_reference" required maxlength="150"></label>
                    <label><span>Membership verified date</span><input name="membership_verified_at" type="date" required max="{{ now()->toDateString() }}"></label>
                  </div>
                </fieldset>
              </details>
              <p id="rpagAddFeedback" class="rpag-add-feedback" role="status" hidden></p>
            </div>
            <footer class="rpag-add-dialog-footer">
              <button type="button" class="rpag-add-secondary" data-rpag-add-close>Close</button>
              <button type="submit" class="rpag-add-primary" hidden disabled><i data-lucide="save" aria-hidden="true"></i>Save member</button>
            </footer>
          </form>
        </dialog>
      </div>

      <!-- COMPLIANCE -->
      <div class="admin-section compliance-workspace hidden flex-col gap-5" data-section="compliance">
        <section class="compliance-hero admin-page-hero">
          <div class="compliance-hero-copy admin-page-hero-copy">
            <span class="compliance-hero-icon admin-page-hero-icon"><i data-lucide="shield-check"></i></span>
            <div>
              <span class="compliance-eyebrow admin-page-eyebrow">Compliance</span>
              <h2>Faculty Non-Compliance</h2>
              <p>OCA reviews evidence and records the outcome of each case.</p>
            </div>
          </div>
          <div class="compliance-policy-note admin-page-hero-side">
            <i data-lucide="scale"></i>
            <div><strong>Human review required</strong><span>Flags guide the review. OCA records the decision.</span></div>
          </div>
        </section>
        <section class="compliance-overview" aria-label="Compliance case summary">
          <div><span class="compliance-overview-icon is-total"><i data-lucide="files"></i></span><p><strong id="complianceTotalCount">0</strong><span>Total cases</span></p></div>
          <div><span class="compliance-overview-icon is-oca"><i data-lucide="clipboard-list"></i></span><p><strong id="complianceOcaCount">0</strong><span>For OCA review</span></p></div>
          <div><span class="compliance-overview-icon is-dean"><i data-lucide="building-2"></i></span><p><strong id="complianceDecisionCount">0</strong><span>For OCA decision</span></p></div>
          <div><span class="compliance-overview-icon is-closed"><i data-lucide="circle-check-big"></i></span><p><strong id="complianceClosedCount">0</strong><span>Terminal outcomes</span></p></div>
        </section>

        <div class="compliance-layout">
          <section class="compliance-case-directory" aria-labelledby="complianceQueueTitle">
            <div class="compliance-section-heading">
              <div><span class="compliance-section-kicker">Operational queue</span><h3 id="complianceQueueTitle">Complaint records</h3><p>Review submitted cases and record the OCA outcome.</p></div>
              <span id="complianceResultCount" class="compliance-result-count" aria-live="polite">0 cases</span>
            </div>
            <div class="compliance-toolbar">
              <label class="compliance-search"><i data-lucide="search"></i><span class="sr-only">Search complaint records</span><input id="complianceSearch" type="search" placeholder="Search faculty, complainant, college, or case ID&hellip;"></label>
              <div id="complianceFilters" class="compliance-filters" role="group" aria-label="Filter complaint records">
                <button type="button" class="is-active" data-filter="all" aria-pressed="true">All</button>
                <button type="button" data-filter="oca" aria-pressed="false">OCA queue</button>
                <button type="button" data-filter="decision" aria-pressed="false">For OCA decision</button>
                <button type="button" data-filter="closed" aria-pressed="false">Closed</button>
              </div>
            </div>
            <div id="complaintsCaseList" class="compliance-case-list"></div>
          </section>

          <aside class="compliance-intake-card" aria-labelledby="complaintIntakeTitle">
            <div class="compliance-intake-heading">
              <span class="compliance-intake-icon"><i data-lucide="file-plus-2"></i></span>
              <div><span>OCA intake</span><h3 id="complaintIntakeTitle">Log a complaint</h3><p>Creates a private working record in <strong>Submitted</strong> status.</p></div>
            </div>
            <div class="compliance-intake-form">
              <div class="compliance-form-section">
                <div class="compliance-form-label"><span>01</span><div><strong>Reporting party</strong><small>Identify the RPAG member and group.</small></div></div>
                <label for="complaintComplainantInput">RPAG Member / Complainant <em>Required</em></label>
                <input id="complaintComplainantInput" class="adm-input modern-input" placeholder="Full name of the complainant" maxlength="150" required>
                <label for="complaintGroupInput">RPAG Group <small>Optional</small></label>
                <input id="complaintGroupInput" list="complaintGroupList" class="adm-input modern-input" placeholder="Select or enter an RPAG group" maxlength="150"><datalist id="complaintGroupList"><?php foreach ($talentCategoriesList as $c): ?><option value="<?= e($c['name']) ?>"><?php endforeach; ?></datalist>
              </div>
              <div class="compliance-form-section">
                <div class="compliance-form-label"><span>02</span><div><strong>Faculty and college</strong><small>Record the college responsible for the case.</small></div></div>
                <label for="complaintFacultyInput">Faculty Name <em>Required</em></label>
                <input id="complaintFacultyInput" class="adm-input modern-input" placeholder="Faculty member's full name" maxlength="150" required>
                <label for="complaintCollegeInput">Faculty college <em>Required</em></label>
                <input id="complaintCollegeInput" class="adm-input modern-input" list="complaintCollegeOptions" maxlength="150" required>
                <datalist id="complaintCollegeOptions">
                  @foreach ($complaintColleges as $college)
                    <option value="{{ $college }}">
                  @endforeach
                </datalist>
              </div>
              <div class="compliance-form-section">
                <div class="compliance-form-label"><span>03</span><div><strong>Incident record</strong><small>State facts and reference available evidence.</small></div></div>
                <label for="complaintDescriptionInput">What happened? <em>Required</em></label>
                <textarea id="complaintDescriptionInput" rows="4" class="adm-input modern-input" placeholder="State the observed incident, when it happened, and the academic-support duty involved&hellip;" required></textarea>
                <label for="complaintEvidenceInput">Evidence / Document References <small>Optional</small></label>
                <textarea id="complaintEvidenceInput" rows="3" class="adm-input modern-input" placeholder="Filenames, links, control numbers, or physical record references"></textarea>
                <label for="complaintWitnessInput">Witness Statements <small>Optional</small></label>
                <textarea id="complaintWitnessInput" rows="3" class="adm-input modern-input" placeholder="Witness names and summary of statements"></textarea>
              </div>
            </div>
            <div class="compliance-intake-footer">
              <button type="button" id="logComplaintBtn" class="compliance-primary-btn"><i data-lucide="file-check-2"></i><span>Save complaint record</span></button>
              <div id="complaintResultBox" class="hidden compliance-result-box" role="status" aria-live="polite"></div>
            </div>
          </aside>
        </div>
      </div>

      <!-- QEO KPI TRACKER -->
      <?php
        $qeoMetrics = array_values($qeoKpis['metrics']);
        $qeoOnTrackCount = count(array_filter($qeoMetrics, fn ($metric) => str_starts_with($metric['status'], 'On/')))
            + count(array_filter($qeoMetrics, fn ($metric) => $metric['status'] === 'On Target'));
        $qeoAwaitingCount = count(array_filter($qeoMetrics, fn ($metric) => $metric['status'] === 'Awaiting Evidence'));
        $qeoAttentionCount = count($qeoMetrics) - $qeoOnTrackCount - $qeoAwaitingCount;
        $qeoSources = [
          1 => ['Student Stipends', 'Distinct students with a documented stipend release dated in the reporting period', 'wallet-cards', 'finance'],
          2 => ['Benefit records', 'Granted PATHFit exemption records', 'badge-check'],
          3 => ['Benefit records', 'Distinct recipients with a BANTOG grant recorded in ARTEMIS', 'award', 'applications'],
          4 => ['Procurement register', 'Delivered quantity with acceptance reference divided by requested quantity with a PPMP reference', 'package-check', 'equipment'],
          5 => ['Service records', 'Distinct approved, active, or completed trainers and resource persons', 'users-round', 'trainers'],
          6 => ['Event register', 'Completed events classified as competitions', 'trophy', 'events'],
          7 => ['Event register', 'Completed events classified as seminars or workshops', 'presentation', 'events'],
          8 => ['Event register', 'Completed events classified as conferences', 'calendar-check-2', 'events'],
          9 => ['Evidence register', 'Winning categories divided by total categories joined', 'medal'],
          10 => ['Evidence register', 'Delegates without accident divided by total delegates', 'shield-check'],
          11 => ['Evidence register', 'Respondents rating satisfactory or higher divided by total valid respondents', 'smile-plus'],
          12 => ['Evidence register', 'Count of validated customer complaints', 'message-square-warning'],
          13 => ['Evidence register', 'Count of confirmed data-privacy breaches', 'shield-alert'],
        ];
        $qeoMetricByObjective = [];
        foreach ($qeoMetrics as $metric) $qeoMetricByObjective[(int) $metric['objective']] = $metric;
      ?>
      <div class="admin-section analytics-suite qeo-workspace hidden flex-col gap-5" data-section="kpi">
        <section class="qeo-hero admin-page-hero">
          <div class="qeo-hero-copy admin-page-hero-copy"><span class="qeo-hero-icon admin-page-hero-icon"><i data-lucide="chart-no-axes-combined"></i></span><div><span class="qeo-eyebrow admin-page-eyebrow">QEO KPI</span><h2>Quality Objective Monitoring</h2><p>Track all 13 OCA objectives using traceable records and evidence for <?= (int) $qeoKpis['year'] ?>.</p></div></div>
          <div class="qeo-assurance admin-page-hero-side"><i data-lucide="calendar-days"></i><div><strong>As of <?= e(format_date($qeoKpis['as_of'], 'M j, Y')) ?></strong><span><?= (int) $qeoKpis['year'] === 2026 ? 'BatStateU-QEO-OCA-03 · Revision 05' : 'Current reporting year' ?></span></div></div>
        </section>

        <section class="qeo-overview" aria-label="QEO performance summary">
          <div><span class="qeo-overview-icon is-total"><i data-lucide="list-checks"></i></span><p><strong>13</strong><span>Quality objectives</span></p></div>
          <div><span class="qeo-overview-icon is-good"><i data-lucide="circle-check-big"></i></span><p><strong><?= $qeoOnTrackCount ?></strong><span>On target / pace</span></p></div>
          <div><span class="qeo-overview-icon is-attention"><i data-lucide="triangle-alert"></i></span><p><strong><?= $qeoAttentionCount ?></strong><span>Needs attention</span></p></div>
          <div><span class="qeo-overview-icon is-evidence"><i data-lucide="file-question"></i></span><p><strong><?= $qeoAwaitingCount ?></strong><span>Awaiting evidence</span></p></div>
          <div><span class="qeo-overview-icon is-year"><i data-lucide="calendar-days"></i></span><p><strong><?= e($qeoKpis['paceFraction']) ?>%</strong><span>Year elapsed</span></p></div>
        </section>

        @include('partials.stipend_snapshot', $budgetSnapshot['year'] === (int) $qeoKpis['year']
            ? $budgetSnapshot
            : \App\Services\StipendBudget::report((int) $qeoKpis['year']))

        <section class="qeo-metric-section" aria-labelledby="qeoObjectivesTitle">
          <div class="qeo-section-heading"><div><h3 id="qeoObjectivesTitle">Quality objective scorecard</h3><p>Review actuals, targets, and the documents needed to verify each result.</p></div><div class="qeo-scorecard-actions"><span id="qeoMetricResultCount" class="qeo-result-count" role="status">13 objectives</span><a class="qeo-primary-btn" href="{{ route('admin.reports.export', ['type' => 'qeo']) }}"><i data-lucide="download" aria-hidden="true"></i>Export CSV</a></div></div>
          <div class="qeo-toolbar">
            <label class="qeo-search"><i data-lucide="search"></i><span class="sr-only">Search quality objectives</span><input type="search" id="qeoMetricSearch" placeholder="Search objective, source, or status&hellip;"></label>
            <div id="qeoMetricFilters" class="qeo-filters" role="group" aria-label="Filter quality objectives">
              <button type="button" class="is-active" data-filter="all" aria-pressed="true">All 13</button>
              <button type="button" data-filter="system" aria-pressed="false">System-derived</button>
              <button type="button" data-filter="evidence" aria-pressed="false">Evidence-backed</button>
              <button type="button" data-filter="awaiting" aria-pressed="false">Awaiting evidence</button>
              <button type="button" data-filter="attention" aria-pressed="false">Needs attention</button>
            </div>
          </div>
          <div id="qeoMetricGrid" class="qeo-metric-grid">
            <?php foreach ($qeoMetrics as $m):
              $objective = (int) $m['objective'];
              $source = $qeoSources[$objective];
              $sourceType = $objective <= 8 ? 'system' : 'evidence';
              $isAwaiting = $m['status'] === 'Awaiting Evidence';
              $isCritical = in_array($m['status'], ['Behind Pace', 'Behind Target', 'Action Required'], true);
              $isWarning = $m['status'] === 'Slightly Behind';
              $statusTone = $isAwaiting ? 'is-awaiting' : ($isCritical ? 'is-critical' : ($isWarning ? 'is-warning' : 'is-good'));
              $filterStatus = $isAwaiting ? 'awaiting' : (($isCritical || $isWarning) ? 'attention' : 'good');
              $actualNumber = $m['hasEvidence'] ? rtrim(rtrim(number_format((float) $m['actual'], 2, '.', ''), '0'), '.') : null;
              $actualDisplay = !$m['hasEvidence'] ? '&mdash;' : ($m['mode'] === 'evidence_zero' ? e($actualNumber) : e($actualNumber . $m['unit']));
              $targetDisplay = $m['mode'] === 'evidence_zero' ? 'Zero-incident target' : ($m['target'] . $m['unit'] . ' target');
              $progress = min(100, max(0, (float) $m['pctOfTarget']));
            ?>
            <article class="qeo-metric-card" data-qeo-card data-source="<?= $sourceType ?>" data-status="<?= $filterStatus ?>" data-search="<?= e(strtolower('Objective ' . $objective . ' ' . $m['label'] . ' ' . $m['status'] . ' ' . $source[0] . ' ' . $m['monitoring_frequency'] . ' ' . $m['verification_documents'])) ?>">
              <header><div class="qeo-objective-identity"><span class="qeo-objective-icon"><i data-lucide="<?= e($source[2]) ?>"></i></span><div><span>Objective <?= $objective ?></span><h4><?= e($m['label']) ?></h4></div></div><span class="qeo-status <?= $statusTone ?>"><?= e($m['status']) ?></span></header>
              <div class="qeo-metric-main">
                <div class="qeo-progress-ring" style="--qeo-progress:<?= $progress ?>"><div><strong><?= $actualDisplay ?></strong><span><?= $m['mode'] === 'evidence_zero' ? 'incidents' : 'actual' ?></span></div></div>
                <div class="qeo-target-copy"><span><?= e($targetDisplay) ?></span><strong><?= e($m['citation']) ?></strong>
                  <?php if ($m['covered_months'] !== null): ?>
                    <p><?= (int) $m['covered_months'] ?> of <?= (int) $m['closed_months'] ?> completed months documented</p>
                  <?php elseif (!$m['hasEvidence']): ?>
                    <p>No source record for this reporting period.</p>
                  <?php elseif ($m['mode'] === 'count' && $m['actual'] < $m['target']): ?>
                    <p>Estimated pace <?= e($m['expectedByNow']) ?></p>
                  <?php endif; ?>
                </div>
              </div>
              <footer>
                <span><?= $sourceType === 'system' ? 'System-derived' : 'Evidence-backed' ?></span>
                <button type="button" class="qeo-card-action" data-qeo-details aria-haspopup="dialog" aria-controls="qeoMeasurementDialog">
                  Measurement and evidence <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                </button>
              </footer>
              <template>
                <header class="qeo-dialog-header">
                  <div>
                    <p>Objective <?= $objective ?> &middot; <?= e($m['monitoring_frequency']) ?></p>
                    <h3 id="qeoMeasurementTitle"><?= e($m['label']) ?></h3>
                  </div>
                  <button type="button" class="qeo-dialog-close" data-qeo-close aria-label="Close measurement details" autofocus><i data-lucide="x" aria-hidden="true"></i></button>
                </header>
                <div class="qeo-dialog-body">
                  <div class="qeo-dialog-result">
                    <div><strong><?= $actualDisplay ?></strong><span>Actual &middot; <?= e($targetDisplay) ?></span></div>
                    <span class="qeo-status <?= $statusTone ?>"><?= e($m['status']) ?></span>
                  </div>
                  <section>
                    <h4>How it is measured</h4>
                    <p><strong><?= e($source[0]) ?></strong> &middot; <?= e($source[1]) ?></p>
                  </section>
                  <section>
                    <h4>Documents to verify</h4>
                    <p><strong><?= e($m['verification_documents']) ?></strong></p>
                    <p><?= e($m['verification_note']) ?></p>
                    <?php if ($m['missing_months']): ?>
                      <p class="qeo-document-gap"><strong>Months awaiting evidence</strong> <?= e(implode(', ', $m['missing_months'])) ?> <?= (int) $qeoKpis['year'] ?></p>
                    <?php endif; ?>
                  </section>
                </div>
                <footer class="qeo-dialog-footer">
                  <p><?= e($m['target_source']) ?></p>
                  <?php if ($sourceType === 'evidence'): ?>
                    <button type="button" class="qeo-primary-btn" data-qeo-evidence-objective="<?= $objective ?>">Record evidence <i data-lucide="arrow-down" aria-hidden="true"></i></button>
                  <?php elseif (isset($source[3])): ?>
                    <button type="button" class="qeo-primary-btn" data-section-link="<?= e($source[3]) ?>" <?= $objective === 4 ? 'data-qeo-procurement' : '' ?>>Open <?= e($source[0]) ?> <i data-lucide="arrow-up-right" aria-hidden="true"></i></button>
                  <?php endif; ?>
                </footer>
              </template>
            </article>
            <?php endforeach; ?>
          </div>
          <div id="qeoMetricEmpty" class="qeo-empty hidden"><i data-lucide="search-x"></i><strong>No matching objectives</strong><p>Try another keyword or scorecard filter.</p></div>
          <dialog id="qeoMeasurementDialog" class="qeo-measurement-dialog" aria-labelledby="qeoMeasurementTitle"></dialog>
        </section>

        <section class="qeo-evidence-workspace" aria-labelledby="qeoEvidenceTitle">
          <div class="qeo-evidence-form-card">
            <div class="qeo-panel-heading"><span><i data-lucide="file-plus-2"></i></span><div><small>Objectives 9&ndash;13</small><h3 id="qeoEvidenceTitle">Record accountable evidence</h3><p>Use dated source references for measurements ARTEMIS cannot derive safely.</p></div></div>
            <div id="qeoEvidenceHint" class="qeo-evidence-hint"><i data-lucide="info"></i><p><strong></strong><span></span></p></div>
            <div class="qeo-form-grid">
              <label><span>Quality objective</span><select id="qeoObjectiveInput" aria-describedby="qeoEvidenceHint" class="adm-input modern-input">
                <?php foreach (range(9, 13) as $number): $metric = $qeoMetricByObjective[$number]; ?>
                  <option value="<?= $number ?>" data-documents="<?= e($metric['verification_documents']) ?>" data-guidance="<?= e($metric['verification_note']) ?>">Objective <?= $number ?> &mdash; <?= e($metric['label']) ?></option>
                <?php endforeach; ?>
              </select></label>
              <label><span>Measurement date</span><input type="date" id="qeoDateInput" value="<?= e($qeoKpis['as_of']) ?>" max="<?= e($qeoKpis['as_of']) ?>" class="adm-input modern-input"></label>
              <label><span id="qeoNumeratorLabel">Categories won</span><input type="number" min="0" id="qeoNumeratorInput" class="adm-input modern-input" placeholder="Enter result"></label>
              <label id="qeoDenominatorWrap"><span id="qeoDenominatorLabel">Total categories joined</span><input type="number" min="1" id="qeoDenominatorInput" class="adm-input modern-input" placeholder="Enter total"></label>
              <label class="qeo-form-wide"><span>Evidence reference</span><input id="qeoReferenceInput" maxlength="150" class="adm-input modern-input" placeholder="Report title, control number, or official register reference"></label>
              <label class="qeo-form-wide"><span>Context notes <small>Optional</small></span><textarea id="qeoNotesInput" rows="3" class="adm-input modern-input" placeholder="Add concise context about the measured result&hellip;"></textarea></label>
            </div>
            <div class="qeo-form-footer"><p><i data-lucide="lock-keyhole"></i>{{ $qeoVerificationAvailable ? 'OCA verifies each entry before it counts toward the scorecard.' : 'Apply the QEO evidence verification migration to enable recording and verification.' }}</p><button type="button" id="saveQeoEvidenceBtn" class="qeo-primary-btn" @disabled(!$qeoVerificationAvailable)><i data-lucide="save"></i><span>Save evidence record</span></button></div>
          </div>

          <div class="qeo-evidence-ledger">
            <div class="qeo-ledger-heading"><div><span class="qeo-section-kicker">Audit trail</span><h3>Recent evidence register</h3><p>Pending evidence appears first.</p></div><span><?= count($qeoEvidenceRecords) ?> record<?= count($qeoEvidenceRecords) === 1 ? '' : 's' ?></span></div>
            <div class="qeo-ledger-list">
              @forelse ($qeoEvidenceRecords as $record)
                @php
                  $recordMetric = $qeoMetricByObjective[(int) $record['objective_number']] ?? null;
                  $verificationStatus = $record['verification_status'] ?? 'Legacy';
                @endphp
                <article id="qeo-evidence-{{ (int) $record['measurement_id'] }}" class="qeo-ledger-row">
                  <span class="qeo-ledger-objective">O{{ (int) $record['objective_number'] }}</span>
                  <div class="qeo-ledger-main">
                    <div><strong>{{ $recordMetric['label'] ?? ('Objective ' . $record['objective_number']) }}</strong><span>{{ format_date($record['measurement_date'], 'M j, Y') }}</span></div>
                    <p>{{ $record['evidence_reference'] }}</p>
                    @if ($record['notes'])<small>{{ $record['notes'] }}</small>@endif
                    @if ($verificationStatus === 'Pending')
                      <button type="button" class="qeo-primary-btn mt-2" data-qeo-verify="{{ route('admin.qeo-measurements.verify', ['measurementId' => $record['measurement_id']]) }}">Verify evidence</button>
                    @elseif ($verificationStatus === 'Verified')
                      <small>Verified by {{ trim($record['verified_by_name']) ?: 'OCA' }} &middot; {{ format_date($record['verified_at'], 'M j, Y g:i A') }}</small>
                    @endif
                  </div>
                  <div class="qeo-ledger-value">
                    <strong>{{ (int) $record['numerator'] }}{{ $record['denominator'] !== null ? ' / ' . (int) $record['denominator'] : '' }}</strong>
                    <span>Recorded by {{ trim($record['recorded_by_name']) ?: 'System' }}</span>
                    <span class="qeo-status {{ $verificationStatus === 'Verified' ? 'is-good' : 'is-awaiting' }}">{{ ['Pending' => 'Pending verification', 'Verified' => 'Verified', 'Legacy' => 'Historical record'][$verificationStatus] }}</span>
                  </div>
                </article>
              @empty
                <div class="qeo-ledger-empty"><i data-lucide="inbox"></i><strong>No evidence records yet</strong><p>Record dated evidence for OCA to verify.</p></div>
              @endforelse
            </div>
          </div>
        </section>
      </div>

      <!-- REPORTS -->
      <div class="admin-section analytics-suite reports-workspace hidden flex-col gap-5" data-section="reports">
        <section class="admin-page-hero">
          <div class="admin-page-hero-copy"><span class="admin-page-hero-icon"><i data-lucide="chart-no-axes-combined"></i></span><div><span class="admin-page-eyebrow">Administrative reporting</span><h2>Reports and analytics</h2><p>Inspect recorded workload, outcomes, operational trends, and evidence coverage without converting descriptive data into an automatic decision.</p></div></div>
          <div class="admin-page-hero-side"><i data-lucide="database"></i><span><strong>Current ARTEMIS records</strong>Use the reporting controls below to inspect or export a specific operational domain.</span></div>
        </section>
        <form id="reportExportForm" method="get" action="{{ route('admin.reports.export') }}" class="modern-card bg-white rounded-2xl border border-gray-100 p-5">
          <h3 class="mb-4 font-semibold text-gray-900">Report export</h3>
          <div class="flex flex-wrap items-end gap-3">
            <div class="grid gap-1.5">
              <label for="reportTypeInput" class="text-sm font-semibold text-gray-700">Report type</label>
              <select id="reportTypeInput" name="type" class="adm-input modern-input px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white">
                <option value="applications" data-date-label="Submission date">Applications</option>
                <option value="events" data-date-label="Event date">Events</option>
                <option value="announcements" data-date-label="Date created">Announcements</option>
                <option value="trainers" data-date-label="Date created">Trainer Evaluations</option>
                <option value="trainer_engagements" data-date-label="Engagement start date">Trainer Engagements</option>
                <option value="partnerships" data-date-label="Last updated date">Partnerships</option>
                <option value="equipment" data-date-label="Acquisition date">Equipment</option>
                <option value="maintenance" data-date-label="Maintenance date">Maintenance</option>
                <option value="academic" data-date-label="Submission date">Academic Monitoring</option>
                <option value="accommodations" data-date-label="Competition date">Competition Accommodations</option>
                <option value="compliance" data-date-label="Date recorded">Compliance</option>
                <option value="qeo">QEO 1-13</option>
              </select>
            </div>
            <fieldset id="reportDateRange" aria-label="Optional date range" aria-describedby="reportDateHelp">
              <div class="flex flex-wrap gap-3">
                <div class="grid gap-1.5">
                  <label for="reportDateFrom" class="text-sm font-semibold text-gray-700">From</label>
                  <input id="reportDateFrom" name="from" type="date" class="adm-input modern-input px-3 py-2.5 rounded-xl border border-gray-200 text-sm">
                </div>
                <div class="grid gap-1.5">
                  <label for="reportDateTo" class="text-sm font-semibold text-gray-700">To</label>
                  <input id="reportDateTo" name="to" type="date" class="adm-input modern-input px-3 py-2.5 rounded-xl border border-gray-200 text-sm">
                </div>
              </div>
            </fieldset>
            <button type="submit" class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity" style="background:#B11226;"><i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i> Export CSV</button>
          </div>
          <p id="reportDateHelp" class="mt-3 text-xs text-gray-600" aria-live="polite">Submission date. Leave both dates blank to export all records.</p>
        </form>

        <h3 class="font-semibold text-gray-900">OCA overview</h3>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
          <div class="modern-card bg-white rounded-2xl p-5 border border-gray-100" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);"><div class="w-10 h-10 rounded-xl flex items-center justify-center mb-3" style="background:#FEE2E2;"><i data-lucide="file-text" class="w-5 h-5" style="color:#B11226;"></i></div><div class="count-up text-2xl font-bold" style="color:#1a1a2e;" data-count="<?= (int) array_sum(array_column($monthlyData, 'submitted')) ?>">0</div><div class="text-xs font-medium text-gray-600 mt-0.5">Total Submissions</div><div class="text-xs text-gray-600"><?= e($monthlyData[0]['month']) ?> &ndash; <?= e($monthlyData[count($monthlyData) - 1]['month']) ?> <?= date('Y') ?></div></div>
          <div class="modern-card bg-white rounded-2xl p-5 border border-gray-100" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);"><div class="w-10 h-10 rounded-xl flex items-center justify-center mb-3" style="background:#DCFCE7;"><i data-lucide="check-circle" class="w-5 h-5" style="color:#22C55E;"></i></div><div class="count-up text-2xl font-bold" style="color:#1a1a2e;" data-count="<?= (int) ($statTotal > 0 ? round($statApproved / $statTotal * 100) : 0) ?>" data-suffix="%">0</div><div class="text-xs font-medium text-gray-600 mt-0.5">Approval Rate</div><div class="text-xs text-gray-600">of all reviewed</div></div>
          <div class="modern-card bg-white rounded-2xl p-5 border border-gray-100" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);"><div class="w-10 h-10 rounded-xl flex items-center justify-center mb-3" style="background:#DBEAFE;"><i data-lucide="users" class="w-5 h-5" style="color:#3B82F6;"></i></div><div class="count-up text-2xl font-bold" style="color:#1a1a2e;" data-count="<?= (int) $activeArtists ?>">0</div><div class="text-xs font-medium text-gray-600 mt-0.5">Active Artists</div><div class="text-xs text-gray-600">enrolled members</div></div>
          <div class="modern-card bg-white rounded-2xl p-5 border border-gray-100" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);"><div class="w-10 h-10 rounded-xl flex items-center justify-center mb-3" style="background:#FEF9C3;"><i data-lucide="calendar" class="w-5 h-5" style="color:#D4AF37;"></i></div><div class="count-up text-2xl font-bold" style="color:#1a1a2e;" data-count="<?= (int) $upcomingEventCount ?>">0</div><div class="text-xs font-medium text-gray-600 mt-0.5">Upcoming Events</div><div class="text-xs text-gray-600">scheduled</div></div>
        </div>

        <div class="modern-card bg-white rounded-2xl border border-gray-100 p-5" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
          <div class="flex flex-wrap items-start justify-between gap-3 mb-4"><div><h3 class="font-semibold text-sm" style="color:#1a1a2e;">Administrative Optimization Monitor</h3><p class="text-xs text-gray-600 mt-1">Queue aging and turnaround calculated from recorded application timestamps. Targets are internal service goals, not policy deadlines.</p></div><span class="text-[10px] font-mono px-2 py-1 rounded-lg bg-gray-100 text-gray-500"><?= e($workflowOptimization['rulesetVersion']) ?></span></div>
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-xl bg-gray-50 p-3"><div class="text-lg font-bold" style="color:#1a1a2e;"><?= (int) $workflowOptimization['openCount'] ?></div><div class="text-[10px] text-gray-500">Open applications</div></div>
            <div class="rounded-xl bg-red-50 p-3"><div class="text-lg font-bold" style="color:#B91C1C;"><?= (int) $workflowOptimization['overdueCount'] ?></div><div class="text-[10px] text-gray-500">Past service target</div></div>
            <div class="rounded-xl bg-blue-50 p-3"><div class="text-lg font-bold" style="color:#1D4ED8;"><?= $workflowOptimization['averageTurnaroundDays'] === null ? '&mdash;' : e($workflowOptimization['averageTurnaroundDays']) ?></div><div class="text-[10px] text-gray-500">Average resolution days</div></div>
            <div class="rounded-xl bg-amber-50 p-3"><div class="text-sm font-bold" style="color:#92400E;"><?= e($workflowOptimization['bottleneckStatus'] ?? 'No active bottleneck') ?></div><div class="text-[10px] text-gray-500">Largest accumulated wait</div></div>
          </div>
          <?php if ($workflowOptimization['oldestOpen']): ?><div class="mt-4 flex items-center gap-2 rounded-xl border border-amber-100 bg-amber-50 px-3 py-2 text-xs text-amber-900"><i data-lucide="clock" class="w-4 h-4 flex-shrink-0"></i><span>Oldest active stage: <strong><?= e($workflowOptimization['oldestOpen']['applicationCode']) ?></strong> &middot; <?= e($workflowOptimization['oldestOpen']['status']) ?> for <?= (int) $workflowOptimization['oldestOpen']['stageAgeDays'] ?> day(s).</span></div><?php endif; ?>
        </div>

        <div class="modern-card bg-white rounded-2xl border border-gray-100 p-5" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
          <div class="flex flex-wrap items-start justify-between gap-3 mb-4"><div><h3 class="font-semibold text-sm" style="color:#1a1a2e;">Retrospective Decision-Support Validation</h3><p class="text-xs text-gray-600 mt-1"><?= e($decisionValidation['method']) ?>.</p></div><div class="text-right"><span class="block text-[10px] font-mono text-gray-500"><?= e($decisionValidation['rulesetVersion']) ?></span><span class="text-[10px] text-amber-700"><?= e($decisionValidation['validationState']) ?></span></div></div>
          <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <?php foreach ([['Labeled decisions',$decisionValidation['labeledDecisionCount'],''],['Rule coverage',$decisionValidation['coverage'],'%'],['Agreement',$decisionValidation['agreement'],'%'],['Precision',$decisionValidation['precision'],'%'],['Recall',$decisionValidation['recall'],'%']] as [$label,$value,$suffix]): ?>
              <div class="rounded-xl bg-gray-50 p-3"><div class="text-lg font-bold" style="color:#1a1a2e;"><?= $value === null ? '&mdash;' : e($value) . e($suffix) ?></div><div class="text-[10px] text-gray-500"><?= e($label) ?></div></div>
            <?php endforeach; ?>
          </div>
          <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs"><div class="rounded-xl border border-gray-100 p-3 text-gray-600"><strong class="block text-gray-800 mb-1">Human-review divergence</strong><?= (int) $decisionValidation['humanOverrideCount'] ?> recorded final decision(s) differed from a deterministic Eligible/Not Eligible recommendation; <?= (int) $decisionValidation['uncoveredCount'] ?> decision(s) had insufficient rule evidence.</div><div class="rounded-xl border border-amber-100 bg-amber-50 p-3 text-amber-900"><strong class="block mb-1">Interpretation boundary</strong><?= e($decisionValidation['limitation']) ?></div></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div class="modern-card bg-white rounded-2xl border border-gray-100 p-5" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
            <h3 class="font-semibold text-sm mb-1" style="color:#1a1a2e;">Approval Rate Trend</h3><p class="text-xs text-gray-600 mb-4">Monthly approval %</p>
            <div style="height:200px;"><canvas id="approvalTrendChart"></canvas></div>
          </div>
          <div class="modern-card bg-white rounded-2xl border border-gray-100 p-5" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
            <h3 class="font-semibold text-sm mb-1" style="color:#1a1a2e;">Applications by Type</h3><p class="text-xs text-gray-600 mb-4">Breakdown by module</p>
            <div style="height:200px;"><canvas id="typeBarChart"></canvas></div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div class="modern-card bg-white rounded-2xl border border-gray-100 p-5" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
            <h3 class="font-semibold text-sm mb-1" style="color:#1a1a2e;">Monthly Volume</h3><p class="text-xs text-gray-600 mb-4">Submitted vs Approved vs Rejected</p>
            <div style="height:200px;"><canvas id="monthlyVolumeChart"></canvas></div>
          </div>
          <div class="modern-card bg-white rounded-2xl border border-gray-100 p-5" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
            <h3 class="font-semibold text-sm mb-4" style="color:#1a1a2e;">Status Breakdown</h3>
            <div class="flex flex-col gap-2">
              <?php foreach (['Approved','Pending','Under Review','Evaluation','Incomplete','Rejected'] as $status):
                  $count = $statusCounts[$status]; $pct = $statTotal > 0 ? ($count / $statTotal) * 100 : 0;
                  $color = ['Approved'=>'#22C55E','Pending'=>'#F59E0B','Under Review'=>'#3B82F6','Evaluation'=>'#A855F7','Incomplete'=>'#F97316','Rejected'=>'#EF4444'][$status]; ?>
                <div>
                  <div class="flex items-center justify-between mb-1"><div class="flex items-center gap-2"><span class="w-2 h-2 rounded-full" style="background:<?= $color ?>;"></span><span class="text-xs text-gray-600"><?= e($status) ?></span></div><div class="flex items-center gap-2"><span class="text-xs font-mono text-gray-600"><?= round($pct) ?>%</span><span class="text-xs font-semibold w-4 text-right" style="color:#1a1a2e;"><?= $count ?></span></div></div>
                  <div class="h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-full rounded-full" style="background:<?= $color ?>; width:<?= $pct ?>%;"></div></div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="mt-5 pt-4 border-t border-gray-100 grid grid-cols-2 gap-3">
              <div class="text-center"><div class="count-up text-xl font-bold" style="color:#1a1a2e;" data-count="<?= (int) $statTotal ?>">0</div><div class="text-xs text-gray-600 flex items-center justify-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full inline-block" style="background:#B11226;"></span>Total Applications</div></div>
              <div class="text-center"><div class="count-up text-xl font-bold" style="color:#1a1a2e;" data-count="<?= (int) ($statTotal > 0 ? round($statApproved / $statTotal * 100) : 0) ?>" data-suffix="%">0</div><div class="text-xs text-gray-600 flex items-center justify-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full inline-block" style="background:#22C55E;"></span>Overall Approval Rate</div></div>
            </div>
          </div>
        </div>

        <div class="modern-card bg-white rounded-2xl border border-gray-100 p-5" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
          <div class="admin-ranking-heading"><h3 class="font-semibold text-sm mb-1" style="color:#1a1a2e;">BANTOG Composite Ranking</h3><button type="button" data-open-bantog-panel>Manage evaluators <i data-lucide="arrow-up-right"></i></button></div><p class="text-xs text-gray-600 mb-4">Training 20% · Production 40% · Awards 40%. Scores need supporting evidence; the top score is a candidate for review.</p>
          <div id="bantogRankingList" class="flex flex-col gap-2"></div>
        </div>


      </div>

      <!-- EVENTS -->
      <div class="admin-section events-workspace hidden flex-col gap-5" data-section="events">
        @if (request()->filled('session_id'))
          <div class="ar-stack ar-training-roster">
            @include('partials.training_workspace', $trainingData)
          </div>
        @endif
        @foreach ($trainingData['trainingEvents'] as $eventCard)
          <template id="training-card-{{ $eventCard['trainingId'] }}">@include('partials.training_event_card')</template>
        @endforeach
        <section class="events-hero admin-page-hero">
          <div class="events-hero-copy admin-page-hero-copy"><span class="events-hero-icon admin-page-hero-icon"><i data-lucide="calendar-range"></i></span><div><span class="events-eyebrow admin-page-eyebrow">Events</span><h2>RSVP &amp; Attendance</h2><p>Plan events, manage RSVP, and validate attendance through manual or QR check-in.</p></div></div>
          <div class="events-hero-actions">
            <div class="admin-page-hero-side"><i data-lucide="shield-check"></i><div><strong>Validated attendance</strong><span>Check RSVP and eligibility before check-in.</span></div></div>
            <button type="button" id="addEventBtn" class="events-primary-btn admin-page-primary-action"><i data-lucide="plus"></i><span>Create event</span></button>
          </div>
        </section>
        <section class="events-overview" aria-label="Official events summary">
          <div><span class="events-overview-icon is-total"><i data-lucide="calendar-days"></i></span><p><strong id="eventsTotalCount">0</strong><span>Total events</span></p></div>
          <div><span class="events-overview-icon is-active"><i data-lucide="radio-tower"></i></span><p><strong id="eventsActiveCount">0</strong><span>Upcoming / ongoing</span></p></div>
          <div><span class="events-overview-icon is-rsvp"><i data-lucide="ticket-check"></i></span><p><strong id="eventsRsvpCount">0</strong><span>Official active RSVPs</span></p></div>
          <div><span class="events-overview-icon is-attended"><i data-lucide="user-check"></i></span><p><strong id="eventsAttendedCount">0</strong><span>Official attendance</span></p></div>
          <div><span class="events-overview-icon is-conflict"><i data-lucide="calendar-clock"></i></span><p><strong><?= count($eventScheduleConflicts) ?></strong><span>Schedule conflicts</span></p></div>
        </section>

        <?php if ($eventScheduleConflicts): ?>
        <div class="events-conflict-panel" role="status">
          <div class="events-conflict-heading"><span><i data-lucide="calendar-clock"></i></span><div><h3>Potential schedule conflict</h3><p><?= count($eventScheduleConflicts) ?> recorded venue/date/time collision<?= count($eventScheduleConflicts) === 1 ? '' : 's' ?> require OCA confirmation; this is a planning flag, not an automatic cancellation.</p></div></div>
          <div class="events-conflict-list"><?php foreach ($eventScheduleConflicts as $conflict): ?><div><span><i data-lucide="clock-3"></i><?= e($conflict['date']) ?><?= $conflict['time'] ? ' at ' . e(date('g:i A', strtotime($conflict['time']))) : ' &middot; time not set' ?></span><strong><?= e($conflict['location']) ?></strong><p><?= e(implode(' / ', $conflict['titles'])) ?></p></div><?php endforeach; ?></div>
        </div>
        <?php endif; ?>

        @include('partials.admin_program_interests')
        <section class="events-directory" aria-labelledby="eventsDirectoryTitle">
          <div class="events-section-heading"><div><span class="events-section-kicker">Operational calendar</span><h3 id="eventsDirectoryTitle">Event records</h3><p>Monitor schedules, RSVP gates, attendance outcomes, and check-in history.</p></div><span id="eventsResultCount" class="events-result-count">0 events</span></div>
          <div class="events-toolbar">
            <label class="events-search"><i data-lucide="search"></i><span class="sr-only">Search events</span><input type="search" id="eventsSearch" placeholder="Search title, venue, type, or audience&hellip;"></label>
            <div id="eventsFilters" class="events-filters" role="group" aria-label="Filter events">
              <button type="button" class="is-active" data-filter="all" aria-pressed="true">All</button>
              <button type="button" data-filter="training" aria-pressed="false">Training</button>
              <button type="button" data-filter="active" aria-pressed="false">Active</button>
              <button type="button" data-filter="planning" aria-pressed="false">Planning</button>
              <button type="button" data-filter="closeout" aria-pressed="false">Needs closeout</button>
              <button type="button" data-filter="completed" aria-pressed="false">Completed</button>
              <button type="button" data-filter="cancelled" aria-pressed="false">Cancelled</button>
            </div>
          </div>
          <div id="eventsGrid" class="events-modern-grid"></div>
        </section>
      </div>

      <!-- ANNOUNCEMENTS -->
      <div class="admin-section announcements-workspace hidden flex-col gap-5" data-section="announcements">
        <section class="admin-page-hero">
          <div class="admin-page-hero-copy"><span class="admin-page-hero-icon"><i data-lucide="megaphone"></i></span><div><span class="admin-page-eyebrow">Campus communication</span><h2>Announcements</h2><p>Publish clear, time-bound notices for Student Artists and preserve the administrative communication record.</p></div></div>
          <button type="button" id="addAnnBtn" class="admin-page-primary-action"><i data-lucide="plus"></i><span>New announcement</span></button>
        </section>
        <?php
          $urgentAnnouncementCount = count(array_filter($announcements, fn ($row) => !empty($row['is_urgent'])));
          $studentAnnouncementCount = count(array_filter($announcements, fn ($row) => in_array(($row['audience'] ?? 'All Students'), ['All Students','Cultural Artists','Active Members'], true)));
          $staffAnnouncementCount = count(array_filter($announcements, fn ($row) => in_array(($row['audience'] ?? ''), ['Trainers','All Staff'], true)));
        ?>
        <section class="applications-overview announcements-overview" aria-label="Announcement summary">
          <article class="applications-metric"><span class="applications-metric-icon is-blue"><i data-lucide="messages-square"></i></span><div><strong id="announcementTotalCount"><?= count($announcements) ?></strong><span>Published notices</span><small>All announcement records</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon <?= $urgentAnnouncementCount ? 'is-red' : 'is-green' ?>"><i data-lucide="siren"></i></span><div><strong id="announcementUrgentCount"><?= $urgentAnnouncementCount ?></strong><span>Urgent</span><small>Highlighted notices</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon is-violet"><i data-lucide="graduation-cap"></i></span><div><strong id="announcementStudentCount"><?= $studentAnnouncementCount ?></strong><span>Student audience</span><small>Artists and active members</small></div></article>
          <article class="applications-metric"><span class="applications-metric-icon is-amber"><i data-lucide="users-round"></i></span><div><strong id="announcementStaffCount"><?= $staffAnnouncementCount ?></strong><span>Staff audience</span><small>Trainers and office staff</small></div></article>
        </section>
        <section class="announcements-register applications-register">
          <header class="applications-register-head"><div><span class="admin-page-eyebrow">Announcement register</span><h3>Published notices</h3><p>Review, update, or remove current communication records.</p></div><span class="announcements-register-count" id="announcementRegisterCount"><?= count($announcements) ?> notice<?= count($announcements) === 1 ? '' : 's' ?></span></header>
          <div id="annList"></div>
        </section>
      </div>

      <!-- PARTNERSHIPS -->
      <div class="admin-section partnerships-workspace hidden flex-col gap-5" data-section="partnerships">
        <section class="partnerships-hero admin-page-hero">
          <div class="partnerships-hero-copy admin-page-hero-copy"><span class="partnerships-hero-icon admin-page-hero-icon"><i data-lucide="handshake"></i></span><div><span class="partnerships-eyebrow admin-page-eyebrow">Partnerships</span><h2>Partnership Management</h2><p>Manage partner survey, approval, MOA, implementation, and evaluation.</p></div></div>
          <div class="partnerships-hero-actions"><div class="admin-page-hero-side"><i data-lucide="scale"></i><div><strong>Human approval required</strong><span>OCA reviews and decides partnership requests in ARTEMIS.</span></div></div><button type="button" id="addPartnerBtn" class="partnerships-primary-btn admin-page-primary-action"><i data-lucide="plus"></i><span>Add partnership record</span></button></div>
        </section>
        <section class="partnerships-overview" aria-label="Partnership operational summary">
          <div><span class="partnerships-overview-icon is-total"><i data-lucide="building-2"></i></span><p><strong id="partnersTotalCount">0</strong><span>Total organizations</span></p></div>
          <div><span class="partnerships-overview-icon is-pipeline"><i data-lucide="git-pull-request-arrow"></i></span><p><strong id="partnersPipelineCount">0</strong><span>Under development</span></p></div>
          <div><span class="partnerships-overview-icon is-active"><i data-lucide="badge-check"></i></span><p><strong id="partnersActiveCount">0</strong><span>Active MOAs</span></p></div>
          <div><span class="partnerships-overview-icon is-completed"><i data-lucide="flag"></i></span><p><strong id="partnersCompletedCount">0</strong><span>Completed</span></p></div>
          <div><span class="partnerships-overview-icon is-attention"><i data-lucide="shield-alert"></i></span><p><strong id="partnersAttentionCount">0</strong><span>Need evidence review</span></p></div>
        </section>

        <section class="partnerships-directory" aria-labelledby="partnershipsDirectoryTitle">
          <div class="partnerships-section-heading"><div><span class="partnerships-section-kicker">Partnership register</span><h3 id="partnershipsDirectoryTitle">Agency and organization records</h3><p>Review alignment evidence, proposal content, approval authority, MOA validity, and evaluation readiness.</p></div><span id="partnersResultCount" class="partnerships-result-count">0 organizations</span></div>
          <div class="partnerships-toolbar"><label class="partnerships-search"><i data-lucide="search"></i><span class="sr-only">Search partnerships</span><input type="search" id="partnersSearch" placeholder="Search organization, type, contact, or reference&hellip;"></label><div id="partnersFilters" class="partnerships-filters" role="group" aria-label="Filter partnerships"><button type="button" class="is-active" data-filter="all" aria-pressed="true">All</button><button type="button" data-filter="development" aria-pressed="false">Development</button><button type="button" data-filter="active" aria-pressed="false">Active MOA</button><button type="button" data-filter="completed" aria-pressed="false">Completed</button><button type="button" data-filter="attention" aria-pressed="false">Needs review</button></div></div>
          <div id="partnersGrid" class="partnerships-modern-grid"></div>
        </section>

        <div id="partnerModal" class="partner-editor-modal hidden modal-backdrop-anim" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="partnerFormTitle">
          <div class="partner-editor-panel modal-panel-anim" role="document">
            <header><div class="partner-editor-title"><span><i data-lucide="handshake"></i></span><div><small>Partnership governance</small><h3 id="partnerFormTitle">Add partnership record</h3><p>Build the record progressively as each Manual requirement is completed.</p></div></div><button type="button" id="partnerModalCloseBtn" class="partner-modal-close" aria-label="Close partnership form"><i data-lucide="x"></i></button></header>
            <div class="partner-editor-body">
              <input type="hidden" id="partnerIdInput" value="">
              <section class="partner-form-section"><div class="partner-form-section-heading"><span>01</span><div><strong>Survey and organization profile</strong><small>Section 50: identity, alignment, track record, opportunities, and available support.</small></div></div><div class="partner-form-grid"><label class="partner-form-wide"><span>Organization name <em>Required</em></span><input id="partnerNameInput" maxlength="200" class="adm-input modern-input" placeholder="e.g. National Commission for Culture and the Arts"></label><label><span>Organization type</span><select id="partnerTypeInput" class="adm-input modern-input"><option>Government Cultural Agency</option><option>International Cultural Institution</option><option>NGO</option><option>Cultural Institution</option><option>Community/Indigenous Group</option><option>Other</option></select></label><label><span>Current stage</span><select id="partnerStatusInput" class="adm-input modern-input"><option>Prospective</option><option>Proposal Submitted</option><option>Approved</option><option>Active MOA</option><option>Completed</option><option>Declined</option></select></label><label><span>Contact person</span><input id="partnerContactPersonInput" maxlength="150" class="adm-input modern-input" placeholder="Authorized representative"></label><label><span>Contact email</span><input type="email" id="partnerContactEmailInput" maxlength="150" class="adm-input modern-input" placeholder="contact@organization.org"></label><label class="partner-form-wide"><span>Contact phone</span><input id="partnerContactPhoneInput" maxlength="30" class="adm-input modern-input" placeholder="Official telephone or mobile number"></label></div></section>
              <section class="partner-form-section"><div class="partner-form-section-heading"><span>02</span><div><strong>Proposal and approval</strong><small>Sections 51–52: expected outcomes, activities, resources, strategy relevance, and approval authority.</small></div></div><div class="partner-form-grid"><label class="partner-form-wide"><span>Proposal summary</span><textarea id="partnerProposalInput" rows="4" class="adm-input modern-input" placeholder="Objectives and outcomes; proposed project/program/event; timeline and activities; budget/resources; relevance to the University culture and arts strategy&hellip;"></textarea></label><label class="partner-form-wide"><span>OCA decision reference</span><input id="partnerApprovalInput" maxlength="150" class="adm-input modern-input" placeholder="Approval memorandum or official reference"></label></div></section>
              <section class="partner-form-section"><div class="partner-form-section-heading"><span>03</span><div><strong>Roles and MOA controls</strong><small>Sections 53–54: duties, resources, milestones, ownership, and termination or renewal.</small></div></div><div class="partner-form-grid"><label class="partner-form-wide"><span>Collaboration / MOA scope</span><textarea id="partnerScopeInput" rows="4" class="adm-input modern-input" placeholder="University and partner responsibilities, funding/resources, activities, milestones, intellectual property, termination and renewal&hellip;"></textarea></label><label class="partner-form-wide"><span>Joint committee / responsible persons</span><textarea id="partnerCommitteeInput" rows="3" class="adm-input modern-input" placeholder="Names, organizations, roles, and implementation responsibilities&hellip;"></textarea></label></div></section>
              <section class="partner-form-section"><div class="partner-form-section-heading"><span>04</span><div><strong>Validity, monitoring, and evaluation</strong><small>Sections 54–55: signed agreement, validity period, progress monitoring, and joint outcome evaluation.</small></div></div><div class="partner-form-grid"><label><span>MOA signed date</span><input type="date" id="partnerMoaSignedInput" class="adm-input modern-input"></label><label><span>MOA expiry / review date</span><input type="date" id="partnerMoaExpiryInput" class="adm-input modern-input"></label><label class="partner-form-wide"><span>Joint evaluation report reference</span><input id="partnerEvaluationInput" maxlength="150" class="adm-input modern-input" placeholder="Joint evaluation report or completion reference"></label><label class="partner-form-wide"><span>Alignment and monitoring notes</span><textarea id="partnerNotesInput" rows="4" class="adm-input modern-input" placeholder="Mission/vision fit, track record, opportunities, offered support, progress, outcomes, successes, and areas for improvement&hellip;"></textarea></label></div></section>
            </div>
            <footer><div><i data-lucide="info"></i><span>A proposal is required before submission; completed partnerships require a joint evaluation reference.</span></div><div><button type="button" id="partnerResetBtn" class="partner-secondary-btn">Cancel</button><button type="button" id="savePartnerBtn" class="partnerships-primary-btn"><i data-lucide="save"></i><span id="savePartnerLabel">Save partnership record</span></button></div></footer>
          </div>
        </div>
      </div>

      <!-- EQUIPMENT & MATERIALS -->
      <div class="admin-section equipment-workspace hidden flex-col gap-5" data-section="equipment">
        <section class="equipment-hero">
          <div class="equipment-hero-copy"><span class="equipment-hero-icon"><i data-lucide="package-search"></i></span><div><span class="equipment-eyebrow">Article VII &middot; Asset Governance</span><h2>Culture and arts resource center</h2><p>Manage inventory, borrowing, procurement, cross-campus transfers, and maintenance.</p></div></div>
          <div class="equipment-hero-guard"><i data-lucide="shield-check"></i><div><strong>Evidence before transition</strong><span>Keep approval and property references before recording a status change.</span></div></div>
        </section>
        <section class="equipment-overview" aria-label="Resource operational summary">
          <div><span class="equipment-overview-icon is-inventory"><i data-lucide="package"></i></span><p><strong><?= count($equipmentItems) ?></strong><span>Registered assets</span></p></div>
          <div><span class="equipment-overview-icon is-serviceable"><i data-lucide="circle-check-big"></i></span><p><strong><?= (int) ($equipmentConditionCounts['Good'] ?? 0) ?></strong><span>Serviceable</span></p></div>
          <div><span class="equipment-overview-icon is-attention"><i data-lucide="wrench"></i></span><p><strong><?= (int) $resourceOperations['attentionCount'] ?></strong><span>Need attention</span></p></div>
          <div><span class="equipment-overview-icon is-movement"><i data-lucide="truck"></i></span><p><strong><?= (int) $resourceOperations['activeShareCount'] ?></strong><span>Active transfers</span></p></div>
          <div><span class="equipment-overview-icon is-incident"><i data-lucide="shield-alert"></i></span><p><strong><?= (int) $resourceOperations['openLossReportCount'] ?></strong><span>Open incidents</span></p></div>
        </section>

        <div class="equipment-operations-monitor">
          <div class="flex flex-wrap items-start justify-between gap-3 mb-4"><div><h3 class="font-semibold text-sm" style="color:#1a1a2e;">Resource Operations Monitor</h3><p class="text-xs text-gray-500 mt-1">Descriptive signals from inventory, lending, incident, and procurement records.</p></div><span class="text-[10px] px-2 py-1 rounded-lg bg-gray-100 text-gray-500">Human review required</span></div>
          <div class="equipment-signal-grid">
            <div class="is-warning"><div class="text-lg font-bold"><?= (int) $resourceOperations['attentionCount'] ?></div><div>Items needing attention</div></div>
            <div class="is-info"><div class="text-lg font-bold"><?= (int) $resourceOperations['activeShareCount'] ?></div><div>Active shared resources</div></div>
            <div class="is-danger"><div class="text-lg font-bold"><?= (int) $resourceOperations['overdueShareCount'] ?></div><div>Past expected return</div></div>
            <div class="is-violet"><div class="text-lg font-bold"><?= (int) $resourceOperations['openLossReportCount'] ?></div><div>Open incident reports</div></div>
            <div class="is-success"><div class="text-lg font-bold"><?= (int) $resourceOperations['utilizationCoverage'] ?>%</div><div>Inventory with sharing history</div></div>
          </div>
          <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-gray-600"><div class="rounded-xl border border-gray-100 p-3"><strong class="block text-gray-800 mb-1">Most requested item</strong><?= $resourceOperations['mostRequestedItem'] ? e($resourceOperations['mostRequestedItem']['name']) . ' &middot; ' . (int) $resourceOperations['mostRequestedItem']['requestCount'] . ' request(s)' : 'No resource-sharing history yet.' ?></div><div class="rounded-xl border border-gray-100 p-3"><strong class="block text-gray-800 mb-1"><?= $resourceOperations['forecastAvailable'] ? 'Next maintenance review' : 'Forecast boundary' ?></strong><?php if ($resourceOperations['forecastAvailable']): ?><?php $nextMaintenance = $resourceOperations['maintenanceForecasts'][0]; ?><?= e($nextMaintenance['name']) ?> &middot; <?= e(format_date($nextMaintenance['nextSuggestedReviewDate'], 'M j, Y')) ?><br><span class="text-[10px] text-gray-400"><?= e($nextMaintenance['confidenceLabel']) ?> from <?= (int) $nextMaintenance['observations'] ?> records. <?= e($resourceOperations['forecastLimitation']) ?></span><?php else: ?><?= e($resourceOperations['forecastLimitation']) ?><?php endif; ?></div></div>
        </div>

        <nav class="equipment-view-tabs" id="equipmentViewTabs" aria-label="Equipment workspace sections">
          <button type="button" class="is-active" data-equipment-tab="inventory"><i data-lucide="boxes"></i><span>Inventory</span></button>
          <button type="button" data-equipment-tab="procurement"><i data-lucide="shopping-cart"></i><span>Procurement</span></button>
          <button type="button" data-equipment-tab="movement"><i data-lucide="truck"></i><span>Resource sharing</span></button>
          <button type="button" data-equipment-tab="care"><i data-lucide="wrench"></i><span>Care &amp; incidents</span></button>
        </nav>

        <div id="equipmentItemEditor" class="equipment-editor hidden" role="dialog" aria-modal="true" aria-labelledby="equipFormTitle">
          <div class="equipment-editor-heading"><div><span>Inventory register</span><h3 id="equipFormTitle">Add inventory item</h3><p>Record accountable identity, acquisition, custodian, and location.</p></div><button type="button" class="equipment-editor-close" data-editor="equipmentItemEditor" aria-label="Close inventory form"><i data-lucide="x"></i></button></div>
          <input type="hidden" id="equipIdInput" value="">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-3">
            <div><label for="equipNameInput" class="text-xs text-gray-600 block mb-1">Item Name</label><input id="equipNameInput" maxlength="200" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. Wireless Lapel Microphone Set"></div>
            <div><label for="equipPropertyNumberInput" class="text-xs text-gray-600 block mb-1">Property / Inventory No. <em>Required</em></label><input id="equipPropertyNumberInput" maxlength="100" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. OCA-EQ-2026-014"></div>
            <div>
              <label for="equipCategoryInput" class="text-xs text-gray-600 block mb-1">Category</label>
              <select id="equipCategoryInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_EQUIPMENT_CATEGORIES as $cat): ?><option><?= e($cat) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="equipConditionInput" class="text-xs text-gray-600 block mb-1">Condition</label>
              <select id="equipConditionInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_EQUIPMENT_CONDITIONS as $cond): ?><option><?= e($cond) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div><label for="equipCampusInput" class="text-xs text-gray-600 block mb-1">Campus</label><select id="equipCampusInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white"><?php foreach (ARTEMIS_CAMPUSES as $campus): ?><option><?= e($campus) ?></option><?php endforeach; ?></select></div>
            <div><label for="equipCustodianInput" class="text-xs text-gray-600 block mb-1">Custodian</label><input id="equipCustodianInput" maxlength="150" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. Juan Dela Cruz"></div>
            <div><label for="equipLocationInput" class="text-xs text-gray-600 block mb-1">Location</label><input id="equipLocationInput" maxlength="150" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. OCA Storage Room"></div>
            <div><label for="equipAcqDateInput" class="text-xs text-gray-600 block mb-1">Acquisition Date</label><input type="date" id="equipAcqDateInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="equipAcqCostInput" class="text-xs text-gray-600 block mb-1">Acquisition Cost (&#8369;)</label><input type="number" step="0.01" min="0" max="99999999.99" id="equipAcqCostInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="0.00"></div>
            <div><label for="equipSourceRequestInput" class="text-xs text-gray-600 block mb-1">Delivered procurement source</label><select id="equipSourceRequestInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white"><option value="">Not linked / legacy acquisition</option><?php foreach ($procurementRequests as $request): ?><?php if ($request['status'] === 'Delivered'): ?><option value="<?= (int) $request['request_id'] ?>"><?= e($request['item_name']) ?> &middot; <?= e($request['ppmp_reference'] ?: 'No PPMP ref') ?></option><?php endif; ?><?php endforeach; ?></select></div>
          </div>
          <div class="mb-4"><label for="equipNotesInput" class="text-xs text-gray-600 block mb-1">Notes</label><textarea id="equipNotesInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Maintenance history, accountability notes..."></textarea></div>
          <div class="flex gap-3">
            <button type="button" id="equipResetBtn" class="hidden px-4 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50">Cancel Edit</button>
            <button type="button" id="saveEquipBtn" class="modern-btn px-4 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity flex items-center justify-center gap-2" style="background:#B11226;"><i data-lucide="plus" class="w-4 h-4"></i> <span id="saveEquipLabel">Add Item</span></button>
          </div>
        </div>

        <div class="equipment-content-panel" data-equipment-view="inventory">
          <div class="equipment-panel-heading">
            <div><span>Property custodian register</span><h3 tabindex="-1">Inventory and accountability</h3><p>Acquisition, current condition, custodian, and location for every recorded resource.</p></div>
            <div class="equipment-panel-actions">
              <button type="button" class="equipment-secondary-btn" data-equipment-tab="loans"><i data-lucide="clipboard-list" aria-hidden="true"></i>Borrowing history</button>
              <button type="button" class="equipment-primary-btn" data-open-equipment-editor="equipmentItemEditor"><i data-lucide="plus"></i>Add asset</button>
            </div>
          </div>
          <div class="equipment-list-toolbar"><label><i data-lucide="search"></i><input type="search" id="equipmentSearchInput" placeholder="Search item, property no., custodian, or location&hellip;"></label><span id="equipmentResultCount"><?= count($equipmentItems) ?> assets</span></div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead><tr style="background:#F9FAFB;"><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Item</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Category</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Condition / availability</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Custodian / Location</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Acquired</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Action</th></tr></thead>
              <tbody id="equipTableBody"></tbody>
            </table>
          </div>
        </div>

        @include('partials.equipment_loans')

        <div class="equipment-content-panel equipment-maintenance-panel hidden" data-equipment-view="care">
          <div class="equipment-panel-heading"><div><span>Preventive care ledger</span><h3>Maintenance &amp; condition history</h3><p>Every entry preserves the before/after state and updates the current inventory condition.</p></div><i data-lucide="wrench"></i></div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label for="maintEquipmentInput" class="text-xs text-gray-600 block mb-1">Item</label><select id="maintEquipmentInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><option value="">Select an item&hellip;</option><?php foreach ($equipmentItems as $eq): ?><option value="<?= (int) $eq['equipment_id'] ?>" data-condition="<?= e($eq['condition_status']) ?>"><?= e($eq['item_name']) ?></option><?php endforeach; ?></select></div>
            <div><label for="maintDateInput" class="text-xs text-gray-600 block mb-1">Date</label><input type="date" id="maintDateInput" value="<?= date('Y-m-d') ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></div>
            <div><label for="maintTypeInput" class="text-xs text-gray-600 block mb-1">Activity</label><select id="maintTypeInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><?php foreach (['Inspection','Preventive Maintenance','Repair','Calibration','Cleaning','Other'] as $type): ?><option><?= e($type) ?></option><?php endforeach; ?></select></div>
            <div><label for="maintReferenceInput" class="text-xs text-gray-600 block mb-1">Reference</label><input id="maintReferenceInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm" placeholder="Job order / inspection no."></div>
            <div><label for="maintBeforeInput" class="text-xs text-gray-600 block mb-1">Condition Before</label><select id="maintBeforeInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><?php foreach (ARTEMIS_EQUIPMENT_CONDITIONS as $condition): ?><option><?= e($condition) ?></option><?php endforeach; ?></select></div>
            <div><label for="maintAfterInput" class="text-xs text-gray-600 block mb-1">Condition After</label><select id="maintAfterInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><?php foreach (ARTEMIS_EQUIPMENT_CONDITIONS as $condition): ?><option><?= e($condition) ?></option><?php endforeach; ?></select></div>
            <div><label for="maintProviderInput" class="text-xs text-gray-600 block mb-1">Service Provider</label><input id="maintProviderInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm" placeholder="Office/vendor/person"></div>
            <div><label for="maintCostInput" class="text-xs text-gray-600 block mb-1">Cost (&#8369;)</label><input type="number" min="0" step="0.01" id="maintCostInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm" placeholder="0.00"></div>
          </div>
          <div class="mt-3"><label for="maintNotesInput" class="text-xs text-gray-600 block mb-1">Notes</label><textarea id="maintNotesInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></textarea></div>
          <button type="button" id="saveMaintenanceBtn" class="modern-btn mt-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-white" style="background:#B11226;">Record Maintenance</button>
          <div class="overflow-x-auto mt-5"><table class="w-full text-sm"><thead><tr class="bg-gray-50"><th class="text-left px-3 py-2 text-xs text-gray-500">Item</th><th class="text-left px-3 py-2 text-xs text-gray-500">Date / Activity</th><th class="text-left px-3 py-2 text-xs text-gray-500">Condition</th><th class="text-left px-3 py-2 text-xs text-gray-500">Reference</th><th class="text-left px-3 py-2 text-xs text-gray-500">Provider / Cost</th></tr></thead><tbody><?php if (!$equipmentMaintenanceRecords): ?><tr><td colspan="5" class="px-3 py-5 text-center text-xs text-gray-500">No maintenance history yet.</td></tr><?php else: ?><?php foreach ($equipmentMaintenanceRecords as $record): ?><tr class="border-t border-gray-100"><td class="px-3 py-2 text-xs font-semibold"><?= e($record['item_name']) ?></td><td class="px-3 py-2 text-xs text-gray-600"><?= e(format_date($record['maintenance_date'], 'M j, Y')) ?><span class="block text-gray-400"><?= e($record['maintenance_type']) ?></span></td><td class="px-3 py-2 text-xs text-gray-600"><?= e($record['condition_before']) ?> &rarr; <?= e($record['condition_after']) ?></td><td class="px-3 py-2 text-xs text-gray-600"><?= e($record['reference']) ?></td><td class="px-3 py-2 text-xs text-gray-600"><?= $record['service_provider'] ? e($record['service_provider']) : '&mdash;' ?><?= $record['cost'] !== null ? '<span class="block text-gray-400">&#8369;' . number_format((float) $record['cost'], 2) . '</span>' : '' ?></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></div>
        </div>

        <div id="procurementEditor" class="equipment-editor hidden" role="dialog" aria-modal="true" aria-labelledby="reqFormTitle">
          <div class="equipment-editor-heading"><div><span>Strategic procurement</span><h3 id="reqFormTitle">New procurement draft</h3><p>Build the record progressively from needs assessment through delivery.</p></div><button type="button" class="equipment-editor-close" data-editor="procurementEditor" aria-label="Close procurement form"><i data-lucide="x"></i></button></div>
          <input type="hidden" id="reqIdInput" value="">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-3">
            <div><label for="reqNameInput" class="text-xs text-gray-600 block mb-1">Item Name</label><input id="reqNameInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. Rondalla String Set"></div>
            <div>
              <label for="reqCategoryInput" class="text-xs text-gray-600 block mb-1">Category</label>
              <select id="reqCategoryInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_EQUIPMENT_CATEGORIES as $cat): ?><option><?= e($cat) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div><label for="reqQtyInput" class="text-xs text-gray-600 block mb-1">Quantity</label><input type="number" min="1" step="1" id="reqQtyInput" value="1" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="reqCostInput" class="text-xs text-gray-600 block mb-1">Estimated Cost (&#8369;)</label><input type="number" step="0.01" min="0" id="reqCostInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="0.00"></div>
            <div><label for="reqPpmpInput" class="text-xs text-gray-600 block mb-1">PPMP Reference</label><input id="reqPpmpInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="e.g. PPMP-2026-OCA-014"></div>
            <div><label for="reqPrInput" class="text-xs text-gray-600 block mb-1">Purchase Request Reference</label><input id="reqPrInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Required at PR Prepared"></div>
            <div><label for="reqApprovalInput" class="text-xs text-gray-600 block mb-1">OCA decision reference</label><input id="reqApprovalInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Required at Approved"></div>
            <div><label for="reqDeliveryInput" class="text-xs text-gray-600 block mb-1">Delivery / Acceptance Reference</label><input id="reqDeliveryInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Required at Delivered"></div>
            <div>
              <label for="reqStatusInput" class="text-xs text-gray-600 block mb-1">Status</label>
              <select id="reqStatusInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_PROCUREMENT_STATUSES as $st): ?><option><?= e($st) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-3"><label for="reqJustificationInput" class="text-xs text-gray-600 block mb-1">Justification</label><textarea id="reqJustificationInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Why this is needed..."></textarea></div>
          <div class="mb-4"><label for="reqNotesInput" class="text-xs text-gray-600 block mb-1">Notes</label><textarea id="reqNotesInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Supplier, delivery updates..."></textarea></div>
          <div class="flex gap-3">
            <button type="button" id="reqResetBtn" class="hidden px-4 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50">Cancel Edit</button>
            <button type="button" id="saveReqBtn" class="modern-btn px-4 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity flex items-center justify-center gap-2" style="background:#B11226;"><i data-lucide="plus" class="w-4 h-4"></i> <span id="saveReqLabel">Add Request</span></button>
          </div>
        </div>

        <div class="equipment-content-panel hidden" data-equipment-view="procurement">
          <div class="equipment-panel-heading"><div><span>PPMP to delivery</span><h3>Procurement pipeline</h3><p>Controlled transitions require the corresponding planning, PR, approval, and delivery references.</p></div><button type="button" class="equipment-primary-btn" data-open-equipment-editor="procurementEditor"><i data-lucide="plus"></i>New draft</button></div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead><tr style="background:#F9FAFB;"><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Item</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Qty</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Est. Cost</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">PPMP Ref</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Status</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Action</th></tr></thead>
              <tbody id="reqTableBody"></tbody>
            </table>
          </div>
        </div>

        <div id="sharingEditor" class="equipment-editor hidden" role="dialog" aria-modal="true" aria-labelledby="shareFormTitle">
          <div class="equipment-editor-heading"><div><span>Written cross-campus request</span><h3 id="shareFormTitle">New resource-sharing request</h3><p>Document purpose, use period, availability, and condition before movement.</p></div><button type="button" class="equipment-editor-close" data-editor="sharingEditor" aria-label="Close resource-sharing form"><i data-lucide="x"></i></button></div>
          <input type="hidden" id="shareIdInput" value="">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-3">
            <div>
              <label for="shareEquipmentInput" class="text-xs text-gray-600 block mb-1">Item</label>
              <select id="shareEquipmentInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <option value="">Select an item&hellip;</option>
                <?php foreach ($equipmentItems as $eq): ?><option value="<?= (int) $eq['equipment_id'] ?>" data-condition="<?= e($eq['condition_status']) ?>"><?= e($eq['item_name']) ?> &middot; <?= e($eq['condition_status']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="shareFromCampusInput" class="text-xs text-gray-600 block mb-1">From Campus</label>
              <select id="shareFromCampusInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_CAMPUSES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="shareToCampusInput" class="text-xs text-gray-600 block mb-1">To Campus</label>
              <select id="shareToCampusInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_CAMPUSES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div><label for="shareStartDateInput" class="text-xs text-gray-600 block mb-1">Start Date</label><input type="date" id="shareStartDateInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="shareEndDateInput" class="text-xs text-gray-600 block mb-1">End Date</label><input type="date" id="shareEndDateInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="shareReferenceInput" class="text-xs text-gray-600 block mb-1">Written Request Reference <em>Required</em></label><input id="shareReferenceInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Letter / memorandum reference"></div>
            <div>
              <label for="shareStatusInput" class="text-xs text-gray-600 block mb-1">Status</label>
              <select id="shareStatusInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_SHARE_STATUSES as $st): ?><option><?= e($st) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="shareReleaseConditionInput" class="text-xs text-gray-600 block mb-1">Condition on Release</label>
              <select id="shareReleaseConditionInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white"><option value="">Pending inspection</option><?php foreach (ARTEMIS_EQUIPMENT_CONDITIONS as $cond): ?><option><?= e($cond) ?></option><?php endforeach; ?></select>
            </div>
            <div>
              <label for="shareConditionInput" class="text-xs text-gray-600 block mb-1">Condition on Return</label>
              <select id="shareConditionInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <option value="">&mdash; Not returned yet &mdash;</option>
                <?php foreach (ARTEMIS_EQUIPMENT_CONDITIONS as $cond): ?><option><?= e($cond) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-3"><label for="sharePurposeInput" class="text-xs text-gray-600 block mb-1">Purpose</label><textarea id="sharePurposeInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="What the item is needed for..."></textarea></div>
          <div class="mb-4"><label for="shareNotesInput" class="text-xs text-gray-600 block mb-1">Notes</label><textarea id="shareNotesInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Transit details, condition notes..."></textarea></div>
          <div class="flex gap-3">
            <button type="button" id="shareResetBtn" class="hidden px-4 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50">Cancel Edit</button>
            <button type="button" id="saveShareBtn" class="modern-btn px-4 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity flex items-center justify-center gap-2" style="background:#B11226;"><i data-lucide="plus" class="w-4 h-4"></i> <span id="saveShareLabel">Add Request</span></button>
          </div>
        </div>

        <div class="equipment-content-panel hidden" data-equipment-view="movement">
          <div class="equipment-panel-heading"><div><span>Centralized movement register</span><h3>Cross-campus resource sharing</h3><p>Track written requests, approval, dispatch, expected return, and inspected return condition.</p></div><button type="button" class="equipment-primary-btn" data-open-equipment-editor="sharingEditor"><i data-lucide="plus"></i>New request</button></div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead><tr style="background:#F9FAFB;"><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Item</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Route</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Dates</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Status</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Action</th></tr></thead>
              <tbody id="shareTableBody"></tbody>
            </table>
          </div>
        </div>

        <div id="incidentEditor" class="equipment-editor hidden" role="dialog" aria-modal="true" aria-labelledby="lossFormTitle">
          <div class="equipment-editor-heading"><div><span>RLSDDP incident control</span><h3 id="lossFormTitle">New loss / damage report</h3><p>File the incident immediately, preserve investigation, and record final condition on resolution.</p></div><button type="button" class="equipment-editor-close" data-editor="incidentEditor" aria-label="Close incident form"><i data-lucide="x"></i></button></div>
          <input type="hidden" id="lossIdInput" value="">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-3">
            <div>
              <label for="lossEquipmentInput" class="text-xs text-gray-600 block mb-1">Item</label>
              <select id="lossEquipmentInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <option value="">Select an item&hellip;</option>
                <?php foreach ($equipmentItems as $eq): ?><option value="<?= (int) $eq['equipment_id'] ?>"><?= e($eq['item_name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="lossTypeInput" class="text-xs text-gray-600 block mb-1">Report Type</label>
              <select id="lossTypeInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_LOSS_REPORT_TYPES as $t): ?><option><?= e($t) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div><label for="lossIncidentDateInput" class="text-xs text-gray-600 block mb-1">Incident Date</label><input type="date" id="lossIncidentDateInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="lossReferenceInput" class="text-xs text-gray-600 block mb-1">RLSDDP / Incident Reference <em>Required</em></label><input id="lossReferenceInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Official report / control number"></div>
            <div>
              <label for="lossStatusInput" class="text-xs text-gray-600 block mb-1">Status</label>
              <select id="lossStatusInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (ARTEMIS_LOSS_REPORT_STATUSES as $st): ?><option><?= e($st) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div><label for="lossResolutionConditionInput" class="text-xs text-gray-600 block mb-1">Condition after Resolution</label><select id="lossResolutionConditionInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white"><option value="">Pending resolution</option><?php foreach (ARTEMIS_EQUIPMENT_CONDITIONS as $cond): ?><option><?= e($cond) ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="mb-3"><label for="lossDescriptionInput" class="text-xs text-gray-600 block mb-1">Description</label><textarea id="lossDescriptionInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Circumstances of the loss/damage..."></textarea></div>
          <div class="mb-4"><label for="lossResolutionInput" class="text-xs text-gray-600 block mb-1">Resolution Notes</label><textarea id="lossResolutionInput" rows="2" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none" placeholder="Investigation findings, replacement/repair action..."></textarea></div>
          <p class="text-xs text-gray-500 mb-4">An open incident synchronizes the asset to Damaged or Lost. Resolving it requires findings and an inspected final condition.</p>
          <div class="flex gap-3">
            <button type="button" id="lossResetBtn" class="hidden px-4 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50">Cancel Edit</button>
            <button type="button" id="saveLossBtn" class="modern-btn px-4 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity flex items-center justify-center gap-2" style="background:#B11226;"><i data-lucide="plus" class="w-4 h-4"></i> <span id="saveLossLabel">Add Report</span></button>
          </div>
        </div>

        <div class="equipment-content-panel equipment-incidents-panel hidden" data-equipment-view="care">
          <div class="equipment-panel-heading"><div><span>RLSDDP audit trail</span><h3>Loss, theft, damage &amp; destruction</h3><p>Immediate reporting through investigation and documented resolution.</p></div><button type="button" class="equipment-danger-btn" data-open-equipment-editor="incidentEditor"><i data-lucide="triangle-alert"></i>File incident</button></div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead><tr style="background:#F9FAFB;"><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Item</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Type</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Incident Date</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Status</th><th class="text-left px-4 py-3 text-xs font-semibold text-gray-500">Action</th></tr></thead>
              <tbody id="lossTableBody"></tbody>
            </table>
          </div>
        </div>
        <div id="equipmentEditorBackdrop" class="equipment-editor-backdrop hidden" aria-hidden="true"></div>
      </div>

      <!-- ADMISSION APPEALS -->
      <div class="admin-section appeals-workspace hidden flex-col gap-5" data-section="appeals">
        <section class="appeals-hero admin-page-hero" aria-labelledby="appealsWorkspaceTitle">
          <div class="appeals-hero-copy admin-page-hero-copy">
            <span class="appeals-hero-icon admin-page-hero-icon"><i data-lucide="file-badge-2"></i></span>
            <div>
              <span class="appeals-eyebrow admin-page-eyebrow">Prospective Appeals</span>
              <h2 id="appealsWorkspaceTitle">Admission Appeals</h2>
              <p>Public intake for applicants who are not yet BatStateU Student Artists.</p>
            </div>
          </div>
          <aside class="appeals-audience-note admin-page-hero-side">
            <i data-lucide="shield-check"></i>
            <div><strong>Public applicants only</strong><span>Student Artist applications stay in Applications.</span></div>
          </aside>
        </section>

        <section class="appeals-overview" aria-label="Admission appeal summary">
          <div><span class="appeals-stat-icon is-total"><i data-lucide="files"></i></span><span><strong id="appealHeaderTotal">0</strong><small>Total appeals</small></span></div>
          <div><span class="appeals-stat-icon is-oca"><i data-lucide="clipboard-check"></i></span><span><strong id="appealOcaCount">0</strong><small>With OCA</small></span></div>
          <div><span class="appeals-stat-icon is-tao"><i data-lucide="scale"></i></span><span><strong id="appealDecisionCount">0</strong><small>OCA decision queue</small></span></div>
          <div><span class="appeals-stat-icon is-final"><i data-lucide="badge-check"></i></span><span><strong id="appealDecidedCount">0</strong><small>Final decisions</small></span></div>
          <div><span class="appeals-stat-icon is-gap"><i data-lucide="triangle-alert"></i></span><span><strong id="appealEvidenceGapCount">0</strong><small>Evidence gaps</small></span></div>
        </section>

        <section class="appeals-directory">
          <div class="appeals-toolbar">
            <label class="appeals-search" for="appealOriginSearch"><i data-lucide="search"></i><input id="appealOriginSearch" type="search" placeholder="Search applicant, reference, school, email, or discipline..."></label>
            <label class="appeals-filter" for="appealStatusFilter"><span>View</span><select id="appealStatusFilter" aria-label="Filter prospective appeals by OCA stage"><option value="all">All records</option><option value="oca">Active OCA queue</option><option value="decision">OCA decision queue</option><option value="decided">Final decisions</option><option value="evidence-gap">Evidence gaps</option></select><i data-lucide="chevron-down"></i></label>
          </div>
          <div class="appeals-directory-heading"><div><span>Prospective / Public Form</span><h3>Prospective applicant records</h3></div><p id="appealFilterResult" aria-live="polite"></p></div>
          <div id="appealsList" class="appeals-card-grid"></div>
        </section>
      </div>

      <!-- ACADEMIC SUPPORT -->
      <div class="admin-section academic-support-workspace hidden flex-col gap-5" data-section="academic">
        <section class="academic-hero admin-page-hero">
          <div class="academic-hero-copy admin-page-hero-copy">
            <span class="academic-hero-icon admin-page-hero-icon"><i data-lucide="book-open-check"></i></span>
            <div><span class="academic-eyebrow admin-page-eyebrow">Academic Support</span><h2>Tutoring &amp; Mentoring</h2><p>Track grades, mentoring, recovery, and competition accommodations.</p></div>
          </div>
          <aside class="academic-authority-note admin-page-hero-side">
            <i data-lucide="shield-check"></i>
            <div><strong>OCA assigns mentors</strong><span>OCA records the need and evidence.</span></div>
          </aside>
        </section>

        <section class="academic-metrics" aria-label="Academic support summary">
          <article><span class="is-blue"><i data-lucide="file-check-2"></i></span><div><strong>{{ $academicMonitoringReports->total() }}</strong><small>Grade reports</small></div></article>
          <article><span class="is-red"><i data-lucide="triangle-alert"></i></span><div><strong><?= count($probationStudents) ?></strong><small>Probation cases</small></div></article>
          <article><span class="is-green"><i data-lucide="users-round"></i></span><div><strong><?= count($activeMentorships) ?></strong><small>Active mentorships</small></div></article>
          <article><span class="is-gold"><i data-lucide="calendar-check-2"></i></span><div><strong><?= count($academicAccommodations) ?></strong><small>Competition notices</small></div></article>
          <article class="<?= array_sum($academicSupportIntegrity) > 0 ? 'has-warning' : '' ?>"><span class="is-amber"><i data-lucide="scan-search"></i></span><div><strong><?= array_sum($academicSupportIntegrity) ?></strong><small>Evidence gaps</small></div></article>
        </section>

        <?php if (array_sum($academicSupportIntegrity) > 0): ?>
          <section class="academic-integrity-alert">
            <i data-lucide="info"></i>
            <div><strong>Existing records need governance review</strong><p>ARTEMIS did not invent missing approvals or rewrite live records. Found: <?= (int) $academicSupportIntegrity['duplicate_active_students'] ?> student(s) with duplicate active mentorships, <?= (int) $academicSupportIntegrity['legacy_mentor_evidence_gaps'] ?> active mentorship(s) without complete authority evidence, and <?= (int) $academicSupportIntegrity['failing_report_status_gaps'] ?> failing-report status inconsistency(ies).</p></div>
          </section>
        <?php endif; ?>

        @include('partials.admin_excuse_requests')

        <section class="academic-layout academic-layout-main">
          <article class="academic-panel">
            <header class="academic-panel-head"><div><span>Recovery queue</span><h3>Students on academic probation</h3><p>Clear only after reviewing submitted passing-course evidence.</p></div><span class="academic-count"><?= count($probationStudents) ?> case<?= count($probationStudents) === 1 ? '' : 's' ?></span></header>
            <div id="probationCaseList" class="academic-case-list">
              <?php if (!$probationStudents): ?>
                <div class="academic-empty"><i data-lucide="badge-check"></i><strong>No active probation cases</strong><span>New failing-grade reports will appear here.</span></div>
              <?php else: ?>
                <?php foreach ($probationStudents as $student): ?>
                  <div class="academic-case-card" data-probation-card="<?= (int) $student['user_id'] ?>">
                    <div class="academic-avatar"><?= e(strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1))) ?></div>
                    <div class="academic-case-copy"><div><strong><?= e($student['first_name'].' '.$student['last_name']) ?></strong><span><?= e($student['id_number']) ?> &middot; <?= e($student['course'] ?: 'Course not recorded') ?></span></div><p><?= e($student['probation_reason'] ?: 'Failing grade under verification') ?></p><small>Since <?= e(format_date($student['probation_started_at'], 'M j, Y')) ?></small></div>
                    <details class="academic-inline-action"><summary>Review clearance <i data-lucide="chevron-down"></i></summary><div><label>Passing-grade reference<input class="academic-clearance-reference" placeholder="Verified report / grade reference"></label><label>OCA verification note<textarea class="academic-clearance-note" rows="2" placeholder="Identify the failed course and evidence reviewed"></textarea></label><button type="button" class="clear-probation-btn" data-id="<?= (int) $student['user_id'] ?>"><i data-lucide="shield-check"></i> Verify &amp; clear probation</button></div></details>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </article>

          <article class="academic-panel" id="academicGradeLedger">
            <header class="academic-panel-head"><div><span>Evidence ledger</span><h3>Grade reports</h3><p>Review grade evidence submitted by students.</p></div><span class="academic-count">{{ $academicMonitoringReports->total() }} {{ Str::plural('report', $academicMonitoringReports->total()) }}</span></header>
            <div id="academicReportList" class="academic-report-list">
              <?php if ($academicMonitoringReports->isEmpty()): ?>
                <div class="academic-empty"><i data-lucide="file-clock"></i><strong>{{ $academicMonitoringReports->total() ? 'No reports on this page' : 'No grade reports yet' }}</strong><span>{{ $academicMonitoringReports->total() ? 'Go to the first page to review submissions.' : 'Midterm and final submissions will appear here.' }}</span></div>
              <?php else: ?>
                <?php foreach ($academicMonitoringReports as $report): ?>
                  <?php $verificationStatus = $report['verification_status'] ?? 'Submitted'; $gradeImport = json_decode($report['grade_import'] ?? '', true) ?: []; ?>
                  <div id="admin-academic-report-<?= (int) $report['report_id'] ?>" class="academic-report-row academic-report-review" data-academic-report="<?= (int) $report['report_id'] ?>">
                    <span class="academic-report-state <?= $report['has_failing_grade'] ? 'is-failing' : 'is-passing' ?>"><i data-lucide="<?= $report['has_failing_grade'] ? 'triangle-alert' : 'file-check-2' ?>"></i></span>
                    <div>
                      <strong><?= e($report['first_name'].' '.$report['last_name']) ?></strong><span><?= e($report['term']) ?> &middot; AY <?= e($report['academic_year']) ?> &middot; <?= e($report['semester']) ?> Semester</span>
                      <small><?= $report['has_failing_grade'] ? ($verificationStatus === 'Verified' ? 'Failing grade confirmed' : 'Possible failing grade reported') : 'Grade evidence submitted' ?><?= $report['gwa'] !== null ? ' · GWA '.e($gradeImport['gwa'] ?? $report['gwa']) : '' ?></small>
                      @include('partials.academic_report_courses', ['courses' => $gradeImport['courses'] ?? []])
                      @if (!empty($report['grade_ai_status']))
                        @include('partials.academic_grade_ai_review')
                      @elseif (!empty($report['grade_document_check']))
                        <small>{{ $report['grade_document_check'] }}</small>
                      @endif
                    </div>
                    <div class="academic-report-actions">
                      <span class="academic-verification-badge is-<?= e(strtolower($verificationStatus)) ?>"><?= e($verificationStatus) ?></span>
                      <?php if (!empty($report['grade_document_path'])): ?><a href="<?= e(route('academic.reports.document', ['reportId' => $report['report_id']])) ?>" target="_blank" rel="noopener"><i data-lucide="paperclip"></i> View evidence</a><?php else: ?><em>Legacy: no file</em><?php endif; ?>
                      <?php if (!empty($report['verification_notes'])): ?><p class="academic-verification-note"><b><?= e($report['verified_by_name'] ?: 'OCA reviewer') ?>:</b> <?= e($report['verification_notes']) ?></p><?php endif; ?>
                      @if (!empty($report['grade_source_reference']))<small>{{ $report['grade_source_reference'] }}</small>@endif
                      <?php if ($verificationStatus === 'Submitted' && !empty($report['grade_document_path'])): ?>
                        <details class="academic-verification-action">
                          <summary>Record finding <i data-lucide="chevron-down"></i></summary>
                          <div>
                            @if (!empty($report['grade_document_sha256']))
                              <label>Portal or Registrar reference<input class="academic-grade-source" type="text" maxlength="180" placeholder="Source checked and date or reference no."></label>
                              <label>Confirmed finding<select class="academic-grade-finding"><option value="">Select finding</option><option value="Passing">No failing grade confirmed</option><option value="Failing">Failing grade confirmed</option></select></label>
                            @endif
                            <label>OCA verification note<textarea class="academic-verification-notes" rows="2" placeholder="State the document checked and the finding"></textarea></label>
                            <div><button type="button" class="academic-report-decision is-return" data-decision="Returned"><i data-lucide="rotate-ccw"></i> Return</button><button type="button" class="academic-report-decision is-verify" data-decision="Verified"><i data-lucide="badge-check"></i> Verify evidence</button></div>
                          </div>
                        </details>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
              @if ($academicMonitoringReports->hasPages() && $academicMonitoringReports->count())
                <nav class="flex flex-wrap items-center gap-2" aria-label="Grade report pages">
                  @if ($academicMonitoringReports->previousPageUrl())
                    <a class="event-secondary-btn" href="{{ $academicMonitoringReports->previousPageUrl() }}">Previous</a>
                  @endif
                  <span class="academic-count">Page {{ $academicMonitoringReports->currentPage() }} of {{ $academicMonitoringReports->lastPage() }}</span>
                  @if ($academicMonitoringReports->nextPageUrl())
                    <a class="event-secondary-btn" href="{{ $academicMonitoringReports->nextPageUrl() }}">Next</a>
                  @endif
                </nav>
              @elseif ($academicMonitoringReports->total() && $academicMonitoringReports->isEmpty())
                <a class="event-secondary-btn" href="{{ $academicMonitoringReports->url(1) }}">First page</a>
              @endif
            </div>
          </article>
        </section>

        <section class="academic-layout academic-layout-mentoring">
          <article class="academic-panel academic-form-panel">
            <header class="academic-panel-head"><div><span>OCA support</span><h3>Assign a mentor</h3><p>Record the mentor, support plan, and target completion date.</p></div><i data-lucide="user-round-check"></i></header>
            <div class="academic-form-grid">
              <label>Student Artist<select id="mentorshipStudentInput"><option value="">Select a Student Artist&hellip;</option><?php foreach ($studentRoster as $s): ?><option value="<?= (int) $s['user_id'] ?>"><?= e($s['first_name'].' '.$s['last_name'].' ('.$s['id_number'].')') ?></option><?php endforeach; ?></select></label>
              <label>Identification basis<select id="mentorshipReasonInput"><option>Voluntary Request</option><option>Failing Grade</option><option>Appeal Admission Recruit</option></select></label>
              <label>OCA assignment reference<input id="mentorshipOcaReferenceInput" placeholder="OCA assignment no."></label>
              <label>Assigned mentor<input id="mentorshipNameInput" placeholder="Faculty mentor name"></label>
              <label>Target completion date<input id="mentorshipTargetDateInput" type="date"></label>
              <label class="academic-form-wide">Support plan<textarea id="mentorshipSupportPlanInput" rows="3" placeholder="Coursework support, meeting schedule, time management, and monitoring plan"></textarea></label>
            </div>
            <button type="button" id="assignMentorBtn" class="academic-primary-btn"><i data-lucide="clipboard-check"></i> Save OCA assignment</button>
          </article>

          <article class="academic-panel">
            <header class="academic-panel-head"><div><span>Active support</span><h3>Mentorships in progress</h3><p>Mentorship continues throughout academic probation.</p></div><span class="academic-count"><?= count($activeMentorships) ?> active</span></header>
            <div id="mentorshipsTableBody" class="academic-mentor-list"></div>
          </article>
        </section>

        <section class="academic-panel academic-accommodation-panel">
          <header class="academic-panel-head"><div><span>Competition continuity</span><h3>Official notice &amp; academic accommodation</h3><p>Record the OCA notice and catch-up plan at least five days before the competition.</p></div><i data-lucide="calendar-range"></i></header>
          <details class="academic-form-drawer">
            <summary><span><i data-lucide="plus"></i><strong>Create competition notice</strong><small>Every new record starts at For Transmittal</small></span><i data-lucide="chevron-down"></i></summary>
            <div class="academic-form-grid academic-accommodation-form">
              <label>Student Artist<select id="accStudentInput"><option value="">Select a Student Artist&hellip;</option><?php foreach ($studentRoster as $s): ?><option value="<?= (int) $s['user_id'] ?>"><?= e($s['first_name'].' '.$s['last_name'].' ('.$s['id_number'].')') ?></option><?php endforeach; ?></select></label>
              <label>Related event <span>(optional)</span><select id="accEventInput"><option value="">No linked ARTEMIS event</option><?php foreach ($events as $event): ?><option value="<?= (int) $event['event_id'] ?>"><?= e($event['title']) ?></option><?php endforeach; ?></select></label>
              <label>Notice date<input type="date" id="accNoticeDateInput"></label>
              <label>Competition date<input type="date" id="accCompetitionDateInput"></label>
              <label>OCA notice reference<input id="accCommunicationInput" placeholder="Letter / memorandum no."></label>
              <label class="academic-form-wide">Catch-up plan<textarea id="accCatchupInput" rows="3" placeholder="Faculty consultation, make-up work or alternative assignment, and due dates"></textarea></label>
              <button type="button" id="saveAccommodationBtn" class="academic-primary-btn"><i data-lucide="send"></i> Save for transmittal</button>
            </div>
          </details>
          <div id="academicAccommodationList" class="academic-accommodation-list">
            <?php if (!$academicAccommodations): ?>
              <div class="academic-empty"><i data-lucide="calendar-x"></i><strong>No competition notices</strong><span>Create a notice when a Student Artist needs an official academic accommodation.</span></div>
            <?php else: ?>
              <?php $accommodationTransitions = ['For Transmittal' => 'Transmitted', 'Transmitted' => 'Acknowledged', 'Acknowledged' => 'Completed']; ?>
              <?php foreach ($academicAccommodations as $record): ?>
                <?php $nextAccommodationStatus = $accommodationTransitions[$record['excuse_status']] ?? null; ?>
                <article class="academic-accommodation-card" data-accommodation-card="<?= (int) $record['accommodation_id'] ?>">
                  <div class="academic-accommodation-top"><div><span class="academic-avatar"><?= e(strtoupper(substr($record['student_name'], 0, 1))) ?></span><div><strong><?= e($record['student_name']) ?></strong><small><?= e($record['id_number']) ?> &middot; <?= e($record['event_title'] ?: 'External / unlinked competition') ?></small></div></div><span class="academic-stage-badge" data-stage="<?= e(strtolower(str_replace(' ', '-', $record['excuse_status']))) ?>"><?= e($record['excuse_status']) ?></span></div>
                  <div class="academic-accommodation-meta"><span><i data-lucide="calendar-clock"></i><b><?= e(format_date($record['competition_date'], 'M j, Y')) ?></b><small>Competition</small></span><span><i data-lucide="mail-check"></i><b><?= e($record['communication_reference']) ?></b><small>OCA notice</small></span>@if ($record['dean_transmittal_reference'])<span><i data-lucide="landmark"></i><b>{{ $record['dean_transmittal_reference'] }}</b><small>Historical Dean transmittal</small></span>@endif</div>
                  <p><strong>Catch-up plan:</strong> <?= e($record['catchup_plan']) ?></p>
                  <?php if ($nextAccommodationStatus): ?>
                    <div class="academic-next-action"><div><small>Next controlled action</small><strong><?= e($nextAccommodationStatus) ?></strong></div>
                      <?php if ($nextAccommodationStatus === 'Acknowledged'): ?><input class="accommodation-evidence-input" placeholder="College acknowledgement reference"><?php elseif ($nextAccommodationStatus === 'Completed'): ?><input class="accommodation-evidence-input" placeholder="Completion / catch-up evidence note"><?php endif; ?>
                      <button type="button" class="advance-accommodation-btn" data-id="<?= (int) $record['accommodation_id'] ?>" data-next="<?= e($nextAccommodationStatus) ?>"><i data-lucide="arrow-right"></i> Record <?= e($nextAccommodationStatus) ?></button>
                    </div>
                  <?php else: ?>
                    <div class="academic-complete-state"><i data-lucide="circle-check-big"></i><span><strong>Accommodation completed</strong><small><?= e($record['completion_note'] ?: 'Completion recorded') ?></small></span></div>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>
      </div>

      @include('partials.admin_student_archive')

      <!-- SETTINGS -->
      <div class="admin-section settings-workspace hidden flex-col gap-5" data-section="settings">
        <section class="admin-page-hero">
          <div class="admin-page-hero-copy"><span class="admin-page-hero-icon"><i data-lucide="settings-2"></i></span><div><span class="admin-page-eyebrow">Workspace configuration</span><h2>System settings</h2><p>Maintain the displayed institutional information and internal application service targets used by the OCA workspace.</p></div></div>
          <div class="admin-page-hero-side"><i data-lucide="info"></i><span><strong>Configuration boundary</strong>Service targets support monitoring only and never replace Work Instruction deadlines.</span></div>
        </section>
        <div class="admin-settings-grid">
        <div class="modern-card bg-white rounded-2xl p-6 border border-gray-100" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
          <h3 class="font-semibold text-sm mb-4" style="color:#1a1a2e;">System Information</h3>
          <div class="flex flex-col gap-3">
            <div><label for="set_systemName" class="text-xs text-gray-600 block mb-1">System Name</label><input id="set_systemName" value="<?= e($systemSettings['systemName']) ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="set_institution" class="text-xs text-gray-600 block mb-1">Institution</label><input id="set_institution" value="<?= e($systemSettings['institution']) ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="set_office" class="text-xs text-gray-600 block mb-1">Office</label><input id="set_office" value="<?= e($systemSettings['office']) ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="set_academicYear" class="text-xs text-gray-600 block mb-1">Academic Year</label><input id="set_academicYear" value="<?= e($systemSettings['academicYear']) ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
          </div>
        </div>
        <div class="modern-card bg-white rounded-2xl p-6 border border-gray-100" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
          <h3 class="font-semibold text-sm mb-4" style="color:#1a1a2e;">Admin Account</h3>
          <div class="flex flex-col gap-3">
            <div><label for="set_adminName" class="text-xs text-gray-600 block mb-1">Administrator Name</label><input id="set_adminName" value="<?= e(trim($admin['first_name'] . ' ' . $admin['last_name'])) ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="set_email" class="text-xs text-gray-600 block mb-1">Email</label><input id="set_email" type="email" value="<?= e($admin['email']) ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="set_role" class="text-xs text-gray-600 block mb-1">Role</label><input id="set_role" value="<?= e($adminRoleLabel) ?>" readonly class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-gray-50 text-gray-500"></div>
          </div>
        </div>
        <div class="modern-card rounded-2xl p-5 border <?= mail_is_configured() ? 'border-green-100 bg-green-50' : 'border-amber-100 bg-amber-50' ?>">
          <div class="flex items-start gap-3"><i data-lucide="<?= mail_is_configured() ? 'mail-check' : 'mail-warning' ?>" class="w-5 h-5 flex-shrink-0" style="color:<?= mail_is_configured() ? '#15803D' : '#92400E' ?>;"></i><div><h3 class="font-semibold text-sm" style="color:#1a1a2e;">Email delivery status</h3><p class="text-xs mt-1 text-gray-600"><?= mail_is_configured() ? 'SMTP credentials are configured. A real inbox delivery test is still required before production sign-off.' : 'SMTP credentials are not configured. ARTEMIS will log and skip outbound messages until MAIL_USERNAME and MAIL_PASSWORD are set.' ?></p></div></div>
        </div>
        <div class="modern-card bg-white rounded-2xl p-6 border border-gray-100" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
          <h3 class="font-semibold text-sm" style="color:#1a1a2e;">Application Service Targets</h3>
          <p class="text-xs text-gray-500 mt-1 mb-4">Internal monitoring goals only; these do not replace Work Instruction deadlines or automatically change a decision.</p>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div><label for="set_slaPending" class="text-xs text-gray-600 block mb-1">Pending (days)</label><input id="set_slaPending" type="number" min="1" max="90" step="1" value="<?= (int) $systemSettings['slaPendingDays'] ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="set_slaUnderReview" class="text-xs text-gray-600 block mb-1">Under Review (days)</label><input id="set_slaUnderReview" type="number" min="1" max="90" step="1" value="<?= (int) $systemSettings['slaUnderReviewDays'] ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
            <div><label for="set_slaEvaluation" class="text-xs text-gray-600 block mb-1">Evaluation (days)</label><input id="set_slaEvaluation" type="number" min="1" max="90" step="1" value="<?= (int) $systemSettings['slaEvaluationDays'] ?>" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
          </div>
        </div>
        </div>
        <button type="button" id="saveSettingsBtn" class="modern-btn px-6 py-3 rounded-xl text-sm font-semibold text-white w-fit flex items-center gap-2 hover:opacity-90 transition-opacity disabled:opacity-60" style="background:#B11226;"><i data-lucide="save" class="w-4 h-4" aria-hidden="true"></i> <span id="saveSettingsLabel" aria-live="polite">Save Changes</span></button>
        @include('partials.admin_landing_gallery')
        @include('partials.admin_policy_registry')
      </div>
    </main>

    <!-- MOBILE BOTTOM NAV -->
    <nav class="shell-mobilenav float-glass float-shadow lg:hidden fixed z-30">
      <div class="flex items-stretch">
        <button type="button" data-section-link="dashboard" class="admin-mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1" data-sec="dashboard"><div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all" style="background:#FEE2E2;"><i data-lucide="layout-dashboard" class="w-4 h-4" style="color:#B11226;"></i></div><span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#B11226;">Dashboard</span></button>
        <button type="button" data-section-link="applications" class="admin-mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1" data-sec="applications"><div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="file-text" class="w-4 h-4" style="color:#4B5563;"></i></div><span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Apps</span></button>
        <button type="button" data-section-link="events" class="admin-mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1" data-sec="events"><div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="calendar" class="w-4 h-4" style="color:#4B5563;"></i></div><span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Events</span></button>
        <button type="button" data-section-link="announcements" class="admin-mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1" data-sec="announcements"><div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="bell" class="w-4 h-4" style="color:#4B5563;"></i></div><span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Notices</span></button>
        <button type="button" id="moreMenuBtn" class="flex-1 flex flex-col items-center justify-center py-2.5 gap-1"><div class="w-10 h-8 flex items-center justify-center rounded-xl" id="moreMenuIconWrap"><i data-lucide="more-horizontal" class="w-4 h-4" style="color:#4B5563;"></i></div><span class="text-[10px] font-medium leading-none" style="color:#4B5563;" id="moreMenuLabel">More</span></button>
      </div>
    </nav>
  </div>
</div>

<!-- MORE MENU SHEET -->
<div id="moreMenuBackdrop" class="hidden fixed inset-0 bg-black/40 z-40 lg:hidden"></div>
<div id="moreMenuSheet" class="hidden fixed bottom-0 left-0 right-0 z-50 bg-white rounded-t-3xl lg:hidden" style="padding-bottom: calc(env(safe-area-inset-bottom) + 0.5rem);">
  <div class="w-10 h-1 bg-gray-200 rounded-full mx-auto mt-3 mb-4"></div>
  <div class="admin-more-content">
    <h2>All modules</h2>
    <?php foreach (config('admin_workspace.groups') as $group): $moreItems = array_values(array_filter($group['items'], fn ($module) => !in_array($module['key'], ['dashboard','applications','events','announcements'], true))); if (!$moreItems) continue; ?>
    <section class="admin-more-group"><h3><?= e($group['label']) ?></h3>
      <?php foreach ($moreItems as $module): ?>
      <button type="button" data-section-link="<?= e($module['key']) ?>" class="more-menu-item"><i data-lucide="<?= e($module['icon']) ?>"></i><span><?= e($module['label']) ?></span></button>
      <?php endforeach; ?>
    </section>
    <?php endforeach; ?>
  </div>
</div>

<!-- VIEW APPLICATION MODAL -->
<div id="viewAppModal" class="review-dialog-backdrop hidden fixed inset-0 z-50" data-review-pane="evidence">
  <div role="dialog" aria-modal="true" aria-labelledby="applicationReviewTitle" class="review-dialog">
    <x-review-dialog-header heading-id="applicationReviewTitle" title="Application review" subtitle-id="viewAppCode">
      <button type="button" class="review-dialog-close view-app-close" aria-label="Close application details"><i data-lucide="x" aria-hidden="true"></i></button>
    </x-review-dialog-header>
    @include('partials.application_review_progress', ['progressId' => 'viewAppProgress'])
    <div class="review-dialog-switch" role="tablist" aria-label="Application review panels">
      <button type="button" id="reviewEvidenceTab" role="tab" aria-controls="applicationReviewEvidence" aria-selected="true" data-review-pane="evidence"><i data-lucide="files" aria-hidden="true"></i> Evidence</button>
      <button type="button" id="reviewDecisionTab" role="tab" aria-controls="applicationReviewDecision" aria-selected="false" data-review-pane="decision"><i data-lucide="clipboard-check" aria-hidden="true"></i> OCA review</button>
    </div>
    <div class="review-dialog-layout">
      <section id="applicationReviewEvidence" class="review-dialog-pane" aria-labelledby="applicationReviewEvidenceTitle">
      <x-review-dialog-pane-heading heading-id="applicationReviewEvidenceTitle" icon="files">Application evidence</x-review-dialog-pane-heading>
      <div class="review-dialog-scroll" role="region" aria-label="Submitted evidence" tabindex="0">
      <section class="review-applicant" aria-labelledby="viewAppApplicantDetails">
        <div class="review-applicant-identity"><h4 id="viewAppApplicantDetails">Applicant details</h4><div id="viewAppStatus" aria-label="Current status"></div></div>
        <dl class="review-applicant-meta">
          <div><dt>Student ID</dt><dd id="viewAppStudentId"></dd></div>
          <div><dt>Course</dt><dd id="viewAppCourse"></dd></div>
          <div><dt>Application</dt><dd id="viewAppType"></dd></div>
          <div><dt>Submitted</dt><dd id="viewAppDate"></dd></div>
        </dl>
      </section>
<section id="viewAppPerformanceArea" class="application-performance-review hidden" aria-label="Audition video and AI assessment">
  <div id="viewAppVideoBox" class="review-dialog-media hidden">
    <div class="review-dialog-media-heading">
      <h4>Audition video</h4>
      <a id="viewAppVideoOriginal" class="review-dialog-media-link" target="_blank" rel="noopener noreferrer"><span>Open video</span> <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <video id="viewAppVideo" controls playsinline preload="metadata" aria-label="Submitted audition video"></video>
    <iframe id="viewAppDrivePreview" title="Audition video on Google Drive" allow="fullscreen" referrerpolicy="no-referrer" hidden></iframe>
    <p id="viewAppDriveNote" class="review-dialog-video-note" hidden>If Drive cannot play the video, check the sharing settings or request an MP4 upload.</p>
    <p id="viewAppVideoError" class="review-dialog-video-note" hidden>Video playback is unavailable. Use Open video to try the submitted file.</p>
  </div>
  <section id="viewAppPerformerIdentity" class="application-performer-identity" aria-labelledby="viewAppPerformerTitle" hidden>
    <div class="application-performer-heading">
      <h4 id="viewAppPerformerTitle">Performer identity</h4>
      <strong data-identity-status role="status"></strong>
    </div>
    <p data-identity-detail></p>
    <a data-identity-reference target="_blank" rel="noopener" hidden>Open reference photo</a>
  </section>

<div id="viewAppIntelligenceBox" class="hidden application-intelligence-review">
        <div class="application-intelligence-heading"><span><i data-lucide="scan-line"></i></span><div><strong>AI video assessment</strong><small>Compare with the submitted video</small></div><em id="viewAppIntelligenceRecommendation"></em></div>
        <div id="viewAppAiScoreHero" class="application-ai-score-hero" aria-live="polite"></div>
        <p id="videoScoreMessage" class="text-sm text-gray-700 my-2" role="status"></p>
        <button type="button" class="ar-btn soft" id="retryVideoScore" hidden>Retry video scoring</button>
        <details class="application-intelligence-more">
          <summary><span>Score breakdown &amp; evidence</span><i data-lucide="chevron-down"></i></summary>
          <div id="viewAppAiRubric" class="application-ai-rubric"></div>
          <div id="viewAppTalentDeclarations" class="application-intelligence-talents"></div>
          <div id="viewAppIntelligenceFindings" class="application-intelligence-findings"></div>
          <p><i data-lucide="shield-check"></i>Complete automatic dance ratings satisfy scoring. OCA records the admission decision.</p>
        </details>
      </div>
</section>
      <div id="viewAppDetailsBox" class="hidden bg-gray-50 rounded-xl p-3">
        <div class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1"><i data-lucide="align-left" class="w-3 h-3"></i> Student's Description</div>
        <p class="text-xs text-gray-700" id="viewAppDetailsText" style="white-space:pre-wrap;"></p>
      </div>
      <div id="viewAppDocsBox" class="hidden">
        <div class="text-xs font-medium text-gray-500 mb-2 flex items-center gap-1"><i data-lucide="paperclip" class="w-3 h-3"></i> Submitted files</div>
        <div class="flex flex-col gap-1.5" id="viewAppDocsList"></div>
      </div>
      <div id="viewAppFollowUp" class="hidden application-review-context-card">
        <h4 class="text-xs font-semibold">Organizer documents due after approval</h4>
        <p class="mt-1 text-xs text-gray-600">Request these documents from the inviting organization.</p>
        <ul class="mt-2 list-disc pl-5 text-xs text-gray-700" id="viewAppFollowUpList"></ul>
      </div>
      <div id="viewAppCallBox" class="hidden application-review-context-card"></div>
<div id="viewAppAuditionRatingsBox" class="hidden bg-gray-50 rounded-xl p-3">
        <div class="text-xs font-medium text-gray-500 mb-2 flex items-center gap-1"><i data-lucide="clipboard-check" class="w-3 h-3"></i> Trainer/Evaluator Evidence <span class="text-[10px] ml-auto">Advisory; OCA decides</span></div>
        <div class="flex flex-col gap-2" id="viewAppAuditionRatingsList"></div>
      </div>
<div id="viewAppEndorsementsBox" class="hidden bg-gray-50 rounded-xl p-3">
        <div class="text-xs font-medium text-gray-500 mb-2 flex items-center gap-1"><i data-lucide="badge-check" class="w-3 h-3"></i> Trainer Endorsement Evidence</div>
        <div class="flex flex-col gap-2" id="viewAppEndorsementsList"></div>
      </div>
<div id="viewAppPathfitBox" class="hidden bg-gray-50 rounded-xl p-3">
        <div class="text-xs font-medium text-gray-500 mb-2 flex items-center gap-1"><i data-lucide="book-open" class="w-3 h-3"></i> PATHFit evidence</div>
        <div class="flex flex-col gap-2 text-xs text-gray-600" id="viewAppPathfitMatrix"></div>
        <button type="button" id="insertPathfitJustificationBtn" class="mt-2 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#B11226; color:#fff;">Insert Justification into Remarks</button>
      </div>
      <div id="viewAppHistoryBox" class="hidden application-review-history-card"><div class="text-xs font-medium text-gray-500 mb-2 flex items-center gap-1"><i data-lucide="history" class="w-3 h-3"></i> Activity history</div><div id="viewAppHistoryList"></div></div>
      </div>
      </section>
      <section id="applicationReviewDecision" class="review-dialog-pane" aria-labelledby="applicationReviewDecisionTitle">
      <x-review-dialog-pane-heading heading-id="applicationReviewDecisionTitle" icon="clipboard-check">OCA review</x-review-dialog-pane-heading>
      <div class="review-dialog-scroll" role="region" aria-label="OCA review details" tabindex="0">
      <div id="viewAppAssistantBox" class="application-review-assistant"></div>
      <details class="review-stage-details"><summary><span>Stage timing &amp; responsibility</span><span id="viewAppTimingBadge"></span><i data-lucide="chevron-down" aria-hidden="true"></i></summary><div id="viewAppWorkflowBox" class="rounded-xl border border-gray-200 bg-white p-3"></div></details>

      <div id="viewAppEvaluatorBox" class="hidden application-evaluator-card">
        <div class="application-evaluator-heading"><span><i data-lucide="user-round-check"></i></span><div><strong>Trainer / evaluator</strong><small>Choose an active evaluator. Check any schedule overlap.</small></div></div>
        <div id="viewAppAssignedEvaluators" class="application-evaluator-assigned"></div>
        <div id="viewAppEvaluatorControls" class="application-evaluator-controls">
          <label for="viewAppEvaluatorSelect">Add an evaluator</label>
          <div><select id="viewAppEvaluatorSelect"><option value="">Select active trainer...</option></select><button type="button" id="viewAppAssignEvaluatorBtn"><i data-lucide="user-plus"></i><span>Assign</span></button></div>
        </div>
        <p id="viewAppEvaluatorHint" class="application-evaluator-hint"></p>
      </div>


      <details id="viewAppMoreDetails" class="application-review-more">
        <summary><span><i data-lucide="list-collapse"></i><span><strong>Verification &amp; placement</strong><small>Checks and supporting context</small></span></span><i data-lucide="chevron-down"></i></summary>
        <div class="application-review-more-content">
<div id="viewAppReadinessBox" class="application-review-readiness"></div>
      <div id="viewAppEligibilityBox" class="hidden rounded-xl p-3 border">
        <div class="text-xs font-medium mb-2 flex items-center gap-1" style="color:#374151;"><i data-lucide="shield-check" class="w-3 h-3"></i> <span id="viewAppEligibilityTitle">Eligibility Check</span> <span id="viewAppEligibilityVerdict" class="ml-auto text-[10px] font-semibold px-2 py-0.5 rounded-full"></span></div>
        <div class="flex flex-col gap-1.5" id="viewAppEligibilityList"></div>
        <div id="viewAppEligibilityMeta" class="mt-2 pt-2 border-t text-[10px] text-gray-500"></div>
      </div>
      <div id="viewAppPlacementBox" class="hidden bg-gray-50 rounded-xl p-3">
        <div class="text-xs font-medium text-gray-500 mb-2 flex items-center gap-1"><i data-lucide="target" class="w-3 h-3"></i> Suggested RPAG placement</div>
        <div class="flex flex-col gap-1.5" id="viewAppPlacementList"></div>
      </div>
        </div>
      </details>



      <div id="viewAppStipendBox" class="hidden bg-gray-50 rounded-xl p-3">
        <div class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> Stipend · ₱60 per verified hour</div>
        <p class="text-xs text-gray-700">Hours claimed: <span class="font-semibold" id="viewAppHours"></span> &rarr; Estimate before verification: <span class="font-semibold" style="color:#B11226;" id="viewAppStipendAmount"></span></p>
      </div>
      <div id="viewAppBantogBox" class="hidden bg-gray-50 rounded-xl p-3">
        <div class="text-xs font-medium text-gray-500 mb-2 flex items-center gap-1"><i data-lucide="award" class="w-3 h-3"></i> BANTOG Evaluation — <span id="viewAppBantogCategory"></span></div>
        <div class="grid grid-cols-3 gap-2 mb-2">
          <div><label for="bantogScoreTraining" class="text-[10px] text-gray-500 block mb-1">Training/Seminar (0-20)</label><input type="number" id="bantogScoreTraining" min="0" max="20" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 text-xs"></div>
          <div><label for="bantogScoreProduction" class="text-[10px] text-gray-500 block mb-1">Production (0-40)</label><input type="number" id="bantogScoreProduction" min="0" max="40" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 text-xs"></div>
          <div><label for="bantogScoreAward" class="text-[10px] text-gray-500 block mb-1">Award Achieved (0-40)</label><input type="number" id="bantogScoreAward" min="0" max="40" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 text-xs"></div>
        </div>
        <div class="mb-2">
          <label for="bantogAwardTitle" class="text-[10px] text-gray-500 block mb-1">Award / Honor (recorded by OCA)</label>
          <select id="bantogAwardTitle" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 text-xs bg-white">
            <option value="">&mdash; Not yet decided &mdash;</option>
            <?php foreach (ARTEMIS_BANTOG_AWARDS as $group => $titles): ?>
              <optgroup label="<?= e($group) ?>">
                <?php foreach ($titles as $title): ?>
                  <option value="<?= e($title) ?>"><?= e($title) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="flex items-center justify-between">
          <p class="text-xs text-gray-600">Total: <span class="font-semibold" style="color:#B11226;" id="bantogScoreTotal">0</span>/100</p>
          <button type="button" id="saveBantogScoreBtn" class="px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#B11226; color:#fff;">Save Score &amp; Award</button>
        </div>
      </div>
      <div id="viewAppBenefitBox" class="hidden bg-green-50 rounded-xl p-3 border border-green-100">
        <div class="text-xs font-medium text-green-700 mb-2 flex items-center gap-1"><i data-lucide="gift" class="w-3 h-3"></i> Granted Benefit — <span id="benefitTypeLabel"></span></div>
        <div class="grid grid-cols-2 gap-2 mb-2">
          <div id="benefitAmountWrap"><label for="benefitAmount" class="text-[10px] text-gray-500 block mb-1">Amount (Php)</label><input type="number" id="benefitAmount" step="0.01" min="0" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 text-xs"></div>
          <div id="benefitGradeWrap"><label for="benefitGrade" class="text-[10px] text-gray-500 block mb-1">Grade</label><input type="number" id="benefitGrade" step="0.01" min="1" max="5" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 text-xs"></div>
          <div><label for="benefitSemester" class="text-[10px] text-gray-500 block mb-1">Semester</label><select id="benefitSemester" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 text-xs bg-white"><option value="">&mdash;</option><option value="1st">1st</option><option value="2nd">2nd</option><option value="Summer">Summer</option></select></div>
          <div><label for="benefitStatus" class="text-[10px] text-gray-500 block mb-1">Status</label><select id="benefitStatus" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 text-xs bg-white"><option value="Active">Active</option><option value="Expired">Expired</option><option value="Revoked">Revoked</option></select></div>
        </div>
        <div class="flex items-center justify-between gap-2"><a id="benefitCompletionLink" target="_blank" rel="noopener" class="hidden text-xs font-semibold items-center gap-1" style="color:#15803D;"><i data-lucide="paperclip" class="w-3.5 h-3.5"></i>View completion attachment</a><button type="button" id="saveBenefitBtn" class="px-3 py-1.5 rounded-lg text-xs font-semibold ml-auto" style="background:#15803D; color:#fff;">Save Benefit</button></div>
      </div>
      <div id="viewPathfitTransmitted" class="hidden rounded-xl border border-emerald-100 bg-emerald-50 p-3 text-sm font-medium text-emerald-700" role="status">Grade transmittal recorded</div>
      <div id="viewAppRemarksBox" class="hidden bg-yellow-50 rounded-xl p-3 border border-yellow-100">
        <div class="text-xs font-medium text-yellow-700 mb-1 flex items-center gap-1"><i data-lucide="message-square" class="w-3 h-3"></i> Admin Remark</div>
        <p class="text-xs text-yellow-800" id="viewAppRemarksText"></p>
      </div>
      </div>
      <footer class="review-dialog-actions review-dialog-actions-admin">
        <button type="button" id="viewAdvanceBtn" class="review-dialog-primary-action flex items-center justify-center gap-2"><i data-lucide="arrow-right" aria-hidden="true"></i><span>Move to next stage</span></button>
        <button type="button" id="viewApproveBtn" class="review-action-approve py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 disabled:cursor-not-allowed transition-opacity"><i data-lucide="circle-check" class="w-4 h-4"></i><span>Approve</span></button>
        <button type="button" id="viewRejectBtn" class="review-action-reject py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 disabled:cursor-not-allowed transition-opacity"><i data-lucide="circle-x" class="w-4 h-4"></i><span>Reject</span></button>
        <button type="button" id="viewCorrectionBtn" class="py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 disabled:cursor-not-allowed transition-opacity" style="background:#FFEDD5; color:#9A3412;"><i data-lucide="file-warning" class="w-4 h-4"></i><span>Request Corrections</span></button>
        <button type="button" id="viewPathfitTransmitBtn" class="hidden review-dialog-primary-action"><i data-lucide="send" aria-hidden="true"></i> Record grade transmittal</button>
        <button type="button" id="viewAddRemarkBtn" class="review-action-remark py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-opacity" title="Add or edit application remark"><i data-lucide="message-square" class="w-4 h-4"></i> Add note</button>
      </footer>
      </section>
    </div>
  </div>
</div>

<!-- REMARKS MODAL -->
<div id="remarksModal" class="hidden fixed inset-0 z-50 items-end sm:items-center justify-center sm:p-4 bg-black/50 modal-backdrop-anim">
  <div class="bg-white rounded-t-3xl sm:rounded-2xl w-full sm:max-w-lg overflow-hidden relative modal-panel-anim" style="box-shadow: 0 24px 60px rgba(0,0,0,0.22);">
    <div class="sm:hidden w-10 h-1 bg-gray-200 rounded-full mx-auto mt-3"></div>
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
      <div><h3 id="remarksModalTitle" class="font-bold text-sm sm:text-base" style="color:#1a1a2e;">Add / Edit Remark</h3><p class="text-xs text-gray-500" id="remarksAppLabel"></p></div>
      <button type="button" id="remarksCloseBtn" class="w-10 h-10 -mr-2 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors flex-shrink-0" aria-label="Close remarks"><i data-lucide="x" class="w-5 h-5 text-gray-600"></i></button>
    </div>
    <div class="p-6 flex flex-col gap-4">
      <div id="remarksCorrectionFields" class="hidden">
        <label for="remarksCorrectionKind" class="block text-xs font-medium text-gray-600">What needs correction?</label>
        <select id="remarksCorrectionKind" class="adm-input modern-input mt-1.5 w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm">
          <option value="documents">Supporting documents or information</option>
          <option value="audition_video">Replace the audition video</option>
        </select>
      </div>
      <div><label for="remarksText" class="text-xs font-medium text-gray-600 block mb-1.5">Remarks / Notes</label><textarea id="remarksText" rows="5" placeholder="Enter your remarks or feedback for this application..." class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none resize-none"></textarea></div>
      <div id="remarksAuthorityFields" class="hidden rounded-2xl border border-gray-100 bg-gray-50 p-4 space-y-3">
        <div class="flex items-start gap-3"><span class="w-9 h-9 rounded-xl flex items-center justify-center bg-white border border-gray-100" style="color:#B11226;"><i data-lucide="stamp" class="w-4 h-4"></i></span><div><div class="text-xs font-semibold" style="color:#1a1a2e;">Structured decision authority</div><p class="text-[11px] text-gray-500 mt-0.5">Recorded by <?= e(trim($admin['first_name'] . ' ' . $admin['last_name'])) ?> as OCA Administrator.</p></div></div>
        <label class="block"><span class="text-xs font-medium text-gray-600">Official decision / release reference <em class="text-red-600 not-italic">Required</em></span><input id="remarksDecisionReference" class="adm-input modern-input mt-1.5 w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm" placeholder="e.g. OCA-DEC-2026-014"></label>
        <label class="block"><span class="text-xs font-medium text-gray-600">Decision date <em class="text-red-600 not-italic">Required</em></span><input id="remarksDecisionDate" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d')) ?>" class="adm-input modern-input mt-1.5 w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm"></label>
        <div id="remarksPanelSummary" class="hidden text-xs rounded-xl border px-3 py-2.5"></div>
      </div>
      <div class="flex gap-3">
        <button type="button" id="remarksCancelBtn" class="flex-1 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">Cancel</button>
        <button type="button" id="remarksSaveBtn" class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white flex items-center justify-center gap-2 disabled:opacity-40 hover:opacity-90 transition-opacity" style="background:#B11226;"><i data-lucide="send" class="w-4 h-4"></i> Save Remark</button>
      </div>
    </div>
  </div>
</div>

<!-- DELETE EVENT CONFIRM -->
<div id="deleteEventModal" class="hidden fixed inset-0 z-[60] items-center justify-center p-4 bg-black/50 modal-backdrop-anim">
  <div class="bg-white rounded-2xl p-6 w-full max-w-sm modal-panel-anim" style="box-shadow: 0 24px 60px rgba(0,0,0,0.22);">
    <div class="w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4" style="background:#FEE2E2;"><i data-lucide="trash-2" class="w-5 h-5" style="color:#B11226;"></i></div>
    <h3 class="font-bold text-center text-sm mb-1" style="color:#1a1a2e;">Delete Event?</h3>
    <p class="text-xs text-gray-500 text-center mb-5" id="deleteEventLabel">This event will be permanently removed.</p>
    <div class="flex gap-3">
      <button type="button" id="deleteEventCancelBtn" class="flex-1 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">Cancel</button>
      <button type="button" id="deleteEventConfirmBtn" class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity" style="background:#B11226;">Delete</button>
    </div>
  </div>
</div>

<!-- GENERIC CONFIRM (reject application / delete announcement, etc.) -->
<div id="confirmActionModal" class="hidden fixed inset-0 z-[60] items-center justify-center p-4 bg-black/50 modal-backdrop-anim">
  <div class="bg-white rounded-2xl p-6 w-full max-w-sm modal-panel-anim" style="box-shadow: 0 24px 60px rgba(0,0,0,0.22);">
    <div class="w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4" style="background:#FEE2E2;"><i data-lucide="alert-triangle" class="w-5 h-5" style="color:#B11226;"></i></div>
    <h3 class="font-bold text-center text-sm mb-1" style="color:#1a1a2e;" id="confirmActionTitle">Are you sure?</h3>
    <p class="text-xs text-gray-500 text-center mb-5" id="confirmActionMessage"></p>
    <div class="flex gap-3">
      <button type="button" id="confirmActionCancelBtn" class="flex-1 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">Cancel</button>
      <button type="button" id="confirmActionConfirmBtn" class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition-opacity" style="background:#B11226;">Confirm</button>
    </div>
  </div>
</div>

<!-- ADD/EDIT EVENT MODAL -->
<div id="eventModal" class="event-editor-modal hidden fixed inset-0 z-50 items-end sm:items-center justify-center sm:p-4 modal-backdrop-anim">
  <div class="event-editor-panel modal-panel-anim">
    <header><div class="event-editor-title"><span><i data-lucide="calendar-plus-2"></i></span><div><small>Event operations</small><h3 id="eventModalTitle">Create a new event</h3><p>Choose Training for group attendance or another event type for public registration.</p></div></div><button type="button" id="eventModalCloseBtn" class="event-modal-close" aria-label="Close event form"><i data-lucide="x"></i></button></header>
    <div class="event-editor-body">
      <input type="hidden" id="eventIdInput">
      <section class="event-form-section"><div class="event-form-section-heading"><span>01</span><div><strong>Event identity</strong><small>Training events are visible only to the selected group and staff.</small></div></div><div class="event-form-grid">
        <label class="event-form-wide"><span>Event title <em>Required</em></span><input id="eventTitleInput" placeholder="e.g. Cultural Night 2026" class="adm-input modern-input"></label>
        <label><span>Event type</span><select id="eventTypeInput" class="adm-input modern-input"><?php foreach (['Cultural Night', 'Festival', 'Awards Night', 'Competition', 'Seminar/Workshop', 'Conference', 'Training', 'Other'] as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></label>
        <label class="event-form-wide" data-training-only hidden>
          <span>Active RPAG group <em>Required</em></span>
          <select id="eventGroupInput" class="adm-input modern-input">
            <option value="">{{ $trainingData['groups']->count() ? 'Select a group' : 'No groups with active members' }}</option>
            @include('partials.training_groups', ['groups' => $trainingData['groups']])
          </select>
          <small>Active members are added automatically. No separate registration is needed.</small>
        </label>
        <label><span>Audience</span><input id="eventAudienceInput" placeholder="e.g. All Students" class="adm-input modern-input"></label>
        <label class="event-form-wide"><span>Public event summary <small>Optional</small></span><textarea id="eventDescriptionInput" rows="3" placeholder="Add only information participants need to know&hellip;" class="adm-input modern-input"></textarea></label>
      </div></section>
      <section class="event-form-section"><div class="event-form-section-heading"><span>02</span><div><strong>Schedule and operating state</strong><small>Time and venue support schedule-conflict detection.</small></div></div><div class="event-form-grid">
        <label><span>Date <em>Required</em></span><input id="eventDateInput" type="date" class="adm-input modern-input"></label>
        <label><span data-event-optional>Time <small>Optional</small></span><span data-training-only hidden>Start (PHT) <em>Required</em></span><input id="eventTimeInput" type="time" class="adm-input modern-input"></label>
        <label data-training-only hidden><span>End (PHT) <em>Required</em></span><input id="eventEndInput" type="time" class="adm-input modern-input"></label>
        <label data-training-only hidden><span>Break (minutes)</span><input id="eventBreakInput" type="number" min="0" max="720" value="0" class="adm-input modern-input"></label>
        <label class="event-form-wide"><span>Publish on the calendar <small>Philippine time</small></span><input id="eventPublishAt" type="datetime-local" class="adm-input modern-input"><small>Planning keeps this event private. Choose Upcoming to publish immediately or set a release time.</small></label>
        <label class="event-form-wide"><span>Location / venue <em data-training-only hidden>Required</em></span><input id="eventLocationInput" placeholder="e.g. OCA Cultural Arts Studio" class="adm-input modern-input"></label>
        <label><span>Expected attendees</span><input id="eventAttendeesInput" type="number" min="0" placeholder="e.g. 120" class="adm-input modern-input"></label>
        <label><span>Status</span><select id="eventStatusInput" class="adm-input modern-input"><?php foreach (['Planning','Upcoming','Ongoing','Completed','Cancelled'] as $s): ?><option value="{{ $s }}">{{ ['Planning' => 'Planning · Private draft', 'Upcoming' => 'Upcoming · Approved for publication'][$s] ?? $s }}</option><?php endforeach; ?></select></label>
      </div></section>
      <section class="event-form-section"><div class="event-form-section-heading"><span>03</span><div><strong>RSVP safeguards</strong><small>These gates are enforced again by the server during RSVP and QR check-in.</small></div></div><div class="event-gate-grid">
        <label class="event-travel-gate"><input type="checkbox" id="eventRequiresTravelInput"><span><i data-lucide="bus-front"></i><strong>Off-campus travel acknowledgment</strong><small>Require the Student Artist to accept travel and logistics terms before RSVP.</small></span></label>
        <label class="event-restriction-field"><span>Approved application requirement <small>Optional</small></span><select id="eventRequiresTypeInput" class="adm-input modern-input"><option value="">Open to all Student Artists</option><?php foreach ($modules as $mod): ?><option value="<?= e($mod['code']) ?>">Approved <?= e($mod['label']) ?> application only</option><?php endforeach; ?></select><small>Useful for invitation-only events such as recognition or benefit activities.</small></label>
      </div></section>
      <section class="event-form-section event-outcome-section"><div class="event-form-section-heading"><span>04</span><div><strong>Post-competition outcome</strong><small>Required for completed competitions.</small></div></div><label><span>Result or report reference</span><textarea id="eventResultInput" rows="3" placeholder="e.g. Champion, Folkloric Dance category — official results reference&hellip;" class="adm-input modern-input"></textarea></label><p><i data-lucide="bar-chart-3"></i>Completed competitions, seminars/workshops, and conferences feed QEO Objectives 6&ndash;8.</p></section>
    </div>
    <footer><div><i data-lucide="info"></i><span id="eventFooterTip">Only Upcoming events accept new RSVPs.</span></div><div><button type="button" id="eventCancelBtn" class="event-secondary-btn">Cancel</button><button type="button" id="eventSaveBtn" class="events-primary-btn"><i data-lucide="save"></i><span id="eventSaveLabel">Save event</span></button></div></footer>
  </div>
</div>

<!-- EVENT ATTENDEES MODAL -->
<div id="attendeesModal" class="event-attendance-modal hidden fixed inset-0 z-50 items-end sm:items-center justify-center sm:p-4 modal-backdrop-anim">
  <div class="event-attendance-panel modal-panel-anim">
    <header><div class="event-attendance-title"><span><i data-lucide="users-round"></i></span><div><small>Attendance operations</small><h3>RSVP and check-in roster</h3><p id="attendeesModalSubtitle"></p></div></div><button type="button" id="attendeesModalCloseBtn" class="event-modal-close" aria-label="Close attendees list"><i data-lucide="x"></i></button></header>
    <div class="event-attendance-summary"><div><strong id="attendeeRegisteredCount">0</strong><span>Registered</span></div><div><strong id="attendeeAttendedCount">0</strong><span>Attended</span></div><div><strong id="attendeeAbsentCount">0</strong><span>Absent</span></div><div><strong id="attendeeCancelledCount">0</strong><span>Cancelled</span></div></div>
    <div class="event-attendance-body">
      <section>
        <section id="practiceRosterSection" class="event-practice-roster hidden" aria-labelledby="practiceRosterHeading">
          <div class="event-attendance-section-heading"><h4 id="practiceRosterHeading">Practice RSVP</h4><span id="practiceRosterCount" role="status"></span></div>
          <ul id="practiceRosterList" class="event-roster-list"></ul>
        </section>
        <div class="event-attendance-section-heading"><div><span class="events-section-kicker">Student Artist roster</span><h4>Official attendance</h4></div><span id="attendeeRosterCount">0 records</span></div>
        <div id="attendeesTableBody" class="event-roster-list"></div>
      </section>
      <aside>
        <div class="event-attendance-section-heading"><div><span class="events-section-kicker">Verification log</span><h4>Official QR attempts</h4></div></div><div id="checkinAuditList" class="event-checkin-audit"></div>
      </aside>
    </div>
    <footer><p><i data-lucide="scan-line"></i>QR scanning validates the Student Artist, active RSVP, event state, eligibility, acknowledgments, and duplicates.</p><button type="button" id="openScanModeBtn" class="event-scan-btn"><i data-lucide="qr-code"></i><span>Open QR scanner</span></button></footer>
  </div>
</div>

<!-- QR SCAN MODE MODAL -->
<div id="scanModal" class="hidden fixed inset-0 z-[60] items-end sm:items-center justify-center sm:p-4 bg-black/70 modal-backdrop-anim">
  <div class="bg-white rounded-t-3xl sm:rounded-2xl w-full sm:max-w-sm overflow-hidden relative modal-panel-anim" style="box-shadow: 0 24px 60px rgba(0,0,0,0.3);">
    <div class="sm:hidden w-10 h-1 bg-gray-200 rounded-full mx-auto mt-3"></div>
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100" style="background:#1a1a2e;">
      <div><h3 class="font-bold text-white text-sm">Scan Event Attendance</h3><p class="text-xs text-white/60" id="scanModalSubtitle"></p></div>
      <button type="button" id="scanModalCloseBtn" class="w-10 h-10 -mr-2 rounded-full flex items-center justify-center hover:bg-white/10 transition-colors flex-shrink-0" aria-label="Close scanner"><i data-lucide="x" class="w-5 h-5 text-white/70"></i></button>
    </div>
    <div class="p-5 flex flex-col gap-3">
      <fieldset class="flex gap-4 text-sm">
        <legend class="sr-only">Attendance scan mode</legend>
        <label class="flex items-center gap-2"><input type="radio" name="eventScanMode" value="in" checked> Time In</label>
        <label class="flex items-center gap-2"><input type="radio" name="eventScanMode" value="out"> Time Out</label>
      </fieldset>
      <div class="relative rounded-xl overflow-hidden bg-black" style="aspect-ratio:1/1;">
        <video id="scanVideo" class="w-full h-full object-cover" playsinline muted></video>
        <div class="absolute inset-0 pointer-events-none" style="box-shadow: inset 0 0 0 3px rgba(255,255,255,0.35);"></div>
      </div>
      <canvas id="scanCanvas" class="hidden"></canvas>
      <div id="scanStatusBox" class="rounded-xl p-3 text-center text-xs font-medium" style="background:#F3F4F6; color:#6B7280;">Point the camera at a student's QR code.</div>
      <div id="scanCameraError" class="hidden rounded-xl p-3 text-center text-xs" style="background:#FEE2E2; color:#B91C1C;"></div>
    </div>
  </div>
</div>

<!-- ADD/EDIT ANNOUNCEMENT MODAL -->
<div id="annModal" class="announcement-editor hidden fixed inset-0 z-50 items-end sm:items-center justify-center sm:p-4 bg-black/50 modal-backdrop-anim" role="dialog" aria-modal="true" aria-labelledby="annModalTitle">
  <div class="announcement-editor-panel bg-white rounded-t-3xl sm:rounded-2xl w-full sm:max-w-md overflow-hidden relative modal-panel-anim" style="box-shadow: 0 24px 60px rgba(0,0,0,0.22);">
    <div class="sm:hidden w-10 h-1 bg-gray-200 rounded-full mx-auto mt-3"></div>
    <div class="announcement-editor-head flex items-center justify-between px-5 py-4 border-b border-gray-100">
      <div class="announcement-editor-heading"><span><i data-lucide="megaphone"></i></span><div><small>Office communications</small><h3 class="font-bold text-sm" id="annModalTitle">New Announcement</h3><p>Write a notice and choose who receives it.</p></div></div>
      <button type="button" id="annModalCloseBtn" class="w-10 h-10 -mr-2 rounded-full flex items-center justify-center hover:bg-white/10 transition-colors flex-shrink-0" aria-label="Close announcement form"><i data-lucide="x" class="w-5 h-5 text-white/70"></i></button>
    </div>
    <div class="announcement-editor-body p-5 flex flex-col gap-3.5" style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom));">
      <input type="hidden" id="annIdInput">
      <div><label for="annTitleInput" class="text-xs text-gray-500 block mb-1">Title</label><input id="annTitleInput" maxlength="200" required placeholder="Announcement title..." class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none"></div>
      <div><label for="annContentInput" class="text-xs text-gray-500 block mb-1">Message / Details</label><textarea id="annContentInput" rows="3" placeholder="Details students will see under the title..." class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none resize-none"></textarea></div>
      <div><label for="annTypeInput" class="text-xs text-gray-500 block mb-1">Type</label>
        <select id="annTypeInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
          <?php foreach (['Audition','Stipend','Academic','General','Event'] as $t): ?><option><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label for="annAudienceInput" class="text-xs text-gray-500 block mb-1">Target Audience</label>
        <select id="annAudienceInput" class="adm-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
          <?php foreach (['All Students','Cultural Artists','Active Members','Trainers','All Staff'] as $a): ?><option><?= e($a) ?></option><?php endforeach; ?>
        </select>
      </div>
      <label class="flex items-center gap-2 rounded-xl border border-red-100 bg-red-50 px-3 py-2.5 text-xs text-red-900"><input type="checkbox" id="annUrgentInput" class="rounded border-red-200 text-red-700 focus:ring-red-600"><span><strong>Urgent notice</strong> &mdash; highlight this announcement for its intended audience.</span></label>
      <div class="announcement-editor-footer flex gap-3 pt-1">
        <button type="button" id="annCancelBtn" class="flex-1 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50">Cancel</button>
        <button type="button" id="annSaveBtn" class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white flex items-center justify-center gap-2 disabled:opacity-40 hover:opacity-90" style="background:#B11226;"><i data-lucide="send" class="w-4 h-4"></i> <span id="annSaveLabel">Publish</span></button>
      </div>
    </div>
  </div>
</div>

<!-- ADMISSION APPEAL REVIEW MODAL -->
<div id="appealReviewModal" class="appeal-review-modal hidden fixed inset-0 items-center justify-center" role="dialog" aria-modal="true" aria-labelledby="appealReviewTitle">
  <section class="appeal-review-panel modal-panel-anim relative overflow-hidden flex flex-col">
    <header class="appeal-review-header">
      <div class="appeal-review-identity"><span><i data-lucide="clipboard-check"></i></span><div><p id="appealReviewReference"></p><h3 id="appealReviewTitle">Review admission appeal</h3><small>Prospective applicant evidence workspace</small></div></div>
      <button id="appealReviewClose" type="button" aria-label="Close appeal review"><i data-lucide="x"></i></button>
    </header>
    <div id="appealReviewBody" class="appeal-review-body overflow-y-auto"></div>
  </section>
</div>

<!-- TALENT ALTERNATIVE FITS MODAL (viewport-level so it stays centered while scrolling) -->
<div id="talentAlternativesModal" class="talent-alternatives-modal hidden" aria-hidden="true">
  <div class="talent-alternatives-backdrop" data-talent-modal-close></div>
  <section class="talent-alternatives-dialog" role="dialog" aria-modal="true" aria-labelledby="talentAlternativesTitle">
    <header class="talent-modal-header">
      <div class="talent-modal-identity"><span id="talentModalAvatar" class="talent-avatar">SA</span><div><span class="talent-match-eyebrow">Alternative talent fits</span><h3 id="talentAlternativesTitle">Student Artist</h3><p id="talentModalMeta">Recorded profile</p></div></div>
      <button type="button" id="talentAlternativesClose" aria-label="Close alternative fits"><i data-lucide="x"></i></button>
    </header>
    <div class="talent-modal-primary"><span><i data-lucide="sparkle"></i>Primary recommendation</span><div><strong id="talentModalPrimary">Not available</strong><b id="talentModalPrimaryScore">0.0</b></div></div>
    <div class="talent-modal-body"><div class="talent-modal-list-heading"><span>Other suitable disciplines</span><strong id="talentModalAlternativeCount">0 matches</strong></div><div id="talentModalAlternativeList" class="talent-modal-alternative-list"></div></div>
    <footer class="talent-modal-footer"><div><i data-lucide="shield-check"></i><span><strong>For human review</strong>Compare evidence and operational needs before confirming placement.</span></div><button type="button" data-talent-modal-close>Done</button></footer>
  </section>
</div>

<!-- RPAG MEMBER EVIDENCE MODAL -->
<div id="rpagMemberModal" class="rpag-member-modal hidden" aria-hidden="true">
  <div class="rpag-member-backdrop" data-rpag-modal-close></div>
  <section class="rpag-member-dialog" role="dialog" aria-modal="true" aria-labelledby="rpagMemberTitle">
    <header class="rpag-member-modal-header">
      <div class="talent-modal-identity"><span id="rpagMemberAvatar" class="talent-avatar">SA</span><div><span class="talent-match-eyebrow">Member evidence workspace</span><h3 id="rpagMemberTitle">Student Artist</h3><p id="rpagMemberMeta">RPAG member profile</p></div></div>
      <button type="button" id="rpagMemberClose" aria-label="Close member evidence workspace"><i data-lucide="x"></i></button>
    </header>
    <div class="rpag-member-tabs" role="tablist" aria-label="Member evidence areas">
      <button type="button" class="is-active" data-rpag-tab="membership" role="tab" aria-selected="true"><i data-lucide="badge-check"></i>Membership</button>
      <button type="button" data-rpag-tab="review" role="tab" aria-selected="false"><i data-lucide="notebook-pen"></i>Progress</button>
      <button type="button" data-rpag-tab="participation" role="tab" aria-selected="false"><i data-lucide="calendar-check-2"></i>Activity <small>Optional</small></button>
    </div>
    <div class="rpag-member-modal-body">
      <form id="rpagMembershipForm" class="rpag-member-panel" data-rpag-panel="membership">
        <div class="rpag-panel-intro"><div><span>Verified membership record</span><h4>Record exact RPAG standing</h4><p>Do not derive dates or semester counts from the legacy years-active value.</p></div><span id="rpagLegacyTenure" class="rpag-legacy-pill">Legacy tenure: unknown</span></div>
        <div class="rpag-next-action"><div><span>Next OCA action</span><p id="rpagMemberNextAction"></p><p id="rpagMemberEvidenceNote"></p></div></div>
        <div class="rpag-form-grid">
          <label class="rpag-toggle-field"><span>Current membership</span><span class="rpag-toggle-row"><input id="rpagActiveMember" type="checkbox"><span><strong>Active RPAG member</strong><small>Turn off only when the current membership is inactive.</small></span></span></label>
          <label><span>Standing status</span><select id="rpagStandingStatus"><option>Needs Verification</option><option>Good Standing</option><option>Development Support</option><option>Inactive</option></select></label>
          <label><span>Membership started (if known)</span><input id="rpagMembershipStartedAt" type="date"></label>
          <label><span>Exact active semesters</span><input id="rpagActiveSemesters" type="number" min="0" max="30" placeholder="Leave blank if unverified"></label>
          <label><span>Member role</span><input id="rpagMemberRole" maxlength="100" placeholder="e.g. Lead performer, section member"></label>
          <label><span>Membership verified date</span><input id="rpagMembershipVerifiedAt" type="date"></label>
          <label class="rpag-form-wide"><span>Certification / registry reference</span><input id="rpagCertificateReference" maxlength="150" placeholder="Required together with verification date"></label>
          <label class="rpag-form-wide"><span>Development goal</span><textarea id="rpagDevelopmentGoal" rows="3" maxlength="1500" placeholder="Specific next skill, role, or leadership milestone"></textarea></label>
          <label><span>Next review date</span><input id="rpagNextReviewAt" type="date"></label>
        </div>
        <div class="rpag-form-actions"><p><i data-lucide="shield-check"></i>Membership evidence supports review; it does not automatically grant benefits.</p><button type="submit"><i data-lucide="save"></i>Save membership record</button></div>
      </form>

      <div class="rpag-member-panel hidden" data-rpag-panel="participation">
        <div class="rpag-two-column">
          <form id="rpagParticipationForm" class="rpag-evidence-form">
            <div class="rpag-panel-intro"><div><span>Optional activity history</span><h4>Add supporting evidence</h4><p>Attendance appears automatically. Add a record only when needed for a benefit or application.</p></div></div>
            <div class="rpag-form-grid is-compact">
              <label><span>Activity type</span><select id="rpagActivityType" required><option>Regular Training</option><option>Special Training</option><option>Rehearsal</option><option>Seminar / Workshop</option><option>Immersion / Outreach</option><option>Competition</option><option>Performance</option><option>Other</option></select></label>
              <label><span>Activity date</span><input id="rpagActivityDate" type="date" required></label>
              <label class="rpag-form-wide"><span>Activity title</span><input id="rpagActivityTitle" maxlength="180" required placeholder="Workshop, rehearsal, production, or competition"></label>
              <label><span>Hours</span><input id="rpagActivityHours" type="number" min="0" max="999.99" step="0.25" placeholder="Optional"></label>
              <label><span>Member role</span><input id="rpagActivityRole" maxlength="120" placeholder="Optional"></label>
              <label class="rpag-form-wide"><span>Evidence reference</span><input id="rpagActivityEvidence" maxlength="180" required placeholder="Attendance sheet, report, certificate, or file control number"></label>
              <label><span>Verification</span><select id="rpagActivityVerification"><option>Pending</option><option>Verified</option><option>Rejected</option></select></label>
              <label class="rpag-form-wide"><span>Notes</span><textarea id="rpagActivityNotes" rows="2" maxlength="2000" placeholder="Optional factual notes"></textarea></label>
            </div>
            <div class="rpag-form-actions"><span></span><button type="submit"><i data-lucide="file-plus-2"></i>Add optional activity</button></div>
          </form>
          <section class="rpag-history-panel" aria-labelledby="rpagParticipationHistoryTitle"><div class="rpag-history-heading"><div><span>Supporting evidence</span><h4 id="rpagParticipationHistoryTitle">Activity history</h4></div><b id="rpagParticipationHistoryCount">0</b></div><div id="rpagParticipationHistory" class="rpag-history-list"></div></section>
        </div>
      </div>

      <div class="rpag-member-panel hidden" data-rpag-panel="review">
        <div class="rpag-two-column">
          <form id="rpagReviewForm" class="rpag-evidence-form">
            <div class="rpag-panel-intro"><div><span id="rpagDevelopmentStatus">Development review</span><h4>Document progress and next action</h4><p>Use observed training and performance evidence; final assignments remain human decisions.</p></div></div>
            <div class="rpag-form-grid is-compact">
              <label><span>Review date</span><input id="rpagReviewDate" type="date" required></label>
              <label><span>Next review date</span><input id="rpagReviewNextAt" type="date"></label>
              <label class="rpag-form-wide"><span>Progress summary</span><textarea id="rpagReviewSummary" rows="3" maxlength="2500" required></textarea></label>
              <label class="rpag-form-wide"><span>Observed strengths</span><textarea id="rpagReviewStrengths" rows="2" maxlength="2000"></textarea></label>
              <label class="rpag-form-wide"><span>Development needs</span><textarea id="rpagReviewNeeds" rows="2" maxlength="2000" required></textarea></label>
              <label class="rpag-form-wide"><span>Action plan</span><textarea id="rpagReviewPlan" rows="3" maxlength="2500" required></textarea></label>
            </div>
            <div class="rpag-form-actions"><span></span><button type="submit"><i data-lucide="notebook-pen"></i>Record progress review</button></div>
          </form>
          <section class="rpag-history-panel" aria-labelledby="rpagReviewHistoryTitle"><div class="rpag-history-heading"><div><span>Review trail</span><h4 id="rpagReviewHistoryTitle">Progress review history</h4></div><b id="rpagReviewHistoryCount">0</b></div><div id="rpagReviewHistory" class="rpag-history-list"></div></section>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- TOAST -->
<div id="toast" class="hidden fixed bottom-24 left-1/2 z-[100] px-5 py-3 rounded-xl text-white text-sm font-medium items-center gap-2" style="transform: translateX(-50%); box-shadow: 0 8px 24px rgba(0,0,0,0.18);">
  <i data-lucide="check-circle" id="toastIcon" class="w-4 h-4"></i>
  <span id="toastMsg"></span>
</div>

<script src="<?= APP_URL ?>/assets/js/application-review-progress.js?v=<?= filemtime(public_path('assets/js/application-review-progress.js')) ?>"></script>
<script>
var CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
var APP_URL = <?= json_encode(APP_URL) ?>;
var rpagQueueRequest;
var STATUS_BG = { Approved: '#DCFCE7', Pending: '#FEF9C3', 'Under Review': '#DBEAFE', Evaluation: '#F3E8FF', Incomplete: '#FFEDD5', Rejected: '#FEE2E2' };
var STATUS_TEXT = { Approved: '#15803D', Pending: '#92400E', 'Under Review': '#1D4ED8', Evaluation: '#7C3AED', Incomplete: '#9A3412', Rejected: '#B91C1C' };
var STATUS_DOT = { Approved: '#22C55E', Pending: '#F59E0B', 'Under Review': '#3B82F6', Evaluation: '#A855F7', Incomplete: '#F97316', Rejected: '#EF4444' };
var PROGRESS_STAGES = <?= json_encode(ARTEMIS_PROGRESS_STAGES) ?>;
var PROGRESS_STAGES_BY_TYPE = <?= json_encode(application_progress_stages_by_type()) ?>;
function stagesFor(typeCode) { return PROGRESS_STAGES_BY_TYPE[typeCode] || PROGRESS_STAGES; }
var MODULES = <?= json_encode($modules) ?>;

var APPLICATIONS = <?= json_encode(array_map(function ($a) use ($documentsByApp, $benefitByApp, $eligibilityByApp, $reviewAssistantByApp, $profilesByUser, $placementByUser, $auditionRatingsByApp, $auditionIntelligenceByApp, $talentDeclarationsByApp, $historyByApp, $workflowByApp, $assignmentsByCall, $trainerAvailabilityByCall, $decisionRecordByApp, $panelCompletionByApp, $externalFollowUpByApp) {
    $benefit = $benefitByApp[$a['application_id']] ?? null;
    $callId = (int) ($a['audition_call_id'] ?? 0);
    $callAvailability = $trainerAvailabilityByCall[$callId] ?? [];
    $availabilityByTrainer = [];
    foreach ($callAvailability as $availability) {
        $availabilityByTrainer[(int) $availability['trainerId']] = $availability;
    }
    return [
        'appId' => (int) $a['application_id'],
        'code' => $a['application_code'],
        'name' => $a['first_name'] . ' ' . $a['last_name'],
        'studentId' => $a['id_number'],
        'type' => $a['type_code'] === 'appeal_admission' ? 'Historical Admission Record (Read-only)' : $a['type_name'],
        'typeCode' => $a['type_code'],
        'pathfitGradeStatus' => $a['pathfit_grade_transmittal_status'] ?? null,
        'pathfitClass' => array_values(array_filter([$a['pathfit_subject_code'] ?? null, $a['pathfit_section'] ?? null,
            $a['pathfit_semester'] ?? null, $a['pathfit_academic_year'] ?? null])),
        'date' => format_date($a['submitted_at']),
        'submittedAt' => $a['submitted_at'],
        'status' => $a['status'],
        'stage' => (int) $a['current_stage'],
        'videoRevision' => (int) $a['audition_video_revision'],
        'externalFollowUp' => $externalFollowUpByApp[$a['application_id']] ?? [],
        'course' => $a['course'],
        'remarks' => $a['remarks'],
        'details' => $a['details'],
        'hoursClaimed' => $a['hours_claimed'] !== null ? (float) $a['hours_claimed'] : null,
        'bantogCategory' => $a['bantog_category'],
        'bantogAwardTitle' => $a['bantog_award_title'],
        'bantogScoreTraining' => $a['bantog_score_training'] !== null ? (int) $a['bantog_score_training'] : null,
        'bantogScoreProduction' => $a['bantog_score_production'] !== null ? (int) $a['bantog_score_production'] : null,
        'bantogScoreAward' => $a['bantog_score_award'] !== null ? (int) $a['bantog_score_award'] : null,
        'eligibility' => $eligibilityByApp[$a['application_id']] ?? ['eligible' => true, 'checks' => []],
        'reviewAssistant' => $reviewAssistantByApp[$a['application_id']] ?? null,
        'profileTroupe' => $profilesByUser[(int) $a['user_id']]['troupe_name'] ?? null,
        'placement' => $placementByUser[(int) $a['user_id']] ?? [],
        'workflow' => $workflowByApp[$a['application_id']] ?? null,
        'auditionRatings' => array_map(function ($rating) {
            return ['trainer' => $rating['trainer_name'], 'score' => $rating['score'] !== null ? (float) $rating['score'] : null, 'rubricScores' => json_decode($rating['rubric_scores'] ?: 'null', true), 'aiSuggestions' => json_decode($rating['ai_suggestions_at_review'] ?? 'null'), 'decision' => $rating['decision'], 'remarks' => $rating['remarks'], 'intelligenceReview' => $rating['intelligence_review'], 'ratedAt' => $rating['rated_at']];
        }, $auditionRatingsByApp[$a['application_id']] ?? []),
        'talentDeclarations' => array_map(fn ($declaration) => ['category' => $declaration['category_name'], 'proficiency' => $declaration['proficiency_level'], 'primary' => (bool) $declaration['is_primary'], 'source' => $declaration['source']], $talentDeclarationsByApp[$a['application_id']] ?? []),
        'intelligence' => isset($auditionIntelligenceByApp[$a['application_id']]) ? [
            'resumeStatus' => $auditionIntelligenceByApp[$a['application_id']]['resume_status'],
            'resumeFindings' => $auditionIntelligenceByApp[$a['application_id']]['resume_findings'],
            'presentationStatus' => $auditionIntelligenceByApp[$a['application_id']]['presentation_status'],
            'presentationFindings' => $auditionIntelligenceByApp[$a['application_id']]['presentation_findings'],
            ...\App\Services\AuditionIntelligenceService::ocaVideoReview(
                $auditionIntelligenceByApp[$a['application_id']], $a['application_code'], (int) $a['user_id'],
                (int) $a['audition_video_revision'], $profilesByUser[$a['user_id']]['photo_path'] ?? null
            ),
            'recommendation' => $auditionIntelligenceByApp[$a['application_id']]['system_recommendation'],
            'engine' => $auditionIntelligenceByApp[$a['application_id']]['engine'],
            'humanDecisionRequired' => (bool) $auditionIntelligenceByApp[$a['application_id']]['human_decision_required'],
        ] : null,
        'endorsements' => array_map(function ($endorsement) {
            return ['trainer' => $endorsement['trainer_name'], 'note' => $endorsement['note'], 'endorsedAt' => $endorsement['endorsed_at']];
        }, $endorsementsByApp[$a['application_id']] ?? []),
        'auditionCall' => $a['audition_call_id'] ? [
            'id' => (int) $a['audition_call_id'],
            'code' => $a['audition_call_code'],
            'title' => $a['audition_call_title'],
            'group' => $a['audition_call_group'],
            'schedule' => $a['audition_call_schedule'],
            'venue' => $a['audition_call_venue'],
            'completionRule' => $a['audition_completion_rule'] ?? 'all_assigned',
            'minimumEvaluatorCount' => $a['audition_minimum_evaluator_count'] !== null ? (int) $a['audition_minimum_evaluator_count'] : null,
            'assignedEvaluators' => array_map(function ($assignment) use ($availabilityByTrainer) {
                $availability = $availabilityByTrainer[(int) $assignment['trainer_id']] ?? [];
                return [
                    'trainerId' => (int) $assignment['trainer_id'],
                    'trainerName' => $assignment['trainer_name'],
                    'hasScheduleConflict' => !empty($availability['conflictCallCodes']),
                    'conflictCallCodes' => $availability['conflictCallCodes'] ?? [],
                ];
            }, $assignmentsByCall[$a['audition_call_id']] ?? []),
            'trainerOptions' => array_values(array_map(function ($availability) {
                return [
                    'id' => (int) $availability['trainerId'],
                    'name' => $availability['trainerName'],
                    'assigned' => (bool) $availability['assigned'],
                    'hasScheduleConflict' => !empty($availability['conflictCallCodes']),
                    'conflictCallCodes' => $availability['conflictCallCodes'],
                ];
            }, $callAvailability)),
        ] : null,
        'panelCompletion' => $panelCompletionByApp[$a['application_id']] ?? null,
        'decisionRecord' => isset($decisionRecordByApp[$a['application_id']]) ? [
            'authorityRole' => $decisionRecordByApp[$a['application_id']]['authority_role'],
            'authorityName' => $decisionRecordByApp[$a['application_id']]['authority_name'],
            'referenceNumber' => $decisionRecordByApp[$a['application_id']]['reference_number'],
            'decisionDate' => $decisionRecordByApp[$a['application_id']]['decision_date'],
            'outcome' => $decisionRecordByApp[$a['application_id']]['outcome'],
            'panelCompletionRule' => $decisionRecordByApp[$a['application_id']]['panel_completion_rule'],
            'assignedEvaluatorCount' => $decisionRecordByApp[$a['application_id']]['assigned_evaluator_count'] !== null ? (int) $decisionRecordByApp[$a['application_id']]['assigned_evaluator_count'] : null,
            'completedEvaluatorCount' => $decisionRecordByApp[$a['application_id']]['completed_evaluator_count'] !== null ? (int) $decisionRecordByApp[$a['application_id']]['completed_evaluator_count'] : null,
        ] : null,
        'reviewer' => $a['reviewer_name'],
        'decidedAt' => $a['decided_at'],
        'history' => array_map(fn ($h) => ['stage' => (int) $h['stage'], 'status' => $h['status'], 'remarks' => $h['remarks'], 'actor' => $h['changed_by_name'] ?: 'Actor unavailable', 'at' => $h['changed_at']], $historyByApp[$a['application_id']] ?? []),
        'benefit' => $benefit ? [
            'id' => (int) $benefit['benefit_id'],
            'type' => $benefit['benefit_type'],
            'academicYear' => $benefit['academic_year'],
            'semester' => $benefit['semester'],
            'amount' => $benefit['amount'] !== null ? (float) $benefit['amount'] : null,
            'grade' => $benefit['grade'] !== null ? (float) $benefit['grade'] : null,
            'status' => $benefit['status'],
            'completionUrl' => $benefit['completion_file_path'] ? route('benefits.completion-file.view', ['benefitId' => $benefit['benefit_id']]) : null,
        ] : null,
        'docs' => array_map(function ($d) { return ['id' => (int) $d['document_id'], 'name' => $d['file_name'], 'type' => $d['document_type'] ?? null, 'url' => route('applications.documents.view', ['documentId' => $d['document_id']]), 'screenable' => $d['screenable'], 'screening' => $d['screening'] ?? null]; }, $documentsByApp[$a['application_id']] ?? []),
    ];
}, $applications), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

var EVENT_TODAY = @json($eventToday);
var EVENTS = <?= json_encode(array_map(function ($e) use ($registrationsByEvent, $checkinAttemptsByEvent, $bantogPracticeRosterAvailable) {
    $registrations = array_map(function ($r) {
        return [
            'attendanceId' => (int) $r['attendance_id'],
            'name' => $r['first_name'] . ' ' . $r['last_name'],
            'idNumber' => $r['id_number'],
            'course' => $r['course'],
            'status' => $r['status'],
            'registeredAt' => format_date($r['registered_at'], 'M j, Y g:i A'),
            'markedAt' => $r['marked_at'] ? format_date($r['marked_at'], 'M j, Y g:i A') : null,
            'timeIn' => $r['time_in'] ? format_date($r['time_in'], 'M j, Y g:i A') : null,
            'timeOut' => $r['time_out'] && $r['time_in'] && $r['time_out'] > $r['time_in'] ? format_date($r['time_out'], 'M j, Y g:i A') : null,
            'durationMinutes' => $r['time_out'] && $r['time_in'] && $r['time_out'] > $r['time_in']
                ? intdiv(strtotime($r['time_out']) - strtotime($r['time_in']), 60) : null,
            'travelAcknowledged' => !empty($r['travel_acknowledged_at']),
            'conductAcknowledged' => !empty($r['conduct_acknowledged_at']),
            'notes' => $r['notes'],
        ];
    }, $registrationsByEvent[$e['event_id']] ?? []);
    $attempts = array_map(function ($attempt) {
        return ['outcome' => $attempt['outcome'], 'reason' => $attempt['reason'], 'studentName' => $attempt['student_name'], 'checkedByName' => $attempt['checked_by_name'], 'attemptedAt' => format_date($attempt['attempted_at'], 'M j, Y g:i A')];
    }, $checkinAttemptsByEvent[$e['event_id']] ?? []);
    $practiceRosterUrl = $bantogPracticeRosterAvailable && \App\Services\EventRegistration::practiceRequiresRpag($e)
        ? route('admin.events.practice-rsvps', $e['event_id'], false)
        : null;
    return ['publishAt' => $e['publish_at'] ?? null, 'id' => (int) $e['event_id'], 'sourceKey' => $e['source_key'], 'title' => $e['title'], 'description' => $e['description'], 'audience' => $e['audience'], 'eventType' => $e['event_type'], 'date' => format_date($e['event_date'], 'F j, Y'), 'rawDate' => $e['event_date'], 'rawEndDate' => $e['event_end_date'], 'time' => $e['event_time'] ? date('g:i A', strtotime($e['event_time'])) : null, 'rawTime' => $e['event_time'] ? date('H:i', strtotime($e['event_time'])) : null, 'location' => $e['location'], 'attendees' => $e['expected_attendees'] === null ? null : (int) $e['expected_attendees'], 'status' => $e['status'], 'requiresTravel' => (bool) $e['requires_travel'], 'requiresTypeCode' => $e['requires_type_code'], 'competitionResult' => $e['competition_result'], 'registrations' => $registrations, 'practiceRosterUrl' => $practiceRosterUrl, 'checkinAttempts' => $attempts, 'sourceUrl' => \App\Services\EventRegistration::sourceUrl($e), 'sourceNote' => $e['source_note'] ?? null, 'registrationMode' => $e['registration_mode'], 'registrationNote' => $e['registration_note'] ?? null];
}, \App\Services\EventSchedule::ordered($events, now()->toDateString())), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

var ANNOUNCEMENTS = <?= json_encode(array_map(function ($a) {
    return ['id' => (int) $a['announcement_id'], 'title' => $a['title'], 'content' => $a['content'], 'date' => format_date($a['created_at'], 'F j, Y'), 'type' => $a['tag'], 'audience' => $a['audience'] ?? 'All Students', 'isUrgent' => (bool) $a['is_urgent']];
}, $announcements), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

var TRAINER_RUBRIC = <?= json_encode(ARTEMIS_TRAINER_RUBRIC_CRITERIA) ?>;
var TRAINER_EVALUATIONS = <?= json_encode(array_map(function ($t) {
    return [
        'id' => (int) $t['evaluation_id'],
        'trainerName' => $t['trainer_name'],
        'discipline' => $t['discipline'],
        'scores' => array_intersect_key($t, array_flip(array_map(fn ($key) => 'score_'.$key, array_keys(ARTEMIS_TRAINER_RUBRIC_CRITERIA)))),
        'totalScore' => (int) $t['total_score'],
        'level' => $t['recommended_level'],
        'salaryGrade' => (int) $t['recommended_salary_grade'],
        'hourlyRate' => $t['hourly_rate'] !== null ? (float) $t['hourly_rate'] : null,
    ];
}, $trainerEvaluations), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;
var PATHFIT_MATRIX = <?= json_encode($pathfitMatrixJs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var HONORARIA = <?= json_encode(array_map(function ($h) {
    return [
        'id' => (int) $h['honorarium_id'],
        'personName' => $h['person_name'],
        'role' => $h['role'],
        'activityName' => $h['activity_name'],
        'activityDate' => format_date($h['activity_date'], 'M j, Y'),
        'discipline' => $h['discipline'],
        'amount' => $h['amount'] !== null ? (float) $h['amount'] : null,
    ];
}, $activityHonoraria), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var BANTOG_EVALUATORS = <?= json_encode(array_map(function ($e) {
    return ['id' => (int) $e['evaluator_id'], 'name' => $e['name'], 'position' => $e['position'], 'academicYear' => $e['academic_year']];
}, $bantogEvaluators), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var PARTNERS = <?= json_encode(array_map(function ($p) {
    return [
        'id' => (int) $p['partner_id'], 'name' => $p['name'], 'orgType' => $p['org_type'],
        'contactPerson' => $p['contact_person'], 'contactEmail' => $p['contact_email'], 'contactPhone' => $p['contact_phone'],
        'status' => $p['status'], 'proposalSummary' => $p['proposal_summary'], 'notes' => $p['notes'],
        'moaSignedDate' => $p['moa_signed_date'], 'moaExpiryDate' => $p['moa_expiry_date'],
        'approvalReference' => $p['approval_reference'], 'collaborationScope' => $p['collaboration_scope'],
        'jointCommittee' => $p['joint_committee'], 'evaluationReference' => $p['evaluation_reference'],
    ];
}, $partnerOrganizations), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

var EQUIPMENT_ITEMS = <?= json_encode(array_map(function ($eq) {
    return [
        'id' => (int) $eq['equipment_id'], 'itemName' => $eq['item_name'], 'category' => $eq['category'],
        'propertyNumber' => $eq['property_number'], 'sourceRequestId' => $eq['source_request_id'] ? (int) $eq['source_request_id'] : null,
        'hasHistory' => (bool) $eq['has_history'],
        'campus' => $eq['campus'], 'condition' => $eq['condition_status'], 'custodianName' => $eq['custodian_name'],
        'location' => $eq['location'], 'acquisitionDate' => $eq['acquisition_date'], 'acquisitionCost' => $eq['acquisition_cost'] !== null ? (float) $eq['acquisition_cost'] : null,
        'notes' => $eq['notes'],
    ];
}, $equipmentItems), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var PROCUREMENT_REQUESTS = <?= json_encode(array_map(function ($r) {
    return [
        'id' => (int) $r['request_id'], 'itemName' => $r['item_name'], 'category' => $r['category'],
        'quantity' => (int) $r['quantity'], 'estimatedCost' => $r['estimated_cost'] !== null ? (float) $r['estimated_cost'] : null,
        'ppmpReference' => $r['ppmp_reference'], 'prReference' => $r['pr_reference'], 'approvalReference' => $r['approval_reference'],
        'deliveryReference' => $r['delivery_reference'], 'justification' => $r['justification'], 'status' => $r['status'], 'notes' => $r['notes'],
    ];
}, $procurementRequests), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var SHARE_REQUESTS = <?= json_encode(array_map(function ($s) {
    return [
        'id' => (int) $s['share_id'], 'equipmentId' => (int) $s['equipment_id'], 'itemName' => $s['item_name'],
        'fromCampus' => $s['from_campus'], 'toCampus' => $s['to_campus'], 'purpose' => $s['purpose'],
        'requestReference' => $s['request_reference'], 'conditionOnRelease' => $s['condition_on_release'],
        'startDate' => $s['requested_start_date'], 'endDate' => $s['requested_end_date'], 'status' => $s['status'],
        'conditionOnReturn' => $s['condition_on_return'], 'notes' => $s['notes'],
    ];
}, $resourceShareRequests), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var LOSS_REPORTS = <?= json_encode(array_map(function ($r) {
    return [
        'id' => (int) $r['report_id'], 'equipmentId' => (int) $r['equipment_id'], 'itemName' => $r['item_name'],
        'reportType' => $r['report_type'], 'incidentDate' => $r['incident_date'], 'description' => $r['description'],
        'reportReference' => $r['report_reference'], 'status' => $r['status'], 'resolutionNotes' => $r['resolution_notes'],
        'resolutionCondition' => $r['resolution_condition'],
    ];
}, $equipmentLossReports), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var PROCUREMENT_TRANSITIONS = <?= json_encode(ARTEMIS_PROCUREMENT_TRANSITIONS, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var SHARE_TRANSITIONS = <?= json_encode(ARTEMIS_SHARE_TRANSITIONS, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var LOSS_TRANSITIONS = <?= json_encode(ARTEMIS_LOSS_REPORT_TRANSITIONS, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

var APPEALS = <?= json_encode(array_map(function ($a) use ($appealHistoryByAppeal) {
    return [
        'id' => (int) $a['appeal_id'], 'fullName' => $a['full_name'], 'email' => $a['email'],
        'contactNumber' => $a['contact_number'], 'secondarySchool' => $a['secondary_school'], 'campus' => $a['campus'],
        'achievements' => $a['achievements_summary'], 'discipline' => $a['discipline'] ?? null, 'academicStanding' => $a['academic_standing_note'],
        'certificatesUrl' => $a['certificates_path'] ? route('admission-appeals.documents.view', ['appealId' => $a['appeal_id'], 'document' => 'certificates']) : null,
        'recommendationUrl' => $a['recommendation_letter_path'] ? route('admission-appeals.documents.view', ['appealId' => $a['appeal_id'], 'document' => 'recommendation']) : null,
        'schoolStatementUrl' => $a['school_statement_path'] ? route('admission-appeals.documents.view', ['appealId' => $a['appeal_id'], 'document' => 'school-statement']) : null,
        'status' => $a['status'], 'remarks' => $a['remarks'],
        'legacyTaoRemarks' => $a['tao_remarks'] ?? null, 'legacyPresidentialNote' => $a['presidential_decision_note'] ?? null,
        'achievementVerified' => (bool) ($a['achievement_evidence_verified'] ?? false),
        'completionVerified' => (bool) ($a['secondary_completion_verified'] ?? false),
        'conductVerified' => (bool) ($a['good_conduct_verified'] ?? false),
        'documentsVerified' => (bool) ($a['documents_verified'] ?? false),
        'legacyCampusTaoReference' => $a['campus_tao_reference'] ?? null,
        'ocaScreeningReference' => $a['oca_screening_reference'] ?? null,
        'ocaEvaluationReference' => $a['oca_evaluation_reference'] ?? null,
        'ocaDecisionReference' => $a['oca_decision_reference'] ?? null,
        'ocaDecisionDate' => $a['oca_decision_date'] ?? null,
        'vpaaEndorsementReference' => $a['vpaa_endorsement_reference'] ?? null,
        'presidentApprovalReference' => $a['president_approval_reference'] ?? null,
        'taoHandoffReference' => $a['tao_handoff_reference'] ?? null,
        'taoHandoffDate' => $a['tao_handoff_date'] ?? null,
        'screenedBy' => $a['oca_screened_by_name'] ?? null,
        'screenedAt' => !empty($a['oca_screened_at']) ? format_date($a['oca_screened_at'], 'M j, Y g:i A') : null,
        'submittedAt' => format_date($a['submitted_at'], 'M j, Y'),
        'history' => array_map(static fn ($h) => [
            'fromStatus' => $h['from_status'], 'toStatus' => $h['to_status'], 'action' => $h['action'],
            'note' => $h['note_snapshot'], 'reference' => $h['authority_reference'],
            'actorRole' => $h['actor_role'], 'actorName' => $h['actor_name'], 'at' => $h['changed_at'],
        ], $appealHistoryByAppeal[$a['appeal_id']] ?? []),
    ];
}, $admissionAppeals), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

var PROBATION_STUDENTS = <?= json_encode(array_map(function ($p) {
    return [
        'userId' => (int) $p['user_id'], 'name' => $p['first_name'] . ' ' . $p['last_name'], 'idNumber' => $p['id_number'],
        'course' => $p['course'], 'reason' => $p['probation_reason'], 'since' => format_date($p['probation_started_at'], 'M j, Y'),
    ];
}, $probationStudents), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var MENTORSHIPS = <?= json_encode(array_map(function ($m) {
    return [
        'id' => (int) $m['mentorship_id'], 'studentName' => $m['first_name'] . ' ' . $m['last_name'], 'idNumber' => $m['id_number'],
        'mentorName' => $m['mentor_name'], 'reason' => $m['reason'], 'assignedAt' => format_date($m['assigned_at'], 'M j, Y'),
        'ocaReference' => $m['oca_transmittal_reference'] ?? null, 'deanReference' => $m['dean_assignment_reference'] ?? null,
        'supportPlan' => $m['support_plan'] ?? null,
        'targetDate' => !empty($m['target_completion_date']) ? format_date($m['target_completion_date'], 'M j, Y') : null,
        'evidenceGap' => empty($m['oca_transmittal_reference']) || empty($m['support_plan']),
        'completesOnClearance' => $m['reason'] === 'Failing Grade' && $m['probation_status'] === 'Probation',
    ];
}, $activeMentorships), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

var PERFORMERS = <?= json_encode($performersWithPlacement, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;
var FACULTY_COMPLAINTS = <?= json_encode(array_map(function ($c) {
    return [
        'id' => (int) $c['complaint_id'],
        'facultyName' => $c['faculty_name'],
        'college' => $c['college'],
        'rpagGroup' => $c['rpag_group'],
        'complainantName' => $c['complainant_name'],
        'description' => $c['description'],
        'evidenceReference' => $c['evidence_reference'],
        'witnessStatements' => $c['witness_statements'],
        'ocaReviewNotes' => $c['oca_review_notes'],
        'endorsementReference' => $c['endorsement_reference'],
        'finalDecision' => $c['final_decision'],
        'escalationLevel' => $c['escalation_level'],
        'status' => $c['status'],
        'filedDate' => format_date($c['created_at']),
    ];
}, $facultyComplaints), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

lucide.createIcons();

// ---------- Animated stat counters ----------
function runCountUps(scope) {
  (scope || document).querySelectorAll('.count-up').forEach(function (el) {
    if (el.dataset.counted === 'true') return;
    el.dataset.counted = 'true';
    var target = parseInt(el.dataset.count, 10) || 0;
    var suffix = el.dataset.suffix || '';
    var duration = 900;
    var start = null;
    function tick(ts) {
      if (start === null) start = ts;
      var progress = Math.min((ts - start) / duration, 1);
      var eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.round(eased * target) + suffix;
      if (progress < 1) requestAnimationFrame(tick);
      else el.textContent = target + suffix;
    }
    requestAnimationFrame(tick);
  });
}
runCountUps(document.querySelector('.admin-section[data-section="dashboard"]'));

// ---------- Section navigation ----------
var titles = { dashboard: 'Admin Dashboard', applications: 'Applications', 'audition-calls': 'Audition Calls', trainers: 'Trainer Administration', training: 'Training Attendance', finance: 'Student Stipends', talent: 'RPAG Members & Talent', compliance: 'Faculty Compliance', kpi: 'QEO KPI Tracker', reports: 'Reports & Analytics', events: 'Events Management', announcements: 'Announcements', partnerships: 'Partnerships', equipment: 'Equipment & Materials', appeals: 'Prospective Admission Appeals', academic: 'Academic Support', 'student-archive': 'Student Archive', settings: 'System Settings' };
var state = { section: 'dashboard', module: '', filterStatus: 'All', search: '', processingCode: null };
var adminDashboardPath = @json(route('admin.dashboard', [], false));
var adminSectionPaths = @json($adminSectionPaths);

function setSection(sec, keepUrl = false) {
  if (sec === 'training' && document.querySelector('[data-attendance-report][data-stale]')) {
    location.assign(@json(\App\Services\TrainingAttendance::reportUrl($trainingData['training']?->id)));
    return;
  }
  var previousSection = state.section;
  if (!keepUrl && (adminSectionPaths[sec] || adminSectionPaths[previousSection])) {
    var nextPath = adminSectionPaths[sec] || adminDashboardPath;
    if (window.location.pathname !== nextPath) window.history.replaceState(window.history.state, '', nextPath);
  }
  state.section = sec;
  document.querySelectorAll('.admin-section').forEach(function (p) {
    var active = p.dataset.section === sec;
    p.classList.toggle('hidden', !active);
    p.classList.toggle('flex', active);
    if (active) runCountUps(p);
  });
  document.querySelectorAll('.admin-nav-btn').forEach(function (b) {
    var active = b.dataset.section === sec;
    if (active) {
      b.setAttribute('data-active', 'true');
      b.setAttribute('aria-current', 'page');
    } else {
      b.removeAttribute('data-active');
      b.removeAttribute('aria-current');
    }
  });
  document.querySelectorAll('.admin-mobile-nav-btn').forEach(function (b) {
    var active = b.dataset.sec === sec;
    var iconWrap = b.querySelector('.mobile-nav-icon-wrap');
    if (iconWrap) {
      iconWrap.style.background = active ? '#FEE2E2' : 'transparent';
      var icon = iconWrap.querySelector('svg, i');
      if (icon) icon.style.color = active ? '#B11226' : '#4B5563';
    }
    var label = b.querySelector('.mobile-nav-label');
    if (label) label.style.color = active ? '#B11226' : '#4B5563';
  });
  var moreActive = ['dashboard','applications','events','announcements'].indexOf(sec) === -1;
  var moreIconWrap = document.getElementById('moreMenuIconWrap');
  if (moreIconWrap) {
    moreIconWrap.style.background = moreActive ? '#FEE2E2' : 'transparent';
    var moreIcon = moreIconWrap.querySelector('svg, i');
    if (moreIcon) moreIcon.style.color = moreActive ? '#B11226' : '#4B5563';
  }
  var moreLabel = document.getElementById('moreMenuLabel');
  if (moreLabel) moreLabel.style.color = moreActive ? '#B11226' : '#4B5563';

  var currentModule = document.querySelector('.admin-sidebar-nav .admin-nav-btn[data-section="' + sec + '"]');
  document.getElementById('adminCurrentGroup').textContent = currentModule ? currentModule.dataset.group : 'OCA';
  var currentGroup = currentModule?.closest('.admin-nav-disclosure');
  if (currentGroup) currentGroup.open = true;
  if (currentModule && window.matchMedia('(min-width:1024px)').matches) currentModule.scrollIntoView({block:'nearest',behavior:'instant'});
  var titleText = titles[sec] + (sec === 'applications' && state.module ? ' — ' + moduleLabel(state.module) : '');
  document.getElementById('pageTitleDesktop').textContent = titleText;
  document.getElementById('pageTitleMobile').textContent = titleText;

  if (sec === 'applications') renderApplications();
  if (sec === 'events') renderEvents();
  if (sec === 'announcements') renderAnnouncements();
  if (sec === 'talent' && previousSection !== sec) refreshRpagOnboardingQueue();
  updateAdminNotificationContext();
  if (previousSection !== sec) {
    var rootScrollBehavior = document.documentElement.style.scrollBehavior;
    document.documentElement.style.scrollBehavior = 'auto';
    document.documentElement.scrollTop = 0;
    document.body.scrollTop = 0;
    window.scrollTo(0, 0);
    document.documentElement.style.scrollBehavior = rootScrollBehavior;
  }
  if (sec !== previousSection) {
    document.dispatchEvent(new CustomEvent('artemis:admin-section', { detail: { section: sec, previousSection } }));
  }
}
function moduleLabel(code) { var m = MODULES.find(function (x) { return x.code === code; }); return m ? m.label : ''; }

document.querySelectorAll('.admin-nav-btn').forEach(function (b) { b.addEventListener('click', function () { state.module = ''; state.filterStatus = 'All'; document.getElementById('statusFilterSelect').value = 'All'; setSection(b.dataset.section); }); });
document.addEventListener('click', function (event) { var link = event.target.closest('[data-section-link]'); if (link) setSection(link.dataset.sectionLink); });
document.querySelectorAll('.admin-mobile-nav-btn').forEach(function (b) { b.addEventListener('click', function () { setSection(b.dataset.sec); }); });
document.querySelectorAll('.admin-module-btn, .admin-module-jump').forEach(function (b) { b.addEventListener('click', function () { state.module = b.dataset.module; setSection('applications'); }); });
// Initial section navigation can render Events before the module setup below.
var TRAINING_EVENTS = @json($trainingData['trainingEvents']);
var EVENT_FILTER = 'all';
var dashboardQuery = new URLSearchParams(window.location.search);
var requestedEquipmentView = dashboardQuery.get('equipment_view');
var initialSection = @json($initialSection);
var requestedSection = initialSection || dashboardQuery.get('section') || (['inventory', 'loans'].includes(requestedEquipmentView) ? 'equipment' : null);
if (requestedSection && Object.prototype.hasOwnProperty.call(titles, requestedSection)) {
  setSection(requestedSection, Boolean(initialSection));
  // Keep the grade ledger open on refresh when its page is in the URL.
  var cleanUrl = new URL(window.location.href);
  if (!cleanUrl.searchParams.has('grade_page') && requestedSection !== 'student-archive') cleanUrl.searchParams.delete('section');
  if (requestedSection === 'talent') {
    cleanUrl.searchParams.delete('rpag_member');
    cleanUrl.searchParams.delete('onboarding');
    cleanUrl.searchParams.delete('practice_onboarding');
  }
  window.history.replaceState({}, '', cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
}
if (@json($openStipendHistory)) {
  requestAnimationFrame(function () {
    var historyPanel = document.getElementById('stipendTransactionHistory');
    historyPanel.focus({ preventScroll: true });
    historyPanel.scrollIntoView({ block: 'start', behavior: 'instant' });
  });
}

// More menu sheet
var moreMenuSheet = document.getElementById('moreMenuSheet');
var moreMenuBackdrop = document.getElementById('moreMenuBackdrop');
document.getElementById('moreMenuBtn').addEventListener('click', function () { moreMenuSheet.classList.remove('hidden'); moreMenuBackdrop.classList.remove('hidden'); });
moreMenuBackdrop.addEventListener('click', function () { moreMenuSheet.classList.add('hidden'); moreMenuBackdrop.classList.add('hidden'); });
document.querySelectorAll('.more-menu-item').forEach(function (b) { b.addEventListener('click', function () { moreMenuSheet.classList.add('hidden'); moreMenuBackdrop.classList.add('hidden'); }); });

// ---------- Notifications ----------
var notifDropdown = document.getElementById('notifDropdown');
var notificationContexts = {
  dashboard: { title: 'All activity', empty: 'No administrative notifications are available.' },
  applications: { title: 'Application activity', empty: 'No application notifications are available.' },
  'audition-calls': { title: 'Audition call activity', empty: 'No audition call notifications are available.' },
  trainers: { title: 'Trainer activity', empty: 'No trainer evaluation or service updates are available.' },
  finance: { title: 'Student stipend activity', empty: 'No stipend evidence or release records require attention.' },
  talent: { title: 'Member development', empty: 'No active-member review alerts are available.' },
  compliance: { title: 'Compliance activity', empty: 'No faculty compliance updates are available.' },
  kpi: { title: 'QEO KPI activity', empty: 'No KPI evidence or follow-up alerts are available.' },
  events: { title: 'Event activity', empty: 'No event notifications are available.' },
  announcements: { title: 'Announcement activity', empty: 'No announcement notifications are available.' },
  partnerships: { title: 'Partnership activity', empty: 'No partnership notifications are available.' },
  equipment: { title: 'Equipment activity', empty: 'No procurement or equipment alerts are available.' },
  appeals: { title: 'Admission appeal activity', empty: 'No prospective appeal notifications are available.' },
  academic: { title: 'Academic support activity', empty: 'No academic-support notifications are available.' },
  reports: { title: 'Reports & analytics', empty: 'Reports summarize existing records and do not create separate notifications.' },
  settings: { title: 'System settings', empty: 'No settings notifications are available.' }
};
function updateAdminNotificationContext() {
  if (!notifDropdown) return;
  var currentSection = state.section || 'dashboard';
  var context = notificationContexts[currentSection] || {
    title: titles[currentSection] || 'Current module',
    empty: 'No notifications are available for this module.'
  };
  var visibleCount = 0;
  notifDropdown.dataset.notificationContext = currentSection;
  notifDropdown.querySelectorAll('.notif-item').forEach(function (item) {
    var visible = item.hasAttribute('data-live-notification') || currentSection === 'dashboard' || item.dataset.section === currentSection;
    item.hidden = !visible;
    if (visible) visibleCount++;
  });
  document.getElementById('notifContextTitle').textContent = context.title;
  var emptyState = document.getElementById('notifEmptyState');
  emptyState.classList.toggle('hidden', visibleCount !== 0);
  document.getElementById('notifEmptyMessage').textContent = context.empty;
  document.dispatchEvent(new CustomEvent('artemis:notification-context-changed', { detail: { section: currentSection } }));
}
function resetNotificationControl(id, value, eventType) {
  var control = document.getElementById(id);
  if (!control || control.value === value) return;
  control.value = value;
  control.dispatchEvent(new Event(eventType, { bubbles: true }));
}
var notificationRegisters = {
  applications: '#appsTableBody, #appsMobileList',
  'audition-calls': '.audition-register-list',
  talent: '#talentMatchList',
  kpi: '#qeoMetricGrid',
  compliance: '#complaintsCaseList',
  trainers: '#trainerEvalTableBody',
  events: '#eventsGrid',
  announcements: '#annList',
  partnerships: '#partnersGrid',
  appeals: '#appealsList',
  academic: '#academicReportList'
};
document.querySelectorAll('#notifList .notif-item[data-section]').forEach(function (item) {
  item.addEventListener('click', function () {
    var section = item.dataset.section || 'dashboard';
    if (section === 'applications') {
      state.module = item.dataset.module || '';
      state.filterStatus = item.dataset.filter || 'All';
      state.search = '';
      document.getElementById('statusFilterSelect').value = state.filterStatus;
      document.getElementById('searchInputMobile').value = '';
    }
    setSection(section);

    var targetId = item.dataset.notificationTarget || '';
    if (section === 'audition-calls') {
      resetNotificationControl('auditionSearch', '', 'input');
      resetNotificationControl('auditionStatusFilter', '', 'change');
      if (item.dataset.callId) targetId = 'audition-call-' + item.dataset.callId;
    } else if (section === 'events') {
      resetNotificationControl('eventsSearch', '', 'input');
      document.querySelector('#eventsFilters [data-filter="all"]').click();
    } else if (section === 'partnerships') {
      resetNotificationControl('partnersSearch', '', 'input');
      document.querySelector('#partnersFilters [data-filter="all"]').click();
    } else if (section === 'compliance') {
      resetNotificationControl('complianceSearch', '', 'input');
      document.querySelector('#complianceFilters [data-filter="all"]').click();
    } else if (section === 'appeals') {
      resetNotificationControl('appealOriginSearch', '', 'input');
      resetNotificationControl('appealStatusFilter', 'all', 'change');
    } else if (section === 'talent') {
      resetNotificationControl('talentMatchSearch', '', 'input');
      resetNotificationControl('talentMatchStatus', 'Active', 'change');
      document.getElementById('talentMemberMode').click();
    } else if (section === 'kpi' && !targetId) {
      resetNotificationControl('qeoMetricSearch', '', 'input');
      document.querySelector('#qeoMetricFilters [data-filter="awaiting"]').click();
    } else if (section === 'academic' && targetId && !document.getElementById(targetId)) {
      window.location.href = APP_URL + '/admin/dashboard?section=academic&grade_page=1&focus=' + encodeURIComponent(targetId);
      return;
    } else if (section === 'equipment' && targetId) {
      var equipmentTab = targetId.startsWith('admin-procurement-') ? 'procurement' : 'care';
      document.querySelector('#equipmentViewTabs [data-equipment-tab="' + equipmentTab + '"]').click();
    }

    var targets = item.dataset.appCode
      ? ['app-row-', 'app-card-'].map(function (prefix) { return document.getElementById(prefix + item.dataset.appCode); })
      : [document.getElementById(targetId)];
    if (!targets.some(Boolean) && notificationRegisters[section]) {
      targets = document.querySelectorAll(notificationRegisters[section]);
    }
    highlightNotificationTargets(targets);
  });
});
updateAdminNotificationContext();

// ---------- Applications rendering ----------
function filteredApps() {
  var q = state.search.toLowerCase();
  return APPLICATIONS.filter(function (a) {
    var matchStatus = state.filterStatus === 'All' || a.status === state.filterStatus;
    var matchModule = !state.module || a.typeCode === state.module;
    var matchSearch = !q || [a.name, a.code, a.studentId, a.type].some(function (value) {
      return String(value || '').toLowerCase().includes(q);
    });
    return matchStatus && matchModule && matchSearch;
  }).sort(function (a, b) { return String(b.submittedAt).localeCompare(String(a.submittedAt)); });
}
function initialsOf(name) { return name.split(' ').map(function (n) { return n[0]; }).join('').slice(0, 2); }
function applicationStudentId(app) { return app.studentId || 'Not provided'; }
function escapeHtml(value) {
  return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
  });
}
function statusBadgeHtml(status) {
  return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium" style="background:' + STATUS_BG[status] + ';color:' + STATUS_TEXT[status] + ';"><span class="w-1.5 h-1.5 rounded-full" style="background:' + STATUS_DOT[status] + ';"></span>' + status + '</span>';
}
function workflowBadgeHtml(workflow) {
  if (!workflow) return '<span class="text-xs text-gray-400">Not available</span>';
  var colors = {
    'Overdue': ['#FEE2E2', '#B91C1C'],
    'Due soon': ['#FEF3C7', '#92400E'],
    'On track': ['#DCFCE7', '#15803D'],
    'Resolved': ['#DBEAFE', '#1D4ED8'],
    'No target': ['#F3F4F6', '#6B7280']
  };
  var palette = colors[workflow.urgency] || colors['No target'];
  var detail = workflow.urgency === 'Overdue'
    ? workflow.overdueDays + ' day(s) past target'
    : (workflow.urgency === 'Due soon' || workflow.urgency === 'On track'
      ? workflow.daysRemaining + ' day(s) remaining'
      : (workflow.urgency === 'Resolved' && workflow.turnaroundDays !== null ? workflow.turnaroundDays + ' day turnaround' : 'Monitoring only'));
  return '<span class="inline-flex flex-col gap-0.5"><span class="inline-flex w-fit px-2 py-1 rounded-full text-[10px] font-semibold" style="background:' + palette[0] + ';color:' + palette[1] + ';">' + escapeHtml(workflow.urgency) + '</span><span class="text-[10px] text-gray-400">' + escapeHtml(detail) + '</span></span>';
}
function applicationQueueActions(app, desktop, canApprove, canReject) {
  var review = '<button class="app-view-trigger is-primary" data-app="' + escapeHtml(app.key || app.code) + '" title="Open application review" aria-label="Open application review"><i data-lucide="eye" aria-hidden="true"></i>' + (desktop ? '' : '<span>Review</span>') + '</button>';
  return review
    + '<button class="app-approve-trigger is-approve" data-app="' + escapeHtml(app.key || app.code) + '"' + (canApprove ? '' : ' disabled') + ' title="Approve" aria-label="Approve application"><i data-lucide="check"></i>' + (desktop ? '' : '<span>Approve</span>') + '</button>'
    + '<button class="app-reject-trigger is-reject" data-app="' + escapeHtml(app.key || app.code) + '"' + (canReject ? '' : ' disabled') + ' title="Reject" aria-label="Reject application"><i data-lucide="x"></i>' + (desktop ? '' : '<span>Reject</span>') + '</button>'
    + '<button class="app-remark-trigger is-note" data-app="' + escapeHtml(app.key || app.code) + '"' + (app.typeCode === 'appeal_admission' ? ' disabled' : '') + ' title="Add note" aria-label="Add application note"><i data-lucide="message-square"></i>' + (desktop ? '' : '<span>Note</span>') + '</button>';
}
function renderApplications() {
  var list = filteredApps();
  document.getElementById('appsSectionTitle').textContent = 'Student Artist applications' + (state.module ? ' — ' + moduleLabel(state.module) : '');
  document.getElementById('appsCount').textContent = list.length + ' applications found';
  document.getElementById('clearModuleBtn').classList.toggle('hidden', !state.module);
  document.getElementById('clearModuleBtn').classList.toggle('flex', !!state.module);

  var mobile = document.getElementById('appsMobileList');
  var resolvedStatuses = ['Approved', 'Rejected'];
  if (!list.length) {
    mobile.innerHTML = '<div class="applications-empty"><i data-lucide="search-x"></i><strong>No applications found</strong><span>Try another name, ID, type, or status.</span></div>';
  } else {
    mobile.innerHTML = list.map(function (app) {
      var resolved = resolvedStatuses.indexOf(app.status) !== -1 || app.status === 'Incomplete' || app.typeCode === 'appeal_admission';
      var dedicatedPathfit = app.typeCode === 'pathfit_exemption';
      var canApprove = !resolved && (dedicatedPathfit ? app.stage >= 3 : app.stage === 4);
      var canReject = !resolved && (dedicatedPathfit || app.stage >= 2);
      return '<article id="app-card-' + escapeHtml(app.key || app.code) + '" class="applications-mobile-card">'
        + '<header><span class="applications-person-avatar">' + escapeHtml(initialsOf(app.name)) + '</span><div><strong>' + escapeHtml(app.name) + '</strong><small>' + escapeHtml(applicationStudentId(app)) + (app.course ? ' &middot; ' + escapeHtml(app.course) : '') + '</small></div>' + statusBadgeHtml(app.status) + '</header>'
        + '<div class="applications-mobile-main"><span>' + escapeHtml(app.code) + '</span><strong>' + escapeHtml(app.type) + '</strong><small><i data-lucide="calendar-days"></i>' + escapeHtml(app.date) + '</small></div>'
        + '<div class="applications-mobile-service"><span>Service target</span>' + workflowBadgeHtml(app.workflow) + '</div>'
        + '<footer class="application-row-actions">'
        + applicationQueueActions(app, false, canApprove, canReject)
        + '</footer></article>';
    }).join('');
  }

  var tbody = document.getElementById('appsTableBody');
  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="px-5 py-10 text-center text-sm text-gray-600">No applications found.</td></tr>';
  } else {
    tbody.innerHTML = list.map(function (app) {
      var resolved = resolvedStatuses.indexOf(app.status) !== -1 || app.status === 'Incomplete' || app.typeCode === 'appeal_admission';
      var dedicatedPathfit = app.typeCode === 'pathfit_exemption';
      var canApprove = !resolved && (dedicatedPathfit ? app.stage >= 3 : app.stage === 4);
      var canReject = !resolved && (dedicatedPathfit || app.stage >= 2);
      return '<tr id="app-row-' + escapeHtml(app.key || app.code) + '">'
        + '<td><span class="applications-code">' + escapeHtml(app.code) + '</span></td>'
        + '<td><div class="applications-person"><span class="applications-person-avatar">' + escapeHtml(initialsOf(app.name)) + '</span><div><strong>' + escapeHtml(app.name) + '</strong><small>' + escapeHtml(app.course) + '</small></div></div></td>'
        + '<td><span class="applications-secondary">' + escapeHtml(applicationStudentId(app)) + '</span></td>'
        + '<td><span class="applications-type">' + escapeHtml(app.type) + '</span></td>'
        + '<td><span class="applications-secondary">' + escapeHtml(app.date) + '</span></td>'
        + '<td>' + statusBadgeHtml(app.status) + '</td>'
        + '<td>' + workflowBadgeHtml(app.workflow) + '</td>'
        + '<td><div class="application-row-actions is-compact">'
        + applicationQueueActions(app, true, canApprove, canReject)
        + '</div></td></tr>';
    }).join('');
  }
  lucide.createIcons();
  wireAppRowButtons();
}
function wireAppRowButtons() {
  document.querySelectorAll('.app-view-trigger').forEach(function (b) { b.addEventListener('click', function () { openViewApp(b.dataset.app); }); });
  document.querySelectorAll('.app-approve-trigger').forEach(function (b) { b.addEventListener('click', function () { approveApp(b.dataset.app); }); });
  document.querySelectorAll('.app-reject-trigger').forEach(function (b) { b.addEventListener('click', function () { rejectApp(b.dataset.app); }); });
  document.querySelectorAll('.app-remark-trigger').forEach(function (b) { b.addEventListener('click', function () { openRemarks(b.dataset.app); }); });
}

document.getElementById('statusFilterSelect').addEventListener('change', function () { state.filterStatus = this.value; renderApplications(); });
document.getElementById('clearModuleBtn').addEventListener('click', function () { state.module = ''; renderApplications(); document.getElementById('appsSectionTitle').textContent = 'Student Artist applications'; });
function syncSearch(v) { state.search = v; renderApplications(); }
document.getElementById('searchInputMobile').addEventListener('input', function () { syncSearch(this.value); });

// ---------- Toast ----------
var toastTimer = null;
function showToast(message, type) {
  var el = document.getElementById('toast');
  var colors = { success: '#22C55E', error: '#EF4444', info: '#3B82F6' };
  var icons = { success: 'check-circle', error: 'x-circle', info: 'alert-circle' };
  el.style.background = colors[type || 'success'];
  document.getElementById('toastIcon').setAttribute('data-lucide', icons[type || 'success']);
  document.getElementById('toastMsg').textContent = message;
  el.classList.remove('hidden'); el.classList.add('flex');
  lucide.createIcons();
  if (toastTimer) clearTimeout(toastTimer);
  toastTimer = setTimeout(function () { el.classList.add('hidden'); el.classList.remove('flex'); }, 3000);
}

// ---------- Application actions ----------
function findApp(code) {
  return APPLICATIONS.find(function (a) { return a.code === code; });
}
function reviewAction(code, action, remarks, extra) {
  var app = findApp(code);
  var payload = Object.assign({ csrf_token: CSRF_TOKEN, application_id: app.appId, video_revision: app.videoRevision, action: action, remarks: remarks || '' }, extra || {});
  return fetch(APP_URL + '/admin/applications/review', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); });
}
function approveApp(code) {
  if (state.processingCode) return;
  openRemarks(code, 'approve');
}
function rejectApp(code) {
  if (state.processingCode) return;
  openRemarks(code, 'reject');
}

// ---------- View app modal ----------
function readinessItem(label, passed) {
  return '<div class="readiness-item ' + (passed ? 'is-ready' : 'needs-review') + '"><i data-lucide="' + (passed ? 'check' : 'minus') + '" class="w-3.5 h-3.5"></i><span>' + label + '</span></div>';
}
function syncReviewAssistant(app) {
  var assistant = app.reviewAssistant;
  if (!assistant) return null;
  assistant.confirmed = (assistant.confirmed || []).filter(function (item) { return item !== 'Linked to a controlled audition call' && item.indexOf('evaluator record(s) available') === -1 && item.indexOf('trainer/evaluator assignment(s) recorded') === -1; });
  assistant.blockers = (assistant.blockers || []).filter(function (item) { return item.indexOf('controlled audition call') === -1 && item.indexOf('assigned evaluator must record') === -1 && item.indexOf('active trainer/evaluator') === -1; });
  assistant.attention = (assistant.attention || []).filter(function (item) { return item.indexOf('uploaded file(s) contain screening signals') === -1; });
  assistant.verification = (assistant.verification || []).filter(function (item) { return item.indexOf('uploaded file(s) have not been locally screened') === -1 && item.indexOf('Evaluator evidence is expected') === -1 && item.indexOf('trainer/evaluator will be selected') === -1; });
  var screeningDocuments = (app.docs || []).filter(function (doc) { return doc.screenable; });
  var screened = screeningDocuments.filter(function (doc) { return !!doc.screening; }).length;
  var risky = screeningDocuments.filter(function (doc) { return doc.screening && doc.screening.verdict === 'Possible inconsistency detected'; }).length;
  var unscreened = screeningDocuments.length - screened;
  if (risky) assistant.attention.push(risky + ' uploaded file(s) contain screening signals that OCA must inspect manually.');
  if (unscreened) assistant.verification.push(unscreened + ' uploaded file(s) have not been locally screened.');
  assistant.facts.documents = screeningDocuments.length;
  assistant.facts.screenedDocuments = screened;
  assistant.facts.evaluatorRecords = (app.auditionRatings || []).length;
  assistant.facts.assignedEvaluators = app.auditionCall ? (app.auditionCall.assignedEvaluators || []).length : 0;

  var eligibilityChecks = (app.eligibility && app.eligibility.checks) || [];
  var totalSignals = eligibilityChecks.length + screeningDocuments.length + (app.typeCode === 'audition_recruitment' ? 3 : 0);
  var knownSignals = eligibilityChecks.filter(function (check) { return check.pass !== null; }).length + screened;
  if (app.typeCode === 'audition_recruitment') {
    if (app.auditionCall) {
      knownSignals++;
      assistant.confirmed.push('Linked to a controlled audition call');
    } else assistant.blockers.push('No controlled audition call is linked to this application.');
    var assignedEvaluators = app.auditionCall ? (app.auditionCall.assignedEvaluators || []) : [];
    if (app.panelCompletion?.rule === 'automatic_dance') {
      knownSignals++;
      assistant.confirmed.push('Automatic rating recorded. Trainer feedback is optional.');
    } else if (assignedEvaluators.length) {
      knownSignals++;
      assistant.confirmed.push(assignedEvaluators.length + ' active trainer/evaluator assignment(s) recorded');
    } else if (app.stage >= 2) assistant.blockers.push('Select an active trainer/evaluator before moving the application to Trainer Evaluation.');
    else assistant.verification.push('A trainer/evaluator will be selected during OCA Screening.');
    if (app.panelCompletion && app.panelCompletion.complete) {
      knownSignals++;
      assistant.confirmed.push(app.panelCompletion.message);
    } else if (app.stage >= 3) assistant.blockers.push(app.panelCompletion ? app.panelCompletion.message : 'The assigned evaluator panel is not complete.');
    else assistant.verification.push('Evaluator evidence is expected during the Trainer Evaluation stage.');
  }
  assistant.coverage = totalSignals ? Math.round((knownSignals / totalSignals) * 100) : 0;
  var remaining = assistant.attention.length + assistant.verification.length;
  if ((assistant.blockers || []).length) {
    assistant.state = 'blocked';
    assistant.stateLabel = 'Action blocked';
    assistant.summary = assistant.blockers.length + ' workflow blocker(s) must be resolved.';
    assistant.nextAction = assistant.blockers[0];
  } else if (['Approved','Rejected'].indexOf(app.status) !== -1) {
    assistant.state = 'complete';
    assistant.stateLabel = 'Review complete';
    assistant.nextAction = 'Preserve the decision record and use the audit history for any authorized correction.';
  } else if (app.status === 'Incomplete') {
    assistant.state = 'attention';
    assistant.stateLabel = 'Awaiting correction';
    assistant.nextAction = 'Wait for the Student Artist to submit the requested correction, then verify the new evidence.';
  } else {
    assistant.state = remaining ? 'attention' : 'ready';
    assistant.stateLabel = remaining ? 'Review advised' : 'Ready for OCA action';
    assistant.summary = remaining ? remaining + ' item(s) still need OCA attention or verification.' : 'All configured review signals currently have recorded evidence.';
    if (app.stage === 1) assistant.nextAction = 'Start OCA review. No narrative note is required just to open the review.';
    else if (app.stage === 2 && app.typeCode === 'audition_recruitment') assistant.nextAction = app.panelCompletion?.rule === 'automatic_dance' ? 'Check the submission, then continue to evaluation.' : 'Select an active trainer/evaluator, then move the application to Trainer Evaluation.';
    else if (app.stage === 2) assistant.nextAction = 'Verify the recorded requirements, then document the review basis before moving to evaluation.';
    else if (app.stage === 3 && app.typeCode === 'audition_recruitment') assistant.nextAction = 'Check the rating and performance evidence, then move the application to OCA Decision.';
    else if (app.stage === 3) assistant.nextAction = 'Complete the evaluation and record the basis before moving to the final review step.';
    else if (app.stage === 4 && app.typeCode === 'audition_recruitment') assistant.nextAction = 'Record and release the OCA decision as Accepted or Not Accepted.';
    else if (app.stage === 4) assistant.nextAction = 'Record the authorized final outcome and its documentary reference.';
  }
  return assistant;
}
function assistantItemsHtml(items, tone, icon) {
  if (!items || !items.length) return '';
  return '<div class="assistant-signal-group is-' + tone + '">' + items.slice(0, 3).map(function (item) { return '<div><i data-lucide="' + icon + '"></i><span>' + escapeHtml(item) + '</span></div>'; }).join('') + '</div>';
}
function renderReviewAssistant(app) {
  var box = document.getElementById('viewAppAssistantBox');
  var assistant = syncReviewAssistant(app);
  if (!assistant) { box.classList.add('hidden'); return; }
  var facts = assistant.facts || {};
  var unscreened = Math.max(0, (facts.documents || 0) - (facts.screenedDocuments || 0));
  box.className = 'application-review-assistant is-' + assistant.state;
  box.innerHTML = '<div class="assistant-heading"><span class="assistant-icon"><i data-lucide="list-checks"></i></span><div><strong>Review summary</strong></div><em>' + escapeHtml(assistant.stateLabel) + '</em></div>'
    + '<div class="assistant-score"><div><strong>' + assistant.coverage + '%</strong><span>evidence coverage</span></div><p>' + escapeHtml(assistant.summary) + '</p></div>'
    + '<details class="admin-review-checks"><summary>Evidence checks <i data-lucide="chevron-down"></i></summary><div class="assistant-facts"><span><strong>' + (facts.requirements || 0) + '</strong> requirements</span><span><strong>' + (facts.screenedDocuments || 0) + '/' + (facts.documents || 0) + '</strong> screened</span><span><strong>' + (facts.assignedEvaluators || 0) + '/' + (facts.evaluatorRecords || 0) + '</strong> evaluators</span></div>'
    + assistantItemsHtml(assistant.blockers, 'blocked', 'circle-x')
    + assistantItemsHtml(assistant.attention, 'attention', 'triangle-alert')
    + assistantItemsHtml(assistant.verification, 'verify', 'circle-help')
    + '</details><div class="assistant-next"><div><span>Next step</span><strong>' + escapeHtml(assistant.nextAction) + '</strong></div>' + (unscreened ? '<button type="button" data-assistant-action="screen"><i data-lucide="scan-search"></i> Screen remaining files</button>' : '') + '</div>'
    + '<p class="admin-human-review-note">Advisory checks only · OCA records the decision.</p>';
  box.classList.remove('hidden');
}
function renderEvaluatorAssignment(app) {
  var box = document.getElementById('viewAppEvaluatorBox');
  var isAudition = app.typeCode === 'audition_recruitment' && !!app.auditionCall;
  var visible = isAudition && app.stage >= 2;
  box.classList.toggle('hidden', !visible);
  if (!visible) return;

  var assignments = app.auditionCall.assignedEvaluators || [];
  var assigned = document.getElementById('viewAppAssignedEvaluators');
  assigned.innerHTML = assignments.length
    ? assignments.map(function (item) {
        var conflicts = item.conflictCallCodes || [];
        return '<span class="' + (item.hasScheduleConflict ? 'has-conflict' : '') + '"><i data-lucide="' + (item.hasScheduleConflict ? 'calendar-clock' : 'badge-check') + '"></i><span>' + escapeHtml(item.trainerName) + '<small>' + (item.hasScheduleConflict ? 'Possible overlap: ' + escapeHtml(conflicts.join(', ') || 'another call') : 'Assigned evaluator') + '</small></span></span>';
      }).join('')
    : '<div class="application-evaluator-empty"><i data-lucide="user-round-x"></i><span>No trainer/evaluator assigned yet</span></div>';

  var controls = document.getElementById('viewAppEvaluatorControls');
  var canAssign = app.stage === 2 || app.stage === 3;
  controls.classList.toggle('hidden', !canAssign);
  var available = (app.auditionCall.trainerOptions || []).filter(function (trainer) { return !trainer.assigned; });
  var select = document.getElementById('viewAppEvaluatorSelect');
  select.innerHTML = '<option value="">' + (available.length ? 'Select active trainer...' : 'All active trainers are assigned') + '</option>' + available.map(function (trainer) { return '<option value="' + trainer.id + '">' + escapeHtml(trainer.name) + (trainer.hasScheduleConflict ? ' — Possible schedule overlap' : '') + '</option>'; }).join('');
  select.disabled = !available.length;
  document.getElementById('viewAppAssignEvaluatorBtn').disabled = !available.length;

  var hint = document.getElementById('viewAppEvaluatorHint');
  if (app.panelCompletion?.rule === 'automatic_dance') hint.textContent = 'Trainer feedback is optional for this scored performance.';
  else if (!assignments.length && !available.length) hint.textContent = 'No unassigned active trainer account is available.';
  else if (!assignments.length) hint.textContent = 'Choose any active trainer to continue to Trainer Evaluation. Schedule warnings do not block assignment.';
  else if (app.stage === 2) hint.textContent = 'Assignment ready. OCA may now move this record to Trainer Evaluation.';
  else if (app.stage === 3) hint.textContent = 'Assigned trainers submit ratings from their Trainer dashboard.';
  else hint.textContent = 'Evaluator assignments are retained with the audition record for audit.';
}
var currentViewCode = null;
var auditionStatusWatch = null;
var applicationRubricLabels = { ensemble_balance:'Ensemble balance', phrasing:'Phrasing', timing:'Timing', technique:'Technique', coordination:'Coordination', musicality:'Musicality', stage_presence:'Stage presence' };
var reviewVideo = document.getElementById('viewAppVideo');
var reviewDriveFrame = document.getElementById('viewAppDrivePreview');
var reviewVideoError = document.getElementById('viewAppVideoError');
reviewVideo.addEventListener('error', function () {
  if (!reviewVideo.hasAttribute('src')) return;
  reviewVideo.hidden = true;
  reviewVideoError.hidden = false;
});
new MutationObserver(function () {
  if (!document.getElementById('viewAppModal').classList.contains('hidden')) return;
  stopAuditionStatusWatch();
  reviewVideo.pause();
  if (reviewDriveFrame.hasAttribute('src')) reviewDriveFrame.removeAttribute('src');
}).observe(document.getElementById('viewAppModal'), {attributes: true, attributeFilter: ['class']});
function renderPerformerIdentity(app, auditionVideo, drivePreview) {
  var card = document.getElementById('viewAppPerformerIdentity');
  var intelligence = app.intelligence || {};
  var discipline = intelligence.videoFindings?.discipline;
  var hasDanceVideo = (auditionVideo && (/^Dance\b/i.test(auditionVideo.type || '') || discipline === 'Dance'))
    || (drivePreview && discipline === 'Dance');
  card.hidden = !hasDanceVideo;
  if (card.hidden) return;

  var identity = intelligence.performerIdentity;
  var enabled = @json(\App\Services\PerformerIdentityCheck::offersStudentOptIn());
  var labels = {likely_match: 'Match', possible_mismatch: 'Mismatch', unable: 'Needs OCA review', pending: 'Awaiting check'};
  var reasons = {
    consistent: 'The dancer’s face is similar to the reference photo.',
    different: 'The dancer’s face may differ from the reference photo. OCA can review the video and photo.',
    insufficient_frames: 'Too few clear views of the dancer’s face.',
    mixed_evidence: 'The comparison gave mixed results across the usable frames. Review the reference photo and the original video.',
    reference_unclear: 'The existing photo does not show one clear face.',
    reference_changed: 'The photo used at submission is unavailable. OCA can review manually.',
    worker_unavailable: 'The automatic check could not run.',
    pending: 'The local worker is still checking the video.'
  };
  card.dataset.state = identity ? identity.status : 'idle';
  card.querySelector('[data-identity-status]').textContent = identity ? labels[identity.status] || labels.unable
    : enabled ? 'Not checked' : 'Check inactive';
  var sampleNote = identity?.samples > 0
    ? ' ' + identity.samples + (identity.samples === 1 ? ' usable frame compared.' : ' usable frames compared.')
    : '';
  card.querySelector('[data-identity-detail]').textContent = identity ? (reasons[identity.reason] || reasons.worker_unavailable) + sampleNote
    : enabled ? 'The check uses an existing photo when the applicant opts in.' : 'Automatic face comparison is off for this site.';
  var reference = card.querySelector('[data-identity-reference]');
  reference.hidden = !identity || identity.status === 'pending' || identity.reason === 'reference_changed';
  if (reference.hidden) reference.removeAttribute('href');
  else reference.href = APP_URL + '/admin/audition-worker/review-performer-reference/' + Number(app.appId);
}

function renderAppIntelligence(app) {
  var intelligenceBox = document.getElementById('viewAppIntelligenceBox');
  if (app.typeCode === 'audition_recruitment' && (app.intelligence || (app.talentDeclarations && app.talentDeclarations.length))) {
    intelligenceBox.classList.remove('hidden');
    var intelligence = app.intelligence || {};
    document.getElementById('viewAppTalentDeclarations').innerHTML = (app.talentDeclarations || []).map(function (talent) { return '<span' + (talent.primary ? ' class="is-primary"' : '') + '><i data-lucide="' + (talent.primary ? 'star' : 'sparkles') + '"></i>' + escapeHtml(talent.category) + ' · ' + escapeHtml(talent.proficiency) + '</span>'; }).join('') || '<span>No application-scoped talent declarations.</span>';
    var detected = intelligence.resumeFindings && intelligence.resumeFindings.detectedTalents ? intelligence.resumeFindings.detectedTalents : [];
    var videoFindings = intelligence.videoFindings || {};
    var aiRubric = intelligence.supportedScores || {};
    var music = videoFindings.discipline && videoFindings.discipline !== 'Dance';
    var criteria = music ? ['timing', 'technique', 'ensemble_balance', 'musicality', 'phrasing'] : ['timing', 'technique', 'coordination', 'musicality', 'stage_presence'];
    var suggestedScores = criteria.map(function (key) { return aiRubric[key]; }).filter(Number.isFinite);
    var aiScore = suggestedScores.length === criteria.length ? suggestedScores.reduce(function (sum, value) { return sum + value; }, 0) : null;
    var aiConfidence = videoFindings.confidence == null ? null : Number(videoFindings.confidence);
    var aiStatus = videoFindings.aiScoringStatus || 'Not Configured';
    var automatic = app.panelCompletion?.rule === 'automatic_dance';
    var retry = document.getElementById('retryVideoScore');
    var message = document.getElementById('videoScoreMessage');
    message.textContent = videoFindings.processingError || videoFindings.summary || '';
    retry.hidden = app.stage > 3 || !['Under Review', 'Pending', 'Evaluation'].includes(app.status)
      || !videoFindings.submittedSha256 || ['Pending', 'Scored'].includes(aiStatus);
    retry.disabled = false;
    retry.onclick = async function submitRetry() {
      retry.disabled = true;
      message.textContent = 'Checking the original video…';
      try {
        var response = await fetch(<?= json_encode(route('admin.audition-worker.retry')) ?>, {
          method: 'POST', headers: {Accept:'application/json', 'Content-Type':'application/json', 'X-CSRF-TOKEN':CSRF_TOKEN},
          body: JSON.stringify({application_id: app.appId, video_revision: app.videoRevision, csrf_token: CSRF_TOKEN})
        });
        var result = await response.json();
        if (response.ok) {
          videoFindings.aiScoringStatus = 'Pending';
          videoFindings.processingError = null;
        }
        if (retry.onclick !== submitRetry) return;
        message.textContent = result.message || 'Scoring could not be queued. Refresh and try again.';
        retry.disabled = response.ok;
        if (response.ok) document.getElementById('viewAppIntelligenceRecommendation').textContent = 'Scoring queued';
      } catch {
        if (retry.onclick !== submitRetry) return;
        message.textContent = 'Could not reach the scoring queue. Refresh and try again.';
        retry.disabled = false;
      }
    };
    var partialReview = aiScore == null && suggestedScores.length > 0;
    var unreadableVideo = intelligence.videoStatus === 'Needs Better Evidence';
    var reviewLabel = aiScore != null ? (automatic ? 'Automatic rating' : 'Full AI rubric') : (partialReview ? 'Partial AI review' : (unreadableVideo ? 'Video could not be read' : (aiStatus === 'Pending' ? 'AI review pending' : 'Scoring unavailable')));
    document.getElementById('viewAppIntelligenceRecommendation').textContent = reviewLabel;
    var aiScoreLabel = partialReview ? 'AI suggestions for ' + suggestedScores.length + ' of ' + criteria.length + ' criteria' : (aiStatus === 'Pending' ? 'AI review pending' : (aiStatus === 'Insufficient Evidence' ? 'More evidence needed to score' : 'Score unavailable'));
    var frameCount = Number(videoFindings.frameCount);
    var sampleLabel = videoFindings.samplingMode === 'motion-strip' ? ' short movement samples' : ' sampled frames';
    var rhythm = videoFindings.danceRhythm;
    var analysisSource = videoFindings.provider === 'gemini' ? 'Video/audio analysis'
      : frameCount + sampleLabel + (rhythm?.tempoBpm ? ' + soundtrack analysis' : '');
    var scoreSource = videoFindings.provider === 'ollama' && frameCount > 0 ? 'The AI reviewed ' + frameCount + sampleLabel + '. ' : '';
    var aiScoreHelp = partialReview ? scoreSource + 'Only supported criteria are shown. No total was issued.' : (aiStatus === 'Pending'
      ? 'Waiting for the scoring worker.'
      : 'Check the original file and scoring service before retrying.');
    var scoreRefreshLink = aiStatus === 'Pending'
      ? '<a href="' + escapeHtml(adminDashboardPath + '?section=applications&video_screening=' + encodeURIComponent(app.appId)) + '">Check for score</a>'
      : '';
    document.getElementById('viewAppAiScoreHero').innerHTML = aiScore == null
      ? '<div class="application-ai-score-empty"><span><i data-lucide="circle-help"></i></span><div><strong>' + aiScoreLabel + '</strong><small>' + aiScoreHelp + '</small>' + scoreRefreshLink + '</div></div>'
      : '<div class="application-ai-score-value"><strong>' + Number(aiScore.toFixed(2)) + '</strong><span>/100</span></div><div class="application-ai-score-copy"><span>AI score</span><strong>' + (automatic ? 'Automatic rating · OCA decides admission' : 'Performance assessment') + '</strong><small>' + escapeHtml(analysisSource + ' · ' + (videoFindings.modelVersion || 'local vision model')) + '</small></div>' + (aiConfidence == null ? '' : '<em>' + aiConfidence.toFixed(0) + '% model estimate</em>');
    document.getElementById('viewAppAiRubric').innerHTML = aiStatus === 'Pending' ? '' : criteria.map(function (key) {
      var value = aiRubric[key];
      if (!Number.isFinite(value)) return '<div><span><strong>' + applicationRubricLabels[key] + '</strong><b>No score</b></span></div>';
      return '<div><span><strong>' + applicationRubricLabels[key] + '</strong><b>' + Number(value.toFixed(2)) + '/20</b></span><i><em style="width:' + (value * 5) + '%"></em></i></div>';
    }).join('');
    document.getElementById('viewAppIntelligenceFindings').innerHTML = '<div><span>Résumé match</span><strong>' + escapeHtml(/human/i.test(intelligence.resumeStatus) ? 'Previous analysis' : intelligence.resumeStatus || 'Not analyzed') + '</strong><small>' + escapeHtml(detected.length ? detected.map(function (item) { return item.category + ' · ' + item.confidence + '%'; }).join(', ') : 'No category match; trainer verifies manually.') + '</small></div><div><span>Video check</span><strong>' + escapeHtml(reviewLabel) + '</strong><small>' + escapeHtml(intelligence.videoDuration == null ? 'Duration unavailable' : intelligence.videoDuration.toFixed(1) + ' seconds') + '</small>' + (videoFindings.summary ? '<small>' + escapeHtml(videoFindings.summary) + '</small>' : '') + '</div>';
    if (intelligence.presentationStatus && intelligence.presentationStatus !== 'Not Applicable') {
      document.getElementById('viewAppIntelligenceFindings').innerHTML += '<div><span>Photo check</span><strong>' + escapeHtml(intelligence.presentationStatus) + '</strong><small>Only photo quality was checked.</small></div>';
    }
    if (videoFindings.audioEvidence) {
      document.getElementById('viewAppIntelligenceFindings').innerHTML += '<div><span>Audio evidence</span><strong>' + escapeHtml(videoFindings.audioEvidence.status) + '</strong><small>' + escapeHtml(String(videoFindings.audioEvidence.analyzedSeconds)) + ' seconds checked</small></div>';
    }
    if (rhythm) {
      var beatDetail = rhythm.tempoBpm
        ? 'About ' + rhythm.tempoBpm + ' BPM · ' + rhythm.beatCount + ' beats · ' + rhythm.motionEventCount + ' movement peaks'
        : '';
      if (Number.isInteger(rhythm.alignedMotionCount)) {
        beatDetail = 'Estimated pulse ' + rhythm.tempoBpm + ' BPM · '
          + rhythm.alignedMotionCount + ' of ' + rhythm.motionEventCount + ' movement peaks within 50 ms'
          + (rhythm.subdivisions === 2 ? ' of a beat or supported subdivision' : ' of a beat');
      }
      document.getElementById('viewAppIntelligenceFindings').innerHTML += '<div><span>Beat and movement comparison</span><strong>' +
        escapeHtml(rhythm.status) + '</strong>' + (beatDetail ? '<small>' + escapeHtml(beatDetail) + '</small>' : '') + '</div>';
    }
    if (typeof rhythm?.accentAlignment?.stable === 'boolean') {
      document.getElementById('viewAppIntelligenceFindings').innerHTML += '<div><span>Musicality evidence</span><small>'
        + (rhythm.accentAlignment.stable
          ? 'Movement response to audible accents passed the ±50 ms alignment check.'
          : 'Musicality is unavailable. The movement-to-accent estimate varied under the ±50 ms alignment check.')
        + '</small></div>';
    }
    if (Number.isFinite(videoFindings.verifiedPerformanceStartSeconds)) {
      document.getElementById('viewAppIntelligenceFindings').innerHTML += '<div><span>Performance review window</span><small>Preparation before '
        + videoFindings.verifiedPerformanceStartSeconds.toFixed(1) + ' seconds was excluded.</small></div>';
    }
    (videoFindings.routineChecks || []).forEach(function(cue) {
      document.getElementById('viewAppIntelligenceFindings').innerHTML += '<div><span>OCA reference cue · '+escapeHtml(String(cue.timestampSeconds))+'s</span><strong>'+escapeHtml(cue.cue)+'</strong><small>'+escapeHtml(cue.finding)+'</small></div>';
    });
    if (Array.isArray(videoFindings.observations) && videoFindings.observations.length) {
      document.getElementById('viewAppIntelligenceFindings').innerHTML += '<div><span>Timestamped evidence</span>' + videoFindings.observations.slice().sort(function (a, b) {
        return a.timestampSeconds - b.timestampSeconds;
      }).map(function (observation) {
        var hundredths = Math.max(0, Math.round((Number(observation.timestampSeconds) || 0) * 100));
        var seconds = Math.floor(hundredths / 100);
        var timestamp = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0') + '.' + String(hundredths % 100).padStart(2, '0');
        return '<small><b>' + timestamp + ' · ' + escapeHtml(applicationRubricLabels[observation.criterion] || observation.criterion) + '</b> ' + escapeHtml(observation.evidence || '') + '</small>';
      }).join('') + '</div>';
    }
    var photoUrl = intelligence.presentationFindings && intelligence.presentationFindings.sourceUrl;
    if (/^https:\/\/drive\.google\.com\/file\/d\//.test(photoUrl || '')) {
      document.getElementById('viewAppIntelligenceFindings').innerHTML += '<a target="_blank" rel="noopener" href="' + escapeHtml(photoUrl) + '">Open presentation photo on Drive</a>';
    }
  } else intelligenceBox.classList.add('hidden');
}

function auditionReviewPending(intelligence) {
  return intelligence?.videoFindings?.aiScoringStatus === 'Pending' || intelligence?.performerIdentity?.status === 'pending';
}

function stopAuditionStatusWatch() {
  if (!auditionStatusWatch) return;
  window.clearTimeout(auditionStatusWatch.timer);
  auditionStatusWatch.controller.abort();
  auditionStatusWatch = null;
}

function watchAuditionStatus(app, auditionVideo, drivePreview) {
  stopAuditionStatusWatch();
  if (!auditionReviewPending(app.intelligence)) return;

  var url = <?= json_encode(route('admin.applications.audition-video-status', ['application' => 'APPLICATION_ID'])) ?>.replace('APPLICATION_ID', String(app.appId));
  var watch = {controller: new AbortController(), timer: null};
  auditionStatusWatch = watch;
  async function refresh() {
    if (auditionStatusWatch !== watch) return;
    if (!document.hidden) {
      try {
        var response = await fetch(url, {
          cache: 'no-store',
          headers: {Accept: 'application/json'},
          signal: watch.controller.signal
        });
        if (auditionStatusWatch !== watch) return;
        if (response.redirected || [401, 403, 404].includes(response.status)) {
          stopAuditionStatusWatch();
          return;
        }
        if (response.ok) {
          var data = await response.json();
          if (auditionStatusWatch !== watch) return;
          if (data.revision !== app.videoRevision) {
            stopAuditionStatusWatch();
            return;
          }
          var previous = app.intelligence;
          var next = data.intelligence;
          if (next.videoFindings?.aiScoringStatus !== previous.videoFindings?.aiScoringStatus
              || JSON.stringify(next.performerIdentity) !== JSON.stringify(previous.performerIdentity)) {
            app.intelligence = Object.assign({}, previous, next);
            if (data.panelCompletion) app.panelCompletion = data.panelCompletion;
            renderAppIntelligence(app);
            renderPerformerIdentity(app, auditionVideo, drivePreview);
            lucide.createIcons();
          }
        }
      } catch (error) {
        if (watch.controller.signal.aborted) return;
        // A temporary connection issue will be checked again on the next tick.
      }
    }
    if (auditionReviewPending(app.intelligence)) watch.timer = window.setTimeout(refresh, 12000);
    else stopAuditionStatusWatch();
  }
  refresh();
}

function openViewApp(code) {
  var app = findApp(code);
  if (!app) return;
  var modal = document.getElementById('viewAppModal');
  currentViewCode = code;
  reviewVideo.pause();
  reviewVideo.removeAttribute('src');
  reviewVideoError.hidden = true;
  var auditionVideo = app.typeCode === 'audition_recruitment' ? (app.docs || []).find(function(doc){return /\.(mp4|webm|mov|m4v)$/i.test(doc.name || '') || /audition video|performance video/i.test(doc.type || '');}) : null;
  var drivePreview = !auditionVideo && app.typeCode === 'audition_recruitment' && app.intelligence?.drivePreview;
  renderPerformerIdentity(app, auditionVideo, drivePreview);
  var videoLink = document.getElementById('viewAppVideoOriginal');
  document.getElementById('viewAppPerformanceArea').classList.toggle('hidden', !auditionVideo && !drivePreview && !app.intelligence);
  document.getElementById('viewAppVideoBox').classList.toggle('hidden', !auditionVideo && !drivePreview);
  reviewVideo.hidden = !auditionVideo;
  if (auditionVideo) reviewVideo.src = auditionVideo.url;
  else reviewVideo.load();
  reviewDriveFrame.hidden = !drivePreview;
  if (drivePreview) {
    if (reviewDriveFrame.getAttribute('src') !== drivePreview) reviewDriveFrame.src = drivePreview;
  } else if (reviewDriveFrame.hasAttribute('src')) {
    reviewDriveFrame.removeAttribute('src');
  }
  document.getElementById('viewAppDriveNote').hidden = !drivePreview;
  if (auditionVideo || drivePreview) {
    videoLink.href = auditionVideo ? auditionVideo.url : app.intelligence.videoFindings.sourceUrl;
    videoLink.querySelector('span').textContent = auditionVideo ? 'Open video' : 'Open on Drive';
  }

  document.getElementById('viewAppCode').textContent = (app.auditionCall?.title || app.type) + ' · ' + app.code;
  renderApplicationReviewProgress(document.getElementById('viewAppProgress'), stagesFor(app.typeCode), app.stage, app.status, app.typeCode);
  document.getElementById('applicationReviewTitle').textContent = app.name;
  document.getElementById('viewAppStudentId').textContent = applicationStudentId(app);
  document.getElementById('viewAppCourse').textContent = app.course || 'Not provided';
  document.getElementById('viewAppType').textContent = app.type;
  document.getElementById('viewAppDate').textContent = app.date;
  document.getElementById('viewAppStatus').innerHTML = statusBadgeHtml(app.status);
  var workflowBox = document.getElementById('viewAppWorkflowBox');
  document.getElementById('viewAppTimingBadge').innerHTML = app.workflow ? workflowBadgeHtml(app.workflow) : '';
  var historicalStudentAppeal = app.typeCode === 'appeal_admission';
  var dedicatedPathfit = app.typeCode === 'pathfit_exemption';
  var auditionOwnerText = app.panelCompletion?.rule === 'automatic_dance'
    ? '<strong>Automatic rating complete.</strong> Trainer feedback is optional. OCA reviews the evidence and releases the result.'
    : app.stage === 1
    ? '<strong>OCA starts the review.</strong> No evaluator action is required yet.'
    : (app.stage === 2
      ? '<strong>OCA selects an active trainer/evaluator.</strong> Schedule overlaps are advisory and do not block assignment.'
      : (app.stage === 3
        ? '<strong>Trainer / panel action:</strong> assigned evaluators record ratings and recommendations.'
        : '<strong>OCA record action:</strong> confirm and release the documented panel result.'));
  var ownershipHtml = dedicatedPathfit
    ? '<div class="application-review-owner"><i data-lucide="book-open"></i><span><strong>OCA reviews PATHFit exemption requests.</strong>' +
      ((app.pathfitClass || []).length ? ' Class: ' + escapeHtml(app.pathfitClass.join(' · ')) + '.' : '') +
      (app.status === 'Approved' ? ' Grade transmittal: ' + escapeHtml(app.pathfitGradeStatus || 'Not recorded') + '.' : '') + '</span></div>'
    : (historicalStudentAppeal
      ? '<div class="application-review-owner"><i data-lucide="archive"></i><span>Historical record only. New prospective appeals follow their separate approval workflow.</span></div>'
      : '<div class="application-review-owner"><i data-lucide="shield-check"></i><span>' + (app.typeCode === 'audition_recruitment' ? auditionOwnerText : '<strong>OCA controls every stage transition.</strong> Supporting roles provide evidence only.') + '</span></div>');
  if (app.workflow) {
    var targetText = app.workflow.serviceTargetDays === null ? 'No active target' : app.workflow.serviceTargetDays + '-day internal target';
    var timingText = app.workflow.urgency === 'Resolved'
      ? (app.workflow.turnaroundDays === null ? 'Resolution timestamp unavailable' : 'Resolved in ' + app.workflow.turnaroundDays + ' day(s)')
      : app.workflow.stageAgeDays + ' day(s) in the current stage';
    workflowBox.innerHTML = '<div class="flex items-start justify-between gap-2"><div><div class="text-xs font-semibold" style="color:#1a1a2e;">Operational timeline</div><div class="text-[10px] text-gray-500 mt-1">' + escapeHtml(timingText) + ' &middot; ' + escapeHtml(targetText) + '</div></div>' + workflowBadgeHtml(app.workflow) + '</div><p class="text-[10px] text-gray-400 mt-2">' + escapeHtml(app.workflow.targetBasis) + '</p>' + ownershipHtml;
    workflowBox.classList.remove('hidden');
  } else {
    workflowBox.innerHTML = ownershipHtml;
    workflowBox.classList.remove('hidden');
  }
  renderEvaluatorAssignment(app);
  renderReviewAssistant(app);
  var resolved = app.status === 'Approved' || app.status === 'Rejected';
  var awaitingCorrection = app.status === 'Incomplete';
  var regularOcaFlow = !dedicatedPathfit && !historicalStudentAppeal;
  var pathfitOpen = dedicatedPathfit && !resolved && !awaitingCorrection;
  var pathfitInitialReview = pathfitOpen && app.stage === 1;
  var pathfitFinalReview = pathfitOpen && [3, 4].includes(app.stage);
  var advanceBtn = document.getElementById('viewAdvanceBtn');
  var isAudition = app.typeCode === 'audition_recruitment';
  var assignedEvaluatorReady = !isAudition || app.panelCompletion?.rule === 'automatic_dance' || !!(app.auditionCall && (app.auditionCall.assignedEvaluators || []).length);
  var evaluatorRatingReady = !isAudition || app.stage < 3 || !!(app.panelCompletion && app.panelCompletion.complete);
  var canAdvance = regularOcaFlow && !resolved && !awaitingCorrection && app.stage < 4 && (app.stage !== 2 || assignedEvaluatorReady) && (app.stage !== 3 || evaluatorRatingReady);
  var nextStageLabel = stagesFor(app.typeCode)[app.stage] || 'next stage';
  var showAdvance = regularOcaFlow && !resolved && !awaitingCorrection && app.stage < 4;
  advanceBtn.classList.toggle('hidden', !showAdvance && !pathfitInitialReview);
  advanceBtn.disabled = !canAdvance && !pathfitInitialReview;
  advanceBtn.querySelector('span').textContent = pathfitInitialReview ? 'Record initial qualification'
    : (app.stage === 1 ? 'Start OCA review' : (isAudition && app.stage === 2 ? (app.panelCompletion?.rule === 'automatic_dance' ? 'Continue to evaluation' : 'Send to trainer') : 'Continue to ' + nextStageLabel));
  advanceBtn.title = 'Move application to ' + nextStageLabel;
  var approveBtn = document.getElementById('viewApproveBtn');
  var rejectBtn = document.getElementById('viewRejectBtn');
  var showFinalActions = regularOcaFlow && !resolved && !awaitingCorrection && app.stage === 4;
  approveBtn.classList.toggle('hidden', !showFinalActions && !pathfitFinalReview);
  rejectBtn.classList.toggle('hidden', !showFinalActions && !pathfitOpen);
  var finalPanelReady = !isAudition || !!(app.panelCompletion && app.panelCompletion.complete);
  approveBtn.disabled = !pathfitFinalReview && (!showFinalActions || !finalPanelReady);
  rejectBtn.disabled = !pathfitOpen && (!showFinalActions || !finalPanelReady);
  approveBtn.querySelector('span').textContent = dedicatedPathfit ? 'Grant PATHFit exemption' : (isAudition ? 'Release Accepted Result' : 'Approve');
  rejectBtn.querySelector('span').textContent = dedicatedPathfit ? 'Deny request' : (isAudition ? 'Release Not Accepted' : 'Reject');
  var correctionBtn = document.getElementById('viewCorrectionBtn');
  correctionBtn.classList.toggle('hidden', dedicatedPathfit ? !pathfitFinalReview : historicalStudentAppeal);
  correctionBtn.querySelector('span').textContent = dedicatedPathfit ? 'Request additional evidence' : 'Request Corrections';
  correctionBtn.disabled = resolved || awaitingCorrection;
  document.getElementById('viewPathfitTransmitBtn').classList.toggle('hidden',
    !dedicatedPathfit || app.status !== 'Approved' || app.pathfitGradeStatus !== 'Pending');
  document.getElementById('viewPathfitTransmitted').classList.toggle('hidden',
    !dedicatedPathfit || app.status !== 'Approved' || app.pathfitGradeStatus !== 'Transmitted');
  document.getElementById('viewAddRemarkBtn').classList.toggle('hidden', historicalStudentAppeal || isAudition || (dedicatedPathfit && resolved));
  var remarksBox = document.getElementById('viewAppRemarksBox');
  if (app.remarks) { remarksBox.classList.remove('hidden'); document.getElementById('viewAppRemarksText').textContent = app.remarks; }
  else remarksBox.classList.add('hidden');
  var detailsBox = document.getElementById('viewAppDetailsBox');
  if (app.details) { detailsBox.classList.remove('hidden'); document.getElementById('viewAppDetailsText').textContent = app.details; }
  else detailsBox.classList.add('hidden');
  var docsBox = document.getElementById('viewAppDocsBox');
  var followUp = app.status === 'Approved' ? (app.externalFollowUp || []) : [];
  document.getElementById('viewAppFollowUp').classList.toggle('hidden', !followUp.length);
  document.getElementById('viewAppFollowUpList').replaceChildren(...followUp.map(function (label) {
    var item = document.createElement('li');
    item.textContent = label;
    return item;
  }));
  if (app.docs && app.docs.length) {
    docsBox.classList.remove('hidden');
    var hasPerformerResume = app.typeCode === 'audition_recruitment' && app.docs.some(function (doc) {
      return doc.type === @json(\App\Http\Controllers\DocumentScreeningController::PERFORMER_RESUME);
    });
    document.getElementById('viewAppDocsList').innerHTML = app.docs.map(function (d) {
      var documentLink = '<a href="' + escapeHtml(d.url) + '" target="_blank" rel="noopener" class="text-xs flex items-center gap-1 min-w-0" style="color:#B11226;"><i data-lucide="file-text" class="w-3 h-3 flex-shrink-0"></i><span class="truncate">' + (d.type ? '<span class="text-gray-500">' + escapeHtml(d.type) + ':</span> ' : '') + escapeHtml(d.name) + '</span></a>';
      if (!d.screenable) return '<div class="document-screening-row">' + documentLink + '</div>';
      var screening = d.screening;
      var screeningColor = !screening ? '#667085' : (screening.verdict === 'Possible inconsistency detected' ? '#B91C1C' : '#B45309');
      var screeningText = screening ? screening.verdict : 'Not screened';
      var signals = screening && Array.isArray(screening.signals) ? screening.signals : [];
      var duplicateFile = signals.find(function (signal) {
        return signal.code === 'cross_student_duplicate'
          || signal.message === 'The exact same file fingerprint appears under another student account.';
      });
      var manualReview = signals.find(function (signal) { return signal.code === 'manual_document_review'; });
      var applicantDetails = signals.find(function (signal) {
        return signal.code === 'applicant_details_unconfirmed'
          || signal.message === 'The applicant name and student ID were not confidently found in the document text.';
      });
      var reviewSignal = manualReview || applicantDetails;
      var reviewTitle = manualReview ? 'Manual review required' : 'Applicant details need checking';
      var reviewMessage = applicantDetails && !applicantDetails.code && !manualReview
        ? 'The document text could not confirm the applicant’s name or student ID. Compare the original file with the application and request a corrected copy if needed.'
        : reviewSignal?.message;
      var reviewNotice = reviewSignal ? '<div class="document-screening-manual"><strong>' + reviewTitle + '</strong><span>' + escapeHtml(reviewMessage) + '</span></div>' : '';
      var reasons = signals.filter(function (signal) {
        return signal !== reviewSignal && ['risk', 'unknown'].includes(signal.level)
          && signal.message !== 'Local AI analysis is disabled or unavailable; no AI authenticity inference was used.'
          && signal.message !== 'Cloud OCR was unavailable or the file format was unsupported; local extraction or manual verification is used.';
      }).map(function (signal) {
        return '<li>' + escapeHtml(signal === duplicateFile ? 'The same file is attached to another student account.' : signal.message) + '</li>';
      }).join('');
      var verdict = duplicateFile || (reviewSignal && screeningText === 'Needs Manual Verification')
        ? '' : '<span class="document-screening-verdict">' + escapeHtml(screeningText) + '</span>';
      var score = screening && (!manualReview || screeningText === 'Possible inconsistency detected')
        ? '<span class="document-screening-score' + (Number(screening.riskScore) >= 50 ? ' is-high-risk' : '') + '">Document risk ' + escapeHtml(String(screening.riskScore)) + '/100</span>' : '';
      var nameMatch = d.type === @json(\App\Http\Controllers\DocumentScreeningController::PERFORMER_RESUME)
        && signals.some(function (signal) { return signal.code === 'applicant_name_matched' && signal.level === 'pass'; })
        ? '<span class="document-screening-score is-name-match">Name match 100%</span>' : '';
      var useAsResume = hasPerformerResume && d.type === @json(\App\Http\Controllers\DocumentScreeningController::SUPPLEMENTAL_DOCUMENT)
        ? '<button type="button" class="screen-document-btn" data-use-corrected-resume="' + d.id + '"><i data-lucide="file-check" class="w-3.5 h-3.5"></i> Use as résumé</button>' : '';
      return '<div class="document-screening-row" data-document-id="' + d.id + '"><div class="flex flex-wrap items-center gap-2 min-w-0">' + documentLink + '<button type="button" class="screen-document-btn" data-document-id="' + d.id + '"><i data-lucide="scan-search" class="w-3.5 h-3.5"></i> Screen</button>' + useAsResume + '</div><div class="document-screening-result" style="color:' + screeningColor + ';">' + reviewNotice + nameMatch + verdict + score + (reasons ? '<ul>' + reasons + '</ul>' : '') + '</div></div>';
    }).join('');
  } else {
    docsBox.classList.add('hidden');
  }

  var callBox = document.getElementById('viewAppCallBox');
  if (app.auditionCall) {
    callBox.classList.remove('hidden');
    var panel = app.panelCompletion || {};
    callBox.innerHTML = '<div class="text-xs font-medium text-gray-500 mb-2 flex items-center gap-1"><i data-lucide="calendar-check" class="w-3 h-3"></i> Audition Call Context</div><div class="application-call-title">' + escapeHtml(app.auditionCall.title || 'Untitled call') + '</div><div class="application-call-meta"><span>' + escapeHtml(app.auditionCall.code || 'No code') + '</span><span>' + escapeHtml(app.auditionCall.group || 'RPAG pending') + '</span><span>' + escapeHtml(app.auditionCall.schedule || 'Schedule pending') + '</span><span>' + escapeHtml(app.auditionCall.venue || 'Venue pending') + '</span></div><div class="mt-3 rounded-xl border px-3 py-2.5 text-xs ' + (panel.complete ? 'border-green-200 bg-green-50 text-green-800' : 'border-amber-200 bg-amber-50 text-amber-800') + '"><div class="font-semibold flex items-center gap-1.5"><i data-lucide="' + (panel.complete ? 'badge-check' : 'users-round') + '" class="w-3.5 h-3.5"></i>' + escapeHtml(panel.rule === 'automatic_dance' ? 'Automatic rating complete' : panel.complete ? 'Evaluator panel complete' : 'Evaluator panel pending') + '</div><div class="mt-1">' + escapeHtml(panel.message || 'Panel completion data is unavailable.') + '</div><div class="mt-1 opacity-75">' + escapeHtml(panel.ruleLabel || '') + '</div></div>';
  } else callBox.classList.add('hidden');

  var historyBox = document.getElementById('viewAppHistoryBox');
  if (app.history && app.history.length) {
    historyBox.classList.remove('hidden');
    document.getElementById('viewAppHistoryList').innerHTML = app.history.map(function (item) { return '<div class="application-history-item"><span class="application-history-dot"></span><div><div class="application-history-title">' + escapeHtml(item.status) + ' <span>Stage ' + item.stage + '</span></div><div class="application-history-meta">' + escapeHtml(item.actor) + ' &middot; ' + escapeHtml(item.at) + '</div>' + (item.remarks ? '<p>' + escapeHtml(item.remarks) + '</p>' : '') + '</div></div>'; }).join('');
  } else historyBox.classList.add('hidden');

  var docsComplete = !!(app.eligibility && app.eligibility.checks && app.eligibility.checks[0] && app.eligibility.checks[0].pass === true);
  var allScreened = !!(app.docs && app.docs.length && app.docs.every(function (doc) { return !!doc.screening; }));
  var screeningRisk = !!(app.docs && app.docs.some(function (doc) { return doc.screening && doc.screening.verdict === 'Possible inconsistency detected'; }));
  var evaluatorReady = app.typeCode !== 'audition_recruitment' || !!(app.panelCompletion && app.panelCompletion.complete);
  var intelligenceReady = app.typeCode !== 'audition_recruitment' || app.intelligence?.videoFindings?.aiScoringStatus === 'Scored';
  var legacyConflict = app.typeCode === 'audition_recruitment' && app.status === 'Approved' && !evaluatorReady;
  var readiness = document.getElementById('viewAppReadinessBox');
  readiness.className = 'application-review-readiness' + (legacyConflict || screeningRisk ? ' has-warning' : '');
  readiness.innerHTML = '<div class="readiness-heading"><div><strong>' + (legacyConflict ? 'Historical inconsistency' : (docsComplete && evaluatorReady && !screeningRisk ? 'Decision evidence summary' : 'Review needs attention')) + '</strong><span>Advisory checks; authorized OCA personnel make the final decision.</span></div><span class="readiness-state">' + (legacyConflict || screeningRisk ? 'Review required' : (docsComplete && evaluatorReady ? 'Evidence present' : 'Incomplete')) + '</span></div><div class="readiness-checks">' + readinessItem('Submission complete', docsComplete) + readinessItem('Documents screened', allScreened) + (app.typeCode === 'audition_recruitment' ? readinessItem('Intelligent evidence ready', intelligenceReady) : '') + readinessItem('Evaluation complete', evaluatorReady) + '</div>' + (legacyConflict ? '<p class="readiness-warning">This approved historical record has no complete evaluator panel evidence. OCA should reconcile it through an audited correction; ARTEMIS has not changed the decision.</p>' : '') + (app.decisionRecord ? '<div class="readiness-decision"><span>' + escapeHtml(app.decisionRecord.outcome) + ' by ' + escapeHtml(app.decisionRecord.authorityRole) + '</span><strong>' + escapeHtml(app.decisionRecord.authorityName) + '</strong><span>' + escapeHtml(app.decisionRecord.referenceNumber) + ' &middot; ' + escapeHtml(app.decisionRecord.decisionDate) + '</span></div>' : (app.decidedAt ? '<div class="readiness-decision"><span>Legacy final decision</span><strong>' + escapeHtml(app.reviewer || 'Reviewer not recorded') + '</strong><span>No structured authority record &middot; ' + escapeHtml(app.decidedAt) + '</span></div>' : ''));

  var eligBox = document.getElementById('viewAppEligibilityBox');
  if (app.eligibility && app.eligibility.checks && app.eligibility.checks.length) {
    eligBox.classList.remove('hidden');
    var verdictEl = document.getElementById('viewAppEligibilityVerdict');
    document.getElementById('viewAppEligibilityTitle').textContent = app.typeCode === 'audition_recruitment' ? 'Submission Completeness' : 'Eligibility Check';
    var eligibilityVerdict = app.eligibility.verdict || (app.eligibility.eligible ? 'Eligible' : 'Not Eligible');
    var eligibilityIsEligible = eligibilityVerdict === 'Eligible';
    var eligibilityNeedsVerification = eligibilityVerdict === 'Needs Verification';
    verdictEl.textContent = eligibilityVerdict;
    verdictEl.style.background = eligibilityIsEligible ? '#DCFCE7' : (eligibilityNeedsVerification ? '#FEF3C7' : '#FEE2E2');
    verdictEl.style.color = eligibilityIsEligible ? '#15803D' : (eligibilityNeedsVerification ? '#92400E' : '#B91C1C');
    eligBox.style.background = eligibilityIsEligible ? '#F0FDF4' : (eligibilityNeedsVerification ? '#FFFBEB' : '#FEF2F2');
    eligBox.style.borderColor = eligibilityIsEligible ? '#DCFCE7' : (eligibilityNeedsVerification ? '#FDE68A' : '#FEE2E2');
    document.getElementById('viewAppEligibilityList').innerHTML = app.eligibility.checks.map(function (c) {
      var color = c.pass === true ? '#15803D' : (c.pass === false ? '#B91C1C' : '#4B5563');
      var icon = c.pass === true ? 'check-circle' : (c.pass === false ? 'x-circle' : 'help-circle');
      return '<div class="flex items-start gap-1.5"><i data-lucide="' + icon + '" class="w-3 h-3 flex-shrink-0 mt-0.5" style="color:' + color + ';"></i><div><span class="text-xs font-medium" style="color:' + color + ';">' + escapeHtml(c.label) + '</span>' + (c.reasonCode ? '<span class="ml-1 text-[9px] font-mono text-gray-400">' + escapeHtml(c.reasonCode) + '</span>' : '') + '<p class="text-[10px] text-gray-500">' + escapeHtml(c.detail) + '</p></div></div>';
    }).join('');
    document.getElementById('viewAppEligibilityMeta').innerHTML = '<div class="flex flex-wrap items-center justify-between gap-1"><span><strong>' + escapeHtml(app.eligibility.confidenceLabel || 'Evidence coverage unavailable') + '</strong> &middot; ' + escapeHtml(app.eligibility.evidenceCoverage == null ? 'N/A' : app.eligibility.evidenceCoverage + '%') + '</span><span class="font-mono">' + escapeHtml(app.eligibility.rulesetVersion || '') + '</span></div><p class="mt-1">' + escapeHtml(app.eligibility.explanation || '') + '</p><p class="mt-1 italic">Advisory only. Human review remains required; coverage is not approval probability.</p>';
  } else {
    eligBox.classList.add('hidden');
  }

  var placementBox = document.getElementById('viewAppPlacementBox');
  if (app.typeCode === 'audition_recruitment' && app.placement && app.placement.length) {
    placementBox.classList.remove('hidden');
    document.getElementById('viewAppPlacementList').innerHTML = app.placement.map(function (pl) {
      return '<div class="rounded-lg border border-gray-100 bg-white p-2"><div class="flex items-center justify-between gap-2"><span class="text-xs" style="color:#1a1a2e;">#' + pl.rank + ' ' + escapeHtml(pl.category) + ' <span class="text-gray-600">(' + escapeHtml(pl.proficiency) + ')</span></span><span class="text-[10px] text-gray-600">' + escapeHtml(pl.role) + '</span></div><p class="text-[10px] text-gray-500 mt-1">' + escapeHtml(pl.rationale || '') + '</p></div>';
    }).join('') + '<p class="text-[10px] text-gray-500 mt-2"><strong>' + escapeHtml(app.placement[0].rankingConfidence || 'Human review required') + '</strong> &middot; ' + escapeHtml(app.placement[0].rulesetVersion || '') + '. Recommendation is advisory and does not auto-assign a student.</p>';
  } else {
    placementBox.classList.add('hidden');
  }

  renderAppIntelligence(app);

  var moreDetails = document.getElementById('viewAppMoreDetails');
  moreDetails.open = app.typeCode !== 'audition_recruitment';

  var ratingsBox = document.getElementById('viewAppAuditionRatingsBox');
  if (app.typeCode === 'audition_recruitment') {
    ratingsBox.classList.remove('hidden');
    document.getElementById('viewAppAuditionRatingsList').innerHTML = app.auditionRatings.length ? app.auditionRatings.map(function (rating) {
      var rows = Object.entries(rating.rubricScores || {}).map(function (entry) {
        var key = entry[0], mark = entry[1];
        var label = applicationRubricLabels[key] || key.replace(/_/g, ' ');
        var comparison = 'Trainer score ' + mark + '/20';
        if (rating.aiSuggestions != null) {
          var suggested = rating.aiSuggestions[key];
          comparison = suggested == null ? mark + '/20 · Scored by trainer'
            : Number(suggested) === Number(mark) ? mark + '/20 · AI suggestion accepted'
            : 'AI ' + suggested + ' → trainer ' + mark + '/20';
        }
        return '<li>' + escapeHtml(label) + ' · ' + escapeHtml(comparison) + '</li>';
      });
      var breakdown = rows.length ? '<details><summary>Score breakdown</summary><ul>' + rows.join('') + '</ul></details>' : '';
      return '<div class="rounded-lg border border-gray-200 bg-white p-2"><div class="flex justify-between gap-2"><span class="text-xs font-semibold">' + escapeHtml(rating.trainer) + '</span><span class="text-xs font-semibold">' + escapeHtml(rating.decision) + (rating.score === null ? '' : ' · ' + escapeHtml(rating.score) + '/100') + '</span></div>'
        + (rating.intelligenceReview ? '<p>' + escapeHtml(rating.intelligenceReview) + '</p>' : '') + breakdown
        + (rating.remarks ? '<p>Evaluator notes · ' + escapeHtml(rating.remarks) + '</p>' : '')
        + '<p class="text-[10px] text-gray-400 mt-1">Recorded ' + escapeHtml(rating.ratedAt || 'date unavailable') + '</p></div>';
    }).join('') : '<p class="text-xs text-gray-600">' + escapeHtml(app.panelCompletion?.message || 'No trainer rating recorded.') + '</p>';
  } else {
    ratingsBox.classList.add('hidden');
  }

  var endorsementsBox = document.getElementById('viewAppEndorsementsBox');
  if (app.endorsements && app.endorsements.length) {
    endorsementsBox.classList.remove('hidden');
    document.getElementById('viewAppEndorsementsList').innerHTML = app.endorsements.map(function (endorsement) {
      return '<div class="rounded-lg border border-gray-200 bg-white p-2"><div class="flex items-center justify-between gap-2"><span class="text-xs font-semibold">' + escapeHtml(endorsement.trainer) + '</span><span class="text-[10px] text-gray-400">' + escapeHtml(endorsement.endorsedAt || 'Date unavailable') + '</span></div><p class="text-[10px] text-gray-500 mt-1">' + escapeHtml(endorsement.note || 'No endorsement note supplied.') + '</p></div>';
    }).join('');
  } else {
    endorsementsBox.classList.add('hidden');
  }

  var pathfitBox = document.getElementById('viewAppPathfitBox');
  if (app.typeCode === 'pathfit_exemption') {
    pathfitBox.classList.remove('hidden');
    document.getElementById('viewAppPathfitMatrix').innerHTML = PATHFIT_MATRIX.map(function (row) {
      return '<div><span class="font-semibold" style="color:#1a1a2e;">' + row.standard + ':</span> ' + row.cultureArts + '</div>';
    }).join('');
  } else {
    pathfitBox.classList.add('hidden');
  }

  var stipendBox = document.getElementById('viewAppStipendBox');
  if (app.typeCode === 'stipend' && app.hoursClaimed !== null) {
    stipendBox.classList.remove('hidden');
    document.getElementById('viewAppHours').textContent = app.hoursClaimed;
    document.getElementById('viewAppStipendAmount').textContent = 'Php ' + (app.hoursClaimed * 60).toFixed(2);
  } else {
    stipendBox.classList.add('hidden');
  }

  var bantogBox = document.getElementById('viewAppBantogBox');
  if (app.typeCode === 'bantog_recognition') {
    bantogBox.classList.remove('hidden');
    document.getElementById('viewAppBantogCategory').textContent = app.bantogCategory || 'No category selected';
    document.getElementById('bantogScoreTraining').value = app.bantogScoreTraining !== null ? app.bantogScoreTraining : '';
    document.getElementById('bantogScoreProduction').value = app.bantogScoreProduction !== null ? app.bantogScoreProduction : '';
    document.getElementById('bantogScoreAward').value = app.bantogScoreAward !== null ? app.bantogScoreAward : '';
    document.getElementById('bantogAwardTitle').value = app.bantogAwardTitle || '';
    var scoreLocked = app.status === 'Approved' || app.status === 'Rejected';
    ['bantogScoreTraining', 'bantogScoreProduction', 'bantogScoreAward', 'bantogAwardTitle', 'saveBantogScoreBtn'].forEach(function (id) {
      document.getElementById(id).disabled = scoreLocked;
    });
    document.getElementById('saveBantogScoreBtn').textContent = scoreLocked ? 'Final score recorded' : 'Save Score & Award';
    updateBantogTotal();
  } else {
    bantogBox.classList.add('hidden');
  }

  var benefitBox = document.getElementById('viewAppBenefitBox');
  if (app.benefit) {
    benefitBox.classList.remove('hidden');
    document.getElementById('benefitTypeLabel').textContent = app.benefit.type + ' (' + app.benefit.academicYear + ')';
    document.getElementById('benefitAmount').value = app.benefit.amount !== null ? app.benefit.amount : '';
    document.getElementById('benefitGrade').value = app.benefit.grade !== null ? app.benefit.grade : '';
    document.getElementById('benefitSemester').value = app.benefit.semester || '';
    document.getElementById('benefitStatus').value = app.benefit.status || 'Active';
    var completionLink = document.getElementById('benefitCompletionLink');
    if (app.benefit.completionUrl) completionLink.href = app.benefit.completionUrl;
    else completionLink.removeAttribute('href');
    completionLink.classList.toggle('hidden', !app.benefit.completionUrl);
    completionLink.classList.toggle('inline-flex', !!app.benefit.completionUrl);
    document.getElementById('benefitAmountWrap').classList.toggle('hidden', app.benefit.type !== 'Stipend');
    document.getElementById('benefitGradeWrap').classList.toggle('hidden', app.benefit.type !== 'PATHFit Exemption');
  } else {
    benefitBox.classList.add('hidden');
    document.getElementById('benefitCompletionLink').classList.add('hidden');
  }

  modal.classList.remove('hidden'); modal.classList.add('flex');
  lucide.createIcons();
  watchAuditionStatus(app, auditionVideo, drivePreview);
}
document.getElementById('insertPathfitJustificationBtn').addEventListener('click', function () {
  if (!currentViewCode) return;
  var app = findApp(currentViewCode);
  var lines = ['PATHFit Equivalency Justification — ' + app.name + (app.profileTroupe ? ' (' + app.profileTroupe + ')' : ''), 'Per Art. X Training Equivalency Program Matrix:'];
  PATHFIT_MATRIX.forEach(function (row) { lines.push('- ' + row.standard + ': ' + row.cultureArts); });
  if (app.eligibility && app.eligibility.checks && app.eligibility.checks.length) {
    lines.push('');
    lines.push('Eligibility check (Sec. 35):');
    app.eligibility.checks.forEach(function (c) {
      var mark = c.pass === true ? 'PASS' : (c.pass === false ? 'FAIL' : 'UNVERIFIED');
      lines.push('  [' + mark + '] ' + c.label + ' — ' + c.detail);
    });
  }
  lines.push('');
  lines.push('Recommendation: rigorous RPAG training/rehearsal fulfills the physical education requirements outlined in the PATHFit syllabi (Sec. 35-c). Grade of 1.00 upon submission of all required documentation (Sec. 38-a).');
  var vModal = document.getElementById('viewAppModal'); vModal.classList.add('hidden'); vModal.classList.remove('flex');
  openRemarks(currentViewCode);
  document.getElementById('remarksText').value = lines.join('\n');
});
document.getElementById('saveBenefitBtn').addEventListener('click', function () {
  if (!currentViewCode) return;
  var app = findApp(currentViewCode);
  if (!app.benefit) return;
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'update_benefit', benefit_id: app.benefit.id,
    amount: document.getElementById('benefitAmount').value,
    grade: document.getElementById('benefitGrade').value,
    semester: document.getElementById('benefitSemester').value,
    status: document.getElementById('benefitStatus').value,
  };
  fetch(APP_URL + '/admin/applications/review', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to save benefit.', 'error'); return; }
    app.benefit.amount = payload.amount !== '' ? parseFloat(payload.amount) : null;
    app.benefit.grade = payload.grade !== '' ? parseFloat(payload.grade) : null;
    app.benefit.semester = payload.semester || null;
    app.benefit.status = payload.status;
    showToast('Benefit record updated.', 'success');
  });
});
function updateBantogTotal() {
  var t = parseInt(document.getElementById('bantogScoreTraining').value, 10) || 0;
  var p = parseInt(document.getElementById('bantogScoreProduction').value, 10) || 0;
  var a = parseInt(document.getElementById('bantogScoreAward').value, 10) || 0;
  document.getElementById('bantogScoreTotal').textContent = (t + p + a);
}
['bantogScoreTraining', 'bantogScoreProduction', 'bantogScoreAward'].forEach(function (id) {
  document.getElementById(id).addEventListener('input', updateBantogTotal);
});
document.getElementById('saveBantogScoreBtn').addEventListener('click', function () {
  if (!currentViewCode) return;
  var app = findApp(currentViewCode);
  var scoreInputs = ['bantogScoreTraining', 'bantogScoreProduction', 'bantogScoreAward'].map(function (id) { return document.getElementById(id); });
  if (scoreInputs.some(function (input) { return input.value.trim() === '' || !input.checkValidity(); })) {
    showToast('Enter all three scores within their allowed ranges.', 'error'); return;
  }
  var training = Number(scoreInputs[0].value);
  var production = Number(scoreInputs[1].value);
  var award = Number(scoreInputs[2].value);
  var awardTitle = document.getElementById('bantogAwardTitle').value;
  fetch(APP_URL + '/admin/applications/review', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, application_id: app.appId, action: 'score', score_training: training, score_production: production, score_award: award, award_title: awardTitle }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to save score.', 'error'); return; }
    app.bantogScoreTraining = training; app.bantogScoreProduction = production; app.bantogScoreAward = award; app.bantogAwardTitle = res.data.awardTitle;
    if (res.data.historyEntry) { app.history = app.history || []; app.history.push(res.data.historyEntry); }
    renderBantogRanking();
    showToast(awardTitle ? 'BANTOG score and award saved.' : 'BANTOG score saved (' + res.data.total + '/100).', 'success');
    openViewApp(app.code);
  }).catch(function () { showToast('Could not save the score. Please try again.', 'error'); });
});

// ---------- BANTOG Composite Ranking Engine (Art. VIII Sec. 23) ----------
function renderBantogRanking() {
  var el = document.getElementById('bantogRankingList');
  if (!el) return;
  var docTypeAward = 'Awards / Certificates of Recognition';
  var entries = APPLICATIONS.filter(function (a) {
    return a.typeCode === 'bantog_recognition' && (a.bantogScoreTraining !== null || a.bantogScoreProduction !== null || a.bantogScoreAward !== null);
  }).map(function (a) {
    var t = a.bantogScoreTraining || 0, p = a.bantogScoreProduction || 0, w = a.bantogScoreAward || 0;
    var hasAwardDoc = a.docs.some(function (d) { return d.type === docTypeAward; });
    return { code: a.code, name: a.name, category: a.bantogCategory || 'Uncategorized', total: t + p + w, training: t, production: p, award: w, mismatch: w > 0 && !hasAwardDoc };
  }).sort(function (a, b) { return b.total - a.total; });

  if (!entries.length) { el.innerHTML = '<p class="text-xs text-gray-600">No scored BANTOG submissions yet.</p>'; return; }
  el.innerHTML = entries.map(function (e, i) {
    var badge = i === 0 ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full" style="background:#FEF9C3; color:#92400E;">Pinaka-BANTOG</span>' : '';
    var mismatchBadge = e.mismatch ? '<span class="text-[10px] font-semibold px-2 py-0.5 rounded-full ml-1" style="background:#FEE2E2; color:#B91C1C;">Score/evidence mismatch</span>' : '';
    return '<div class="flex items-center justify-between p-3 rounded-xl border border-gray-100 flex-wrap gap-2">' +
      '<div><div class="text-xs font-semibold flex items-center gap-1 flex-wrap" style="color:#1a1a2e;">' + (i + 1) + '. ' + e.name + ' ' + badge + mismatchBadge + '</div>' +
      '<div class="text-[10px] text-gray-600">' + e.code + ' &middot; ' + e.category + '</div></div>' +
      '<div class="text-right"><div class="text-sm font-bold" style="color:#B11226;">' + e.total + '/100</div>' +
      '<div class="text-[10px] text-gray-600">T ' + e.training + ' + P ' + e.production + ' + A ' + e.award + '</div></div></div>';
  }).join('');
}
renderBantogRanking();

// ---------- BANTOG Evaluator Panel (Art. VIII Sec. 24) ----------
function renderEvaluators() {
  var body = document.getElementById('evaluatorsTableBody');
  if (!body) return;
  if (!BANTOG_EVALUATORS.length) { body.innerHTML = '<tr><td colspan="4" class="px-4 py-6 text-center text-xs text-gray-600">No evaluators on file yet.</td></tr>'; return; }
  body.innerHTML = BANTOG_EVALUATORS.map(function (e) {
    return '<tr class="border-t border-gray-100">' +
      '<td class="px-4 py-3 text-xs font-medium" style="color:#1a1a2e;">' + e.name + '</td>' +
      '<td class="px-4 py-3 text-xs text-gray-500">' + e.position + '</td>' +
      '<td class="px-4 py-3 text-xs text-gray-500">' + e.academicYear + '</td>' +
      '<td class="px-4 py-3 text-xs"><button type="button" class="evaluator-delete-btn px-2 py-1 rounded-lg text-xs font-semibold" style="background:#FEE2E2; color:#B91C1C;" data-id="' + e.id + '">Delete</button></td>' +
      '</tr>';
  }).join('');
}
renderEvaluators();
document.getElementById('saveEvaluatorBtn').addEventListener('click', function () {
  var name = document.getElementById('evaluatorNameInput').value.trim();
  var position = document.getElementById('evaluatorPositionInput').value.trim();
  var year = document.getElementById('evaluatorYearInput').value.trim();
  if (!name || !position || !year) { showToast('Enter the evaluator\'s name, position, and academic year.', 'error'); return; }
  fetch(APP_URL + '/admin/bantog-evaluators', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'save', name: name, position: position, academic_year: year }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to save evaluator.', 'error'); return; }
    BANTOG_EVALUATORS.push({ id: res.data.evaluator_id, name: name, position: position, academicYear: year });
    renderEvaluators();
    document.getElementById('evaluatorNameInput').value = '';
    document.getElementById('evaluatorPositionInput').value = '';
    document.getElementById('evaluatorYearInput').value = '';
    showToast('Evaluator added.', 'success');
  });
});
document.getElementById('evaluatorsTableBody').addEventListener('click', function (e) {
  var btn = e.target.closest('.evaluator-delete-btn');
  if (!btn) return;
  var id = parseInt(btn.dataset.id, 10);
  fetch(APP_URL + '/admin/bantog-evaluators', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'delete', evaluator_id: id }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to delete.', 'error'); return; }
    BANTOG_EVALUATORS = BANTOG_EVALUATORS.filter(function (x) { return x.id !== id; });
    renderEvaluators();
    showToast('Evaluator removed.', 'success');
  });
});

// ---------- Partnerships / Collaboration with Culture and Arts Agencies (Art. XIII) ----------
var PARTNER_FILTER = 'all';
function partnerStage(status) { return { Prospective:0, 'Proposal Submitted':1, Approved:2, 'Active MOA':3, Completed:4 }[status] || 0; }
function partnerStatusTone(status) { return { Prospective:'is-prospective', 'Proposal Submitted':'is-proposal', Approved:'is-approved', 'Active MOA':'is-active', Completed:'is-completed', Declined:'is-declined' }[status] || 'is-prospective'; }
function partnerHasEvidence(p) { return !!(p.proposalSummary || p.approvalReference || p.collaborationScope || p.jointCommittee || p.moaSignedDate || p.evaluationReference || p.notes); }
function partnerEvidenceIssues(p) {
  var stage = partnerStage(p.status), issues = [];
  if (stage >= 1 && p.status !== 'Declined' && !p.proposalSummary) issues.push('Proposal summary');
  if (stage >= 2 && p.status !== 'Declined' && !p.approvalReference) issues.push('Approval reference');
  if (stage >= 3 && p.status !== 'Declined' && !p.collaborationScope) issues.push('MOA scope');
  if (stage >= 3 && p.status !== 'Declined' && !p.moaSignedDate) issues.push('Signed date');
  if (p.status === 'Completed' && !p.evaluationReference) issues.push('Joint evaluation');
  if (p.status === 'Active MOA' && p.moaExpiryDate && new Date(p.moaExpiryDate + 'T00:00:00') < new Date(new Date().toDateString())) issues.push('MOA renewal / closure');
  return issues;
}
function partnerFilterGroup(p) {
  if (partnerEvidenceIssues(p).length) return 'attention';
  if (p.status === 'Active MOA') return 'active';
  if (p.status === 'Completed') return 'completed';
  if (['Prospective','Proposal Submitted','Approved'].indexOf(p.status) !== -1) return 'development';
  return p.status.toLocaleLowerCase();
}
function partnerFormatDate(value) { return value ? new Date(value + 'T00:00:00').toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'}) : 'Not recorded'; }
function partnerInitials(name) { return String(name || 'PO').split(/\s+/).filter(Boolean).slice(0,2).map(function (part) { return part.charAt(0); }).join('').toLocaleUpperCase(); }
function partnerWorkflowHtml(p) {
  if (p.status === 'Declined') return '';
  var active = partnerStage(p.status), steps = [['search-check','Survey'],['file-text','Proposal'],['stamp','Approval'],['file-signature','MOA'],['clipboard-check','Evaluation']];
  return '<div class="partner-workflow-track">' + steps.map(function (step,index) {
    var state = index < active ? 'is-complete' : (index === active ? 'is-current' : '');
    return '<div class="partner-workflow-step ' + state + '"><span><i data-lucide="' + step[0] + '"></i></span><small>' + step[1] + '</small></div>';
  }).join('') + '</div>';
}
function updatePartnerSummary() {
  document.getElementById('partnersTotalCount').textContent = PARTNERS.length;
  document.getElementById('partnersPipelineCount').textContent = PARTNERS.filter(function (p) { return ['Prospective','Proposal Submitted','Approved'].indexOf(p.status) !== -1; }).length;
  document.getElementById('partnersActiveCount').textContent = PARTNERS.filter(function (p) { return p.status === 'Active MOA'; }).length;
  document.getElementById('partnersCompletedCount').textContent = PARTNERS.filter(function (p) { return p.status === 'Completed'; }).length;
  document.getElementById('partnersAttentionCount').textContent = PARTNERS.filter(function (p) { return partnerEvidenceIssues(p).length > 0; }).length;
}
function renderPartners() {
  var grid = document.getElementById('partnersGrid');
  if (!grid) return;
  var query = document.getElementById('partnersSearch').value.toLocaleLowerCase().trim();
  var visible = PARTNERS.filter(function (p) {
    var text = [p.name,p.orgType,p.contactPerson,p.contactEmail,p.status,p.approvalReference,p.evaluationReference].join(' ').toLocaleLowerCase();
    var groupMatch = PARTNER_FILTER === 'all' || partnerFilterGroup(p) === PARTNER_FILTER || (PARTNER_FILTER === 'attention' && partnerEvidenceIssues(p).length > 0);
    return (!query || text.indexOf(query) !== -1) && groupMatch;
  });
  updatePartnerSummary();
  document.getElementById('partnersResultCount').textContent = visible.length + ' of ' + PARTNERS.length + ' organization' + (PARTNERS.length === 1 ? '' : 's');
  if (!visible.length) { grid.innerHTML = '<div class="partnerships-empty"><span><i data-lucide="building-2"></i></span><strong>No matching partnership records</strong><p>Try another keyword or change the stage filter.</p></div>'; lucide.createIcons(); return; }
  grid.innerHTML = visible.map(function (p) {
    var issues = partnerEvidenceIssues(p), canDelete = p.status === 'Prospective' && !partnerHasEvidence(p);
    var evidence = [
      ['Survey notes',!!p.notes],['Proposal',!!p.proposalSummary],['Approval',!!p.approvalReference],
      ['Roles / scope',!!p.collaborationScope],['Signed MOA',!!p.moaSignedDate],['Joint evaluation',!!p.evaluationReference]
    ];
    return '<article id="admin-partner-' + p.id + '" class="partner-operation-card"><header><span class="partner-avatar">' + escapeHtml(partnerInitials(p.name)) + '</span><div class="partner-card-title"><span>' + escapeHtml(p.orgType) + '</span><h4>' + escapeHtml(p.name) + '</h4><p><i data-lucide="user-round"></i>' + escapeHtml(p.contactPerson || 'Contact person not recorded') + (p.contactEmail ? ' <b>&middot;</b> ' + escapeHtml(p.contactEmail) : '') + '</p></div><span class="partner-status ' + partnerStatusTone(p.status) + '">' + escapeHtml(p.status) + '</span></header>'
      + '<div class="partner-card-body">' + partnerWorkflowHtml(p)
      + (issues.length ? '<div class="partner-evidence-warning"><i data-lucide="shield-alert"></i><div><strong>Evidence review needed</strong><p>' + escapeHtml(issues.join(' · ')) + '</p></div></div>' : '<div class="partner-evidence-ready"><i data-lucide="shield-check"></i><span>Required evidence is consistent with the current stage.</span></div>')
      + '<div class="partner-evidence-grid">' + evidence.map(function (item) { return '<span class="' + (item[1] ? 'is-ready' : '') + '"><i data-lucide="' + (item[1] ? 'circle-check' : 'circle-dashed') + '"></i>' + item[0] + '</span>'; }).join('') + '</div>'
      + '<div class="partner-moa-window"><div><span>MOA signed</span><strong>' + escapeHtml(partnerFormatDate(p.moaSignedDate)) + '</strong></div><i data-lucide="arrow-right"></i><div><span>Expiry / review</span><strong>' + escapeHtml(partnerFormatDate(p.moaExpiryDate)) + '</strong></div></div>'
      + (p.proposalSummary ? '<div class="partner-summary"><span><i data-lucide="file-text"></i>Proposal focus</span><p>' + escapeHtml(p.proposalSummary) + '</p></div>' : '')
      + (p.approvalReference || p.evaluationReference ? '<div class="partner-references">' + (p.approvalReference ? '<span><i data-lucide="stamp"></i><b>Approval</b>' + escapeHtml(p.approvalReference) + '</span>' : '') + (p.evaluationReference ? '<span><i data-lucide="clipboard-check"></i><b>Evaluation</b>' + escapeHtml(p.evaluationReference) + '</span>' : '') + '</div>' : '')
      + '</div><footer><span><i data-lucide="landmark"></i>OCA governance record</span><div><button type="button" class="partner-edit-btn" data-id="' + p.id + '"><i data-lucide="pencil"></i>Edit record</button>' + (canDelete ? '<button type="button" class="partner-delete-btn" data-id="' + p.id + '" aria-label="Delete empty prospective record"><i data-lucide="trash-2"></i></button>' : '<span class="partner-history-lock" title="Governance history is preserved"><i data-lucide="lock-keyhole"></i></span>') + '</div></footer></article>';
  }).join('');
  lucide.createIcons();
}
renderPartners();
var partnerModal = document.getElementById('partnerModal');
// The editor belongs to the browser viewport, not to the scrolling module.
// Moving it here prevents transformed admin containers from offsetting it.
if (partnerModal && partnerModal.parentElement !== document.body) document.body.appendChild(partnerModal);
function configurePartnerStatusOptions(currentStatus) {
  var transitions = { Prospective:['Prospective','Proposal Submitted','Declined'], 'Proposal Submitted':['Proposal Submitted','Approved','Declined'], Approved:['Approved','Active MOA','Declined'], 'Active MOA':['Active MOA','Completed'], Completed:['Completed'], Declined:['Declined'] };
  var allowed = currentStatus ? transitions[currentStatus] : ['Prospective'];
  document.querySelectorAll('#partnerStatusInput option').forEach(function (option) { var enabled = allowed.indexOf(option.value) !== -1; option.disabled = !enabled; option.hidden = !enabled; });
}
function resetPartnerForm(closeModal) {
  document.getElementById('partnerFormTitle').textContent = 'Add partnership record';
  document.getElementById('savePartnerLabel').textContent = 'Save partnership record';
  document.getElementById('partnerIdInput').value = '';
  document.getElementById('partnerNameInput').value = '';
  document.getElementById('partnerTypeInput').value = 'Government Cultural Agency';
  configurePartnerStatusOptions(null); document.getElementById('partnerStatusInput').value = 'Prospective';
  document.getElementById('partnerContactPersonInput').value = '';
  document.getElementById('partnerContactEmailInput').value = '';
  document.getElementById('partnerContactPhoneInput').value = '';
  document.getElementById('partnerMoaSignedInput').value = '';
  document.getElementById('partnerMoaExpiryInput').value = '';
  document.getElementById('partnerProposalInput').value = '';
  document.getElementById('partnerApprovalInput').value = '';
  document.getElementById('partnerScopeInput').value = '';
  document.getElementById('partnerCommitteeInput').value = '';
  document.getElementById('partnerEvaluationInput').value = '';
  document.getElementById('partnerNotesInput').value = '';
  if (closeModal) {
    partnerModal.classList.add('hidden');
    partnerModal.classList.remove('flex');
    partnerModal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('partner-modal-open');
  }
}
function openPartnerEditor(p) {
  resetPartnerForm(false);
  if (p) {
    document.getElementById('partnerFormTitle').textContent = 'Update partnership record';
    document.getElementById('savePartnerLabel').textContent = 'Save changes';
    document.getElementById('partnerIdInput').value = p.id;
    document.getElementById('partnerNameInput').value = p.name;
    document.getElementById('partnerTypeInput').value = p.orgType;
    configurePartnerStatusOptions(p.status); document.getElementById('partnerStatusInput').value = p.status;
    document.getElementById('partnerContactPersonInput').value = p.contactPerson || '';
    document.getElementById('partnerContactEmailInput').value = p.contactEmail || '';
    document.getElementById('partnerContactPhoneInput').value = p.contactPhone || '';
    document.getElementById('partnerMoaSignedInput').value = p.moaSignedDate || '';
    document.getElementById('partnerMoaExpiryInput').value = p.moaExpiryDate || '';
    document.getElementById('partnerProposalInput').value = p.proposalSummary || '';
    document.getElementById('partnerApprovalInput').value = p.approvalReference || '';
    document.getElementById('partnerScopeInput').value = p.collaborationScope || '';
    document.getElementById('partnerCommitteeInput').value = p.jointCommittee || '';
    document.getElementById('partnerEvaluationInput').value = p.evaluationReference || '';
    document.getElementById('partnerNotesInput').value = p.notes || '';
  }
  partnerModal.classList.remove('hidden');
  partnerModal.classList.add('flex');
  partnerModal.setAttribute('aria-hidden', 'false');
  document.body.classList.add('partner-modal-open');
  partnerModal.querySelector('.partner-editor-body').scrollTop = 0;
  lucide.createIcons();
  window.requestAnimationFrame(function () { document.getElementById(p ? 'partnerModalCloseBtn' : 'partnerNameInput').focus(); });
}
document.getElementById('addPartnerBtn').addEventListener('click', function () { openPartnerEditor(null); });
document.getElementById('partnerModalCloseBtn').addEventListener('click', function () { resetPartnerForm(true); });
document.getElementById('partnerResetBtn').addEventListener('click', function () { resetPartnerForm(true); });
partnerModal.addEventListener('click', function (event) { if (event.target === partnerModal) resetPartnerForm(true); });
document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape' && !partnerModal.classList.contains('hidden')) resetPartnerForm(true);
});
document.getElementById('partnersSearch').addEventListener('input', renderPartners);
document.getElementById('partnersFilters').addEventListener('click', function (event) {
  var button = event.target.closest('button[data-filter]'); if (!button) return;
  PARTNER_FILTER = button.dataset.filter;
  document.querySelectorAll('#partnersFilters button').forEach(function (item) { var active = item === button; item.classList.toggle('is-active',active); item.setAttribute('aria-pressed',active ? 'true' : 'false'); });
  renderPartners();
});
document.getElementById('partnersGrid').addEventListener('click', function (e) {
  var editBtn = e.target.closest('.partner-edit-btn');
  if (editBtn) {
    var p = PARTNERS.find(function (x) { return x.id === parseInt(editBtn.dataset.id, 10); });
    if (!p) return;
    openPartnerEditor(p); return;
  }
  var delBtn = e.target.closest('.partner-delete-btn');
  if (delBtn) {
    var id = parseInt(delBtn.dataset.id, 10);
    var partner = PARTNERS.find(function (item) { return item.id === id; });
    openConfirm('Delete empty prospective record?', (partner ? partner.name : 'This organization') + ' has no governance evidence yet and will be permanently removed.', function () {
      fetch(APP_URL + '/admin/partnerships', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({csrf_token:CSRF_TOKEN,action:'delete',partner_id:id}) })
      .then(function (r) { return r.json().then(function (data) { return {ok:r.ok,data:data}; }); }).then(function (res) {
        if (!res.ok) { showToast(res.data.error || 'Failed to delete.', 'error'); return; }
        PARTNERS = PARTNERS.filter(function (x) { return x.id !== id; }); renderPartners(); showToast('Empty prospective record removed.', 'success');
      });
    });
  }
});
document.getElementById('savePartnerBtn').addEventListener('click', function () {
  var button = this;
  var id = parseInt(document.getElementById('partnerIdInput').value, 10) || 0;
  var name = document.getElementById('partnerNameInput').value.trim();
  if (!name) { showToast('Enter the organization name.', 'error'); return; }
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'save', partner_id: id, name: name,
    org_type: document.getElementById('partnerTypeInput').value,
    status: document.getElementById('partnerStatusInput').value,
    contact_person: document.getElementById('partnerContactPersonInput').value.trim(),
    contact_email: document.getElementById('partnerContactEmailInput').value.trim(),
    contact_phone: document.getElementById('partnerContactPhoneInput').value.trim(),
    moa_signed_date: document.getElementById('partnerMoaSignedInput').value,
    moa_expiry_date: document.getElementById('partnerMoaExpiryInput').value,
    proposal_summary: document.getElementById('partnerProposalInput').value.trim(),
    approval_reference: document.getElementById('partnerApprovalInput').value.trim(),
    collaboration_scope: document.getElementById('partnerScopeInput').value.trim(),
    joint_committee: document.getElementById('partnerCommitteeInput').value.trim(),
    evaluation_reference: document.getElementById('partnerEvaluationInput').value.trim(),
    notes: document.getElementById('partnerNotesInput').value.trim(),
  };
  if (['Proposal Submitted','Approved','Active MOA','Completed'].indexOf(payload.status) !== -1 && !payload.proposal_summary) { showToast('Add the Section 51 proposal summary before advancing this record.', 'error'); return; }
  if (['Approved','Active MOA','Completed'].indexOf(payload.status) !== -1 && !payload.approval_reference) { showToast('Add the OCA decision reference before advancing this record.', 'error'); return; }
  if (['Active MOA','Completed'].indexOf(payload.status) !== -1 && (!payload.moa_signed_date || !payload.collaboration_scope)) { showToast('Active or completed formal partnerships require a signed date and MOA scope.', 'error'); return; }
  if (payload.status === 'Completed' && !payload.evaluation_reference) { showToast('Add the joint evaluation report reference before completion.', 'error'); return; }
  if (payload.moa_signed_date && payload.moa_expiry_date && payload.moa_expiry_date < payload.moa_signed_date) { showToast('The MOA expiry/review date cannot be earlier than the signed date.', 'error'); return; }
  button.disabled = true;
  fetch(APP_URL + '/admin/partnerships', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { button.disabled = false; showToast(res.data.error || 'Failed to save partner organization.', 'error'); return; }
    var record = {
      id: res.data.partner_id, name: name, orgType: payload.org_type, status: payload.status,
      contactPerson: payload.contact_person || null, contactEmail: payload.contact_email || null, contactPhone: payload.contact_phone || null,
      moaSignedDate: payload.moa_signed_date || null, moaExpiryDate: payload.moa_expiry_date || null,
      proposalSummary: payload.proposal_summary || null, notes: payload.notes || null,
      approvalReference: payload.approval_reference || null, collaborationScope: payload.collaboration_scope || null,
      jointCommittee: payload.joint_committee || null, evaluationReference: payload.evaluation_reference || null,
    };
    if (id) {
      var idx = PARTNERS.findIndex(function (x) { return x.id === id; });
      if (idx !== -1) PARTNERS[idx] = record;
      showToast('Partner organization updated.', 'success');
    } else {
      PARTNERS.unshift(record);
      showToast('Partnership record added.', 'success');
    }
    renderPartners();
    resetPartnerForm(true); button.disabled = false;
  }).catch(function () { button.disabled = false; showToast('Failed to save partner organization.', 'error'); });
});

// ---------- Equipment & Materials Inventory / Procurement (Art. VII; Art. III Sec. 6.C) ----------
function equipmentSetStatusOptions(select, current, transitions, isNew, initial) {
  var options = isNew ? [initial] : [current].concat(transitions[current] || []);
  select.innerHTML = options.map(function (status) { return '<option value="' + escapeHtml(status) + '">' + escapeHtml(status) + '</option>'; }).join('');
  select.value = isNew ? initial : current;
}
function openEquipmentEditor(id) {
  var editor = document.getElementById(id);
  if (!editor) return;
  var backdrop = document.getElementById('equipmentEditorBackdrop');
  if (backdrop.parentElement !== document.body) document.body.appendChild(backdrop);
  if (editor.parentElement !== document.body) document.body.appendChild(editor);
  document.querySelectorAll('.equipment-editor').forEach(function (item) { item.classList.add('hidden'); });
  backdrop.classList.remove('hidden');
  editor.classList.remove('hidden');
  document.body.classList.add('equipment-modal-open');
  var firstInput = editor.querySelector('input:not([type="hidden"]), select, textarea');
  if (firstInput) setTimeout(function () { firstInput.focus(); }, 50);
  if (window.lucide) lucide.createIcons();
}
function closeEquipmentEditors() {
  document.querySelectorAll('.equipment-editor').forEach(function (item) { item.classList.add('hidden'); });
  var backdrop = document.getElementById('equipmentEditorBackdrop');
  if (backdrop) backdrop.classList.add('hidden');
  document.body.classList.remove('equipment-modal-open');
}
var equipmentCheckoutDialog = document.getElementById('equipmentLoanEditor');
document.querySelectorAll('[data-close-equipment-loan]').forEach(function (button) {
  button.addEventListener('click', function () { button.closest('dialog').close(); });
});
document.querySelectorAll('[data-open-equipment-editor]').forEach(function (button) {
  button.addEventListener('click', function () {
    var editor = button.dataset.openEquipmentEditor;
    if (editor === 'equipmentLoanEditor') {
      openEquipmentCheckout();
      return;
    }
    if (editor === 'equipmentItemEditor') resetEquipForm();
    if (editor === 'procurementEditor') resetReqForm();
    if (editor === 'sharingEditor') resetShareForm();
    if (editor === 'incidentEditor') resetLossForm();
    openEquipmentEditor(editor);
  });
});
document.querySelectorAll('.equipment-editor .equipment-editor-close').forEach(function (button) { button.addEventListener('click', closeEquipmentEditors); });
document.getElementById('equipmentEditorBackdrop').addEventListener('click', closeEquipmentEditors);
document.addEventListener('keydown', function (event) { if (event.key === 'Escape') closeEquipmentEditors(); });
function showEquipmentPanel(target) {
  var activeTab = target === 'loans' ? 'inventory' : target;
  document.querySelectorAll('#equipmentViewTabs [data-equipment-tab]').forEach(function (tab) {
    tab.classList.toggle('is-active', tab.dataset.equipmentTab === activeTab);
  });
  document.querySelectorAll('[data-equipment-view]').forEach(function (panel) {
    panel.classList.toggle('hidden', panel.dataset.equipmentView !== target);
  });
  if (target === 'inventory') renderEquipment();
  if (window.lucide) lucide.createIcons();
}
document.querySelectorAll('[data-equipment-tab]').forEach(function (button) {
  button.addEventListener('click', function () {
    showEquipmentPanel(button.dataset.equipmentTab);
    if (!button.closest('#equipmentViewTabs')) {
      document.querySelector('[data-equipment-view="' + button.dataset.equipmentTab + '"] h3').focus({ preventScroll: true });
    }
  });
});
if (requestedEquipmentView === 'loans') showEquipmentPanel('loans');
var DEFENSE_EQUIPMENT_PREFIX = @json(ARTEMIS_DEFENSE_EQUIPMENT_PREFIX);
var activeEquipmentLoans = new Map();
document.querySelectorAll('[data-equipment-return]').forEach(function (button) {
  activeEquipmentLoans.set(Number(button.dataset.returnEquipmentId), button);
  button.addEventListener('click', function () { openEquipmentReturn(button); });
});
function equipmentCheckoutStates() {
  var states = new Map(EQUIPMENT_ITEMS.map(function (item) {
    return [item.id, item.condition === 'Good' ? 'Available' : 'Unavailable'];
  }));
  SHARE_REQUESTS.forEach(function (share) {
    if (share.status === 'Approved' || share.status === 'In Transit') states.set(share.equipmentId, 'Campus transfer');
  });
  activeEquipmentLoans.forEach(function (button, id) { states.set(id, 'Borrowed'); });
  return states;
}
function openEquipmentCheckout(inventoryItemId) {
  var select = document.getElementById('loanEquipmentInput');
  select.form.reset();
  select.form.dataset.inventoryItem = inventoryItemId || '';
  select.form.querySelector('[data-loan-error]').hidden = true;
  var states = equipmentCheckoutStates();
  select.options.length = 1;
  EQUIPMENT_ITEMS.forEach(function (item) {
    if (states.get(item.id) === 'Available' && (!inventoryItemId || item.id === inventoryItemId)) {
      select.add(new Option([item.itemName, item.propertyNumber, item.campus].filter(Boolean).join(' · '), item.id));
    }
  });
  var unavailable = select.options.length === 1;
  select.disabled = unavailable;
  select.form.querySelector('[type="submit"]').disabled = unavailable;
  select.form.querySelector('[data-checkout-unavailable]').hidden = !unavailable;
  if (inventoryItemId && !unavailable) select.value = String(inventoryItemId);
  equipmentCheckoutDialog.showModal();
}
var equipmentReturnDialog = document.getElementById('equipmentReturnEditor');
var equipmentReturnForm = document.getElementById('equipmentReturnForm');
function openEquipmentReturn(loanButton, inventoryItemId) {
  equipmentReturnForm.reset();
  equipmentReturnForm.dataset.inventoryItem = inventoryItemId || '';
  equipmentReturnForm.querySelector('[data-loan-error]').hidden = true;
  equipmentReturnForm.action = loanButton.dataset.equipmentReturn;
  document.getElementById('equipmentReturnItem').textContent = loanButton.dataset.returnItem;
  document.getElementById('equipmentReturnBorrower').textContent = loanButton.dataset.returnBorrower;
  equipmentReturnDialog.showModal();
}
document.querySelectorAll('[data-equipment-loan-form]').forEach(function (form) {
  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    var submitButton = form.querySelector('[type="submit"]');
    var error = form.querySelector('[data-loan-error]');
    var saveError = form === equipmentReturnForm ? 'Could not record the return.' : 'Could not record the checkout.';
    var fields = Object.fromEntries(new FormData(form));
    var inventoryItem = form.dataset.inventoryItem;
    submitButton.disabled = true;
    error.hidden = true;
    try {
      var response = await fetch(form.action, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN},
        body: JSON.stringify(fields),
      });
      if (response.ok) {
        var destination = new URL(@json(route('admin.dashboard')));
        destination.searchParams.set('equipment_view', inventoryItem ? 'inventory' : 'loans');
        destination.searchParams.set('focus', inventoryItem ? 'equipmentInventoryItem-' + inventoryItem : 'equipmentLoanRecords');
        window.location.assign(destination.href);
        return;
      }
      var result = await response.json();
      error.textContent = Object.values(result.errors || {}).flat()[0] || result.message || saveError;
    } catch (failure) {
      error.textContent = saveError + ' Reload to check the borrowing history before retrying.';
    }
    error.hidden = false;
    submitButton.disabled = false;
  });
});
var EQUIP_CONDITION_COLORS = {
  'Good': ['#DCFCE7', '#15803D'], 'Needs Repair': ['#FEF9C3', '#92400E'], 'Damaged': ['#FFEDD5', '#C2410C'], 'Lost': ['#FEE2E2', '#B91C1C'],
};
function renderEquipment() {
  var body = document.getElementById('equipTableBody');
  if (!body) return;
  var query = (document.getElementById('equipmentSearchInput').value || '').trim().toLowerCase();
  var items = EQUIPMENT_ITEMS.filter(function (it) { return !query || [it.itemName,it.propertyNumber,it.category,it.campus,it.custodianName,it.location,it.condition].join(' ').toLowerCase().indexOf(query) !== -1; });
  document.getElementById('equipmentResultCount').textContent = items.length + (items.length === 1 ? ' asset' : ' assets');
  if (!items.length) { body.innerHTML = '<tr><td colspan="6" class="equipment-empty-state"><i data-lucide="package-open"></i><strong>No matching assets</strong><span>Adjust the search or add a verified inventory record.</span></td></tr>'; if (window.lucide) lucide.createIcons(); return; }
  var states = equipmentCheckoutStates();
  body.innerHTML = items.map(function (it) {
    var colors = EQUIP_CONDITION_COLORS[it.condition] || EQUIP_CONDITION_COLORS['Good'];
    var availability = states.get(it.id);
    var loanAction = {Available: 'Borrow', Borrowed: 'Return'}[availability];
    return '<tr id="equipmentInventoryItem-' + it.id + '">' +
      '<td><div class="equipment-record-name"><span><i data-lucide="package"></i></span><div><strong>' + escapeHtml(it.itemName) + '</strong><small>' + escapeHtml(it.propertyNumber || 'Property number needs verification') + '</small>' +
        ((it.propertyNumber || '').startsWith(DEFENSE_EQUIPMENT_PREFIX) ? '<small class="is-warning">Defense sample</small>' : '') + '</div></div></td>' +
      '<td><span class="equipment-category-chip">' + escapeHtml(it.category || 'Unclassified') + '</span><small class="equipment-campus-label">' + escapeHtml(it.campus || 'Campus not recorded') + '</small></td>' +
      '<td><span class="equipment-condition-chip" style="background:' + colors[0] + ';color:' + colors[1] + ';">' + escapeHtml(it.condition) + '</span><small class="equipment-table-secondary">' + availability + '</small></td>' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(it.custodianName || 'Custodian not assigned') + '</strong><small class="equipment-table-secondary">' + escapeHtml(it.location || 'Location not recorded') + '</small></td>' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(it.acquisitionDate || 'Date not recorded') + '</strong>' + (it.acquisitionCost !== null ? '<small class="equipment-table-secondary">&#8369;' + Number(it.acquisitionCost).toLocaleString('en-PH',{minimumFractionDigits:2}) + '</small>' : '') + '</td>' +
      '<td><div class="equipment-row-actions equipment-inventory-actions"><button type="button" class="equip-edit-btn" data-id="' + it.id + '"><i data-lucide="pencil"></i>Edit</button>' +
        (loanAction ? '<button type="button" class="equipment-loan-action" data-inventory-loan="' + it.id + '" aria-haspopup="dialog"><i data-lucide="' + (loanAction === 'Return' ? 'package-check' : 'package-minus') + '" aria-hidden="true"></i>' + loanAction + '</button>' : '') +
        (!it.hasHistory ? '<button type="button" class="equip-delete-btn is-danger" data-id="' + it.id + '"><i data-lucide="trash-2"></i>Delete</button>' : '<span title="Operational history is preserved"><i data-lucide="lock-keyhole"></i>Audited</span>') + '</div>' +
      '</td></tr>';
  }).join('');
  if (window.lucide) lucide.createIcons();
}
renderEquipment();
document.getElementById('equipmentSearchInput').addEventListener('input', renderEquipment);
function resetEquipForm() {
  document.getElementById('equipFormTitle').textContent = 'Add Inventory Item';
  document.getElementById('saveEquipLabel').textContent = 'Add Item';
  document.getElementById('equipResetBtn').classList.add('hidden');
  document.getElementById('equipIdInput').value = '';
  document.getElementById('equipNameInput').value = '';
  document.getElementById('equipPropertyNumberInput').value = '';
  document.getElementById('equipCategoryInput').value = 'Music';
  document.getElementById('equipConditionInput').value = 'Good';
  document.getElementById('equipCampusInput').value = 'ARASOF-Nasugbu';
  document.getElementById('equipCustodianInput').value = '';
  document.getElementById('equipLocationInput').value = '';
  document.getElementById('equipAcqDateInput').value = '';
  document.getElementById('equipAcqCostInput').value = '';
  document.getElementById('equipSourceRequestInput').value = '';
  document.getElementById('equipNotesInput').value = '';
  document.getElementById('equipConditionInput').disabled = false;
}
document.getElementById('equipTableBody').addEventListener('click', function (e) {
  var loanBtn = e.target.closest('[data-inventory-loan]');
  if (loanBtn) {
    var equipmentId = Number(loanBtn.dataset.inventoryLoan);
    var activeLoan = activeEquipmentLoans.get(equipmentId);
    if (activeLoan) openEquipmentReturn(activeLoan, equipmentId);
    else openEquipmentCheckout(equipmentId);
    return;
  }
  var editBtn = e.target.closest('.equip-edit-btn');
  if (editBtn) {
    var it = EQUIPMENT_ITEMS.find(function (x) { return x.id === parseInt(editBtn.dataset.id, 10); });
    if (!it) return;
    document.getElementById('equipFormTitle').textContent = 'Edit Inventory Item';
    document.getElementById('saveEquipLabel').textContent = 'Update Item';
    document.getElementById('equipResetBtn').classList.remove('hidden');
    document.getElementById('equipIdInput').value = it.id;
    document.getElementById('equipNameInput').value = it.itemName;
    document.getElementById('equipPropertyNumberInput').value = it.propertyNumber || '';
    document.getElementById('equipCategoryInput').value = it.category || 'Music';
    document.getElementById('equipConditionInput').value = it.condition;
    document.getElementById('equipCampusInput').value = it.campus || 'ARASOF-Nasugbu';
    document.getElementById('equipCustodianInput').value = it.custodianName || '';
    document.getElementById('equipLocationInput').value = it.location || '';
    document.getElementById('equipAcqDateInput').value = it.acquisitionDate || '';
    document.getElementById('equipAcqCostInput').value = it.acquisitionCost !== null ? it.acquisitionCost : '';
    document.getElementById('equipSourceRequestInput').value = it.sourceRequestId || '';
    document.getElementById('equipNotesInput').value = it.notes || '';
    document.getElementById('equipConditionInput').disabled = true;
    openEquipmentEditor('equipmentItemEditor');
    return;
  }
  var delBtn = e.target.closest('.equip-delete-btn');
  if (delBtn) {
    var id = parseInt(delBtn.dataset.id, 10);
    fetch(APP_URL + '/admin/equipment', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'delete', equipment_id: id }),
    }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to delete.', 'error'); return; }
      EQUIPMENT_ITEMS = EQUIPMENT_ITEMS.filter(function (x) { return x.id !== id; });
      renderEquipment();
      showToast('Inventory item removed.', 'success');
    });
  }
});
document.getElementById('equipResetBtn').addEventListener('click', function () { resetEquipForm(); closeEquipmentEditors(); });
document.getElementById('saveEquipBtn').addEventListener('click', function () {
  var id = parseInt(document.getElementById('equipIdInput').value, 10) || 0;
  var name = document.getElementById('equipNameInput').value.trim();
  var propertyNumber = document.getElementById('equipPropertyNumberInput').value.trim();
  if (!name || !propertyNumber) { showToast('Enter the item name and property / inventory number.', 'error'); return; }
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'save', equipment_id: id, item_name: name,
    property_number: propertyNumber,
    category: document.getElementById('equipCategoryInput').value,
    condition_status: document.getElementById('equipConditionInput').value,
    campus: document.getElementById('equipCampusInput').value.trim(),
    custodian_name: document.getElementById('equipCustodianInput').value.trim(),
    location: document.getElementById('equipLocationInput').value.trim(),
    acquisition_date: document.getElementById('equipAcqDateInput').value,
    acquisition_cost: document.getElementById('equipAcqCostInput').value,
    source_request_id: document.getElementById('equipSourceRequestInput').value,
    notes: document.getElementById('equipNotesInput').value.trim(),
  };
  if (!payload.condition_status) { showToast('Select the inspected condition.', 'error'); return; }
  fetch(APP_URL + '/admin/equipment', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to save inventory item.', 'error'); return; }
    var record = {
      id: res.data.equipment_id, itemName: name, propertyNumber: propertyNumber, category: payload.category, condition: payload.condition_status,
      campus: payload.campus, custodianName: payload.custodian_name || null, location: payload.location || null,
      acquisitionDate: payload.acquisition_date || null, acquisitionCost: payload.acquisition_cost !== '' ? parseFloat(payload.acquisition_cost) : null,
      sourceRequestId: payload.source_request_id ? parseInt(payload.source_request_id,10) : null, notes: payload.notes || null, hasHistory: !!payload.source_request_id,
    };
    if (id) {
      var idx = EQUIPMENT_ITEMS.findIndex(function (x) { return x.id === id; });
      if (idx !== -1) {
        record.hasHistory = record.hasHistory || EQUIPMENT_ITEMS[idx].hasHistory;
        EQUIPMENT_ITEMS[idx] = record;
      }
      showToast('Inventory item updated.', 'success');
    } else {
      EQUIPMENT_ITEMS.unshift(record);
      showToast('Inventory item added.', 'success');
    }
    renderEquipment();
    resetEquipForm();
    closeEquipmentEditors();
  });
});

document.getElementById('maintEquipmentInput').addEventListener('change', function () {
  var option = this.options[this.selectedIndex];
  if (!option || !option.dataset.condition) return;
  document.getElementById('maintBeforeInput').value = option.dataset.condition;
  document.getElementById('maintAfterInput').value = option.dataset.condition;
});
document.getElementById('saveMaintenanceBtn').addEventListener('click', function () {
  var button = this;
  var payload = {
    csrf_token: CSRF_TOKEN,
    equipment_id: parseInt(document.getElementById('maintEquipmentInput').value, 10) || 0,
    maintenance_date: document.getElementById('maintDateInput').value,
    maintenance_type: document.getElementById('maintTypeInput').value,
    condition_before: document.getElementById('maintBeforeInput').value,
    condition_after: document.getElementById('maintAfterInput').value,
    service_provider: document.getElementById('maintProviderInput').value.trim(),
    cost: document.getElementById('maintCostInput').value,
    reference: document.getElementById('maintReferenceInput').value.trim(),
    notes: document.getElementById('maintNotesInput').value.trim(),
  };
  if (!payload.equipment_id || !payload.maintenance_date || !payload.reference) { showToast('Select an item and enter the date and maintenance reference.', 'error'); return; }
  button.disabled = true;
  fetch(APP_URL + '/admin/equipment-maintenance', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) })
    .then(function (r) { return r.json().then(function (data) { return { ok:r.ok, data:data }; }); })
    .then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to record maintenance.', 'error'); button.disabled = false; return; }
      showToast('Maintenance history recorded.', 'success');
      window.location.href = APP_URL + '/admin/dashboard?section=equipment';
    }).catch(function () { showToast('Failed to record maintenance.', 'error'); button.disabled = false; });
});

var REQ_STATUS_COLORS = {
  'Draft': ['#F3F4F6', '#6B7280'], 'PPMP Submitted': ['#FEF9C3', '#92400E'], 'PR Prepared': ['#EDE9FE', '#6D28D9'],
  'Approved': ['#DBEAFE', '#1D4ED8'], 'Delivered': ['#DCFCE7', '#15803D'], 'Cancelled': ['#FEE2E2', '#B91C1C'],
};
function renderRequests() {
  var body = document.getElementById('reqTableBody');
  if (!body) return;
  if (!PROCUREMENT_REQUESTS.length) { body.innerHTML = '<tr><td colspan="6" class="equipment-empty-state"><i data-lucide="shopping-cart"></i><strong>No procurement records</strong><span>Start with a needs-assessment draft.</span></td></tr>'; if (window.lucide) lucide.createIcons(); return; }
  body.innerHTML = PROCUREMENT_REQUESTS.map(function (r) {
    var colors = REQ_STATUS_COLORS[r.status] || REQ_STATUS_COLORS['Draft'];
    var required = r.status === 'Draft' ? [] : ['ppmpReference'];
    if (['PR Prepared','Approved','Delivered'].indexOf(r.status) !== -1) required.push('prReference');
    if (['Approved','Delivered'].indexOf(r.status) !== -1) required.push('approvalReference');
    if (r.status === 'Delivered') required.push('deliveryReference');
    var missing = required.filter(function (key) { return !r[key]; }).length;
    return '<tr id="admin-procurement-' + r.id + '">' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(r.itemName) + '</strong><small class="equipment-table-secondary">' + escapeHtml(r.category || 'Unclassified') + '</small></td>' +
      '<td><strong class="equipment-table-primary">' + r.quantity + '</strong></td>' +
      '<td><strong class="equipment-table-primary">' + (r.estimatedCost !== null ? '&#8369;' + Number(r.estimatedCost).toLocaleString('en-PH',{minimumFractionDigits:2}) : 'Not estimated') + '</strong></td>' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(r.ppmpReference || 'Not recorded') + '</strong><small class="equipment-table-secondary ' + (missing ? 'is-warning' : '') + '">' + (missing ? missing + ' stage reference' + (missing === 1 ? '' : 's') + ' need verification' : 'Stage evidence complete') + '</small></td>' +
      '<td><span class="equipment-condition-chip" style="background:' + colors[0] + ';color:' + colors[1] + ';">' + escapeHtml(r.status) + '</span></td>' +
      '<td><div class="equipment-row-actions"><button type="button" class="req-edit-btn" data-id="' + r.id + '"><i data-lucide="square-pen"></i>Review</button>' +
        (r.status === 'Draft' ? '<button type="button" class="req-delete-btn is-danger" data-id="' + r.id + '"><i data-lucide="trash-2"></i>Delete</button>' : '<span><i data-lucide="lock-keyhole"></i>Audited</span>') + '</div>' +
      '</td></tr>';
  }).join('');
  if (window.lucide) lucide.createIcons();
}
renderRequests();
function resetReqForm() {
  document.getElementById('reqFormTitle').textContent = 'New Procurement Request';
  document.getElementById('saveReqLabel').textContent = 'Add Request';
  document.getElementById('reqResetBtn').classList.add('hidden');
  document.getElementById('reqIdInput').value = '';
  document.getElementById('reqNameInput').value = '';
  document.getElementById('reqCategoryInput').value = 'Music';
  document.getElementById('reqQtyInput').value = '1';
  document.getElementById('reqCostInput').value = '';
  document.getElementById('reqPpmpInput').value = '';
  document.getElementById('reqPrInput').value = '';
  document.getElementById('reqApprovalInput').value = '';
  document.getElementById('reqDeliveryInput').value = '';
  equipmentSetStatusOptions(document.getElementById('reqStatusInput'), 'Draft', PROCUREMENT_TRANSITIONS, true, 'Draft');
  document.getElementById('reqJustificationInput').value = '';
  document.getElementById('reqNotesInput').value = '';
}
document.getElementById('reqTableBody').addEventListener('click', function (e) {
  var editBtn = e.target.closest('.req-edit-btn');
  if (editBtn) {
    var r = PROCUREMENT_REQUESTS.find(function (x) { return x.id === parseInt(editBtn.dataset.id, 10); });
    if (!r) return;
    document.getElementById('reqFormTitle').textContent = 'Edit Procurement Request';
    document.getElementById('saveReqLabel').textContent = 'Update Request';
    document.getElementById('reqResetBtn').classList.remove('hidden');
    document.getElementById('reqIdInput').value = r.id;
    document.getElementById('reqNameInput').value = r.itemName;
    document.getElementById('reqCategoryInput').value = r.category || 'Music';
    document.getElementById('reqQtyInput').value = r.quantity;
    document.getElementById('reqCostInput').value = r.estimatedCost !== null ? r.estimatedCost : '';
    document.getElementById('reqPpmpInput').value = r.ppmpReference || '';
    document.getElementById('reqPrInput').value = r.prReference || '';
    document.getElementById('reqApprovalInput').value = r.approvalReference || '';
    document.getElementById('reqDeliveryInput').value = r.deliveryReference || '';
    equipmentSetStatusOptions(document.getElementById('reqStatusInput'), r.status, PROCUREMENT_TRANSITIONS, false, 'Draft');
    document.getElementById('reqJustificationInput').value = r.justification || '';
    document.getElementById('reqNotesInput').value = r.notes || '';
    openEquipmentEditor('procurementEditor');
    return;
  }
  var delBtn = e.target.closest('.req-delete-btn');
  if (delBtn) {
    var id = parseInt(delBtn.dataset.id, 10);
    fetch(APP_URL + '/admin/procurement', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'delete', request_id: id }),
    }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to delete.', 'error'); return; }
      PROCUREMENT_REQUESTS = PROCUREMENT_REQUESTS.filter(function (x) { return x.id !== id; });
      renderRequests();
      showToast('Procurement request removed.', 'success');
    });
  }
});
document.getElementById('reqResetBtn').addEventListener('click', function () { resetReqForm(); closeEquipmentEditors(); });
document.getElementById('saveReqBtn').addEventListener('click', function () {
  var id = parseInt(document.getElementById('reqIdInput').value, 10) || 0;
  var name = document.getElementById('reqNameInput').value.trim();
  if (!name || !document.getElementById('reqJustificationInput').value.trim()) { showToast('Enter the item and needs-assessment justification.', 'error'); return; }
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'save', request_id: id, item_name: name,
    category: document.getElementById('reqCategoryInput').value,
    quantity: document.getElementById('reqQtyInput').value,
    estimated_cost: document.getElementById('reqCostInput').value,
    ppmp_reference: document.getElementById('reqPpmpInput').value.trim(),
    pr_reference: document.getElementById('reqPrInput').value.trim(),
    approval_reference: document.getElementById('reqApprovalInput').value.trim(),
    delivery_reference: document.getElementById('reqDeliveryInput').value.trim(),
    status: document.getElementById('reqStatusInput').value,
    justification: document.getElementById('reqJustificationInput').value.trim(),
    notes: document.getElementById('reqNotesInput').value.trim(),
  };
  fetch(APP_URL + '/admin/procurement', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to save procurement request.', 'error'); return; }
    var record = {
      id: res.data.request_id, itemName: name, category: payload.category, quantity: parseInt(payload.quantity, 10) || 1,
      estimatedCost: payload.estimated_cost !== '' ? parseFloat(payload.estimated_cost) : null,
      ppmpReference: payload.ppmp_reference || null, prReference: payload.pr_reference || null,
      approvalReference: payload.approval_reference || null, deliveryReference: payload.delivery_reference || null, justification: payload.justification || null,
      status: payload.status, notes: payload.notes || null,
    };
    if (id) {
      var idx = PROCUREMENT_REQUESTS.findIndex(function (x) { return x.id === id; });
      if (idx !== -1) PROCUREMENT_REQUESTS[idx] = record;
      showToast('Procurement request updated.', 'success');
    } else {
      PROCUREMENT_REQUESTS.unshift(record);
      showToast('Procurement request added.', 'success');
    }
    renderRequests();
    resetReqForm();
    closeEquipmentEditors();
  });
});

// ---------- Cross-Campus Resource Sharing (Art. VII Sec. 20-C) ----------
var SHARE_STATUS_COLORS = {
  'Requested': ['#F3F4F6', '#6B7280'], 'Approved': ['#DBEAFE', '#1D4ED8'], 'In Transit': ['#EDE9FE', '#6D28D9'],
  'Returned': ['#DCFCE7', '#15803D'], 'Declined': ['#FEE2E2', '#B91C1C'],
};
function renderShareRequests() {
  var body = document.getElementById('shareTableBody');
  if (!body) return;
  if (!SHARE_REQUESTS.length) { body.innerHTML = '<tr><td colspan="5" class="equipment-empty-state"><i data-lucide="truck"></i><strong>No resource movements</strong><span>Written cross-campus requests will appear here.</span></td></tr>'; if (window.lucide) lucide.createIcons(); return; }
  body.innerHTML = SHARE_REQUESTS.map(function (s) {
    var colors = SHARE_STATUS_COLORS[s.status] || SHARE_STATUS_COLORS['Requested'];
    var dates = (s.startDate || '&mdash;') + ' &rarr; ' + (s.endDate || '&mdash;');
    return '<tr>' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(s.itemName) + '</strong><small class="equipment-table-secondary">' + escapeHtml(s.requestReference || 'Written reference needs verification') + '</small></td>' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(s.fromCampus) + ' &rarr; ' + escapeHtml(s.toCampus) + '</strong><small class="equipment-table-secondary">' + escapeHtml(s.purpose || 'Purpose not recorded') + '</small></td>' +
      '<td><strong class="equipment-table-primary">' + dates + '</strong><small class="equipment-table-secondary">Release ' + escapeHtml(s.conditionOnRelease || 'pending') + ' &middot; return ' + escapeHtml(s.conditionOnReturn || 'pending') + '</small></td>' +
      '<td><span class="equipment-condition-chip" style="background:' + colors[0] + ';color:' + colors[1] + ';">' + escapeHtml(s.status) + '</span></td>' +
      '<td><div class="equipment-row-actions"><button type="button" class="share-edit-btn" data-id="' + s.id + '"><i data-lucide="square-pen"></i>Review</button><span><i data-lucide="archive"></i>Retained</span></div>' +
      '</td></tr>';
  }).join('');
  if (window.lucide) lucide.createIcons();
}
renderShareRequests();
function resetShareForm() {
  document.getElementById('shareFormTitle').textContent = 'New Resource Sharing Request';
  document.getElementById('saveShareLabel').textContent = 'Add Request';
  document.getElementById('shareResetBtn').classList.add('hidden');
  document.getElementById('shareIdInput').value = '';
  document.getElementById('shareEquipmentInput').value = '';
  document.getElementById('shareFromCampusInput').value = 'ARASOF-Nasugbu';
  document.getElementById('shareToCampusInput').value = 'Alangilan';
  document.getElementById('shareStartDateInput').value = '';
  document.getElementById('shareEndDateInput').value = '';
  document.getElementById('shareReferenceInput').value = '';
  equipmentSetStatusOptions(document.getElementById('shareStatusInput'), 'Requested', SHARE_TRANSITIONS, true, 'Requested');
  document.getElementById('shareReleaseConditionInput').value = '';
  document.getElementById('shareConditionInput').value = '';
  document.getElementById('sharePurposeInput').value = '';
  document.getElementById('shareNotesInput').value = '';
}
document.getElementById('shareEquipmentInput').addEventListener('change', function () {
  var option = this.options[this.selectedIndex];
  document.getElementById('shareReleaseConditionInput').value = option && option.dataset.condition === 'Good' ? 'Good' : '';
});
document.getElementById('shareTableBody').addEventListener('click', function (e) {
  var editBtn = e.target.closest('.share-edit-btn');
  if (editBtn) {
    var s = SHARE_REQUESTS.find(function (x) { return x.id === parseInt(editBtn.dataset.id, 10); });
    if (!s) return;
    document.getElementById('shareFormTitle').textContent = 'Edit Resource Sharing Request';
    document.getElementById('saveShareLabel').textContent = 'Update Request';
    document.getElementById('shareResetBtn').classList.remove('hidden');
    document.getElementById('shareIdInput').value = s.id;
    document.getElementById('shareEquipmentInput').value = s.equipmentId;
    document.getElementById('shareFromCampusInput').value = s.fromCampus;
    document.getElementById('shareToCampusInput').value = s.toCampus;
    document.getElementById('shareStartDateInput').value = s.startDate || '';
    document.getElementById('shareEndDateInput').value = s.endDate || '';
    document.getElementById('shareReferenceInput').value = s.requestReference || '';
    equipmentSetStatusOptions(document.getElementById('shareStatusInput'), s.status, SHARE_TRANSITIONS, false, 'Requested');
    document.getElementById('shareReleaseConditionInput').value = s.conditionOnRelease || '';
    document.getElementById('shareConditionInput').value = s.conditionOnReturn || '';
    document.getElementById('sharePurposeInput').value = s.purpose || '';
    document.getElementById('shareNotesInput').value = s.notes || '';
    openEquipmentEditor('sharingEditor');
    return;
  }
});
document.getElementById('shareResetBtn').addEventListener('click', function () { resetShareForm(); closeEquipmentEditors(); });
document.getElementById('saveShareBtn').addEventListener('click', function () {
  var id = parseInt(document.getElementById('shareIdInput').value, 10) || 0;
  var equipmentId = parseInt(document.getElementById('shareEquipmentInput').value, 10) || 0;
  var toCampus = document.getElementById('shareToCampusInput').value;
  if (!equipmentId) { showToast('Select an item.', 'error'); return; }
  if (!document.getElementById('shareReferenceInput').value.trim() || !document.getElementById('sharePurposeInput').value.trim() || !document.getElementById('shareStartDateInput').value || !document.getElementById('shareEndDateInput').value) { showToast('Complete the written request reference, purpose, and use period.', 'error'); return; }
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'save', share_id: id, equipment_id: equipmentId,
    from_campus: document.getElementById('shareFromCampusInput').value, to_campus: toCampus,
    requested_start_date: document.getElementById('shareStartDateInput').value,
    requested_end_date: document.getElementById('shareEndDateInput').value,
    request_reference: document.getElementById('shareReferenceInput').value.trim(),
    status: document.getElementById('shareStatusInput').value,
    condition_on_release: document.getElementById('shareReleaseConditionInput').value,
    condition_on_return: document.getElementById('shareConditionInput').value,
    purpose: document.getElementById('sharePurposeInput').value.trim(),
    notes: document.getElementById('shareNotesInput').value.trim(),
  };
  fetch(APP_URL + '/admin/resource-sharing', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to save sharing request.', 'error'); return; }
    var eq = EQUIPMENT_ITEMS.find(function (x) { return x.id === equipmentId; });
    var record = {
      id: res.data.share_id, equipmentId: equipmentId, itemName: eq ? eq.itemName : '(item)', fromCampus: payload.from_campus,
      toCampus: payload.to_campus, purpose: payload.purpose || null, requestReference: payload.request_reference || null, startDate: payload.requested_start_date || null,
      endDate: payload.requested_end_date || null, status: payload.status, conditionOnReturn: payload.condition_on_return || null,
      conditionOnRelease: payload.condition_on_release || null, notes: payload.notes || null,
    };
    if (id) {
      var idx = SHARE_REQUESTS.findIndex(function (x) { return x.id === id; });
      if (idx !== -1) SHARE_REQUESTS[idx] = record;
      showToast('Sharing request updated.', 'success');
    } else {
      SHARE_REQUESTS.unshift(record);
      showToast('Sharing request added.', 'success');
    }
    renderShareRequests();
    resetShareForm();
    closeEquipmentEditors();
  });
});

// ---------- Loss / Damage Reports (RLSDDP, Art. VII Sec. 20-C.2) ----------
var LOSS_STATUS_COLORS = {
  'Reported': ['#FEF9C3', '#92400E'], 'Under Investigation': ['#DBEAFE', '#1D4ED8'], 'Resolved': ['#DCFCE7', '#15803D'],
};
function renderLossReports() {
  var body = document.getElementById('lossTableBody');
  if (!body) return;
  if (!LOSS_REPORTS.length) { body.innerHTML = '<tr><td colspan="5" class="equipment-empty-state"><i data-lucide="shield-check"></i><strong>No property incidents</strong><span>New RLSDDP reports will appear here.</span></td></tr>'; if (window.lucide) lucide.createIcons(); return; }
  body.innerHTML = LOSS_REPORTS.map(function (r) {
    var colors = LOSS_STATUS_COLORS[r.status] || LOSS_STATUS_COLORS['Reported'];
    return '<tr id="admin-equipment-incident-' + r.id + '">' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(r.itemName) + '</strong><small class="equipment-table-secondary">' + escapeHtml(r.reportReference || 'RLSDDP reference needs verification') + '</small></td>' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(r.reportType) + '</strong></td>' +
      '<td><strong class="equipment-table-primary">' + escapeHtml(r.incidentDate || 'Date not recorded') + '</strong>' + (r.resolutionCondition ? '<small class="equipment-table-secondary">Final: ' + escapeHtml(r.resolutionCondition) + '</small>' : '') + '</td>' +
      '<td><span class="equipment-condition-chip" style="background:' + colors[0] + ';color:' + colors[1] + ';">' + escapeHtml(r.status) + '</span></td>' +
      '<td><div class="equipment-row-actions"><button type="button" class="loss-edit-btn" data-id="' + r.id + '"><i data-lucide="square-pen"></i>Review</button><span><i data-lucide="archive"></i>Retained</span></div>' +
      '</td></tr>';
  }).join('');
  if (window.lucide) lucide.createIcons();
}
renderLossReports();
function resetLossForm() {
  document.getElementById('lossFormTitle').textContent = 'New Loss / Damage Report';
  document.getElementById('saveLossLabel').textContent = 'Add Report';
  document.getElementById('lossResetBtn').classList.add('hidden');
  document.getElementById('lossIdInput').value = '';
  document.getElementById('lossEquipmentInput').value = '';
  document.getElementById('lossTypeInput').value = 'Lost';
  document.getElementById('lossIncidentDateInput').value = '';
  document.getElementById('lossReferenceInput').value = '';
  equipmentSetStatusOptions(document.getElementById('lossStatusInput'), 'Reported', LOSS_TRANSITIONS, true, 'Reported');
  document.getElementById('lossDescriptionInput').value = '';
  document.getElementById('lossResolutionInput').value = '';
  document.getElementById('lossResolutionConditionInput').value = '';
  document.getElementById('lossEquipmentInput').disabled = false;
}
document.getElementById('lossTableBody').addEventListener('click', function (e) {
  var editBtn = e.target.closest('.loss-edit-btn');
  if (editBtn) {
    var r = LOSS_REPORTS.find(function (x) { return x.id === parseInt(editBtn.dataset.id, 10); });
    if (!r) return;
    document.getElementById('lossFormTitle').textContent = 'Edit Loss / Damage Report';
    document.getElementById('saveLossLabel').textContent = 'Update Report';
    document.getElementById('lossResetBtn').classList.remove('hidden');
    document.getElementById('lossIdInput').value = r.id;
    document.getElementById('lossEquipmentInput').value = r.equipmentId;
    document.getElementById('lossTypeInput').value = r.reportType;
    document.getElementById('lossIncidentDateInput').value = r.incidentDate || '';
    document.getElementById('lossReferenceInput').value = r.reportReference || '';
    equipmentSetStatusOptions(document.getElementById('lossStatusInput'), r.status, LOSS_TRANSITIONS, false, 'Reported');
    document.getElementById('lossDescriptionInput').value = r.description || '';
    document.getElementById('lossResolutionInput').value = r.resolutionNotes || '';
    document.getElementById('lossResolutionConditionInput').value = r.resolutionCondition || '';
    document.getElementById('lossEquipmentInput').disabled = true;
    openEquipmentEditor('incidentEditor');
    return;
  }
});
document.getElementById('lossResetBtn').addEventListener('click', function () { resetLossForm(); closeEquipmentEditors(); });
document.getElementById('saveLossBtn').addEventListener('click', function () {
  var id = parseInt(document.getElementById('lossIdInput').value, 10) || 0;
  var equipmentId = parseInt(document.getElementById('lossEquipmentInput').value, 10) || 0;
  var description = document.getElementById('lossDescriptionInput').value.trim();
  if (!equipmentId) { showToast('Select an item.', 'error'); return; }
  if (!description || !document.getElementById('lossReferenceInput').value.trim() || !document.getElementById('lossIncidentDateInput').value) { showToast('Enter the incident date, description, and official report reference.', 'error'); return; }
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'save', report_id: id, equipment_id: equipmentId,
    report_type: document.getElementById('lossTypeInput').value,
    incident_date: document.getElementById('lossIncidentDateInput').value,
    report_reference: document.getElementById('lossReferenceInput').value.trim(),
    status: document.getElementById('lossStatusInput').value,
    description: description,
    resolution_notes: document.getElementById('lossResolutionInput').value.trim(),
    resolution_condition: document.getElementById('lossResolutionConditionInput').value,
  };
  fetch(APP_URL + '/admin/loss-reports', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to save report.', 'error'); return; }
    var eq = EQUIPMENT_ITEMS.find(function (x) { return x.id === equipmentId; });
    var record = {
      id: res.data.report_id, equipmentId: equipmentId, itemName: eq ? eq.itemName : '(item)', reportType: payload.report_type,
      incidentDate: payload.incident_date || null, description: payload.description, status: payload.status,
      reportReference: payload.report_reference, resolutionNotes: payload.resolution_notes || null,
      resolutionCondition: payload.resolution_condition || null,
    };
    if (id) {
      var idx = LOSS_REPORTS.findIndex(function (x) { return x.id === id; });
      if (idx !== -1) LOSS_REPORTS[idx] = record;
      showToast('Report updated.', 'success');
    } else {
      LOSS_REPORTS.unshift(record);
      showToast('Report added.', 'success');
    }
    // Reflect the auto-synced condition in the inventory list above without a full page reload.
    if (eq) {
      eq.condition = payload.status === 'Resolved' ? payload.resolution_condition : (payload.report_type === 'Damaged' ? 'Damaged' : 'Lost');
      renderEquipment();
    }
    renderLossReports();
    resetLossForm();
    closeEquipmentEditors();
  });
});

// ---------- Admission Appeals (Art. IV Sec. 11) ----------
var APPEAL_STATUS_COLORS = {
  'Submitted': ['#F3F4F6', '#6B7280'], 'Under Review (OCA)': ['#FEF9C3', '#92400E'],
  'Evaluation Stage (OCA)': ['#F3E8FF', '#7C3AED'], 'For OCA Decision': ['#DBEAFE', '#1D4ED8'],
  'Approved': ['#DCFCE7', '#15803D'], 'Rejected': ['#FEE2E2', '#B91C1C'],
};
// Mirrors ARTEMIS_APPEAL_CHAIN (app/Support/ui_helpers.php) — emitted from PHP so
// the two can't drift apart.
var APPEAL_CHAIN = <?= json_encode(ARTEMIS_APPEAL_CHAIN) ?>;

// The 5-circle tracker used across the rest of the system, pre-rendered by
// admin_progress_tracker_html() once per stage and keyed 1..5. Rendering it in
// PHP rather than porting it to JS keeps a single implementation of the markup.
var APPEAL_TRACKERS = <?= json_encode($appealTrackerHtml, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
var APPEAL_STATUS_FILTER = 'all';
var ACTIVE_PUBLIC_APPEAL = null;
function appealStage(status) {
  var idx = APPEAL_CHAIN.indexOf(status);
  return idx === -1 ? APPEAL_CHAIN.length + 1 : idx + 1;
}
function renderAppealsLegacy() {
  var el = document.getElementById('appealsList');
  if (!el) return;
  var status = APPEAL_STATUS_FILTER;
  var query = document.getElementById('appealOriginSearch').value.trim().toLowerCase();
  var publicRows = APPEALS.filter(function (a) {
    if (status === 'active' && (a.status === 'Approved' || a.status === 'Rejected')) return false;
    if (status !== 'all' && status !== 'active' && a.status !== status) return false;
    return !query || [a.fullName, a.email, a.secondarySchool, a.discipline, 'APPEAL-' + String(a.id).padStart(5, '0')].join(' ').toLowerCase().indexOf(query) !== -1;
  });
  document.getElementById('appealHeaderTotal').textContent = APPEALS.length;
  document.getElementById('appealFilterResult').textContent = 'Showing ' + publicRows.length + ' of ' + APPEALS.length + ' prospective appeal record(s).';
  if (!publicRows.length) { el.innerHTML = '<div class="modern-card bg-white rounded-2xl border border-gray-100 p-8 text-center text-sm text-gray-400">No prospective Admission Appeals match the selected status or search.</div>'; return; }
  var publicCards = publicRows.map(function (a) {
    var colors = APPEAL_STATUS_COLORS[a.status] || APPEAL_STATUS_COLORS['Submitted'];
    var initials = (a.fullName || '?').split(' ').map(function (name) { return name.charAt(0); }).slice(0, 2).join('');
    return '<tr class="border-t border-gray-100 hover:bg-red-50/30 transition-colors">' +
      '<td class="px-5 py-4"><div class="flex items-center gap-3"><span class="w-9 h-9 rounded-xl inline-flex items-center justify-center flex-shrink-0 text-xs font-bold" style="background:#FEE2E2;color:#B11226;">' + escapeHtml(initials) + '</span><div><div class="text-sm font-semibold" style="color:#1a1a2e;">' + escapeHtml(a.fullName) + '</div><div class="text-[11px] text-gray-400">' + escapeHtml(a.secondarySchool) + '</div></div></div></td>' +
      '<td class="px-4 py-4"><div class="font-mono text-xs font-semibold text-gray-700">APPEAL-' + String(a.id).padStart(5, '0') + '</div><div class="text-[10px] text-gray-400 mt-1">Public form</div></td>' +
      '<td class="px-4 py-4"><span class="px-2 py-1 rounded-lg text-[10px] font-semibold" style="background:#FEE2E2;color:#B11226;">' + escapeHtml(a.discipline || 'Unspecified') + '</span></td>' +
      '<td class="px-4 py-4"><span class="px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap" style="background:' + colors[0] + ';color:' + colors[1] + ';">' + escapeHtml(a.status) + '</span></td>' +
      '<td class="px-4 py-4 text-xs text-gray-500 whitespace-nowrap">' + escapeHtml(a.submittedAt) + '</td>' +
      '<td class="px-5 py-4 text-right"><button type="button" class="public-appeal-view-btn inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border border-gray-200 bg-white hover:border-red-200 hover:bg-red-50 transition-colors" style="color:#B11226;" data-id="' + a.id + '"><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>Review</button></td></tr>';
  }).join('');
  function tableSection(id, title, subtitle, count, tone, rows) {
    return '<section class="modern-card bg-white rounded-2xl border border-gray-100 overflow-hidden" aria-labelledby="' + id + '" style="box-shadow:0 1px 6px rgba(0,0,0,.05);"><div class="px-5 py-4 flex items-center justify-between gap-3 border-b border-gray-100"><div><h3 id="' + id + '" class="text-sm font-semibold" style="color:#1a1a2e;">' + title + '</h3><p class="text-[11px] text-gray-500 mt-0.5">' + subtitle + '</p></div><span class="text-xs font-semibold px-2.5 py-1 rounded-full" style="background:' + tone[0] + ';color:' + tone[1] + ';">' + count + '</span></div><div class="overflow-x-auto"><table class="w-full min-w-[780px]"><thead><tr class="text-left" style="background:#FAFAFB;"><th class="px-5 py-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Applicant</th><th class="px-4 py-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Reference</th><th class="px-4 py-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Source / Discipline</th><th class="px-4 py-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Status</th><th class="px-4 py-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Submitted</th><th class="px-5 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-gray-400">Action</th></tr></thead><tbody>' + rows + '</tbody></table></div></section>';
  }
  var publicHtml = publicRows.length ? tableSection('prospectiveAppealsHeading', 'Prospective Applicants', 'Public Cultural/Artistic Excellence intake — not yet enrolled in BatStateU.', publicRows.length, ['#FEE2E2','#B11226'], publicCards) : '';
  el.innerHTML = publicHtml;
  lucide.createIcons();
}
function appealOwner(status) {
  if (status === 'Submitted') return { label:'OCA intake', icon:'inbox', tone:'oca' };
  if (status === 'Under Review (OCA)') return { label:'OCA screening', icon:'clipboard-check', tone:'oca' };
  if (status === 'Evaluation Stage (OCA)') return { label:'OCA evaluation', icon:'scan-search', tone:'oca' };
  if (status === 'For OCA Decision') return { label:'OCA decision', icon:'scale', tone:'oca' };
  return { label:'Closed record', icon:'lock-keyhole', tone:'closed' };
}
function appealEvidenceMetrics(a) {
  var checks = [a.certificatesUrl, a.recommendationUrl, a.schoolStatementUrl, a.achievementVerified, a.completionVerified, a.conductVerified, a.documentsVerified, a.ocaScreeningReference];
  var complete = checks.filter(Boolean).length;
  return { complete:complete, total:checks.length, percent:Math.round((complete / checks.length) * 100), hasGap:complete < checks.length };
}
function renderAppealsModern() {
  var el = document.getElementById('appealsList');
  if (!el) return;
  var query = document.getElementById('appealOriginSearch').value.trim().toLowerCase();
  var ocaCount = APPEALS.filter(function (a) { return a.status !== 'Approved' && a.status !== 'Rejected'; }).length;
  var decisionCount = APPEALS.filter(function (a) { return a.status === 'For OCA Decision'; }).length;
  var decidedCount = APPEALS.filter(function (a) { return a.status === 'Approved' || a.status === 'Rejected'; }).length;
  var gapCount = APPEALS.filter(function (a) { return appealEvidenceMetrics(a).hasGap; }).length;
  var rows = APPEALS.filter(function (a) {
    if (APPEAL_STATUS_FILTER === 'oca' && (a.status === 'Approved' || a.status === 'Rejected')) return false;
    if (APPEAL_STATUS_FILTER === 'decision' && a.status !== 'For OCA Decision') return false;
    if (APPEAL_STATUS_FILTER === 'decided' && !(a.status === 'Approved' || a.status === 'Rejected')) return false;
    if (APPEAL_STATUS_FILTER === 'evidence-gap' && !appealEvidenceMetrics(a).hasGap) return false;
    return !query || [a.fullName, a.email, a.secondarySchool, a.discipline, a.ocaScreeningReference, a.ocaEvaluationReference, a.ocaDecisionReference, 'APPEAL-' + String(a.id).padStart(5, '0')].join(' ').toLowerCase().indexOf(query) !== -1;
  });
  document.getElementById('appealHeaderTotal').textContent = APPEALS.length;
  document.getElementById('appealOcaCount').textContent = ocaCount;
  document.getElementById('appealDecisionCount').textContent = decisionCount;
  document.getElementById('appealDecidedCount').textContent = decidedCount;
  document.getElementById('appealEvidenceGapCount').textContent = gapCount;
  document.getElementById('appealFilterResult').textContent = 'Showing ' + rows.length + ' of ' + APPEALS.length + ' records';
  if (!rows.length) {
    el.innerHTML = '<div class="appeals-empty"><i data-lucide="search-x"></i><strong>No matching prospective appeals</strong><span>Try another search term or workflow view.</span></div>';
    lucide.createIcons();
    return;
  }
  el.innerHTML = rows.map(function (a) {
    var colors = APPEAL_STATUS_COLORS[a.status] || APPEAL_STATUS_COLORS.Submitted;
    var evidence = appealEvidenceMetrics(a);
    var owner = appealOwner(a.status);
    var stage = appealStage(a.status);
    var initials = (a.fullName || '?').split(' ').map(function (name) { return name.charAt(0); }).slice(0, 2).join('');
    var evidenceTone = evidence.hasGap ? 'is-incomplete' : 'is-complete';
    return '<article id="admin-appeal-' + a.id + '" class="appeal-record-card">' +
      '<header><div class="appeal-record-person"><span class="appeal-record-avatar">' + escapeHtml(initials) + '</span><div><small>APPEAL-' + String(a.id).padStart(5, '0') + '</small><h4>' + escapeHtml(a.fullName) + '</h4><p>' + escapeHtml(a.secondarySchool || 'School not recorded') + '</p></div></div><span class="appeal-status-pill" style="background:' + colors[0] + ';color:' + colors[1] + ';">' + escapeHtml(a.status) + '</span></header>' +
      '<div class="appeal-record-focus"><span><i data-lucide="sparkles"></i>Talent discipline</span><strong>' + escapeHtml(a.discipline || 'Not yet specified') + '</strong></div>' +
      '<div class="appeal-stage-line"><span><b>Stage ' + Math.min(stage, 5) + ' of 5</b><small>' + escapeHtml(owner.label) + '</small></span><div><i style="width:' + Math.min(stage * 20, 100) + '%"></i></div></div>' +
      '<div class="appeal-evidence-line ' + evidenceTone + '"><span><i data-lucide="folder-check"></i><span><strong>Screening evidence</strong><small>' + evidence.complete + ' of ' + evidence.total + ' controls recorded</small></span></span><b>' + evidence.percent + '%</b></div>' +
      '<footer><span class="appeal-owner is-' + owner.tone + '"><i data-lucide="' + owner.icon + '"></i>' + escapeHtml(owner.label) + '</span><span class="appeal-submitted">Submitted ' + escapeHtml(a.submittedAt) + '</span><button type="button" class="public-appeal-view-btn" data-id="' + a.id + '">Open review <i data-lucide="arrow-up-right"></i></button></footer>' +
    '</article>';
  }).join('');
  lucide.createIcons();
}
renderAppealsModern();
document.getElementById('appealOriginSearch').addEventListener('input', renderAppealsModern);
document.getElementById('appealStatusFilter').addEventListener('change', function (event) { APPEAL_STATUS_FILTER = event.target.value; renderAppealsModern(); });

function closePublicAppealReview() {
  ACTIVE_PUBLIC_APPEAL = null;
  var modal = document.getElementById('appealReviewModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
  document.body.classList.remove('appeal-modal-open');
}
function appealScreeningField(id, icon, title, detail, checked) {
  return '<label class="appeal-check-item"><input id="' + id + '" type="checkbox" ' + (checked ? 'checked' : '') + '><span class="appeal-check-box"><i data-lucide="check"></i></span><span><i data-lucide="' + icon + '"></i><span><strong>' + title + '</strong><small>' + detail + '</small></span></span></label>';
}
function collectAppealScreeningPayload() {
  function checked(id) { var el = document.getElementById(id); return el ? el.checked : false; }
  var screeningReference = document.getElementById('appealOcaScreeningReference');
  var evaluationReference = document.getElementById('appealOcaEvaluationReference');
  var decisionReference = document.getElementById('appealOcaDecisionReference');
  var decisionDate = document.getElementById('appealOcaDecisionDate');
  var note = document.getElementById('appealReviewRemarks');
  return {
    remarks: note ? note.value.trim() : '',
    achievement_evidence_verified: checked('appealAchievementVerified'),
    secondary_completion_verified: checked('appealCompletionVerified'),
    good_conduct_verified: checked('appealConductVerified'),
    documents_verified: checked('appealDocumentsVerified'),
    oca_screening_reference: screeningReference ? screeningReference.value.trim() : '',
    oca_evaluation_reference: evaluationReference ? evaluationReference.value.trim() : '',
    decision_reference: decisionReference ? decisionReference.value.trim() : '',
    decision_date: decisionDate ? decisionDate.value : '',
  };
}
function openPublicAppealReviewModern(id) {
  var a = APPEALS.find(function (item) { return item.id === id; });
  if (!a) return;
  ACTIVE_PUBLIC_APPEAL = id;
  var colors = APPEAL_STATUS_COLORS[a.status] || APPEAL_STATUS_COLORS.Submitted;
  var finalized = a.status === 'Approved' || a.status === 'Rejected';
  var ocaOwned = !finalized;
  var inScreening = a.status === 'Under Review (OCA)';
  var inEvaluation = a.status === 'Evaluation Stage (OCA)';
  var inDecision = a.status === 'For OCA Decision';
  var reference = 'APPEAL-' + String(a.id).padStart(5, '0');
  var owner = appealOwner(a.status);
  var evidence = appealEvidenceMetrics(a);
  var documentDefinitions = [
    { key:'certificatesUrl', icon:'award', label:'Certificates / Awards', hint:'Competition and distinction evidence' },
    { key:'recommendationUrl', icon:'message-square-quote', label:'Recommendation Letter', hint:'Trainer recommendation' },
    { key:'schoolStatementUrl', icon:'school', label:'School Statement', hint:'Culture and arts participation' },
  ];
  var documents = documentDefinitions.map(function (doc) {
    return a[doc.key]
      ? '<a href="' + escapeHtml(a[doc.key]) + '" target="_blank" rel="noopener" class="appeal-document is-available"><span><i data-lucide="' + doc.icon + '"></i></span><span><strong>' + doc.label + '</strong><small>' + doc.hint + '</small></span><i data-lucide="external-link"></i></a>'
      : '<div class="appeal-document is-missing"><span><i data-lucide="file-x-2"></i></span><span><strong>' + doc.label + '</strong><small>Not submitted / legacy evidence gap</small></span><i data-lucide="triangle-alert"></i></div>';
  }).join('');
  var appealHistory = (a.history || []).length
    ? a.history.slice().reverse().map(function (item) {
        var actor = item.actorName || (item.actorRole === 'prospective_applicant' ? 'Prospective applicant' : item.actorRole || 'System');
        return '<div class="application-history-item"><span class="application-history-dot"></span><div><div class="application-history-title">' + escapeHtml(item.toStatus) + ' <span>' + escapeHtml(item.action.replaceAll('_', ' ')) + '</span></div><div class="application-history-meta">' + escapeHtml(actor) + ' &middot; ' + escapeHtml(item.at) + '</div>' + (item.reference ? '<p><strong>Reference:</strong> ' + escapeHtml(item.reference) + '</p>' : '') + (item.note ? '<p>' + escapeHtml(item.note) + '</p>' : '') + '</div></div>';
      }).join('')
    : '<div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-3 text-xs text-amber-800"><strong>Legacy evidence gap</strong><span class="block mt-1">No historical timeline was recorded before the audit-history feature was enabled. ARTEMIS did not invent a backdated record.</span></div>';
  var checklist = appealScreeningField('appealAchievementVerified', 'trophy', 'Exceptional achievement verified', 'Regional, national, or international evidence', a.achievementVerified) +
    appealScreeningField('appealCompletionVerified', 'graduation-cap', 'Secondary completion verified', 'Completed secondary education and academic standing', a.completionVerified) +
    appealScreeningField('appealConductVerified', 'shield-check', 'Good conduct verified', 'No recorded major disciplinary action', a.conductVerified) +
    appealScreeningField('appealDocumentsVerified', 'files', 'Required documents verified', 'Certificates, trainer letter, and school statement', a.documentsVerified);
  var savedChecklist = [
    ['trophy', 'Exceptional achievement', a.achievementVerified],
    ['graduation-cap', 'Secondary completion', a.completionVerified],
    ['shield-check', 'Good conduct', a.conductVerified],
    ['files', 'Required documents', a.documentsVerified],
  ].map(function (item) {
    return '<div class="appeal-readonly-check ' + (item[2] ? 'is-verified' : 'is-unverified') + '"><i data-lucide="' + (item[2] ? 'check' : 'minus') + '"></i><span>' + item[1] + '</span><small>' + (item[2] ? 'Verified' : 'Not recorded') + '</small></div>';
  }).join('');
  var actions = '';
  if (a.status === 'Submitted') {
    actions = '<section class="appeal-action-panel"><div class="appeal-action-heading"><span><i data-lucide="play-circle"></i></span><div><small>Next permitted action</small><h4>Begin OCA eligibility validation</h4><p>Accept this public submission into the documented screening queue.</p></div></div><label class="appeal-field"><span>Initial screening note <em>Required</em></span><textarea id="appealReviewRemarks" rows="3" placeholder="Record the initial completeness finding...">' + escapeHtml(a.remarks || '') + '</textarea></label><button type="button" class="appeal-primary-action appeal-modal-advance-btn">Begin eligibility validation <i data-lucide="arrow-right"></i></button></section>';
  } else if (inScreening) {
    actions = '<section class="appeal-action-panel"><div class="appeal-action-heading"><span><i data-lucide="list-checks"></i></span><div><small>OCA screening</small><h4>Verify eligibility evidence</h4><p>Complete all four checks and record the OCA screening reference.</p></div></div><div class="appeal-checklist">' + checklist + '</div><label class="appeal-field"><span>OCA screening reference <em>Required</em></span><input id="appealOcaScreeningReference" value="' + escapeHtml(a.ocaScreeningReference || '') + '" placeholder="e.g. OCA-SCREEN-2026-014"></label><label class="appeal-field"><span>OCA screening notes <em>Required</em></span><textarea id="appealReviewRemarks" rows="4" placeholder="Record verification findings and eligibility basis...">' + escapeHtml(a.remarks || '') + '</textarea></label><div class="appeal-action-buttons"><button type="button" class="appeal-secondary-action appeal-modal-save-btn"><i data-lucide="save"></i>Save screening</button><button type="button" class="appeal-primary-action appeal-modal-advance-btn">Continue to OCA evaluation <i data-lucide="arrow-right"></i></button></div></section>';
  } else if (inEvaluation) {
    actions = '<section class="appeal-action-panel"><div class="appeal-action-heading"><span><i data-lucide="scan-search"></i></span><div><small>OCA evaluation</small><h4>Evaluate the verified record</h4><p>Assess the documented achievement and academic evidence before decision.</p></div></div><div class="appeal-saved-checklist">' + savedChecklist + '</div><label class="appeal-field"><span>OCA evaluation reference <em>Required</em></span><input id="appealOcaEvaluationReference" value="' + escapeHtml(a.ocaEvaluationReference || '') + '" placeholder="e.g. OCA-EVAL-2026-014"></label><label class="appeal-field"><span>Evaluation findings <em>Required</em></span><textarea id="appealReviewRemarks" rows="5" placeholder="Record the assessment, evidence considered, and recommendation...">' + escapeHtml(a.remarks || '') + '</textarea></label><div class="appeal-action-buttons"><button type="button" class="appeal-secondary-action appeal-modal-save-btn"><i data-lucide="save"></i>Save evaluation</button><button type="button" class="appeal-primary-action appeal-modal-advance-btn">Move to OCA decision <i data-lucide="arrow-right"></i></button></div></section>';
  } else if (inDecision) {
    actions = '<section class="appeal-action-panel"><div class="appeal-action-heading"><span><i data-lucide="scale"></i></span><div><small>Final OCA action</small><h4>Record and release the decision</h4><p>The result is locked after approval or rejection.</p></div></div><div class="appeal-note-stack"><div><span>OCA screening reference</span><p>' + escapeHtml(a.ocaScreeningReference || 'Not recorded') + '</p></div><div><span>OCA evaluation reference</span><p>' + escapeHtml(a.ocaEvaluationReference || 'Not recorded') + '</p></div></div><label class="appeal-field"><span>Decision reference <em>Required</em></span><input id="appealOcaDecisionReference" value="' + escapeHtml(a.ocaDecisionReference || '') + '" placeholder="e.g. OCA-DECISION-2026-014"></label><label class="appeal-field"><span>Decision date <em>Required</em></span><input id="appealOcaDecisionDate" type="date" value="' + escapeHtml(a.ocaDecisionDate || new Date().toISOString().slice(0, 10)) + '"></label><label class="appeal-field"><span>Decision basis <em>Required</em></span><textarea id="appealReviewRemarks" rows="5" placeholder="Record the evidence-based reason released to the applicant...">' + escapeHtml(a.remarks || '') + '</textarea></label><div class="appeal-action-buttons"><button type="button" class="appeal-secondary-action appeal-modal-decision-btn" data-decision="reject"><i data-lucide="x-circle"></i>Reject</button><button type="button" class="appeal-primary-action appeal-modal-decision-btn" data-decision="approve"><i data-lucide="badge-check"></i>Approve</button></div></section>';
  } else {
    var legacyAuthority = [
      ['Legacy VPAA endorsement', a.vpaaEndorsementReference],
      ['Legacy President approval', a.presidentApprovalReference],
      ['Legacy TAO transmittal', [a.taoHandoffReference, a.taoHandoffDate].filter(Boolean).join(' · ')],
      ['Legacy TAO audit evidence', [a.legacyCampusTaoReference, a.legacyTaoRemarks, a.legacyPresidentialNote].filter(Boolean).join(' · ')],
    ].filter(function (entry) { return entry[1]; }).map(function (entry) {
      return '<div><span>' + entry[0] + '</span><p>' + escapeHtml(entry[1]) + '</p></div>';
    }).join('');
    actions = '<section class="appeal-action-panel is-readonly"><div class="appeal-action-heading"><span><i data-lucide="lock-keyhole"></i></span><div><small>Read-only decision record</small><h4>' + escapeHtml(a.status) + '</h4><p>The final OCA result is locked and preserved for audit.</p></div></div><div class="appeal-saved-checklist">' + savedChecklist + '</div><div class="appeal-note-stack"><div><span>OCA screening reference</span><p>' + escapeHtml(a.ocaScreeningReference || 'Not recorded - legacy evidence gap') + '</p></div><div><span>OCA evaluation reference</span><p>' + escapeHtml(a.ocaEvaluationReference || 'Not recorded - legacy evidence gap') + '</p></div><div><span>OCA decision reference</span><p>' + escapeHtml(a.ocaDecisionReference || 'Not recorded - legacy decision') + '</p></div><div><span>Decision basis</span><p>' + escapeHtml(a.remarks || 'No decision basis recorded') + '</p></div>' + legacyAuthority + '</div></section>';
  }
  var ownershipNotice = ocaOwned
    ? '<div class="appeal-authority-notice"><i data-lucide="shield-check"></i><span><strong>OCA-owned workflow</strong>OCA controls the active stage and releases the final result.</span></div>'
    : '';
  document.getElementById('appealReviewReference').textContent = reference;
  document.getElementById('appealReviewTitle').textContent = a.fullName;
  document.getElementById('appealReviewBody').innerHTML =
    '<div class="appeal-review-summary"><div><span class="appeal-source-pill"><i data-lucide="globe-2"></i>Prospective / Public Form</span><span>Submitted ' + escapeHtml(a.submittedAt) + ' &middot; ' + escapeHtml(a.campus || 'Campus not recorded') + '</span></div><div><span class="appeal-status-pill" style="background:' + colors[0] + ';color:' + colors[1] + ';">' + escapeHtml(a.status) + '</span><small>' + evidence.complete + '/' + evidence.total + ' evidence controls</small></div></div>' +
    '<div class="appeal-modal-tracker">' + (APPEAL_TRACKERS[appealStage(a.status)] || '') + '</div>' + ownershipNotice +
    '<div class="appeal-review-layout"><main><section class="appeal-detail-panel"><div class="appeal-panel-title"><span><i data-lucide="user-round"></i></span><div><small>Applicant profile</small><h4>Identity and educational context</h4></div></div><dl class="appeal-profile-grid"><div><dt>Email address</dt><dd>' + escapeHtml(a.email) + '</dd></div><div><dt>Contact number</dt><dd>' + escapeHtml(a.contactNumber || 'Not provided') + '</dd></div><div><dt>Secondary school</dt><dd>' + escapeHtml(a.secondarySchool || 'Not recorded') + '</dd></div><div><dt>Discipline</dt><dd>' + escapeHtml(a.discipline || 'Not specified') + '</dd></div></dl></section>' +
    '<section class="appeal-detail-panel"><div class="appeal-panel-title"><span><i data-lucide="sparkles"></i></span><div><small>Eligibility context</small><h4>Achievement and academic evidence</h4></div></div><div class="appeal-context-block"><div><span>Exceptional achievements</span><p>' + escapeHtml(a.achievements || 'Not provided') + '</p></div><div><span>Academic standing</span><p>' + escapeHtml(a.academicStanding || 'Not provided') + '</p></div></div></section>' +
    '<section class="appeal-detail-panel"><div class="appeal-panel-title"><span><i data-lucide="paperclip"></i></span><div><small>Private evidence</small><h4>Supporting documents</h4></div></div><div class="appeal-documents">' + documents + '</div></section>' +
    '<section class="appeal-detail-panel"><div class="appeal-panel-title"><span><i data-lucide="history"></i></span><div><small>Immutable audit trail</small><h4>Admission appeal history</h4></div></div><div class="mt-3">' + appealHistory + '</div></section></main><aside>' + actions + '</aside></div>';
  var modal = document.getElementById('appealReviewModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  document.body.classList.add('appeal-modal-open');
  lucide.createIcons();
}
document.getElementById('appealReviewClose').addEventListener('click', closePublicAppealReview);
document.getElementById('appealReviewModal').addEventListener('click', function (event) { if (event.target === this) closePublicAppealReview(); });
document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && ACTIVE_PUBLIC_APPEAL !== null) closePublicAppealReview(); });

function appealAction(id, action, extra) {
  var body = Object.assign({ csrf_token: CSRF_TOKEN, appeal_id: id, action: action }, extra || {});
  return fetch(APP_URL + '/admin/admission-appeals', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); });
}
function handleAppealWorkspaceClick(e) {
  var publicBtn = e.target.closest('.public-appeal-view-btn');
  var advBtn = e.target.closest('.appeal-modal-advance-btn');
  var remBtn = e.target.closest('.appeal-modal-save-btn');
  var decisionBtn = e.target.closest('.appeal-modal-decision-btn');
  if (publicBtn) {
    openPublicAppealReviewModern(parseInt(publicBtn.dataset.id, 10));
  } else if (advBtn) {
    var id1 = ACTIVE_PUBLIC_APPEAL;
    var advancePayload = collectAppealScreeningPayload();
    if (!advancePayload.remarks) { showToast('Enter the required OCA review note.', 'error'); return; }
    appealAction(id1, 'advance', advancePayload).then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to advance.', 'error'); return; }
      var a = APPEALS.find(function (x) { return x.id === id1; });
      a.status = res.data.status;
      a.remarks = res.data.remarks || advancePayload.remarks;
      a.ocaScreeningReference = res.data.oca_screening_reference || a.ocaScreeningReference;
      a.ocaEvaluationReference = res.data.oca_evaluation_reference || a.ocaEvaluationReference;
      if (res.data.screening) {
        a.achievementVerified = !!res.data.screening.achievement_evidence_verified;
        a.completionVerified = !!res.data.screening.secondary_completion_verified;
        a.conductVerified = !!res.data.screening.good_conduct_verified;
        a.documentsVerified = !!res.data.screening.documents_verified;
      }
      renderAppealsModern(); openPublicAppealReviewModern(id1); showToast('Appeal advanced to ' + res.data.status + '.', 'success');
    });
  } else if (remBtn) {
    var id4 = ACTIVE_PUBLIC_APPEAL;
    var screeningPayload = collectAppealScreeningPayload();
    if (!screeningPayload.remarks) { showToast('Enter OCA review notes before saving.', 'error'); return; }
    appealAction(id4, 'remark', screeningPayload).then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to save remark.', 'error'); return; }
      var a = APPEALS.find(function (x) { return x.id === id4; });
      a.remarks = screeningPayload.remarks;
      a.achievementVerified = screeningPayload.achievement_evidence_verified;
      a.completionVerified = screeningPayload.secondary_completion_verified;
      a.conductVerified = screeningPayload.good_conduct_verified;
      a.documentsVerified = screeningPayload.documents_verified;
      a.ocaScreeningReference = screeningPayload.oca_screening_reference || a.ocaScreeningReference;
      a.ocaEvaluationReference = screeningPayload.oca_evaluation_reference || a.ocaEvaluationReference;
      renderAppealsModern(); openPublicAppealReviewModern(id4); showToast('OCA review saved.', 'success');
    });
  } else if (decisionBtn) {
    var id5 = ACTIVE_PUBLIC_APPEAL;
    var decisionPayload = collectAppealScreeningPayload();
    if (!decisionPayload.remarks || !decisionPayload.decision_reference || !decisionPayload.decision_date) {
      showToast('Complete the decision basis, reference, and date.', 'error'); return;
    }
    var decisionAction = decisionBtn.dataset.decision;
    appealAction(id5, decisionAction, decisionPayload).then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to record the OCA decision.', 'error'); return; }
      var a = APPEALS.find(function (x) { return x.id === id5; });
      a.status = res.data.status;
      a.remarks = decisionPayload.remarks;
      a.ocaDecisionReference = res.data.decision_reference;
      a.ocaDecisionDate = res.data.decision_date;
      renderAppealsModern(); openPublicAppealReviewModern(id5); showToast('OCA decision recorded.', 'success');
    });
  }
}
document.getElementById('appealsList').addEventListener('click', handleAppealWorkspaceClick);
document.getElementById('appealReviewBody').addEventListener('click', handleAppealWorkspaceClick);

// ---------- Academic Support: Probation & Mentorships (Art. V Sec. 15) ----------
document.getElementById('saveAccommodationBtn').addEventListener('click', function () {
  var button = this;
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'record_accommodation',
    student_user_id: parseInt(document.getElementById('accStudentInput').value, 10) || 0,
    event_id: parseInt(document.getElementById('accEventInput').value, 10) || null,
    notice_date: document.getElementById('accNoticeDateInput').value,
    competition_date: document.getElementById('accCompetitionDateInput').value,
    communication_reference: document.getElementById('accCommunicationInput').value.trim(),
    catchup_plan: document.getElementById('accCatchupInput').value.trim(),
  };
  button.disabled = true;
  fetch(APP_URL + '/admin/academic-support', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) })
    .then(function (r) { return r.json().then(function (data) { return { ok:r.ok, data:data }; }); })
    .then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to record academic accommodation.', 'error'); button.disabled = false; return; }
      showToast('Academic accommodation recorded.', 'success');
      window.location.href = APP_URL + '/admin/dashboard?section=academic';
    }).catch(function () { showToast('Failed to record academic accommodation.', 'error'); button.disabled = false; });
});

function renderMentorships() {
  var body = document.getElementById('mentorshipsTableBody');
  if (!body) return;
  if (!MENTORSHIPS.length) { body.innerHTML = '<div class="academic-empty"><i data-lucide="users"></i><strong>No active mentorships</strong><span>Record an OCA mentor assignment to begin support.</span></div>'; if (window.lucide) lucide.createIcons(); return; }
  body.innerHTML = MENTORSHIPS.map(function (m) {
    var initials = String(m.studentName || '').split(/\s+/).slice(0, 2).map(function (part) { return part.charAt(0); }).join('').toUpperCase();
    return '<article class="academic-mentor-card' + (m.evidenceGap ? ' has-evidence-gap' : '') + '">' +
      '<div class="academic-mentor-heading"><span class="academic-avatar">' + escapeHtml(initials) + '</span><div><strong>' + escapeHtml(m.studentName) + '</strong><small>' + escapeHtml(m.idNumber || '') + ' &middot; ' + escapeHtml(m.reason) + '</small></div>' +
      (m.evidenceGap ? '<em><i data-lucide="triangle-alert"></i> Legacy evidence gap</em>' : '<em class="is-complete"><i data-lucide="badge-check"></i> Authority recorded</em>') + '</div>' +
      '<div class="academic-mentor-assignment"><span>Mentor<strong>' + escapeHtml(m.mentorName) + '</strong></span><span>Target<strong>' + escapeHtml(m.targetDate || 'Not recorded') + '</strong></span></div>' +
      '<p>' + escapeHtml(m.supportPlan || 'Legacy record: support plan was not recorded.') + '</p>' +
      '<div class="academic-reference-row"><span><small>OCA assignment</small>' + escapeHtml(m.ocaReference || 'Not recorded') + '</span>' + (m.deanReference ? '<span><small>Historical Dean reference</small>' + escapeHtml(m.deanReference) + '</span>' : '') + '</div>' +
      (m.completesOnClearance
        ? '<p>Completes when OCA clears academic probation.</p>'
        : '<details class="academic-inline-action"><summary>Complete with evidence <i data-lucide="chevron-down"></i></summary><div><label>Completion evidence<textarea class="mentorship-completion-evidence" rows="2" placeholder="Meetings completed, coursework support, outcome, or documentary reference"></textarea></label><button type="button" class="complete-mentorship-btn" data-id="' + m.id + '"><i data-lucide="circle-check-big"></i> Record completion</button></div></details>') +
      '</article>';
  }).join('');
  if (window.lucide) lucide.createIcons();
}
renderMentorships();
var academicReportList = document.getElementById('academicReportList');
if (academicReportList) academicReportList.addEventListener('click', function (e) {
  var btn = e.target.closest('.academic-report-decision');
  if (!btn) return;
  var row = btn.closest('[data-academic-report]');
  var reportId = parseInt(row.dataset.academicReport, 10);
  var notes = row.querySelector('.academic-verification-notes').value.trim();
  var decision = btn.dataset.decision;
  var source = row.querySelector('.academic-grade-source');
  var finding = row.querySelector('.academic-grade-finding');
  if (!notes) { showToast('Enter the OCA verification note before recording the finding.', 'error'); return; }
  if (decision === 'Verified' && source && (!source.value.trim() || !finding.value)) {
    showToast('Enter the portal or Registrar reference and the confirmed finding.', 'error'); return;
  }
  btn.disabled = true;
  fetch(APP_URL + '/admin/academic-support', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'verify_grade_report', report_id: reportId, decision: decision,
      verification_notes: notes, grade_source_reference: source ? source.value.trim() : null,
      confirmed_grade_finding: finding ? finding.value : null }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to record the grade-evidence finding.', 'error'); btn.disabled = false; return; }
    showToast(decision === 'Verified' ? 'Grade evidence verified.' : 'Grade evidence returned for correction.', 'success');
    var ledgerUrl = new URL(@json($academicMonitoringReports->url($academicMonitoringReports->currentPage())));
    ledgerUrl.searchParams.set('focus', row.id);
    window.location.href = ledgerUrl.toString();
  }).catch(function () { btn.disabled = false; showToast('Failed to record the grade-evidence finding.', 'error'); });
});
var probationCaseList = document.getElementById('probationCaseList');
if (probationCaseList) probationCaseList.addEventListener('click', function (e) {
  var btn = e.target.closest('.clear-probation-btn');
  if (!btn) return;
  var userId = parseInt(btn.dataset.id, 10);
  var card = btn.closest('[data-probation-card]');
  var reference = card.querySelector('.academic-clearance-reference').value.trim();
  var note = card.querySelector('.academic-clearance-note').value.trim();
  if (!reference || !note) { showToast('Enter the passing-grade reference and OCA verification note.', 'error'); return; }
  btn.disabled = true;
  fetch(APP_URL + '/admin/academic-support', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'clear_probation', student_user_id: userId, clearance_reference: reference, clearance_note: note }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to clear probation.', 'error'); btn.disabled = false; return; }
    showToast('Passing evidence verified and probation cleared.', 'success');
    window.location.href = APP_URL + '/admin/dashboard?section=academic';
  }).catch(function () { btn.disabled = false; showToast('Failed to clear probation.', 'error'); });
});
document.getElementById('assignMentorBtn').addEventListener('click', function () {
  var button = this;
  var studentId = parseInt(document.getElementById('mentorshipStudentInput').value, 10) || 0;
  var mentorName = document.getElementById('mentorshipNameInput').value.trim();
  var reason = document.getElementById('mentorshipReasonInput').value;
  var ocaReference = document.getElementById('mentorshipOcaReferenceInput').value.trim();
    var supportPlan = document.getElementById('mentorshipSupportPlanInput').value.trim();
  var targetDate = document.getElementById('mentorshipTargetDateInput').value;
  if (!studentId || !mentorName || !ocaReference || !supportPlan || !targetDate) { showToast('Complete the student, OCA assignment reference, mentor, support plan, and target date.', 'error'); return; }
  button.disabled = true;
  fetch(APP_URL + '/admin/academic-support', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'assign_mentor', student_user_id: studentId, mentor_name: mentorName, reason: reason, oca_transmittal_reference: ocaReference, support_plan: supportPlan, target_completion_date: targetDate }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to record the mentor assignment.', 'error'); button.disabled = false; return; }
    showToast('OCA mentor assignment recorded.', 'success');
    window.location.href = APP_URL + '/admin/dashboard?section=academic';
  }).catch(function () { button.disabled = false; showToast('Failed to record the mentor assignment.', 'error'); });
});
document.getElementById('mentorshipsTableBody').addEventListener('click', function (e) {
  var btn = e.target.closest('.complete-mentorship-btn');
  if (!btn) return;
  var id = parseInt(btn.dataset.id, 10);
  var card = btn.closest('.academic-mentor-card');
  var evidence = card.querySelector('.mentorship-completion-evidence').value.trim();
  if (!evidence) { showToast('Enter completion evidence before closing the mentorship.', 'error'); return; }
  btn.disabled = true;
  fetch(APP_URL + '/admin/academic-support', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'complete_mentorship', mentorship_id: id, completion_evidence: evidence }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to update.', 'error'); btn.disabled = false; return; }
    MENTORSHIPS = MENTORSHIPS.filter(function (m) { return m.id !== id; });
    renderMentorships();
    showToast('Mentorship completion and evidence recorded.', 'success');
  }).catch(function () { btn.disabled = false; showToast('Failed to update the mentorship.', 'error'); });
});

document.getElementById('academicAccommodationList').addEventListener('click', function (e) {
  var btn = e.target.closest('.advance-accommodation-btn');
  if (!btn) return;
  var card = btn.closest('[data-accommodation-card]');
  var nextStatus = btn.dataset.next;
  var evidenceInput = card.querySelector('.accommodation-evidence-input');
  var evidence = evidenceInput ? evidenceInput.value.trim() : '';
  if ((nextStatus === 'Acknowledged' || nextStatus === 'Completed') && !evidence) {
    showToast(nextStatus === 'Acknowledged' ? 'Enter the College acknowledgement reference.' : 'Enter the completion and catch-up evidence.', 'error');
    return;
  }
  btn.disabled = true;
  fetch(APP_URL + '/admin/academic-support', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'advance_accommodation', accommodation_id: parseInt(btn.dataset.id, 10), next_status: nextStatus, acknowledgement_reference: nextStatus === 'Acknowledged' ? evidence : '', completion_note: nextStatus === 'Completed' ? evidence : '' }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to advance the accommodation.', 'error'); btn.disabled = false; return; }
    showToast('Accommodation advanced to ' + nextStatus + '.', 'success');
    window.location.href = APP_URL + '/admin/dashboard?section=academic';
  }).catch(function () { btn.disabled = false; showToast('Failed to advance the accommodation.', 'error'); });
});

// ---------- Trainer Level Equivalency Engine (Art. VI Sec. 17) ----------
document.querySelectorAll('.trainer-score-slider').forEach(function (s) {
  s.addEventListener('input', function () { document.getElementById('trainerScoreVal_' + s.dataset.key).textContent = s.value; });
});
function renderTrainerEvaluations() {
  var body = document.getElementById('trainerEvalTableBody');
  updateTrainerEvaluationCounts();
  if (!TRAINER_EVALUATIONS.length) { body.innerHTML = '<tr><td colspan="6" class="px-4 py-6 text-center text-xs text-gray-600">No evaluations yet.</td></tr>'; return; }
  body.innerHTML = TRAINER_EVALUATIONS.map(function (t) {
    return '<tr id="trainer-evaluation-' + t.id + '" class="border-t border-gray-100">' +
      '<td class="px-4 py-3 text-xs font-medium" style="color:#1a1a2e;">' + escapeHtml(t.trainerName) + '</td>' +
      '<td class="px-4 py-3 text-xs text-gray-500">' + (t.discipline ? escapeHtml(t.discipline) : '&mdash;') + '</td>' +
      '<td class="px-4 py-3 text-xs text-gray-500">' + t.totalScore + '/25</td>' +
      '<td class="px-4 py-3 text-xs text-gray-500">' + escapeHtml(t.level) + ' (SG ' + t.salaryGrade + ')</td>' +
      '<td class="px-4 py-3 text-xs"><input type="number" aria-label="Approved hourly rate" step="0.01" min="0.01" max="999999.99" class="trainer-rate-input w-24 px-2 py-1 rounded-lg border border-gray-200 text-xs" value="' + (t.hourlyRate !== null ? t.hourlyRate : '') + '"></td>' +
      '<td class="px-4 py-3 text-xs"><div class="flex flex-wrap gap-2">' +
      '<button type="button" data-trainer-eval-action="edit" data-id="' + t.id + '" class="border border-gray-200 px-3 py-1.5 rounded-lg text-xs font-semibold">Edit evaluation</button>' +
      '<button type="button" data-trainer-eval-action="rate" data-id="' + t.id + '" class="px-3 py-1.5 rounded-lg text-xs font-semibold disabled:opacity-60" style="background:#DCFCE7; color:#15803D;">Save rate</button></div></td>' +
      '</tr>';
  }).join('');
}
function updateTrainerEvaluationCounts() {
  document.getElementById('trainerEvaluationCount').textContent = TRAINER_EVALUATIONS.length;
  document.getElementById('trainerApprovedRateCount').textContent = TRAINER_EVALUATIONS.filter(function (t) { return t.hourlyRate !== null; }).length;
}
async function postTrainerRecord(url, payload) {
  var response = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify(Object.assign({ csrf_token: CSRF_TOKEN }, payload)),
  });
  var data = await response.json();
  if (!response.ok) throw new Error(data.error || 'Could not save the trainer record. Try again.');
  return data;
}

var trainerEvaluationUrl = @json(route('admin.trainer-evaluations'));
var trainerEvaluationHeading = document.getElementById('trainerEvaluationHeading');
var trainerAccountInput = document.getElementById('trainerAccountInput');
var trainerDisciplineInput = document.getElementById('trainerDisciplineInput');
var trainerResultBox = document.getElementById('trainerResultBox');
var trainerEvaluationButton = document.getElementById('evaluateTrainerBtn');
var cancelTrainerEvaluationEdit = document.getElementById('cancelTrainerEvaluationEdit');
var currentTrainerEvaluation = null;

var trainerAccountDialog = document.getElementById('trainerAccountDialog');
var trainerAccountForm = document.getElementById('trainerAccountForm');
var trainerAccountFeedback = document.getElementById('trainerAccountFeedback');
var trainerAccountSubmit = trainerAccountForm.querySelector('button[type="submit"]');
var trainerAccountCloseButtons = trainerAccountDialog.querySelectorAll('[data-trainer-account-close]');

document.getElementById('openTrainerAccountDialog').addEventListener('click', function () {
  trainerAccountDialog.showModal();
});
trainerAccountCloseButtons.forEach(function (button) {
  button.addEventListener('click', function () { trainerAccountDialog.close(); });
});
trainerAccountDialog.addEventListener('cancel', function (event) {
  if (trainerAccountSubmit.disabled) event.preventDefault();
});
trainerAccountDialog.addEventListener('close', function () {
  trainerAccountForm.reset();
  trainerAccountFeedback.hidden = true;
  trainerAccountFeedback.textContent = '';
});

trainerAccountForm.addEventListener('submit', async function (event) {
  event.preventDefault();
  var form = this;
  if (trainerAccountSubmit.disabled) return;
  trainerAccountSubmit.disabled = true;
  trainerAccountCloseButtons.forEach(function (button) { button.disabled = true; });
  trainerAccountSubmit.firstElementChild.textContent = 'Creating account…';
  trainerAccountFeedback.hidden = true;
  trainerAccountFeedback.textContent = '';
  var fields = new FormData(form);
  try {
    var account = await postTrainerRecord(form.action, {
      first_name: fields.get('first_name'), last_name: fields.get('last_name'),
      email: fields.get('email'), password: fields.get('password'),
    });
    [trainerAccountInput, document.getElementById('engTrainerInput')].forEach(function (select) {
      select.add(new Option(account.trainer_name, account.trainer_user_id));
    });
    document.getElementById('trainerAccountCount').textContent = trainerAccountInput.options.length - 1;
    trainerAccountDialog.close();
    if (!currentTrainerEvaluation) {
      trainerAccountInput.value = account.trainer_user_id;
      trainerDisciplineInput.focus();
    }
    showToast('Trainer account created.', 'success');
  } catch (error) {
    trainerAccountFeedback.hidden = false;
    trainerAccountFeedback.textContent = error.message || 'Could not create the trainer account.';
  } finally {
    trainerAccountSubmit.disabled = false;
    trainerAccountCloseButtons.forEach(function (button) { button.disabled = false; });
    trainerAccountSubmit.firstElementChild.textContent = 'Create trainer account';
  }
});

function setTrainerEvaluationForm(record) {
  currentTrainerEvaluation = record;
  trainerEvaluationHeading.textContent = record ? 'Edit evaluation' : 'New evaluation';
  document.getElementById('trainerAccountSelection').classList.toggle('hidden', !!record);
  var name = document.getElementById('trainerEvaluationName');
  name.textContent = record ? record.trainerName : '';
  name.classList.toggle('hidden', !record);
  cancelTrainerEvaluationEdit.classList.toggle('hidden', !record);
  trainerResultBox.classList.add('hidden');
  trainerDisciplineInput.value = record ? record.discipline || '' : '';
  Object.keys(TRAINER_RUBRIC).forEach(function (key) {
    var score = record ? record.scores['score_' + key] : 3;
    document.getElementById('trainerScore_' + key).value = score;
    document.getElementById('trainerScoreVal_' + key).textContent = score;
  });
}

trainerEvaluationButton.addEventListener('click', async function () {
  var record = currentTrainerEvaluation;
  if (!record && !trainerAccountInput.value) { showToast('Select an active trainer account.', 'error'); return; }
  var discipline = trainerDisciplineInput.value.trim();
  var scores = {};
  Object.keys(TRAINER_RUBRIC).forEach(function (key) { scores['score_' + key] = document.getElementById('trainerScore_' + key).value; });
  var target = record ? { action: 'update', evaluation_id: record.id } : { action: 'evaluate', trainer_user_id: trainerAccountInput.value };
  trainerEvaluationButton.disabled = true;
  cancelTrainerEvaluationEdit.disabled = true;
  try {
    var data = await postTrainerRecord(trainerEvaluationUrl, Object.assign({ discipline: discipline }, target, scores));
    var entry = {
      id: data.evaluation_id, trainerName: data.trainer_name, discipline: discipline, scores: scores,
      totalScore: data.total_score, level: data.level.name, salaryGrade: data.level.salary_grade,
      hourlyRate: record ? record.hourlyRate : null,
    };
    if (record) TRAINER_EVALUATIONS[TRAINER_EVALUATIONS.indexOf(record)] = entry;
    else TRAINER_EVALUATIONS.unshift(entry);
    renderTrainerEvaluations();
    if (!record) trainerAccountInput.value = '';
    setTrainerEvaluationForm(null);
    trainerResultBox.classList.remove('hidden');
    trainerResultBox.innerHTML = '<strong>' + escapeHtml(data.level.name) + '</strong> (SG ' + data.level.salary_grade + ') &mdash; cumulative score ' + data.total_score + '/25.<br>' + escapeHtml(data.level.education) + ' &middot; ' + escapeHtml(data.level.experience);
    showToast(record ? 'Evaluation updated.' : 'Evaluation recorded.', 'success');
  } catch (error) {
    showToast(error.message || 'Could not save the evaluation.', 'error');
  } finally {
    trainerEvaluationButton.disabled = false;
    cancelTrainerEvaluationEdit.disabled = false;
  }
});
cancelTrainerEvaluationEdit.addEventListener('click', function () { setTrainerEvaluationForm(null); });
document.getElementById('trainerEvalTableBody').addEventListener('click', async function (e) {
  var btn = e.target.closest('[data-trainer-eval-action]');
  if (!btn) return;
  var id = parseInt(btn.dataset.id, 10);
  var t = TRAINER_EVALUATIONS.find(function (x) { return x.id === id; });
  if (!t) return;
  if (btn.dataset.trainerEvalAction === 'edit') {
    if (trainerEvaluationButton.disabled) return;
    setTrainerEvaluationForm(t);
    trainerEvaluationHeading.focus();
    return;
  }
  var rateInput = btn.closest('tr').querySelector('.trainer-rate-input');
  btn.disabled = true;
  try {
    var data = await postTrainerRecord(trainerEvaluationUrl, { action: 'set_honorarium', evaluation_id: id, hourly_rate: rateInput.value });
    TRAINER_EVALUATIONS.find(function (record) { return record.id === id; }).hourlyRate = data.hourly_rate;
    document.querySelector('#trainer-evaluation-' + id + ' .trainer-rate-input').value = data.hourly_rate;
    updateTrainerEvaluationCounts();
    showToast('Approved hourly rate saved.', 'success');
  } catch (error) {
    showToast(error.message || 'Could not save the approved rate.', 'error');
  } finally {
    btn.disabled = false;
  }
});
renderTrainerEvaluations();

// ---------- Resource Persons/Facilitators/Judges Honoraria (Art. VI Sec. 18) ----------
function renderHonoraria() {
  var body = document.getElementById('honorariaTableBody');
  if (!HONORARIA.length) { body.innerHTML = '<tr><td colspan="6" class="px-4 py-6 text-center text-xs text-gray-600">No honoraria recorded yet.</td></tr>'; return; }
  body.innerHTML = HONORARIA.map(function (h) {
    return '<tr class="border-t border-gray-50">' +
      '<td class="px-4 py-3 text-xs font-medium" style="color:#1a1a2e;">' + h.personName + '</td>' +
      '<td class="px-4 py-3 text-xs">' + h.role + '</td>' +
      '<td class="px-4 py-3 text-xs">' + h.activityName + (h.discipline ? '<span class="text-gray-400 block">' + h.discipline + '</span>' : '') + '</td>' +
      '<td class="px-4 py-3 text-xs">' + h.activityDate + '</td>' +
      '<td class="px-4 py-3 text-xs font-semibold" style="color:#B11226;">' + (h.amount !== null ? 'Php ' + h.amount.toFixed(2) : '&mdash;') + '</td>' +
      '<td class="px-4 py-3 text-xs"><button type="button" class="honorarium-delete-btn px-2 py-1 rounded-lg text-xs font-semibold" style="background:#FEE2E2; color:#B91C1C;" data-id="' + h.id + '">Delete</button></td>' +
      '</tr>';
  }).join('');
}
renderHonoraria();
document.getElementById('saveHonorariumBtn').addEventListener('click', function () {
  var name = document.getElementById('honorariumNameInput').value.trim();
  var role = document.getElementById('honorariumRoleInput').value;
  var activity = document.getElementById('honorariumActivityInput').value.trim();
  var date = document.getElementById('honorariumDateInput').value;
  var amount = document.getElementById('honorariumAmountInput').value;
  if (!name || !activity || !date) { showToast('Enter the name, activity, and date.', 'error'); return; }
  fetch(APP_URL + '/admin/honoraria', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'save', person_name: name, role: role, activity_name: activity, activity_date: date, amount: amount }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to save honorarium.', 'error'); return; }
    HONORARIA.unshift({
      id: res.data.honorarium_id, personName: name, role: role, activityName: activity,
      activityDate: new Date(date + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
      discipline: null, amount: amount !== '' ? parseFloat(amount) : null,
    });
    renderHonoraria();
    document.getElementById('honorariumNameInput').value = '';
    document.getElementById('honorariumActivityInput').value = '';
    document.getElementById('honorariumDateInput').value = '';
    document.getElementById('honorariumAmountInput').value = '';
    showToast('Honorarium record added.', 'success');
  });
});
document.getElementById('honorariaTableBody').addEventListener('click', function (e) {
  var btn = e.target.closest('.honorarium-delete-btn');
  if (!btn) return;
  var id = parseInt(btn.dataset.id, 10);
  fetch(APP_URL + '/admin/honoraria', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'delete', honorarium_id: id }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to delete.', 'error'); return; }
    HONORARIA = HONORARIA.filter(function (h) { return h.id !== id; });
    renderHonoraria();
    showToast('Honorarium record deleted.', 'success');
  });
});

// ---------- RPAG Member Strength & Talent Development ----------
async function refreshRpagOnboardingQueue() {
  if (rpagQueueRequest) rpagQueueRequest.abort();
  var request = new AbortController();
  rpagQueueRequest = request;
  try {
    var response = await fetch(@json(route('admin.rpag-members.onboarding-queue')), { signal: request.signal });
    if (!response.ok || response.redirected) return;
    var queue = await response.text();
    if (rpagQueueRequest !== request) return;
    var container = document.getElementById('rpagOnboardingQueue');
    if (container.contains(document.activeElement)) return;
    container.innerHTML = queue;
    lucide.createIcons();
  } catch (error) {
    // Keep the server-rendered queue available if the refresh fails.
  }
}

var talentMatchState = { query: '', mode: 'members', membership: { members: 'Active', fit: 'All' } };
if (requestedSection === 'talent' && dashboardQuery.has('rpag_member')) {
  var savedRpagProfile = PERFORMERS.find(function (profile) { return profile.profileId === Number(dashboardQuery.get('rpag_member')); });
  if (savedRpagProfile) {
    talentMatchState.query = savedRpagProfile.studentId || savedRpagProfile.name;
    talentMatchState.membership.members = savedRpagProfile.activeMember ? 'Active' : 'Inactive';
    document.getElementById('talentMatchSearch').value = talentMatchState.query;
    document.getElementById('talentMatchStatus').value = talentMatchState.membership.members;
  }
}
function talentMatchInitials(name) {
  return String(name || '').split(/\s+/).filter(Boolean).slice(0, 2).map(function (part) { return part.charAt(0); }).join('').toUpperCase() || 'SA';
}
function talentMatchScore(value) { return Number(value || 0).toFixed(1); }
function talentDateLabel(value) {
  if (!value) return 'Not recorded';
  var date = new Date(value + 'T00:00:00');
  return isNaN(date.getTime()) ? value : date.toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });
}
function talentMode(mode) {
  talentMatchState.mode = mode;
  var filter = document.getElementById('talentMatchStatus');
  filter.value = talentMatchState.membership[mode];
  filter.querySelector('[value="All"]').textContent = mode === 'fit' ? 'All profiles' : 'All members';
  document.getElementById('talentModeDescription').classList.toggle('hidden', mode !== 'fit');
  document.querySelectorAll('[data-talent-mode]').forEach(function (button) {
    var active = button.dataset.talentMode === mode;
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-selected', active ? 'true' : 'false');
  });
  renderTalentMatch();
}
function talentProfileHeader(p) {
  var membershipLabel = p.activeMember ? 'Active member' : (p.hasMembershipRecord ? 'Inactive member' : 'No membership record');
  return '<header class="talent-profile-header"><div class="talent-profile-identity"><span class="talent-avatar">' + escapeHtml(talentMatchInitials(p.name)) + '</span><div><h3>' + escapeHtml(p.name) + '</h3><p>' + escapeHtml(p.studentId || 'No student ID') + ' <span>&bull;</span> ' + escapeHtml(p.course || 'Course not recorded') + '</p></div></div>' +
    '<span class="talent-member-status ' + (p.activeMember ? 'is-active' : 'is-inactive') + '"><i data-lucide="' + (p.activeMember ? 'user-check' : 'user-round-minus') + '"></i>' + membershipLabel + '</span></header>';
}
function rpagMissingEvidence(profile) {
  return ((profile.memberStrength || {}).evidenceChecks || []).filter(function (check) {
    return check.state === 'missing';
  });
}
function talentMemberCard(p, performerIndex) {
  var strength = p.memberStrength || {};
  var facts = [p.troupe || 'Group not recorded', p.memberRole];
  if (p.activeSemesters != null) facts.push(p.activeSemesters + ' verified semester' + (p.activeSemesters === 1 ? '' : 's'));
  var membershipChecks = (strength.evidenceChecks || []).filter(function (check) {
    return check.key === 'membership_record' || check.key === 'semester_record';
  });
  var membershipVerified = p.activeMember && membershipChecks.length === 2 && membershipChecks.every(function (check) {
    return check.state === 'verified';
  });
  var missingEvidence = rpagMissingEvidence(p);
  var statusLabel = membershipVerified ? 'Membership verified' : (strength.classification || 'Needs verification');
  var statusTone = membershipVerified ? 'verified' : (strength.tone || 'verification');
  var evidenceSummary = '';
  if (membershipVerified) {
    if (missingEvidence.some(function (check) { return check.key === 'progress_review'; })) evidenceSummary = 'Progress review pending';
  } else if (missingEvidence.length) {
    evidenceSummary = missingEvidence.length + ' check' + (missingEvidence.length === 1 ? '' : 's') + ' pending';
  }

  return '<article class="talent-match-card rpag-member-card">' + talentProfileHeader(p) +
    '<section class="rpag-member-summary"><p class="rpag-member-facts">' + escapeHtml(facts.filter(Boolean).join(' · ')) + '</p>' +
    '<div class="rpag-classification-row"><span class="rpag-classification is-' + escapeHtml(statusTone) + '">' +
    (membershipVerified ? '<i data-lucide="badge-check" aria-hidden="true"></i>' : '') + escapeHtml(statusLabel) + '</span>' +
    (evidenceSummary ? '<span class="rpag-evidence-percent">' + evidenceSummary + '</span>' : '') + '</div></section>' +
    '<div class="rpag-card-actions"><button type="button" class="rpag-manage-trigger" data-profile-index="' + performerIndex + '" aria-haspopup="dialog"><i data-lucide="folder-open" aria-hidden="true"></i>Open member record</button><button type="button" class="rpag-fit-trigger" data-profile-index="' + performerIndex + '"><i data-lucide="sparkles" aria-hidden="true"></i>View talent fit</button></div></article>';
}
function talentFitCard(p, performerIndex) {
  var top = p.placement.length ? p.placement[0] : null;
  var alternatives = p.placement.slice(1);
  var alternativeHtml = alternatives.length ? '<button type="button" class="talent-alternatives-trigger" data-profile-index="' + performerIndex + '"><span class="talent-alternative-trigger-icon"><i data-lucide="layers-3"></i></span><span><strong>View alternative fits</strong><small>' + alternatives.length + ' cross-training match' + (alternatives.length === 1 ? '' : 'es') + '</small></span><b>' + alternatives.length + '</b><i data-lucide="arrow-up-right" class="talent-alternative-trigger-arrow"></i></button>' : '<div class="talent-single-discipline"><i data-lucide="circle-check"></i>Single recorded discipline</div>';
  var recommendationHtml = top ?
    '<section class="talent-primary-fit"><div class="talent-primary-heading"><div><span><i data-lucide="sparkle"></i>Recommended discipline</span><h3>' + escapeHtml(top.category) + '</h3><p>' + escapeHtml(top.proficiency) + ' proficiency &middot; ' + escapeHtml(top.role) + '</p></div><div class="talent-fit-score"><strong>' + talentMatchScore(top.score) + '</strong><span>of 4</span></div></div>' +
    '<div class="talent-score-track"><span style="width:' + Math.min(100, Math.max(0, Number(top.score || 0) / 4 * 100)) + '%"></span></div>' +
    '<div class="talent-fit-basis"><span><i data-lucide="bar-chart-3"></i>Based on recorded proficiency</span><small>OCA confirms final placement.</small></div>' +
    '<div class="talent-confidence ' + (top.requiresHumanReview ? 'needs-review' : 'is-clear') + '"><i data-lucide="' + (top.requiresHumanReview ? 'scan-search' : 'badge-check') + '"></i><div><strong>' + escapeHtml(top.rankingConfidence || 'Human review required') + '</strong><span>' + (top.requiresHumanReview ? 'Top proficiency levels are tied or close. Compare evidence before placement.' : 'The leading discipline has clearer separation from the alternatives.') + '</span></div>' + (p.placement.length > 1 ? '<b>Gap ' + talentMatchScore(top.scoreMargin) + '</b>' : '') + '</div></section>' :
    '<section class="talent-no-evidence"><i data-lucide="file-question"></i><div><strong>No recorded talents</strong><span>No recommendation can be generated until proficiency evidence is recorded.</span></div></section>';

  return '<article class="talent-match-card">' + talentProfileHeader(p) + recommendationHtml + alternativeHtml +
    (top ? '<footer class="talent-match-footer"><span><i data-lucide="scale"></i>Advisory only; OCA confirms placement</span><b>' + escapeHtml(top.rulesetVersion || 'Ruleset pending') + '</b></footer>' : '') + '</article>';
}
function renderTalentMatch() {
  var el = document.getElementById('talentMatchList');
  var activeCount = PERFORMERS.filter(function (p) { return p.activeMember; }).length;
  var establishedCount = PERFORMERS.filter(function (p) { return ['Core RPAG member', 'Established active member'].indexOf((p.memberStrength || {}).classification) !== -1; }).length;
  var verificationCount = PERFORMERS.filter(function (p) { return p.activeMember && (p.memberStrength || {}).classification === 'Needs membership verification'; }).length;
  var disciplineCount = PERFORMERS.reduce(function (total, p) { return total + p.placement.length; }, 0);
  document.getElementById('talentActiveCount').textContent = activeCount;
  document.getElementById('talentEstablishedCount').textContent = establishedCount;
  document.getElementById('talentVerificationCount').textContent = verificationCount;
  document.getElementById('talentDisciplineCount').textContent = disciplineCount;

  var query = talentMatchState.query.toLowerCase();
  var membership = talentMatchState.membership[talentMatchState.mode];
  var visibleProfiles = PERFORMERS.filter(function (p) {
    var fitsMode = talentMatchState.mode === 'members' ? p.hasMembershipRecord : p.placement.length > 0 || query !== '';
    var matchesMembership = membership === 'All' || (membership === 'Active' ? p.activeMember : p.hasMembershipRecord && !p.activeMember);
    var searchable = [p.name, p.studentId, p.course, p.troupe, p.memberRole, (p.memberStrength || {}).classification].concat(p.placement.map(function (fit) { return fit.category; })).join(' ').toLowerCase();
    return fitsMode && matchesMembership && (!query || searchable.indexOf(query) !== -1);
  });
  document.getElementById('talentMatchResultCount').textContent = visibleProfiles.length + ' profile' + (visibleProfiles.length === 1 ? '' : 's');

  if (!PERFORMERS.length || !visibleProfiles.length) {
    el.innerHTML = '<div class="talent-match-empty"><i data-lucide="' + (!PERFORMERS.length ? 'user-round-search' : 'search-x') + '"></i><strong>' + (!PERFORMERS.length ? 'No performer profiles yet' : 'No matching profiles') + '</strong><span>' + (!PERFORMERS.length ? 'Add real performer profiles before managing member development.' : 'Try a different search term or membership filter.') + '</span></div>';
  } else {
    el.innerHTML = visibleProfiles.map(function (profile) {
      var index = PERFORMERS.indexOf(profile);
      return talentMatchState.mode === 'members' ? talentMemberCard(profile, index) : talentFitCard(profile, index);
    }).join('');
  }
  lucide.createIcons();
}
document.querySelectorAll('[data-talent-mode]').forEach(function (button) { button.addEventListener('click', function () { talentMode(button.dataset.talentMode); }); });
document.getElementById('talentMatchSearch').addEventListener('input', function () { talentMatchState.query = this.value.trim(); renderTalentMatch(); });
document.getElementById('talentMatchStatus').addEventListener('change', function () { talentMatchState.membership[talentMatchState.mode] = this.value; renderTalentMatch(); });
renderTalentMatch();

var talentAlternativesModal = document.getElementById('talentAlternativesModal');
var talentAlternativesClose = document.getElementById('talentAlternativesClose');
var talentAlternativesOpener = null;
function openTalentAlternatives(profileIndex, opener) {
  var performer = PERFORMERS[profileIndex];
  if (!performer || performer.placement.length < 2) return;
  var primary = performer.placement[0];
  var alternatives = performer.placement.slice(1);
  talentAlternativesOpener = opener || null;
  document.getElementById('talentModalAvatar').textContent = talentMatchInitials(performer.name);
  document.getElementById('talentAlternativesTitle').textContent = performer.name;
  document.getElementById('talentModalMeta').textContent = (performer.studentId || 'No student ID') + ' · ' + (performer.course || 'Course not recorded');
  document.getElementById('talentModalPrimary').textContent = primary.category;
  document.getElementById('talentModalPrimaryScore').textContent = talentMatchScore(primary.score);
  document.getElementById('talentModalAlternativeCount').textContent = alternatives.length + ' match' + (alternatives.length === 1 ? '' : 'es');
  document.getElementById('talentModalAlternativeList').innerHTML = alternatives.map(function (placement) {
    var components = placement.scoreComponents || {};
    return '<article class="talent-modal-alternative"><span class="talent-modal-rank">#' + placement.rank + '</span><div class="talent-modal-alternative-copy"><h4>' + escapeHtml(placement.category) + '</h4><p>' + escapeHtml(placement.proficiency) + ' proficiency &middot; Secondary / cross-training fit</p><div><span>Recorded proficiency <b>' + talentMatchScore(components.proficiency) + ' / 4</b></span><span>Member strength assessed separately</span></div></div><strong class="talent-modal-score">' + talentMatchScore(placement.score) + '<small>Fit</small></strong></article>';
  }).join('');
  talentAlternativesModal.classList.remove('hidden');
  talentAlternativesModal.setAttribute('aria-hidden', 'false');
  document.body.classList.add('talent-modal-open');
  lucide.createIcons();
  talentAlternativesClose.focus();
}
function closeTalentAlternatives() {
  if (talentAlternativesModal.classList.contains('hidden')) return;
  talentAlternativesModal.classList.add('hidden');
  talentAlternativesModal.setAttribute('aria-hidden', 'true');
  document.body.classList.remove('talent-modal-open');
  if (talentAlternativesOpener && document.contains(talentAlternativesOpener)) talentAlternativesOpener.focus();
  talentAlternativesOpener = null;
}
document.getElementById('talentMatchList').addEventListener('click', function (event) {
  var trigger = event.target.closest('.talent-alternatives-trigger');
  if (trigger) { openTalentAlternatives(parseInt(trigger.dataset.profileIndex, 10), trigger); return; }
  var manageTrigger = event.target.closest('.rpag-manage-trigger');
  if (manageTrigger) { openRpagMemberModal(parseInt(manageTrigger.dataset.profileIndex, 10), manageTrigger); return; }
  var fitTrigger = event.target.closest('.rpag-fit-trigger');
  if (fitTrigger) {
    var profile = PERFORMERS[Number(fitTrigger.dataset.profileIndex)];
    talentMatchState.query = profile.studentId || profile.name;
    talentMatchState.membership.fit = 'All';
    document.getElementById('talentMatchSearch').value = talentMatchState.query;
    talentMode('fit');
    document.getElementById('talentFitMode').focus();
  }
});
talentAlternativesModal.querySelectorAll('[data-talent-modal-close]').forEach(function (button) { button.addEventListener('click', closeTalentAlternatives); });
talentAlternativesClose.addEventListener('click', closeTalentAlternatives);
document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !talentAlternativesModal.classList.contains('hidden')) closeTalentAlternatives(); });

var rpagMemberModal = document.getElementById('rpagMemberModal');
var rpagMemberClose = document.getElementById('rpagMemberClose');
var rpagMemberIndex = null;
var rpagMemberOpener = null;
function rpagSwitchTab(tab) {
  document.querySelectorAll('[data-rpag-tab]').forEach(function (button) {
    var active = button.dataset.rpagTab === tab;
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-selected', active ? 'true' : 'false');
  });
  document.querySelectorAll('[data-rpag-panel]').forEach(function (panel) { panel.classList.toggle('hidden', panel.dataset.rpagPanel !== tab); });
}
function rpagHistoryEmpty(icon, title, copy) {
  return '<div class="rpag-history-empty"><i data-lucide="' + icon + '"></i><strong>' + title + '</strong><span>' + copy + '</span></div>';
}
function renderRpagMemberHistory(profile) {
  var participation = profile.participation || [];
  var reviews = profile.reviews || [];
  document.getElementById('rpagParticipationHistoryCount').textContent = participation.length;
  document.getElementById('rpagParticipationHistory').innerHTML = participation.length ? participation.map(function (record) {
    var tone = record.verificationStatus === 'Verified' ? 'is-verified' : (record.verificationStatus === 'Rejected' ? 'is-rejected' : 'is-pending');
    return '<article class="rpag-history-record"><div class="rpag-history-record-top"><span class="' + tone + '"><i data-lucide="' + (record.verificationStatus === 'Verified' ? 'badge-check' : 'clock-3') + '"></i>' + escapeHtml(record.verificationStatus) + '</span><time>' + escapeHtml(talentDateLabel(record.activityDate)) + '</time></div><h5>' + escapeHtml(record.title) + '</h5><p>' + escapeHtml(record.activityType) + (record.performerRole ? ' &middot; ' + escapeHtml(record.performerRole) : '') + '</p><small><i data-lucide="paperclip"></i>' + escapeHtml(record.evidenceReference || record.source || 'Reference not recorded') + '</small><b>' + escapeHtml(record.source || 'RPAG participation ledger') + '</b></article>';
  }).join('') : rpagHistoryEmpty('calendar-x-2', 'No optional activity history', 'Add an activity only when it supports a specific benefit or application.');
  document.getElementById('rpagReviewHistoryCount').textContent = reviews.length;
  document.getElementById('rpagReviewHistory').innerHTML = reviews.length ? reviews.map(function (review) {
    return '<article class="rpag-history-record is-review"><div class="rpag-history-record-top"><span><i data-lucide="notebook-pen"></i>Progress review</span><time>' + escapeHtml(talentDateLabel(review.reviewDate)) + '</time></div><h5>' + escapeHtml(review.progressSummary) + '</h5><p><strong>Development:</strong> ' + escapeHtml(review.developmentNeeds) + '</p><p><strong>Action:</strong> ' + escapeHtml(review.actionPlan) + '</p>' + (review.nextReviewAt ? '<small><i data-lucide="calendar-clock"></i>Next review ' + escapeHtml(talentDateLabel(review.nextReviewAt)) + '</small>' : '') + '</article>';
  }).join('') : rpagHistoryEmpty('notebook-tabs', 'No progress review yet', 'Document observed progress, development needs, and a specific next action.');
}
function openRpagMemberModal(profileIndex, opener) {
  var profile = PERFORMERS[profileIndex];
  if (!profile) return;
  rpagMemberIndex = profileIndex;
  rpagMemberOpener = opener || null;
  document.getElementById('rpagMemberAvatar').textContent = talentMatchInitials(profile.name);
  document.getElementById('rpagMemberTitle').textContent = profile.name;
  document.getElementById('rpagMemberMeta').textContent = (profile.studentId || 'No student ID') + ' · ' + (profile.troupe || 'RPAG group not recorded');
  var strength = profile.memberStrength || {};
  document.getElementById('rpagDevelopmentStatus').textContent = strength.classification || 'Development review';
  var missingEvidence = rpagMissingEvidence(profile).map(function (check) { return check.label; });
  document.getElementById('rpagMemberNextAction').textContent = strength.recommendedAction || 'Verify the current member record.';
  var evidenceNote = document.getElementById('rpagMemberEvidenceNote');
  evidenceNote.hidden = missingEvidence.length === 0;
  evidenceNote.textContent = missingEvidence.join(' · ');
  document.getElementById('rpagLegacyTenure').textContent = profile.yearsActive == null ? 'Legacy tenure: not recorded' : 'Legacy tenure: ' + profile.yearsActive + ' year' + (profile.yearsActive === 1 ? '' : 's') + ' (context only)';
  document.getElementById('rpagActiveMember').checked = !!profile.activeMember;
  document.getElementById('rpagStandingStatus').value = profile.standingStatus || (profile.activeMember ? 'Needs Verification' : 'Inactive');
  document.getElementById('rpagMembershipStartedAt').value = profile.membershipStartedAt || '';
  document.getElementById('rpagActiveSemesters').value = profile.activeSemesters == null ? '' : profile.activeSemesters;
  document.getElementById('rpagMemberRole').value = profile.memberRole || '';
  document.getElementById('rpagMembershipVerifiedAt').value = profile.membershipVerifiedAt || '';
  document.getElementById('rpagCertificateReference').value = profile.certificateReference || '';
  document.getElementById('rpagDevelopmentGoal').value = profile.developmentGoal || '';
  document.getElementById('rpagNextReviewAt').value = profile.nextReviewAt || '';
  document.getElementById('rpagActivityDate').value = '';
  document.getElementById('rpagReviewDate').value = '';
  document.getElementById('rpagReviewNextAt').value = profile.nextReviewAt || '';
  renderRpagMemberHistory(profile);
  rpagSwitchTab('membership');
  rpagMemberModal.classList.remove('hidden');
  rpagMemberModal.setAttribute('aria-hidden', 'false');
  document.body.classList.add('rpag-modal-open');
  lucide.createIcons();
  rpagMemberClose.focus();
}
function closeRpagMemberModal() {
  if (rpagMemberModal.classList.contains('hidden')) return;
  rpagMemberModal.classList.add('hidden');
  rpagMemberModal.setAttribute('aria-hidden', 'true');
  document.body.classList.remove('rpag-modal-open');
  if (rpagMemberOpener && document.contains(rpagMemberOpener)) rpagMemberOpener.focus();
  rpagMemberIndex = null;
  rpagMemberOpener = null;
}
function rpagResponseError(data) {
  if (data && data.error) return data.error;
  if (data && data.errors) {
    var first = Object.keys(data.errors)[0];
    if (first && data.errors[first] && data.errors[first][0]) return data.errors[first][0];
  }
  return (data && data.message) || 'The RPAG record could not be saved.';
}
async function rpagPost(path, payload, button, feedback) {
  var original = button.innerHTML;
  var redirecting = false;
  button.disabled = true;
  button.innerHTML = '<i data-lucide="loader-circle"></i>Saving…';
  lucide.createIcons();
  function report(message, state) {
    if (feedback) {
      feedback.textContent = message;
      feedback.dataset.state = state;
      feedback.hidden = false;
    } else {
      showToast(message, state);
    }
  }
  try {
    var response = await fetch(APP_URL + path, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN }, body: JSON.stringify(Object.assign({ csrf_token: CSRF_TOKEN }, payload)) });
    var data = await response.json();
    if (!response.ok) { report(rpagResponseError(data), 'error'); return; }
    report(data.message || 'RPAG record saved.', 'success');
    var profileId = data.profile_id || payload.profile_id;
    var destination = APP_URL + '/admin/dashboard?section=talent' + (profileId ? '&rpag_member=' + encodeURIComponent(profileId) : '');
    redirecting = true;
    setTimeout(function () { window.location.href = destination; }, 550);
    return true;
  } catch (error) {
    report('The RPAG record could not be saved. Check the server connection.', 'error');
  } finally {
    if (!redirecting) {
      button.disabled = false;
      button.innerHTML = original;
      lucide.createIcons();
    }
  }
}
var rpagAddDialog = document.getElementById('rpagAddMemberDialog');
var rpagAddForm = document.getElementById('rpagAddMemberForm');
var rpagAddNumber = rpagAddForm.elements.student_number;
var rpagStudentSearch = document.getElementById('rpagStudentSearch');
var rpagStudentMatches = document.getElementById('rpagStudentMatches');
var rpagStudentOptions = document.getElementById('rpagStudentOptions');
var rpagStudentEmpty = document.getElementById('rpagStudentEmpty');
var rpagStudentSearchStatus = document.getElementById('rpagStudentSearchStatus');
var rpagExistingMembership = document.getElementById('rpagExistingMembership');
var rpagExistingFields = rpagExistingMembership.querySelector('fieldset');
var rpagAddSave = rpagAddForm.querySelector('button[type="submit"]');
var rpagAddFeedback = document.getElementById('rpagAddFeedback');
var rpagRecommendation = document.getElementById('rpagAddRecommendation');
var rpagLookupRequest = null;
var rpagStudentSearchRequest = null;
var rpagStudentSearchTimer;
var rpagStudentChoices = [];
var rpagStudentChoiceIndex = -1;
var rpagAddSaving = false;

function showRpagRecommendation(data) {
  rpagRecommendation.dataset.state = data.status || '';
  var student = document.getElementById('rpagRecommendationStudent');
  student.textContent = data.student_name || '';
  student.hidden = !data.student_name;
  var heading = document.getElementById('rpagRecommendationHeading');
  heading.textContent = data.heading || '';
  heading.hidden = !data.heading;
  document.getElementById('rpagRecommendationDescription').textContent = data.description;
  var evidence = document.getElementById('rpagRecommendationEvidence');
  evidence.replaceChildren();
  (data.evidence || []).forEach(function (reason) {
    var item = document.createElement('li');
    item.textContent = reason;
    evidence.append(item);
  });
  evidence.hidden = !evidence.childElementCount;
  var action = document.getElementById('rpagRecommendationAction');
  action.hidden = !data.action;
  if (data.action) {
    action.href = data.action.url;
    action.textContent = data.action.label;
    if (data.action.onboarding_id) action.dataset.rpagOnboarding = data.action.onboarding_id;
    else delete action.dataset.rpagOnboarding;
  } else {
    action.removeAttribute('href');
    action.textContent = '';
    delete action.dataset.rpagOnboarding;
  }
}

function resetRpagRecommendation() {
  if (rpagLookupRequest) rpagLookupRequest.abort();
  rpagLookupRequest = null;
  rpagAddNumber.value = '';
  rpagExistingMembership.open = false;
  rpagExistingMembership.hidden = true;
  rpagExistingFields.querySelectorAll('input').forEach(function (input) { input.value = ''; });
  updateRpagExistingMembership();
  rpagAddFeedback.hidden = true;
  showRpagRecommendation({ description: 'Choose a matching student to check their audition and membership records.' });
}

function updateRpagExistingMembership() {
  var showFields = !rpagExistingMembership.hidden && rpagExistingMembership.open;
  rpagExistingFields.disabled = !showFields;
  rpagAddSave.hidden = !showFields;
  rpagAddSave.disabled = !showFields || rpagAddSaving;
}

function closeRpagStudentMatches() {
  clearTimeout(rpagStudentSearchTimer);
  if (rpagStudentSearchRequest) rpagStudentSearchRequest.abort();
  rpagStudentSearchRequest = null;
  rpagStudentChoices = [];
  rpagStudentChoiceIndex = -1;
  rpagStudentOptions.replaceChildren();
  rpagStudentMatches.hidden = true;
  rpagStudentSearch.setAttribute('aria-expanded', 'false');
  rpagStudentSearch.removeAttribute('aria-activedescendant');
  rpagStudentSearchStatus.textContent = '';
}

function showRpagStudentMatches(students, emptyMessage) {
  rpagStudentChoices = students;
  rpagStudentChoiceIndex = -1;
  rpagStudentOptions.replaceChildren();
  students.forEach(function (student, index) {
    var row = document.createElement('li');
    row.dataset.studentChoice = index;
    row.id = 'rpag-student-choice-' + index;
    row.setAttribute('role', 'option');
    row.setAttribute('aria-selected', 'false');
    var name = document.createElement('strong');
    name.textContent = student.name;
    var number = document.createElement('span');
    number.textContent = student.student_number;
    row.append(name, number);
    rpagStudentOptions.append(row);
  });
  rpagStudentEmpty.hidden = students.length > 0;
  rpagStudentEmpty.textContent = emptyMessage;
  rpagStudentMatches.hidden = false;
  rpagStudentSearch.setAttribute('aria-expanded', 'true');
  rpagStudentSearch.removeAttribute('aria-activedescendant');
  rpagStudentSearchStatus.textContent = students.length ? students.length + ' matching students.' : emptyMessage;
}

function selectRpagStudent(student) {
  if (!student) return;
  closeRpagStudentMatches();
  resetRpagRecommendation();
  rpagStudentSearch.value = student.student_number;
  rpagAddNumber.value = student.student_number;
  checkRpagStudent();
}

async function searchRpagStudents(selectExact) {
  var query = rpagStudentSearch.value.trim();
  closeRpagStudentMatches();
  if (query.length < 2 || rpagAddNumber.value || rpagAddSaving) return;
  var request = new AbortController();
  rpagStudentSearchRequest = request;
  try {
    var response = await fetch(@json(route('admin.rpag-members.student-search')), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      body: JSON.stringify({ query: query }),
      signal: request.signal,
    });
    if (!response.ok) throw new Error();
    var data = await response.json();
    if (rpagStudentSearchRequest !== request) return;
    var exact = data.students.find(function (student) { return student.student_number.toLowerCase() === query.toLowerCase(); });
    if (selectExact && (exact || data.students.length === 1)) {
      selectRpagStudent(exact || data.students[0]);
      return;
    }
    showRpagStudentMatches(data.students, 'No matching students.');
  } catch (error) {
    if (rpagStudentSearchRequest === request) showRpagStudentMatches([], 'Could not search students. Try again.');
  } finally {
    if (rpagStudentSearchRequest === request) rpagStudentSearchRequest = null;
  }
}

async function checkRpagStudent() {
  if (rpagAddSaving || rpagLookupRequest || !rpagAddNumber.value) return;
  rpagLookupRequest = new AbortController();
  var lookup = rpagLookupRequest;
  showRpagRecommendation({ description: 'Checking student records…' });
  try {
    var response = await fetch(@json(route('admin.rpag-members.recommendation')), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      body: JSON.stringify({ student_number: rpagAddNumber.value.trim() }),
      signal: lookup.signal,
    });
    var data = await response.json();
    if (rpagLookupRequest !== lookup) return;
    showRpagRecommendation(response.ok ? data : { status: 'error', description: rpagResponseError(data) });
    rpagExistingMembership.hidden = !response.ok || !['fit', 'needs-evidence'].includes(data.status);
    updateRpagExistingMembership();
  } catch (error) {
    if (rpagLookupRequest === lookup) {
      showRpagRecommendation({ status: 'error', description: 'Could not check the records. Try again.' });
    }
  } finally {
    if (rpagLookupRequest === lookup) {
      rpagLookupRequest = null;
    }
  }
}

document.getElementById('openRpagAddMember').addEventListener('click', function () { rpagAddDialog.showModal(); });
rpagAddDialog.querySelectorAll('[data-rpag-add-close]').forEach(function (button) {
  button.addEventListener('click', function () { if (!rpagAddSaving) rpagAddDialog.close(); });
});
rpagAddDialog.addEventListener('cancel', function (event) {
  if (rpagAddSaving) event.preventDefault();
});
rpagAddDialog.addEventListener('close', function () {
  rpagAddForm.reset();
  closeRpagStudentMatches();
  resetRpagRecommendation();
});
rpagStudentSearch.addEventListener('input', function () {
  resetRpagRecommendation();
  closeRpagStudentMatches();
  rpagStudentSearchTimer = setTimeout(function () { searchRpagStudents(false); }, 200);
});
rpagStudentSearch.addEventListener('blur', closeRpagStudentMatches);
rpagStudentOptions.addEventListener('mousedown', function (event) { event.preventDefault(); });
rpagStudentOptions.addEventListener('click', function (event) {
  var option = event.target.closest('[data-student-choice]');
  if (option) selectRpagStudent(rpagStudentChoices[Number(option.dataset.studentChoice)]);
});
rpagStudentSearch.addEventListener('keydown', function (event) {
  if (event.key === 'Escape' && !rpagStudentMatches.hidden) {
    event.preventDefault();
    closeRpagStudentMatches();
  } else if (event.key === 'Enter') {
    event.preventDefault();
    if (rpagStudentChoiceIndex >= 0) selectRpagStudent(rpagStudentChoices[rpagStudentChoiceIndex]);
    else if (rpagStudentChoices.length === 1) selectRpagStudent(rpagStudentChoices[0]);
    else if (rpagAddNumber.value) checkRpagStudent();
    else searchRpagStudents(true);
  } else if (rpagStudentChoices.length && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
    event.preventDefault();
    var step = event.key === 'ArrowDown' ? 1 : -1;
    var last = rpagStudentChoices.length - 1;
    rpagStudentChoiceIndex = rpagStudentChoiceIndex < 0 && step < 0 ? last : Math.max(0, Math.min(last, rpagStudentChoiceIndex + step));
    Array.from(rpagStudentOptions.children).forEach(function (row, index) {
      row.setAttribute('aria-selected', String(index === rpagStudentChoiceIndex));
    });
    var active = rpagStudentOptions.children[rpagStudentChoiceIndex];
    rpagStudentSearch.setAttribute('aria-activedescendant', active.id);
    active.scrollIntoView({ block: 'nearest' });
  }
});
rpagExistingMembership.addEventListener('toggle', updateRpagExistingMembership);
rpagAddForm.addEventListener('submit', async function (event) {
  event.preventDefault();
  if (rpagAddSave.disabled || !rpagAddNumber.value) return;
  rpagAddSaving = true;
  rpagStudentSearch.readOnly = true;
  rpagAddFeedback.hidden = true;
  if (!await rpagPost(this.getAttribute('action'), Object.fromEntries(new FormData(this)), rpagAddSave, rpagAddFeedback)) {
    rpagAddSaving = false;
    rpagStudentSearch.readOnly = false;
    updateRpagExistingMembership();
  }
});

var rpagOnboardingDialog = document.getElementById('rpagOnboardingDialog');
var rpagOnboardingRequest = null;

function syncRpagOnboardingFields() {
  var form = rpagOnboardingDialog.querySelector('[data-rpag-onboarding-form]');
  if (!form) return;
  var fields = Array.from(form.querySelectorAll('input[required]'));
  var filled = fields.filter(function (field) { return field.value.trim() !== ''; }).length;
  form.querySelector('[data-onboarding-progress]').textContent = filled + ' of ' + fields.length + ' fields recorded.';
  var orientation = form.elements.orientation_date.value;
  var accepted = form.dataset.acceptedOn;
  form.elements.certificate_issued_on.min = orientation && orientation > accepted ? orientation : accepted;
}

function rpagOnboardingMessage(message) {
  rpagOnboardingDialog.innerHTML = '<header class="rpag-add-dialog-header"><h3 id="rpagOnboardingDialogTitle">RPAG onboarding</h3>' +
    '<button type="button" class="rpag-add-secondary" data-rpag-onboarding-close>Close</button></header>' +
    '<div class="rpag-add-dialog-body"><p role="status"></p></div>';
  rpagOnboardingDialog.querySelector('[role="status"]').textContent = message;
}

document.addEventListener('click', async function (event) {
  var link = event.target.closest('a[data-rpag-onboarding]');
  if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
  event.preventDefault();
  if (rpagAddSaving || rpagOnboardingDialog.open) return;
  if (rpagAddDialog.open) rpagAddDialog.close();
  rpagOnboardingMessage('Loading the onboarding record…');
  rpagOnboardingDialog.showModal();
  var request = new AbortController();
  rpagOnboardingRequest = request;
  try {
    var route = @json(route('admin.rpag-members.onboarding.show', ['applicationId' => '__id__']));
    var response = await fetch(route.replace('__id__', link.dataset.rpagOnboarding), { signal: request.signal });
    if (!response.ok || response.redirected) throw new Error();
    var form = await response.text();
    if (rpagOnboardingRequest !== request) return;
    rpagOnboardingDialog.innerHTML = form;
    syncRpagOnboardingFields();
    rpagOnboardingDialog.querySelector('[data-rpag-onboarding-close]').focus();
    lucide.createIcons();
  } catch (error) {
    if (rpagOnboardingRequest === request) rpagOnboardingMessage('Could not open the onboarding record. Close this dialog and try again.');
  } finally {
    if (rpagOnboardingRequest === request) rpagOnboardingRequest = null;
  }
});
rpagOnboardingDialog.addEventListener('click', function (event) {
  if (event.target.closest('[data-rpag-onboarding-close]')) rpagOnboardingDialog.close();
});
rpagOnboardingDialog.addEventListener('close', function () {
  if (rpagOnboardingRequest) rpagOnboardingRequest.abort();
  rpagOnboardingRequest = null;
});
rpagOnboardingDialog.addEventListener('input', syncRpagOnboardingFields);
if (rpagOnboardingDialog.querySelector('[data-onboarding-record]')) {
  syncRpagOnboardingFields();
  rpagOnboardingDialog.showModal();
  rpagOnboardingDialog.querySelector('[aria-invalid="true"]')?.focus();
}

document.querySelectorAll('[data-rpag-tab]').forEach(function (button) { button.addEventListener('click', function () { rpagSwitchTab(button.dataset.rpagTab); }); });
rpagMemberModal.querySelectorAll('[data-rpag-modal-close]').forEach(function (element) { element.addEventListener('click', closeRpagMemberModal); });
rpagMemberClose.addEventListener('click', closeRpagMemberModal);
document.getElementById('rpagActiveMember').addEventListener('change', function () { if (!this.checked) document.getElementById('rpagStandingStatus').value = 'Inactive'; else if (document.getElementById('rpagStandingStatus').value === 'Inactive') document.getElementById('rpagStandingStatus').value = 'Needs Verification'; });
document.getElementById('rpagMembershipForm').addEventListener('submit', function (event) {
  event.preventDefault();
  var profile = PERFORMERS[rpagMemberIndex];
  if (!profile) return;
  rpagPost('/admin/rpag-members/profile', {
    profile_id: profile.profileId,
    active_member: document.getElementById('rpagActiveMember').checked,
    membership_started_at: document.getElementById('rpagMembershipStartedAt').value || null,
    active_semesters: document.getElementById('rpagActiveSemesters').value === '' ? null : Number(document.getElementById('rpagActiveSemesters').value),
    membership_certificate_reference: document.getElementById('rpagCertificateReference').value.trim() || null,
    membership_verified_at: document.getElementById('rpagMembershipVerifiedAt').value || null,
    member_role: document.getElementById('rpagMemberRole').value.trim() || null,
    standing_status: document.getElementById('rpagStandingStatus').value,
    development_goal: document.getElementById('rpagDevelopmentGoal').value.trim() || null,
    next_review_at: document.getElementById('rpagNextReviewAt').value || null
  }, this.querySelector('button[type="submit"]'));
});
document.getElementById('rpagParticipationForm').addEventListener('submit', function (event) {
  event.preventDefault();
  var profile = PERFORMERS[rpagMemberIndex];
  if (!profile) return;
  rpagPost('/admin/rpag-members/participation', {
    profile_id: profile.profileId,
    activity_type: document.getElementById('rpagActivityType').value,
    title: document.getElementById('rpagActivityTitle').value.trim(),
    activity_date: document.getElementById('rpagActivityDate').value,
    hours: document.getElementById('rpagActivityHours').value === '' ? null : Number(document.getElementById('rpagActivityHours').value),
    performer_role: document.getElementById('rpagActivityRole').value.trim() || null,
    evidence_reference: document.getElementById('rpagActivityEvidence').value.trim(),
    verification_status: document.getElementById('rpagActivityVerification').value,
    notes: document.getElementById('rpagActivityNotes').value.trim() || null
  }, this.querySelector('button[type="submit"]'));
});
document.getElementById('rpagReviewForm').addEventListener('submit', function (event) {
  event.preventDefault();
  var profile = PERFORMERS[rpagMemberIndex];
  if (!profile) return;
  rpagPost('/admin/rpag-members/reviews', {
    profile_id: profile.profileId,
    review_date: document.getElementById('rpagReviewDate').value,
    progress_summary: document.getElementById('rpagReviewSummary').value.trim(),
    strengths: document.getElementById('rpagReviewStrengths').value.trim() || null,
    development_needs: document.getElementById('rpagReviewNeeds').value.trim(),
    action_plan: document.getElementById('rpagReviewPlan').value.trim(),
    next_review_at: document.getElementById('rpagReviewNextAt').value || null
  }, this.querySelector('button[type="submit"]'));
});
document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !rpagMemberModal.classList.contains('hidden')) closeRpagMemberModal(); });

// ---------- Compliance (BatStateU-WI-OCA-09) ----------
var COMPLIANCE_FILTER = 'all';

var COMPLIANCE_CLOSED_STATUSES = ['Invalid - Closed', 'Written Warning Issued', 'Decision Communicated', 'Resolved'];


function complianceInitials(name) {
  return String(name || '?').trim().split(/\s+/).slice(0, 2).map(function (part) { return part.charAt(0); }).join('').toUpperCase() || '?';
}
function complianceIsClosed(status) { return COMPLIANCE_CLOSED_STATUSES.indexOf(status) !== -1; }
function complianceGroup(c) {
  if (c.status === 'Submitted') return 'oca';
  if (complianceIsClosed(c.status)) return 'closed';
  return 'decision';
}
function complianceStatusTone(status) {
  if (status === 'Submitted') return 'is-new';
  if (status === 'OCA Review') return 'is-oca';
  if (complianceIsClosed(status)) return 'is-closed';
  return 'is-dean';
}
function complianceStage(status) {
  if (status === 'Submitted') return 0;
  if (!complianceIsClosed(status)) return 1;
  return 2;
}
function complianceMatchesFilter(c) {
  var query = document.getElementById('complianceSearch').value.toLocaleLowerCase().trim();
  var searchable = [c.id, c.facultyName, c.complainantName, c.college, c.rpagGroup, c.status, c.escalationLevel].join(' ').toLocaleLowerCase();
  return (!query || searchable.indexOf(query) !== -1) && (COMPLIANCE_FILTER === 'all' || complianceGroup(c) === COMPLIANCE_FILTER);
}
function complianceWorkflowHtml(status) {
  var activeStage = complianceStage(status);
  var steps = [['inbox', 'Received'], ['clipboard-check', 'OCA review'], ['badge-check', 'Outcome']];
  return '<div class="compliance-workflow-track" aria-label="Case workflow">' + steps.map(function (step, index) {
    var state = index < activeStage ? 'is-complete' : (index === activeStage ? 'is-current' : '');
    return '<div class="compliance-workflow-step ' + state + '"><span><i data-lucide="' + step[0] + '"></i></span><small>' + step[1] + '</small></div>';
  }).join('') + '</div>';
}
function complianceActionHtml(c) {
  if (c.status === 'Submitted') {
    return '<div class="compliance-action-panel is-oca"><div class="compliance-action-title"><span><i data-lucide="clipboard-pen-line"></i></span><div><strong>Complete OCA review</strong><small>Record the review, evidence check, and follow-up with the reporting party.</small></div></div><label for="oca-review-' + c.id + '">OCA review and follow-up notes</label><textarea id="oca-review-' + c.id + '" class="oca-review-notes" rows="3" placeholder="Summarize verification steps and relevant findings&hellip;">' + escapeHtml(c.ocaReviewNotes || '') + '</textarea><button type="button" class="complaint-workflow-btn" data-id="' + c.id + '" data-action="start_review"><i data-lucide="arrow-right"></i><span>Mark review complete</span></button></div>';
  }
  if (complianceIsClosed(c.status)) return c.finalDecision
    ? '<div class="compliance-incident"><span>Recorded outcome</span><p>' + escapeHtml(c.finalDecision) + '</p></div>' : '';
  return '<div class="compliance-action-panel is-oca"><div class="compliance-action-title"><span><i data-lucide="clipboard-check"></i></span><div><strong>Record OCA decision</strong><small>Choose an outcome and document the evidence or reason.</small></div></div>' +
    '<label for="outcome-' + c.id + '">Outcome</label><select id="outcome-' + c.id + '" class="compliance-outcome modern-input"><option value="">Choose an outcome</option><option value="Resolved">Resolved</option><option value="Invalid - Closed">Invalid complaint</option></select>' +
    '<label for="basis-' + c.id + '">Decision basis</label><textarea id="basis-' + c.id + '" class="compliance-decision-basis" rows="3"></textarea>' +
    '<button type="button" class="complaint-workflow-btn" data-id="' + c.id + '" data-action="decide"><i data-lucide="check"></i><span>Save OCA decision</span></button></div>';
}
function complianceEvidenceHtml(c) {
  var items = [];
  if (c.evidenceReference) items.push('<div><span><i data-lucide="paperclip"></i>Evidence reference</span><p>' + escapeHtml(c.evidenceReference) + '</p></div>');
  if (c.witnessStatements) items.push('<div><span><i data-lucide="messages-square"></i>Witness record</span><p>' + escapeHtml(c.witnessStatements) + '</p></div>');
  return items.length ? '<div class="compliance-evidence-grid">' + items.join('') + '</div>' : '<div class="compliance-no-evidence"><i data-lucide="info"></i><span>No evidence or witness reference was recorded at intake.</span></div>';
}
function updateComplianceSummary() {
  document.getElementById('complianceTotalCount').textContent = FACULTY_COMPLAINTS.length;
  document.getElementById('complianceOcaCount').textContent = FACULTY_COMPLAINTS.filter(function (c) { return complianceGroup(c) === 'oca'; }).length;
  document.getElementById('complianceDecisionCount').textContent = FACULTY_COMPLAINTS.filter(function (c) { return complianceGroup(c) === 'decision'; }).length;
  document.getElementById('complianceClosedCount').textContent = FACULTY_COMPLAINTS.filter(function (c) { return complianceGroup(c) === 'closed'; }).length;
}
function renderComplaints() {
  var list = document.getElementById('complaintsCaseList');
  var visible = FACULTY_COMPLAINTS.filter(complianceMatchesFilter);
  document.getElementById('complianceResultCount').textContent = visible.length + ' of ' + FACULTY_COMPLAINTS.length + ' case' + (FACULTY_COMPLAINTS.length === 1 ? '' : 's');
  updateComplianceSummary();
  if (!visible.length) {
    list.innerHTML = '<div class="compliance-empty"><span><i data-lucide="search-x"></i></span><strong>No matching complaint records</strong><p>Try another keyword or change the queue filter.</p></div>';
    lucide.createIcons();
    return;
  }
  list.innerHTML = visible.map(function (c) {
    var stage = complianceStage(c.status);
    return '<article id="compliance-case-' + c.id + '" class="compliance-case-card" data-complaint-card data-complaint-id="' + c.id + '">' +
      '<header class="compliance-case-header"><div class="compliance-person"><span class="compliance-avatar">' + escapeHtml(complianceInitials(c.facultyName)) + '</span><div><span class="compliance-case-id">Case #' + c.id + '</span><h4>' + escapeHtml(c.facultyName) + '</h4><p>' + escapeHtml(c.college || 'College not recorded') + '</p></div></div><div class="compliance-case-badges"><span class="compliance-status ' + complianceStatusTone(c.status) + '">' + escapeHtml(c.status) + '</span><span class="compliance-pattern ' + (c.escalationLevel === 'Repeated Violation' ? 'is-repeat' : '') + '"><i data-lucide="' + (c.escalationLevel === 'Repeated Violation' ? 'triangle-alert' : 'flag') + '"></i>' + escapeHtml(c.escalationLevel) + '</span></div></header>' +
      '<div class="compliance-case-body">' + complianceWorkflowHtml(c.status) +
        '<div class="compliance-case-facts"><div><span>Reporting party</span><strong>' + escapeHtml(c.complainantName || 'Legacy record - not captured') + '</strong></div><div><span>RPAG group</span><strong>' + escapeHtml(c.rpagGroup || 'Not specified') + '</strong></div><div><span>Filed</span><strong>' + escapeHtml(c.filedDate || 'Date unavailable') + '</strong></div><div><span>Workflow stage</span><strong>Step ' + (stage + 1) + ' of 3</strong></div></div>' +
        '<div class="compliance-incident"><span><i data-lucide="notebook-tabs"></i>Reported incident</span><p>' + escapeHtml(c.description || 'No incident description captured in this legacy record.') + '</p></div>' +
        complianceEvidenceHtml(c) +
        (c.ocaReviewNotes ? '<div class="compliance-incident"><span>OCA review notes</span><p>' + escapeHtml(c.ocaReviewNotes) + '</p></div>' : '') +
        complianceActionHtml(c) + '</div>' +
      '<footer class="compliance-case-footer"><span>WI-OCA-09</span></footer>' +
    '</article>';
  }).join('');
  lucide.createIcons();
}
document.getElementById('complianceSearch').addEventListener('input', renderComplaints);
document.getElementById('complianceFilters').addEventListener('click', function (event) {
  var button = event.target.closest('button[data-filter]');
  if (!button) return;
  COMPLIANCE_FILTER = button.dataset.filter;
  document.querySelectorAll('#complianceFilters button').forEach(function (item) {
    var active = item === button;
    item.classList.toggle('is-active', active);
    item.setAttribute('aria-pressed', active ? 'true' : 'false');
  });
  renderComplaints();
});
renderComplaints();

document.getElementById('logComplaintBtn').addEventListener('click', function () {
  var button = this;
  if (button.disabled) return;
  var name = document.getElementById('complaintFacultyInput').value.trim();
  var complainant = document.getElementById('complaintComplainantInput').value.trim();
  var college = document.getElementById('complaintCollegeInput').value.trim();
  var description = document.getElementById('complaintDescriptionInput').value.trim();
  if (!name || !complainant || !college || !description) { showToast('Complainant, faculty name, college, and description are required.', 'error'); return; }
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'log', faculty_name: name, complainant_name: complainant,
    college: college,
    rpag_group: document.getElementById('complaintGroupInput').value.trim(),
    description: description, evidence_reference: document.getElementById('complaintEvidenceInput').value.trim(),
    witness_statements: document.getElementById('complaintWitnessInput').value.trim(),
  };
  button.disabled = true;
  fetch(APP_URL + '/admin/faculty-complaints', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to log complaint.', 'error'); return; }
    var resultBox = document.getElementById('complaintResultBox');
    resultBox.classList.remove('hidden');
    resultBox.innerHTML = '<strong>' + res.data.escalation_level + '</strong><br>' + res.data.recommended_action;
    FACULTY_COMPLAINTS.unshift({
      id: res.data.complaint_id, facultyName: name, college: payload.college, rpagGroup: payload.rpag_group || null,
      complainantName: complainant, description: description, evidenceReference: payload.evidence_reference,
      witnessStatements: payload.witness_statements, escalationLevel: res.data.escalation_level, status: 'Submitted', filedDate: 'Just now',
    });
    renderComplaints();
    document.getElementById('complaintComplainantInput').value = '';
    document.getElementById('complaintFacultyInput').value = '';
    document.getElementById('complaintCollegeInput').value = '';
    document.getElementById('complaintGroupInput').value = '';
    document.getElementById('complaintDescriptionInput').value = '';
    document.getElementById('complaintEvidenceInput').value = '';
    document.getElementById('complaintWitnessInput').value = '';
    showToast('Complaint logged (' + res.data.escalation_level + ').', res.data.escalation_level === 'Repeated Violation' ? 'error' : 'info');
  }).catch(function () {
    showToast('Could not save the complaint. Check the case list before retrying.', 'error');
  }).finally(function () { button.disabled = false; });
});
document.getElementById('complaintsCaseList').addEventListener('click', function (e) {
  var button = e.target.closest('.complaint-workflow-btn');
  if (!button) return;
  var id = parseInt(button.dataset.id, 10), row = button.closest('[data-complaint-card]');
  var payload = { csrf_token: CSRF_TOKEN, action: button.dataset.action, complaint_id: id };
  if (button.dataset.action === 'start_review') payload.oca_review_notes = row.querySelector('.oca-review-notes').value.trim();
  if (button.dataset.action === 'decide') {
    payload.outcome = row.querySelector('.compliance-outcome').value;
    payload.decision_basis = row.querySelector('.compliance-decision-basis').value.trim();
    if (!payload.outcome || !payload.decision_basis) { showToast('Choose an outcome and enter the OCA decision basis.', 'error'); return; }
  }
  button.disabled = true;
  fetch(APP_URL + '/admin/faculty-complaints', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { button.disabled = false; showToast(res.data.error || 'Failed to advance workflow.', 'error'); return; }
    var c = FACULTY_COMPLAINTS.find(function (x) { return x.id === id; });
    if (c) {
      c.status = res.data.status;
      if (payload.action === 'start_review') c.ocaReviewNotes = payload.oca_review_notes;
      if (payload.action === 'decide') c.finalDecision = payload.decision_basis;
    }
    renderComplaints();
    showToast('Complaint advanced to ' + res.data.status + '.', 'success');
  }).catch(function () {
    button.disabled = false;
    showToast('Could not save the case update. Reload to check its status before retrying.', 'error');
  });
});

document.querySelectorAll('.view-app-close').forEach(function (b) { b.addEventListener('click', function () { var m = document.getElementById('viewAppModal'); m.classList.add('hidden'); m.classList.remove('flex'); }); });
document.getElementById('viewAppAssignEvaluatorBtn').addEventListener('click', function () {
  if (!currentViewCode || state.processingCode) return;
  var app = findApp(currentViewCode);
  var trainerId = Number(document.getElementById('viewAppEvaluatorSelect').value || 0);
  if (!app || !app.auditionCall || !trainerId) {
    showToast('Select an active trainer/evaluator first.', 'error');
    return;
  }
  var button = this;
  button.disabled = true;
  state.processingCode = currentViewCode;
  fetch(APP_URL + '/admin/audition-calls/evaluators', {
    method: 'POST',
    headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF_TOKEN},
    body: JSON.stringify({audition_call_id: app.auditionCall.id, trainer_id: trainerId}),
  }).then(function (response) {
    return response.json().then(function (data) { return {ok:response.ok,data:data}; });
  }).then(function (result) {
    if (!result.ok) throw new Error(result.data.error || 'Evaluator assignment could not be saved.');
    var exists = (app.auditionCall.assignedEvaluators || []).some(function (item) { return Number(item.trainerId) === Number(result.data.assignment.trainerId); });
    if (!exists) app.auditionCall.assignedEvaluators.push(result.data.assignment);
    (app.auditionCall.trainerOptions || []).forEach(function (item) {
      if (Number(item.id) === Number(result.data.assignment.trainerId)) item.assigned = true;
    });
    if (app.panelCompletion && app.panelCompletion.rule !== 'automatic_dance') {
      app.panelCompletion.assignedCount = app.auditionCall.assignedEvaluators.length;
      app.panelCompletion.requiredCount = app.auditionCall.completionRule === 'minimum_count'
        ? Number(app.auditionCall.minimumEvaluatorCount || 1)
        : app.panelCompletion.assignedCount;
      app.panelCompletion.missingCount = Math.max(0, app.panelCompletion.requiredCount - app.panelCompletion.completedCount);
      app.panelCompletion.complete = app.panelCompletion.assignedCount >= app.panelCompletion.requiredCount
        && app.panelCompletion.completedCount >= app.panelCompletion.requiredCount;
      app.panelCompletion.message = app.panelCompletion.complete
        ? 'Panel complete: ' + app.panelCompletion.completedCount + ' of ' + app.panelCompletion.requiredCount + ' required evaluations recorded.'
        : 'Waiting for ' + app.panelCompletion.missingCount + ' more assigned evaluator' + (app.panelCompletion.missingCount === 1 ? '' : 's') + ' to submit a result.';
    }
    openViewApp(app.code);
    showToast(result.data.advisory || (result.data.assignment.trainerName + ' was assigned as trainer/evaluator.'), result.data.advisory ? 'warning' : 'success');
  }).catch(function (error) {
    button.disabled = false;
    showToast(error.message || 'Evaluator assignment could not be saved.', 'error');
  }).finally(function () { state.processingCode = null; });
});
document.getElementById('viewAdvanceBtn').addEventListener('click', function () {
  if (!currentViewCode || state.processingCode) return;
  var code = currentViewCode;
  var app = findApp(code);
  if (app.typeCode === 'pathfit_exemption' || (app.stage !== 1 && app.typeCode !== 'audition_recruitment')) {
    var modal = document.getElementById('viewAppModal');
    modal.classList.add('hidden'); modal.classList.remove('flex');
    openRemarks(code, app.typeCode === 'pathfit_exemption' ? 'pathfit_qualify' : 'advance');
    return;
  }
  var button = this;
  button.disabled = true;
  state.processingCode = code;
  reviewAction(code, 'advance', '').then(function (res) {
    if (!res.ok) throw new Error(res.data.error || 'The application could not move to the next stage.');
    app.status = res.data.status;
    app.stage = res.data.stage;
    if (res.data.panelCompletion) app.panelCompletion = res.data.panelCompletion;
    renderApplications();
    openViewApp(code);
    var message = app.stage === 2
      ? 'OCA review started. The action was added to the audit history.'
      : 'Application moved to ' + (stagesFor(app.typeCode)[app.stage - 1] || 'the next stage') + '.';
    showToast(message, 'success');
  }).catch(function (error) {
    button.disabled = false;
    showToast(error.message || 'The application could not move to the next stage.', 'error');
  }).finally(function () { state.processingCode = null; });
});
document.getElementById('viewApproveBtn').addEventListener('click', function () { if (!currentViewCode) return; var m = document.getElementById('viewAppModal'); m.classList.add('hidden'); m.classList.remove('flex'); approveApp(currentViewCode); });
document.getElementById('viewRejectBtn').addEventListener('click', function () { if (!currentViewCode) return; var m = document.getElementById('viewAppModal'); m.classList.add('hidden'); m.classList.remove('flex'); rejectApp(currentViewCode); });
document.getElementById('viewCorrectionBtn').addEventListener('click', function () {
  if (!currentViewCode) return;
  var modal = document.getElementById('viewAppModal');
  modal.classList.add('hidden'); modal.classList.remove('flex');
  openRemarks(currentViewCode, findApp(currentViewCode).typeCode === 'pathfit_exemption' ? 'pathfit_request_evidence' : 'request_correction');
});
document.getElementById('viewPathfitTransmitBtn').addEventListener('click', function () {
  if (!currentViewCode) return;
  var modal = document.getElementById('viewAppModal');
  modal.classList.add('hidden'); modal.classList.remove('flex');
  openRemarks(currentViewCode, 'pathfit_transmit_grade');
});
document.getElementById('viewAddRemarkBtn').addEventListener('click', function () { var m = document.getElementById('viewAppModal'); m.classList.add('hidden'); m.classList.remove('flex'); openRemarks(currentViewCode); });
document.getElementById('viewAppAssistantBox').addEventListener('click', async function (event) {
  var button = event.target.closest('[data-assistant-action="screen"]');
  if (!button || !currentViewCode) return;
  var app = findApp(currentViewCode);
  var pendingDocuments = (app.docs || []).filter(function (doc) { return doc.screenable && !doc.screening; });
  if (!pendingDocuments.length) return;
  button.disabled = true;
  button.innerHTML = '<span class="screening-spinner"></span> Reviewing files';
  var completed = 0;
  try {
    for (var i = 0; i < pendingDocuments.length; i++) {
      var response = await fetch(APP_URL + '/admin/documents/screen', {
        method: 'POST',
        headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF_TOKEN},
        body: JSON.stringify({document_id: pendingDocuments[i].id}),
      });
      var data = await response.json();
      if (!response.ok) throw new Error(data.error || 'A document could not be screened.');
      pendingDocuments[i].screening = data.screening;
      completed++;
    }
    openViewApp(currentViewCode);
    showToast(completed + ' file(s) reviewed locally. OCA must still verify the source evidence.', 'success');
  } catch (error) {
    openViewApp(currentViewCode);
    showToast(error.message, 'error');
  }
});
document.getElementById('viewAppDocsList').addEventListener('click', async function (event) {
  var replaceButton = event.target.closest('[data-use-corrected-resume]');
  if (replaceButton) {
    var appCode = currentViewCode;
    var currentApp = findApp(appCode);
    var replacementId = Number(replaceButton.dataset.useCorrectedResume);
    var replacement = currentApp?.docs.find(function (doc) { return doc.id === replacementId; });
    if (!replacement) return;
    var url = @json(route('admin.documents.use-corrected-resume', ['documentId' => '__document__'], false));
    replaceButton.disabled = true;
    try {
      var replaceResponse = await fetch(url.replace('__document__', String(replacementId)), {
        method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      });
      var result = await replaceResponse.json();
      if (!replaceResponse.ok) throw new Error(result.message || 'The résumé could not be replaced.');
      replacement.type = result.type;
      replacement.screening = result.screening;
      currentApp.docs = currentApp.docs.filter(function (doc) { return !result.supersededIds.includes(doc.id); });
      if (currentApp.intelligence && result.resumeStatus) {
        currentApp.intelligence.resumeStatus = result.resumeStatus;
        currentApp.intelligence.resumeFindings = result.resumeFindings;
      }
      if (currentViewCode === appCode) openViewApp(appCode);
      showToast('The corrected résumé is now the active copy.', 'success');
    } catch (error) {
      replaceButton.disabled = false;
      showToast(error.message, 'error');
    }
    return;
  }
  var button = event.target.closest('.screen-document-btn[data-document-id]');
  if (!button) return;
  button.disabled = true; button.innerHTML = '<span class="screening-spinner"></span> Screening';
  try {
    var response = await fetch(APP_URL + '/admin/documents/screen', { method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF_TOKEN}, body:JSON.stringify({document_id:Number(button.dataset.documentId)}) });
    var data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Screening failed.');
    var app = findApp(currentViewCode), doc = app && app.docs.find(function (item) { return item.id === Number(button.dataset.documentId); });
    if (doc) doc.screening = data.screening;
    openViewApp(currentViewCode);
    showToast('Local screening completed. Human verification is still required.', 'success');
  } catch (error) { showToast(error.message, 'error'); button.disabled = false; button.innerHTML = '<i data-lucide="scan-search" class="w-3.5 h-3.5"></i> Retry'; lucide.createIcons(); }
});

// Wire dashboard's static "recent applications" view buttons (server-rendered, not in filteredApps loop)
document.querySelectorAll('.view-app-btn').forEach(function (b) { b.addEventListener('click', function () { openViewApp(b.dataset.app); }); });

// ---------- Remarks modal ----------
var remarksModal = document.getElementById('remarksModal');
var currentRemarksCode = null;
var currentRemarksAction = 'remark';
function openRemarks(code, action) {
  var app = findApp(code);
  if (!app) return;
  currentRemarksCode = code;
  currentRemarksAction = action || 'remark';
  var configs = {
    advance: {
      title: 'Record OCA Stage Transition',
      placeholder: 'Record the review completed, evidence checked, or official reference for this transition...',
      save: 'Move to Next Stage',
    },
    approve: {
      title: 'Record OCA Approval',
      placeholder: 'Record the final decision basis and official approval reference...',
      save: 'Approve Application',
    },
    reject: {
      title: 'Record OCA Rejection',
      placeholder: 'Record the reason for rejection and the evidence reviewed...',
      save: 'Reject Application',
    },
    request_correction: {
      title: 'Request Application Corrections',
      placeholder: 'Specify exactly what the Student Artist must correct or upload...',
      save: 'Request Corrections',
    },
    pathfit_qualify: {
      title: 'Record Initial PATHFit Qualification',
      placeholder: 'Record the evidence reviewed and the basis for initial qualification...',
      save: 'Confirm Initial Qualification',
    },
    pathfit_request_evidence: {
      title: 'Request Additional PATHFit Evidence',
      placeholder: 'Describe the final evidence the student needs to submit...',
      save: 'Send Evidence Request',
    },
    pathfit_transmit_grade: {
      title: 'Record PATHFit Grade Transmittal',
      placeholder: 'Enter the transmittal reference or recipient...',
      save: 'Record Grade Transmittal',
    },
    remark: {
      title: 'Add / Edit OCA Note',
      placeholder: 'Enter an administrative note for this application...',
      save: 'Save Note',
    },
  };
  var config = configs[currentRemarksAction] || configs.remark;
  if (app.typeCode === 'audition_recruitment' && currentRemarksAction === 'approve') {
    config = { title: 'Release Confirmed Panel Result', placeholder: 'Record the panel deliberation, evaluator evidence, or official result reference...', save: 'Release Accepted Result' };
  } else if (app.typeCode === 'audition_recruitment' && currentRemarksAction === 'reject') {
    config = { title: 'Release Confirmed Panel Result', placeholder: 'Record the panel deliberation, evaluator evidence, and development feedback...', save: 'Release Not Accepted' };
  }
  document.getElementById('remarksModalTitle').textContent = config.title;
  document.getElementById('remarksAppLabel').textContent = app.code + ' — ' + app.name;
  document.getElementById('remarksText').value = currentRemarksAction === 'remark' ? (app.remarks || '') : '';
  document.getElementById('remarksText').placeholder = config.placeholder;
  document.getElementById('remarksCorrectionFields').classList.toggle('hidden', currentRemarksAction !== 'request_correction' || app.typeCode !== 'audition_recruitment');
  document.getElementById('remarksCorrectionKind').value = 'documents';
  var finalDecision = (currentRemarksAction === 'approve' || currentRemarksAction === 'reject') && app.typeCode !== 'pathfit_exemption';
  var authorityFields = document.getElementById('remarksAuthorityFields');
  authorityFields.classList.toggle('hidden', !finalDecision);
  document.getElementById('remarksDecisionReference').value = '';
  document.getElementById('remarksDecisionDate').value = '<?= e(date('Y-m-d')) ?>';
  var panelSummary = document.getElementById('remarksPanelSummary');
  if (finalDecision && app.typeCode === 'audition_recruitment') {
    var panel = app.panelCompletion || {};
    panelSummary.className = 'text-xs rounded-xl border px-3 py-2.5 ' + (panel.complete ? 'border-green-200 bg-green-50 text-green-800' : 'border-amber-200 bg-amber-50 text-amber-800');
    panelSummary.innerHTML = '<strong>' + escapeHtml(panel.rule === 'automatic_dance' ? 'Automatic rating complete' : panel.complete ? 'Panel complete' : 'Panel incomplete') + '</strong><span class="block mt-1">' + escapeHtml(panel.message || 'Panel completion data is unavailable.') + '</span>';
    panelSummary.classList.remove('hidden');
  } else {
    panelSummary.classList.add('hidden');
  }
  document.getElementById('remarksSaveBtn').innerHTML = '<i data-lucide="send" class="w-4 h-4"></i> ' + config.save;
  document.getElementById('remarksSaveBtn').disabled = false;
  remarksModal.classList.remove('hidden'); remarksModal.classList.add('flex');
  lucide.createIcons();
  setTimeout(function () { document.getElementById('remarksText').focus(); }, 0);
}
document.getElementById('remarksCloseBtn').addEventListener('click', function () { remarksModal.classList.add('hidden'); remarksModal.classList.remove('flex'); });
document.getElementById('remarksCancelBtn').addEventListener('click', function () { remarksModal.classList.add('hidden'); remarksModal.classList.remove('flex'); });
document.getElementById('remarksSaveBtn').addEventListener('click', function () {
  var text = document.getElementById('remarksText').value.trim();
  if (!text || !currentRemarksCode) return;
  var code = currentRemarksCode;
  var action = currentRemarksAction;
  var appBeforeSave = findApp(code);
  var finalDecision = (action === 'approve' || action === 'reject') && appBeforeSave.typeCode !== 'pathfit_exemption';
  var decisionPayload = {};
  if (action === 'request_correction' && appBeforeSave.typeCode === 'audition_recruitment') {
    decisionPayload.correction_kind = document.getElementById('remarksCorrectionKind').value;
  }
  if (finalDecision) {
    decisionPayload.decision_reference = document.getElementById('remarksDecisionReference').value.trim();
    decisionPayload.decision_date = document.getElementById('remarksDecisionDate').value;
    if (!decisionPayload.decision_reference || !decisionPayload.decision_date) {
      showToast('Enter the official decision reference and decision date.', 'error');
      return;
    }
  }
  var saveButton = document.getElementById('remarksSaveBtn');
  saveButton.disabled = true;
  state.processingCode = code;
  reviewAction(code, action, text, decisionPayload).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to update the application.', 'error'); saveButton.disabled = false; state.processingCode = null; return; }
    var app = findApp(code);
    if (action !== 'pathfit_transmit_grade') app.remarks = text;
    if (res.data.transmittalStatus) app.pathfitGradeStatus = res.data.transmittalStatus;
    if (action === 'approve' && app.typeCode === 'pathfit_exemption') app.pathfitGradeStatus = 'Pending';
    if (res.data.status) app.status = res.data.status;
    if (res.data.stage) app.stage = res.data.stage;
    if (action === 'request_correction') app.status = 'Incomplete';
    if (res.data.benefit) app.benefit = res.data.benefit;
    if (res.data.decisionRecord) app.decisionRecord = res.data.decisionRecord;
    if (res.data.panelCompletion) app.panelCompletion = res.data.panelCompletion;
    renderApplications();
    var messages = {
      advance: 'Application moved to ' + (stagesFor(app.typeCode)[app.stage - 1] || 'the next stage') + '.',
      approve: app.typeCode === 'audition_recruitment' ? 'Accepted panel result recorded and released.' : 'Application approved by OCA.',
      reject: app.typeCode === 'audition_recruitment' ? 'Not-accepted panel result recorded and released.' : 'Application rejected with an OCA decision record.',
      request_correction: 'Correction request sent to the Student Artist.',
      pathfit_qualify: 'Initial PATHFit qualification recorded.',
      pathfit_request_evidence: 'Additional PATHFit evidence requested.',
      pathfit_transmit_grade: 'PATHFit grade transmittal recorded.',
      remark: 'OCA note saved and sent to the Student Artist.',
    };
    showToast(messages[action] || messages.remark, action === 'reject' ? 'error' : (action === 'request_correction' || action === 'remark' ? 'info' : 'success'));
    remarksModal.classList.add('hidden'); remarksModal.classList.remove('flex');
    state.processingCode = null;
    if (action === 'advance' || app.typeCode === 'pathfit_exemption') openViewApp(code);
  }).catch(function () {
    saveButton.disabled = false;
    state.processingCode = null;
    showToast('Could not update the application. Check the server connection and try again.', 'error');
  });
});

// ---------- CSV export ----------
// RFC 4180 field escaping — a bare join(',') breaks the moment any field
// (remarks especially, being free-text admin notes) contains a comma,
// quote, or newline, silently shifting every column after it in Excel/Sheets.
function csvField(value) {
  var s = String(value == null ? '' : value);
  return /[",\n\r]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
}
function exportCsv() {
  var headers = ['App ID', 'Student Name', 'Student ID', 'Type', 'Date', 'Status', 'Course', 'Stage Age Days', 'Internal Target Days', 'Service State', 'Overdue Days', 'Turnaround Days', 'Evidence Coverage %', 'Decision Ruleset', 'Remarks'];
  var rows = filteredApps().map(function (a) {
    var workflow = a.workflow || {};
    var eligibility = a.eligibility || {};
    return [
      a.code, a.name, a.studentId, a.type, a.date, a.status, a.course,
      workflow.stageAgeDays == null ? '' : workflow.stageAgeDays,
      workflow.serviceTargetDays == null ? '' : workflow.serviceTargetDays,
      workflow.urgency || '', workflow.overdueDays || 0,
      workflow.turnaroundDays == null ? '' : workflow.turnaroundDays,
      eligibility.evidenceCoverage == null ? '' : eligibility.evidenceCoverage,
      eligibility.rulesetVersion || '', a.remarks || ''
    ].map(csvField).join(',');
  });
  var csv = [headers.map(csvField).join(','), rows.join('\r\n')].join('\r\n');
  var blob = new Blob([csv], { type: 'text/csv' });
  var url = URL.createObjectURL(blob);
  var link = document.createElement('a');
  link.href = url; link.download = 'ARTEMIS_Applications_' + new Date().toISOString().split('T')[0] + '.csv';
  link.click();
  URL.revokeObjectURL(url);
  showToast('Applications exported as CSV.', 'info');
}
document.getElementById('exportCsvBtn').addEventListener('click', exportCsv);
var reportType = document.getElementById('reportTypeInput');
var reportDateRange = document.getElementById('reportDateRange');
var reportDateHelp = document.getElementById('reportDateHelp');
var reportDateFrom = document.getElementById('reportDateFrom');
var reportDateTo = document.getElementById('reportDateTo');
function updateReportDateRange() {
  var dateLabel = reportType.selectedOptions[0].dataset.dateLabel;
  reportDateRange.hidden = !dateLabel;
  reportDateRange.disabled = !dateLabel;
  reportDateHelp.textContent = dateLabel
    ? dateLabel + '. Leave both dates blank to export all records.'
    : 'QEO uses the reporting periods in the scorecard.';
}
function updateReportDateValidity() {
  var invalid = reportDateFrom.value && reportDateTo.value && reportDateFrom.value > reportDateTo.value;
  reportDateTo.setCustomValidity(invalid ? 'Choose an end date on or after the start date.' : '');
}
reportType.addEventListener('change', updateReportDateRange);
reportDateFrom.addEventListener('input', updateReportDateValidity);
reportDateTo.addEventListener('input', updateReportDateValidity);
updateReportDateRange();
updateReportDateValidity();

// ---------- Events ----------
function eventStatusTone(status) {
  return { Planning:'is-planning', Upcoming:'is-upcoming', Ongoing:'is-ongoing', Completed:'is-completed', Cancelled:'is-cancelled' }[status] || 'is-planning';
}
function eventFilterGroup(ev) {
  if (ev.status === 'Upcoming' || ev.status === 'Ongoing') {
    return ev.rawDate < EVENT_TODAY && (!ev.rawEndDate || ev.rawEndDate < EVENT_TODAY) ? 'closeout' : 'active';
  }
  return String(ev.status || '').toLocaleLowerCase();
}
function eventStage(status) {
  return { Planning:0, Upcoming:1, Ongoing:2, Completed:3, Cancelled:3 }[status] || 0;
}
function eventStatusCount(ev, status) { return ev.registrations.filter(function (registration) { return registration.status === status; }).length; }
function eventCheckinIsOpen(ev) {
  return eventFilterGroup(ev) === 'active' && ev.rawDate <= EVENT_TODAY;
}
function updateEventSummary() {
  var allEvents = TRAINING_EVENTS.concat(EVENTS);
  document.getElementById('eventsTotalCount').textContent = allEvents.length;
  document.getElementById('eventsActiveCount').textContent = allEvents.filter(function (ev) { return eventFilterGroup(ev) === 'active'; }).length;
  document.getElementById('eventsRsvpCount').textContent = EVENTS.reduce(function (total, ev) { return total + ev.registrations.filter(function (registration) { return registration.status === 'Registered' || registration.status === 'Attended'; }).length; }, 0);
  document.getElementById('eventsAttendedCount').textContent = allEvents.reduce(function (total, ev) { return total + (ev.trainingId ? ev.attended : eventStatusCount(ev, 'Attended')); }, 0);
}
function eventWorkflowHtml(ev) {
  var active = eventStage(ev.status);
  var steps = [['clipboard-pen-line','Planning'],['ticket-check','RSVP'],['scan-line','Check-in'],['flag','Outcome']];
  return '<div class="event-workflow-track">' + steps.map(function (step, index) {
    var state = index < active ? 'is-complete' : (index === active ? 'is-current' : '');
    if (ev.status === 'Cancelled' && index === 3) state = 'is-cancelled';
    return '<div class="event-workflow-step ' + state + '"><span><i data-lucide="' + step[0] + '"></i></span><small>' + step[1] + '</small></div>';
  }).join('') + '</div>';
}
function renderEvents() {
  var grid = document.getElementById('eventsGrid');
  var query = document.getElementById('eventsSearch').value.toLocaleLowerCase().trim();
  var records = TRAINING_EVENTS.filter(function (ev) { return ev.status !== 'Completed'; })
    .concat(EVENTS, TRAINING_EVENTS.filter(function (ev) { return ev.status === 'Completed'; }));
  var visible = records.filter(function (ev) {
    var text = [ev.title, ev.eventType, ev.location, ev.audience, ev.status,
      eventFilterGroup(ev) === 'closeout' ? 'Needs closeout' : ''].join(' ').toLocaleLowerCase();
    return (!query || text.indexOf(query) !== -1) && (EVENT_FILTER === 'all' || (EVENT_FILTER === 'training' && ev.trainingId) || eventFilterGroup(ev) === EVENT_FILTER);
  });
  document.getElementById('eventsResultCount').textContent = visible.length + ' of ' + records.length + ' event' + (records.length === 1 ? '' : 's');
  updateEventSummary();
  if (!visible.length) { grid.innerHTML = '<div class="events-empty"><span><i data-lucide="calendar-x-2"></i></span><strong>No matching event records</strong><p>Try another keyword or change the status filter.</p></div>'; lucide.createIcons(); return; }
  grid.innerHTML = visible.map(function (ev) {
    if (ev.trainingId) return document.getElementById('training-card-' + ev.trainingId).innerHTML;
    var rosterCount = String(ev.registrations.length);
    if (ev.practiceRosterUrl) rosterCount += ' official';
    var date = new Date(ev.rawDate + 'T00:00:00');
    var registered = eventStatusCount(ev, 'Registered'), attended = eventStatusCount(ev, 'Attended'), absent = eventStatusCount(ev, 'Absent'), cancelled = eventStatusCount(ev, 'Cancelled');
    var finalized = attended + absent;
    var attendanceRate = finalized ? Math.round(attended / finalized * 100) : 0;
    var attempts = ev.checkinAttempts || [];
    var needsCloseout = eventFilterGroup(ev) === 'closeout';
    var rejectedAttempts = attempts.filter(function (attempt) { return attempt.outcome === 'Rejected' || attempt.outcome === 'Duplicate'; }).length;
    var canDelete = (ev.status === 'Planning' || ev.status === 'Upcoming') && ev.registrations.length === 0 && attempts.length === 0;
    return '<article id="admin-event-' + ev.id + '" class="event-operation-card">'
      + '<header><div class="event-date-tile"><span>' + date.toLocaleDateString('en-US',{month:'short'}).toUpperCase() + '</span><strong>' + date.getDate() + '</strong><small>' + date.getFullYear() + '</small></div><div class="event-card-title"><span>' + escapeHtml(ev.eventType || 'Event') + '</span><h4>' + escapeHtml(ev.title) + '</h4><p><i data-lucide="map-pin"></i>' + escapeHtml(ev.location || 'Venue not recorded') + (ev.time ? ' <b>&middot;</b> <i data-lucide="clock-3"></i>' + escapeHtml(ev.time) : '') + '</p></div><span class="event-status ' + (needsCloseout ? 'is-planning' : eventStatusTone(ev.status)) + '">' + (needsCloseout ? 'Needs closeout' : escapeHtml(ev.status)) + '</span></header>'
      + '<div class="event-card-body">' + eventWorkflowHtml(ev)
      + '<div class="event-gate-chips">' + (ev.requiresTravel ? '<span class="is-travel"><i data-lucide="bus-front"></i>Travel acknowledgment</span>' : '<span><i data-lucide="map-pin-check"></i>Standard venue</span>') + (ev.requiresTypeCode ? '<span class="is-restricted"><i data-lucide="shield-check"></i>Approved ' + escapeHtml(ev.requiresTypeCode) + ' only</span>' : '<span><i data-lucide="users-round"></i>' + escapeHtml(ev.audience || 'All Student Artists') + '</span>') + '</div>'
      + (ev.publishAt && ev.status !== 'Planning' ? '<p class="event-description">Calendar publication · ' + escapeHtml(ev.publishAt.slice(0,16).replace('T',' ')) + ' (Philippine time)</p>' : '')
      + (ev.description ? '<p class="event-description">' + escapeHtml(ev.description) + '</p>' : '')
      + (ev.sourceUrl && /^https?:\/\//i.test(ev.sourceUrl) ? '<p class="event-description"><a href="' + escapeHtml(ev.sourceUrl) + '" target="_blank" rel="noopener noreferrer">View official source ↗</a><br>' + escapeHtml(ev.registrationNote || '') + '</p>' : '')
      + '<div class="event-attendance-metrics"><div><span>Active RSVPs</span><strong>' + (registered + attended) + '<small>' + (ev.attendees === null ? ' / expected count not published' : ' / ' + ev.attendees + ' expected') + '</small></strong></div><div><span>Attended</span><strong>' + attended + '</strong></div><div><span>Absent</span><strong>' + absent + '</strong></div>'
      + '<div><span>Attendance rate</span><strong>' + (finalized ? attendanceRate + '%' : '—') + '</strong></div></div>'
      + '<div class="event-capacity-track"><span style="width:' + Math.min(100, ev.attendees > 0 ? ((registered + attended) / ev.attendees * 100) : 0) + '%"></span></div>'
      + (ev.competitionResult ? '<div class="event-outcome"><i data-lucide="trophy"></i><div><span>Post-competition outcome</span><p>' + escapeHtml(ev.competitionResult) + '</p></div></div>' : '')
      + (rejectedAttempts ? '<div class="event-checkin-warning"><i data-lucide="shield-alert"></i>' + rejectedAttempts + ' rejected or duplicate QR attempt' + (rejectedAttempts === 1 ? '' : 's') + ' recorded</div>' : '')
      + '</div><footer><div><button class="event-attendees-btn" data-id="' + ev.id + '"><i data-lucide="users"></i><span>Manage roster</span><b>' + rosterCount + '</b></button>'
      + (eventCheckinIsOpen(ev) && (ev.registrationMode ?? 'internal') === 'internal' ? '<button class="event-attendees-btn event-qr-btn" data-id="' + ev.id + '"><i data-lucide="qr-code"></i>QR check-in</button>' : '')
      + '</div><div>' + '<button class="event-edit-btn" data-id="' + ev.id + '"><i data-lucide="pencil"></i>Edit</button>' + (canDelete ? '<button class="event-delete-btn" data-id="' + ev.id + '" aria-label="Delete empty event"><i data-lucide="trash-2"></i></button>' : '<span class="event-history-lock" title="Operational history is preserved"><i data-lucide="lock-keyhole"></i></span>') + '</div></footer></article>';
  }).join('');
  lucide.createIcons();
  document.querySelectorAll('.event-edit-btn').forEach(function (b) { b.addEventListener('click', function () { openEditEvent(parseInt(b.dataset.id, 10)); }); });
  document.querySelectorAll('.event-delete-btn').forEach(function (b) { b.addEventListener('click', function () { openDeleteEvent(parseInt(b.dataset.id, 10)); }); });
  grid.querySelectorAll('.event-attendees-btn').forEach(function (b) {
    b.addEventListener('click', function () {
      openAttendeesModal(Number(b.dataset.id));
      if (b.classList.contains('event-qr-btn')) openScanMode();
    });
  });
}
document.getElementById('eventsSearch').addEventListener('input', renderEvents);
document.getElementById('eventsFilters').addEventListener('click', function (event) {
  var button = event.target.closest('button[data-filter]');
  if (!button) return;
  EVENT_FILTER = button.dataset.filter;
  document.querySelectorAll('#eventsFilters button').forEach(function (item) { var active = item === button; item.classList.toggle('is-active', active); item.setAttribute('aria-pressed', active ? 'true' : 'false'); });
  renderEvents();
});
var eventModal = document.getElementById('eventModal');
function configureEventStatusOptions(currentStatus) {
  var transitions = {
    Planning: ['Planning','Upcoming','Cancelled'],
    Upcoming: ['Upcoming','Ongoing','Cancelled'],
    Ongoing: ['Ongoing','Completed','Cancelled'],
    Completed: ['Completed'],
    Cancelled: ['Cancelled'],
  };
  var allowed = currentStatus ? transitions[currentStatus] : ['Planning','Upcoming','Ongoing','Completed','Cancelled'];
  document.querySelectorAll('#eventStatusInput option').forEach(function (option) {
    option.disabled = allowed.indexOf(option.value) === -1;
    option.hidden = allowed.indexOf(option.value) === -1;
  });
}
function syncTrainingFields() {
  var type = document.getElementById('eventTypeInput');
  var editing = !!document.getElementById('eventIdInput').value;
  var training = !editing && type.value === 'Training';
  Array.from(type.options).forEach(function (option) {
    if (option.value === 'Training') option.disabled = editing;
  });
  eventModal.querySelectorAll('[data-training-only]').forEach(function (field) { field.hidden = !training; });
  ['eventAudienceInput', 'eventDescriptionInput', 'eventPublishAt', 'eventAttendeesInput', 'eventStatusInput'].forEach(function (id) {
    document.getElementById(id).closest('label').hidden = training;
  });
  document.getElementById('eventRequiresTravelInput').closest('section').hidden = training;
  eventModal.querySelector('.event-outcome-section').hidden = training;
  eventModal.querySelector('[data-event-optional]').hidden = training;
  document.getElementById('eventSaveLabel').textContent = editing ? 'Save changes' : training ? 'Create training & roster' : 'Save event';
  document.getElementById('eventFooterTip').textContent = training ? 'Members show their QR at time in and time out.' : 'Only Upcoming events accept new RSVPs.';
}
document.getElementById('eventTypeInput').addEventListener('change', syncTrainingFields);
document.getElementById('addEventBtn')?.addEventListener('click', function () {
  document.getElementById('eventModalTitle').textContent = 'Create a new event';
  document.getElementById('eventSaveLabel').textContent = 'Save event';
  document.getElementById('eventIdInput').value = ''; document.getElementById('eventTitleInput').value = ''; document.getElementById('eventDateInput').value = '';
  document.getElementById('eventTypeInput').value = 'Cultural Night';
  document.getElementById('eventGroupInput').value = '';
  document.getElementById('eventEndInput').value = '';
  document.getElementById('eventBreakInput').value = '0';
  syncTrainingFields();
  document.getElementById('eventAudienceInput').value = 'All Students'; document.getElementById('eventDescriptionInput').value = '';
  document.getElementById('eventPublishAt').value = '';
  document.getElementById('eventTimeInput').value = ''; document.getElementById('eventLocationInput').value = ''; document.getElementById('eventAttendeesInput').value = ''; configureEventStatusOptions(null); document.getElementById('eventStatusInput').value = 'Planning';
  document.getElementById('eventRequiresTravelInput').checked = false;
  document.getElementById('eventRequiresTypeInput').value = '';
  document.getElementById('eventResultInput').value = '';
  eventModal.classList.remove('hidden'); eventModal.classList.add('flex');
});
function openEditEvent(id) {
  var ev = EVENTS.find(function (e) { return e.id === id; });
  if (!ev) return;
  document.getElementById('eventModalTitle').textContent = 'Update event record';
  document.getElementById('eventSaveLabel').textContent = 'Save changes';
  document.getElementById('eventIdInput').value = ev.id;
  document.getElementById('eventTitleInput').value = ev.title;
  document.getElementById('eventTypeInput').value = ev.eventType || 'Cultural Night';
  syncTrainingFields();
  document.getElementById('eventAudienceInput').value = ev.audience || '';
  document.getElementById('eventDescriptionInput').value = ev.description || '';
  document.getElementById('eventDateInput').value = ev.rawDate;
  document.getElementById('eventTimeInput').value = ev.rawTime || '';
  document.getElementById('eventPublishAt').value = (ev.publishAt || '').slice(0,16).replace(' ', 'T');
  document.getElementById('eventLocationInput').value = ev.location || '';
  document.getElementById('eventAttendeesInput').value = ev.attendees;
  configureEventStatusOptions(ev.status); document.getElementById('eventStatusInput').value = ev.status;
  document.getElementById('eventRequiresTravelInput').checked = !!ev.requiresTravel;
  document.getElementById('eventRequiresTypeInput').value = ev.requiresTypeCode || '';
  document.getElementById('eventResultInput').value = ev.competitionResult || '';
  eventModal.classList.remove('hidden'); eventModal.classList.add('flex');
}
document.getElementById('eventModalCloseBtn').addEventListener('click', function () { eventModal.classList.add('hidden'); eventModal.classList.remove('flex'); });
document.getElementById('eventCancelBtn').addEventListener('click', function () { eventModal.classList.add('hidden'); eventModal.classList.remove('flex'); });
document.getElementById('eventSaveBtn').addEventListener('click', function () {
  var button = this;
  var title = document.getElementById('eventTitleInput').value.trim();
  var date = document.getElementById('eventDateInput').value;
  if (!title || !date) { showToast('Event title and date are required.', 'error'); return; }
  var id = parseInt(document.getElementById('eventIdInput').value, 10) || 0;
  var payload = {
    csrf_token: CSRF_TOKEN, action: 'save', event_id: id, title: title, date: date,
    event_type: document.getElementById('eventTypeInput').value,
    audience: document.getElementById('eventAudienceInput').value.trim(),
    description: document.getElementById('eventDescriptionInput').value.trim(),
    time: document.getElementById('eventTimeInput').value,
    publish_at: document.getElementById('eventPublishAt').value,
    location: document.getElementById('eventLocationInput').value.trim(),
    attendees: document.getElementById('eventAttendeesInput').value,
    status: document.getElementById('eventStatusInput').value,
    requires_travel: document.getElementById('eventRequiresTravelInput').checked,
    requires_type_code: document.getElementById('eventRequiresTypeInput').value,
    competition_result: document.getElementById('eventResultInput').value.trim(),
  };
  if (payload.status === 'Completed' && payload.event_type.toLocaleLowerCase().indexOf('competition') !== -1 && !payload.competition_result) {
    showToast('Record the post-competition result before marking this event Completed.', 'error'); return;
  }
  button.disabled = true;
  var endpoint = APP_URL + '/admin/events/save';
  if (!id && payload.event_type === 'Training') {
    endpoint = @json(route('training.create'));
    payload = {
      _token: @json(csrf_token()), title: title, session_date: date,
      group: document.getElementById('eventGroupInput').value, venue: payload.location,
      starts_at: payload.time, ends_at: document.getElementById('eventEndInput').value,
      break_minutes: document.getElementById('eventBreakInput').value
    };
    if (!payload.group || !payload.venue || !payload.starts_at || !payload.ends_at) {
      showToast('Select a group and enter the start, end and venue.', 'error');
      button.disabled = false;
      return;
    }
  }
  fetch(endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload) })
    .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
    .then(function (res) {
      if (!res.ok) { showToast(res.data.error || res.data.message || 'Failed to save event.', 'error'); button.disabled = false; return; }
      if (res.data.redirect) { window.location.assign(res.data.redirect); return; }
      var formatted = new Date(date + 'T00:00:00').toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
      if (id) {
        var ev = EVENTS.find(function (e) { return e.id === id; });
        ev.title = title; ev.eventType = payload.event_type; ev.audience = payload.audience; ev.description = payload.description; ev.date = formatted; ev.rawDate = date; ev.time = payload.time ? new Date('1970-01-01T' + payload.time + ':00').toLocaleTimeString('en-US', {hour:'numeric',minute:'2-digit'}) : null; ev.rawTime = payload.time || null; ev.location = payload.location; ev.attendees = parseInt(payload.attendees, 10) || 0; ev.status = payload.status; ev.requiresTravel = payload.requires_travel; ev.requiresTypeCode = payload.requires_type_code || null; ev.competitionResult = payload.competition_result || null;
        showToast('Event updated successfully.', 'success');
      } else {
        EVENTS.push({ id: res.data.event_id, title: title, eventType: payload.event_type, audience: payload.audience, description: payload.description, date: formatted, rawDate: date, time: payload.time ? new Date('1970-01-01T' + payload.time + ':00').toLocaleTimeString('en-US', {hour:'numeric',minute:'2-digit'}) : null, rawTime: payload.time || null, location: payload.location, attendees: parseInt(payload.attendees, 10) || 0, status: payload.status, requiresTravel: payload.requires_travel, requiresTypeCode: payload.requires_type_code || null, competitionResult: payload.competition_result || null, registrations: [], checkinAttempts: [] });
        showToast('New event added successfully.', 'success');
      }
      EVENTS.find(function (event) { return event.id === res.data.event_id; }).publishAt = res.data.publish_at;
      renderEvents();
      eventModal.classList.add('hidden'); eventModal.classList.remove('flex');
      button.disabled = false;
    }).catch(function () { button.disabled = false; showToast('Failed to save event.', 'error'); });
});
var deleteEventModal = document.getElementById('deleteEventModal');
var pendingDeleteEventId = null;
function openDeleteEvent(id) {
  var ev = EVENTS.find(function (e) { return e.id === id; });
  pendingDeleteEventId = id;
  document.getElementById('deleteEventLabel').textContent = (ev ? ev.title : 'This event') + ' will be permanently removed.';
  deleteEventModal.classList.remove('hidden'); deleteEventModal.classList.add('flex');
}
document.getElementById('deleteEventCancelBtn').addEventListener('click', function () { deleteEventModal.classList.add('hidden'); deleteEventModal.classList.remove('flex'); });
document.getElementById('deleteEventConfirmBtn').addEventListener('click', function () {
  if (pendingDeleteEventId === null) return;
  fetch(APP_URL + '/admin/events/save', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'delete', event_id: pendingDeleteEventId }) })
    .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
    .then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to delete event.', 'error'); return; }
      EVENTS = EVENTS.filter(function (e) { return e.id !== pendingDeleteEventId; });
      renderEvents();
      showToast('Event deleted.', 'info');
      deleteEventModal.classList.add('hidden'); deleteEventModal.classList.remove('flex');
    });
});

// ---------- Event Attendees (mark Attended/Absent for RSVP'd students) ----------
var attendeesModal = document.getElementById('attendeesModal');
var ATTENDEE_STATUS_BG = { Registered: '#DBEAFE', Attended: '#DCFCE7', Absent: '#FEE2E2', Cancelled: '#F3F4F6' };
var ATTENDEE_STATUS_TEXT = { Registered: '#1D4ED8', Attended: '#15803D', Absent: '#B91C1C', Cancelled: '#6B7280' };
var currentAttendeesEventId = null;
var practiceRosterRequest;
function openAttendeesModal(id) {
  var ev = EVENTS.find(function (e) { return e.id === id; });
  if (!ev) return;
  currentAttendeesEventId = id;
  document.getElementById('attendeesModalSubtitle').textContent = ev.title;
  renderAttendees(ev);
  loadPracticeRoster(ev);
  attendeesModal.classList.remove('hidden'); attendeesModal.classList.add('flex');
}
async function loadPracticeRoster(ev) {
  practiceRosterRequest?.abort();
  var section = document.getElementById('practiceRosterSection');
  var count = document.getElementById('practiceRosterCount');
  var list = document.getElementById('practiceRosterList');
  list.replaceChildren();
  section.classList.toggle('hidden', !ev.practiceRosterUrl);
  if (!ev.practiceRosterUrl) return;

  var request = new AbortController();
  practiceRosterRequest = request;
  count.textContent = 'Loading practice RSVPs…';
  try {
    var response = await fetch(ev.practiceRosterUrl, { signal: request.signal, headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error('Unable to load practice RSVPs.');
    var data = await response.json();
    if (request.signal.aborted) return;
    var participants = data.participants;
    count.textContent = participants.length
      ? participants.length + ' practice RSVP' + (participants.length === 1 ? '' : 's')
      : 'No practice RSVPs yet';
    list.innerHTML = participants.map(function (participant) {
      var details = [participant.idNumber, participant.registeredAt].filter(Boolean).join(' · ');
      return '<li class="event-roster-row"><span class="event-roster-avatar" aria-hidden="true">' +
        escapeHtml(complianceInitials(participant.name)) + '</span><div class="event-roster-person"><strong>' +
        escapeHtml(participant.name) + '</strong><p>' + escapeHtml(details) + '</p></div></li>';
    }).join('');
  } catch (error) {
    if (!request.signal.aborted) count.textContent = 'Unable to load practice RSVPs. Reopen the roster to retry.';
  }
}
function renderAttendees(ev) {
  var body = document.getElementById('attendeesTableBody');
  var counts = { Registered:0, Attended:0, Absent:0, Cancelled:0 };
  ev.registrations.forEach(function (registration) { if (counts[registration.status] !== undefined) counts[registration.status]++; });
  document.getElementById('attendeeRegisteredCount').textContent = counts.Registered;
  document.getElementById('attendeeAttendedCount').textContent = counts.Attended;
  document.getElementById('attendeeAbsentCount').textContent = counts.Absent;
  document.getElementById('attendeeCancelledCount').textContent = counts.Cancelled;
  document.getElementById('attendeeRosterCount').textContent = ev.registrations.length + ' record' + (ev.registrations.length === 1 ? '' : 's');
  if (!ev.registrations.length) {
    var emptyRoster = ev.status === 'Upcoming' && (ev.registrationMode ?? 'internal') === 'internal'
      ? '<p>Students appear here after submitting their RSVP for this event.</p><a class="event-attendees-btn" href="' + APP_URL + '/events?event=' + ev.id + '" target="_blank" rel="noopener">Open event registration page</a>'
      : (ev.registrationMode === 'closed' ? '<p>Official registration is closed for this event.</p>' : '');
    body.innerHTML = '<div class="event-roster-empty"><i data-lucide="user-round-x"></i><strong>No official RSVP records yet</strong>' + emptyRoster + '</div>';
  } else {
    body.innerHTML = ev.registrations.map(function (r) {
      var canMark = r.status !== 'Cancelled' && ev.status !== 'Planning' && ev.status !== 'Cancelled';
      var identity = '<p>' + escapeHtml(r.idNumber || 'No ID') + (r.course ? ' &middot; ' + escapeHtml(r.course) : '') + '</p>';
      if (r.timeIn) identity += '<p>Time In: ' + escapeHtml(r.timeIn) + '</p>';
      if (r.timeOut) identity += '<p>Time Out: ' + escapeHtml(r.timeOut) + ' (' + Number(r.durationMinutes) + ' min)</p>';
      return '<article class="event-roster-row"><span class="event-roster-avatar">' + escapeHtml(complianceInitials(r.name)) + '</span><div class="event-roster-person"><div><strong>' + escapeHtml(r.name) + '</strong><span class="event-roster-status is-' + r.status.toLocaleLowerCase() + '">' + escapeHtml(r.status) + '</span></div>' + identity + '<div class="event-roster-gates">' + (r.travelAcknowledged ? '<span><i data-lucide="bus-front"></i>Travel acknowledged</span>' : '') + (r.conductAcknowledged ? '<span><i data-lucide="badge-check"></i>Conduct acknowledged</span>' : '') + '</div>' + (r.notes ? '<small>' + escapeHtml(r.notes) + '</small>' : '') + '</div><div class="event-roster-actions">' + (canMark ? '<button class="attendee-mark-btn is-attended" data-id="' + r.attendanceId + '" data-status="Attended"><i data-lucide="user-check"></i>Attended</button><button class="attendee-mark-btn is-absent" data-id="' + r.attendanceId + '" data-status="Absent"><i data-lucide="user-x"></i>Absent</button>' : '<span><i data-lucide="lock-keyhole"></i>Read only</span>') + '</div></article>';
    }).join('');
  }
  var attempts = ev.checkinAttempts || [];
  document.getElementById('checkinAuditList').innerHTML = attempts.length ? attempts.slice(0, 12).map(eventQrAttemptHtml).join('') : '<div class="event-audit-empty"><i data-lucide="scan-line"></i><strong>No official QR attempts yet</strong><p>Accepted, rejected, and duplicate scans are recorded here.</p></div>';
  var scanButton = document.getElementById('openScanModeBtn');
  var scanOpen = eventCheckinIsOpen(ev);
  scanButton.disabled = !scanOpen;
  scanButton.querySelector('span').textContent = scanOpen ? 'Open QR scanner'
    : (ev.rawDate > EVENT_TODAY ? 'Scanner opens on the event date' : 'Scanner closed for this status');
  lucide.createIcons();
  document.querySelectorAll('.attendee-mark-btn').forEach(function (b) {
    b.addEventListener('click', function () { markAttendance(parseInt(b.dataset.id, 10), b.dataset.status); });
  });
}
function eventQrAttemptHtml(attempt) {
  var icon = { Accepted:'circle-check', Duplicate:'copy-check' }[attempt.outcome] || 'circle-x';
  return '<article class="event-audit-row is-' + escapeHtml(attempt.outcome.toLowerCase()) + '"><span><i data-lucide="' + icon + '"></i></span><div><strong>' + escapeHtml(attempt.outcome) + (attempt.studentName ? ' &middot; ' + escapeHtml(attempt.studentName) : '') + '</strong>' + (attempt.reason ? '<p>' + escapeHtml(attempt.reason) + '</p>' : '') + '<small>' + escapeHtml(attempt.attemptedAt) + (attempt.checkedByName ? ' &middot; ' + escapeHtml(attempt.checkedByName) : '') + '</small></div></article>';
}
function markAttendance(attendanceId, status) {
  fetch(APP_URL + '/admin/events/attendance', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, attendance_id: attendanceId, status: status }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) { showToast(res.data.error || 'Failed to update attendance.', 'error'); return; }
    for (var i = 0; i < EVENTS.length; i++) {
      var reg = EVENTS[i].registrations.find(function (r) { return r.attendanceId === attendanceId; });
      if (reg) { reg.status = status; renderAttendees(EVENTS[i]); break; }
    }
    showToast('Marked ' + status + '.', 'success');
  });
}
document.getElementById('attendeesModalCloseBtn').addEventListener('click', function () { attendeesModal.classList.add('hidden'); attendeesModal.classList.remove('flex'); });
attendeesModal.addEventListener('click', function (e) { if (e.target === attendeesModal) { attendeesModal.classList.add('hidden'); attendeesModal.classList.remove('flex'); } });

// ---------- QR Scan Mode (staff scans a student's Event Check-In QR) ----------
var scanModal = document.getElementById('scanModal');
var scanVideo = document.getElementById('scanVideo');
var scanCanvas = document.getElementById('scanCanvas');
var scanStream = null;
var scanRafId = null;
var scanLocked = false; // brief cooldown after each successful/failed read so the same code isn't re-posted every frame

function setScanStatus(message, tone) {
  var box = document.getElementById('scanStatusBox');
  var errBox = document.getElementById('scanCameraError');
  errBox.classList.add('hidden');
  box.classList.remove('hidden');
  box.textContent = message;
  var bg = '#F3F4F6', color = '#6B7280';
  if (tone === 'success') { bg = '#DCFCE7'; color = '#15803D'; }
  else if (tone === 'error') { bg = '#FEE2E2'; color = '#B91C1C'; }
  box.style.background = bg; box.style.color = color;
}

function openScanMode() {
  if (!currentAttendeesEventId) return;
  var ev = EVENTS.find(function (e) { return e.id === currentAttendeesEventId; });
  if (!ev || !eventCheckinIsOpen(ev)) return;
  document.getElementById('scanModalSubtitle').textContent = ev.title;
  scanModal.querySelector('input[name="eventScanMode"][value="in"]').checked = true;
  attendeesModal.classList.add('hidden'); attendeesModal.classList.remove('flex');
  scanModal.classList.remove('hidden'); scanModal.classList.add('flex');

  // getUserMedia only exists in a secure context (HTTPS, or localhost/127.0.0.1
  // for local dev) — on plain HTTP over a LAN/production hostname the browser
  // never defines navigator.mediaDevices at all, so calling .getUserMedia()
  // would throw a raw TypeError instead of hitting the .catch() below.
  if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    document.getElementById('scanStatusBox').classList.add('hidden');
    var secErrBox = document.getElementById('scanCameraError');
    secErrBox.classList.remove('hidden');
    secErrBox.textContent = 'Camera access needs a secure connection (HTTPS). This page is being served over plain HTTP, so the browser won\'t allow camera use here — ask OCA/IT to enable HTTPS for this site.';
    return;
  }

  setScanStatus('Point the camera at a student\'s QR code.', 'idle');
  navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (stream) {
    scanStream = stream;
    scanVideo.srcObject = stream;
    scanVideo.play();
    scanRafId = requestAnimationFrame(scanFrame);
  }).catch(function () {
    document.getElementById('scanStatusBox').classList.add('hidden');
    var errBox = document.getElementById('scanCameraError');
    errBox.classList.remove('hidden');
    errBox.textContent = 'Could not access the camera. Please allow camera permission and try again.';
  });
}

function scanFrame() {
  if (!scanModal.classList.contains('flex')) return;
  if (scanVideo.readyState === scanVideo.HAVE_ENOUGH_DATA && !scanLocked) {
    scanCanvas.width = scanVideo.videoWidth;
    scanCanvas.height = scanVideo.videoHeight;
    var ctx = scanCanvas.getContext('2d');
    ctx.drawImage(scanVideo, 0, 0, scanCanvas.width, scanCanvas.height);
    var imageData = ctx.getImageData(0, 0, scanCanvas.width, scanCanvas.height);
    var code = jsQR(imageData.data, imageData.width, imageData.height);
    if (code && code.data) {
      handleScannedToken(code.data);
    }
  }
  scanRafId = requestAnimationFrame(scanFrame);
}

function handleScannedToken(token) {
  scanLocked = true;
  var eventId = currentAttendeesEventId;
  var mode = scanModal.querySelector('input[name="eventScanMode"]:checked').value;
  setScanStatus('Checking…', 'idle');
  fetch(APP_URL + '/admin/events/checkin', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, event_id: eventId, token: token, mode: mode }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); }).then(function (res) {
    if (!res.ok) {
      setScanStatus(res.data.error || 'QR code not recognized.', 'error');
      return;
    }
    var result = res.data;
    setScanStatus(result.name + (mode === 'out'
      ? ' timed out (' + result.durationMinutes + ' min)'
      : ' timed in'), 'success');
    var ev = EVENTS.find(function (e) { return e.id === eventId; });
    if (ev) {
      var reg = ev.registrations.find(function (r) { return r.attendanceId === result.attendanceId; });
      if (reg) Object.assign(reg, { status: 'Attended', timeIn: result.timeIn, timeOut: result.timeOut, durationMinutes: result.durationMinutes });
      renderEvents();
      if (currentAttendeesEventId === eventId) renderAttendees(ev);
    }
  }).catch(function () {
    setScanStatus('Could not confirm the scan. Check the roster before trying again.', 'error');
  }).finally(function () {
    setTimeout(function () { scanLocked = false; if (scanModal.classList.contains('flex')) setScanStatus('Point the camera at a student\'s QR code.', 'idle'); }, 1800);
  });
}

function closeScanMode() {
  if (scanRafId) cancelAnimationFrame(scanRafId);
  scanRafId = null;
  if (scanStream) { scanStream.getTracks().forEach(function (t) { t.stop(); }); scanStream = null; }
  scanModal.classList.add('hidden'); scanModal.classList.remove('flex');
}
document.getElementById('openScanModeBtn').addEventListener('click', openScanMode);
document.getElementById('scanModalCloseBtn').addEventListener('click', closeScanMode);
scanModal.addEventListener('click', function (e) { if (e.target === scanModal) closeScanMode(); });

// ---------- Generic confirm modal (reject application, delete announcement, etc.) ----------
var confirmActionModal = document.getElementById('confirmActionModal');
var pendingConfirmAction = null;
function openConfirm(title, message, onConfirm) {
  document.getElementById('confirmActionTitle').textContent = title;
  document.getElementById('confirmActionMessage').textContent = message;
  pendingConfirmAction = onConfirm;
  confirmActionModal.classList.remove('hidden'); confirmActionModal.classList.add('flex');
}
function closeConfirm() { confirmActionModal.classList.add('hidden'); confirmActionModal.classList.remove('flex'); pendingConfirmAction = null; }
document.getElementById('confirmActionCancelBtn').addEventListener('click', closeConfirm);
document.getElementById('confirmActionConfirmBtn').addEventListener('click', function () {
  var action = pendingConfirmAction;
  closeConfirm();
  if (action) action();
});

// ---------- Announcements ----------
function renderAnnouncements() {
  var list = document.getElementById('annList');
  var counts = {
    announcementTotalCount: ANNOUNCEMENTS.length,
    announcementUrgentCount: ANNOUNCEMENTS.filter(function (a) { return a.isUrgent; }).length,
    announcementStudentCount: ANNOUNCEMENTS.filter(function (a) { return ['All Students', 'Cultural Artists', 'Active Members'].includes(a.audience || 'All Students'); }).length,
    announcementStaffCount: ANNOUNCEMENTS.filter(function (a) { return ['Trainers', 'All Staff'].includes(a.audience); }).length
  };
  Object.keys(counts).forEach(function (id) { document.getElementById(id).textContent = counts[id]; });
  document.getElementById('announcementRegisterCount').textContent = ANNOUNCEMENTS.length + (ANNOUNCEMENTS.length === 1 ? ' notice' : ' notices');
  if (!ANNOUNCEMENTS.length) {
    list.innerHTML = '<div class="announcement-empty"><i data-lucide="messages-square"></i><strong>No announcements yet</strong><p>Use New announcement to publish your first notice.</p></div>';
    lucide.createIcons();
    return;
  }
  list.innerHTML = ANNOUNCEMENTS.map(function (ann) {
    return '<article id="admin-announcement-' + ann.id + '" class="announcement-row' + (ann.isUrgent ? ' is-urgent' : '') + '">'
      + '<span class="announcement-icon"><i data-lucide="' + (ann.isUrgent ? 'siren' : 'bell') + '"></i></span>'
      + '<div class="announcement-copy"><div class="announcement-title"><h4>' + escapeHtml(ann.title) + '</h4>' + (ann.isUrgent ? '<span class="announcement-urgent">Urgent</span>' : '') + '</div>'
      + '<div class="announcement-meta"><span>' + escapeHtml(ann.date) + '</span><span class="announcement-type">' + escapeHtml(ann.type) + '</span><span>' + escapeHtml(ann.audience) + '</span></div>'
      + '<p class="announcement-content">' + escapeHtml(ann.content || '') + '</p></div>'
      + '<div class="announcement-actions"><button type="button" class="ann-edit-btn" data-id="' + ann.id + '" aria-label="Edit announcement"><i data-lucide="pencil"></i><span>Edit</span></button>'
      + '<button type="button" class="ann-delete-btn" data-id="' + ann.id + '" aria-label="Delete announcement"><i data-lucide="trash-2"></i></button></div></article>';
  }).join('');
  lucide.createIcons();
  document.querySelectorAll('.ann-edit-btn').forEach(function (b) { b.addEventListener('click', function () { openEditAnn(parseInt(b.dataset.id, 10)); }); });
  document.querySelectorAll('.ann-delete-btn').forEach(function (b) { b.addEventListener('click', function () { deleteAnn(parseInt(b.dataset.id, 10)); }); });
}
var annModal = document.getElementById('annModal');
document.getElementById('addAnnBtn').addEventListener('click', function () {
  document.getElementById('annModalTitle').textContent = 'New Announcement';
  document.getElementById('annSaveLabel').textContent = 'Publish';
  document.getElementById('annIdInput').value = ''; document.getElementById('annTitleInput').value = '';
  document.getElementById('annContentInput').value = '';
  document.getElementById('annTypeInput').value = 'Audition'; document.getElementById('annAudienceInput').value = 'All Students';
  document.getElementById('annUrgentInput').checked = false;
  annModal.classList.remove('hidden'); annModal.classList.add('flex');
});
function openEditAnn(id) {
  var ann = ANNOUNCEMENTS.find(function (a) { return a.id === id; });
  if (!ann) return;
  document.getElementById('annModalTitle').textContent = 'Edit Announcement';
  document.getElementById('annSaveLabel').textContent = 'Update';
  document.getElementById('annIdInput').value = ann.id;
  document.getElementById('annTitleInput').value = ann.title;
  document.getElementById('annContentInput').value = ann.content || '';
  document.getElementById('annTypeInput').value = ann.type;
  document.getElementById('annAudienceInput').value = ann.audience;
  document.getElementById('annUrgentInput').checked = !!ann.isUrgent;
  annModal.classList.remove('hidden'); annModal.classList.add('flex');
}
document.getElementById('annModalCloseBtn').addEventListener('click', function () { annModal.classList.add('hidden'); annModal.classList.remove('flex'); });
document.getElementById('annCancelBtn').addEventListener('click', function () { annModal.classList.add('hidden'); annModal.classList.remove('flex'); });
document.getElementById('annSaveBtn').addEventListener('click', function () {
  var button = this;
  if (button.disabled) return;
  var titleInput = document.getElementById('annTitleInput');
  var title = titleInput.value.trim();
  if (!title) {
    showToast('Enter an announcement title.', 'error');
    titleInput.focus();
    return;
  }
  var id = parseInt(document.getElementById('annIdInput').value, 10) || 0;
  var content = document.getElementById('annContentInput').value.trim();
  var type = document.getElementById('annTypeInput').value;
  var audience = document.getElementById('annAudienceInput').value;
  var isUrgent = document.getElementById('annUrgentInput').checked;
  button.disabled = true;
  fetch(APP_URL + '/admin/announcements', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'save', announcement_id: id, title: title, content: content, type: type, audience: audience, is_urgent: isUrgent }) })
    .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
    .then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to save announcement.', 'error'); return; }
      var today = new Date().toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
      if (id) {
        var ann = ANNOUNCEMENTS.find(function (a) { return a.id === id; });
        ann.title = title; ann.content = content; ann.type = type; ann.audience = audience; ann.isUrgent = isUrgent;
        showToast('Announcement updated.', 'success');
      } else {
        ANNOUNCEMENTS.unshift({ id: res.data.announcement_id, title: title, content: content, date: today, type: type, audience: audience, isUrgent: isUrgent });
        showToast('Announcement published.', 'success');
      }
      renderAnnouncements();
      annModal.classList.add('hidden'); annModal.classList.remove('flex');
    })
    .catch(function () { showToast('Failed to save announcement. Please try again.', 'error'); })
    .finally(function () { button.disabled = false; });
});
function deleteAnn(id) {
  openConfirm('Delete Announcement?', 'This announcement will be permanently removed.', function () { doDeleteAnn(id); });
}
function doDeleteAnn(id) {
  fetch(APP_URL + '/admin/announcements', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'delete', announcement_id: id }) })
    .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
    .then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to delete announcement.', 'error'); return; }
      ANNOUNCEMENTS = ANNOUNCEMENTS.filter(function (a) { return a.id !== id; });
      renderAnnouncements();
      showToast('Announcement deleted.', 'info');
    });
}

// ---------- Settings (persisted server-side: `settings` table + this admin's own users row) ----------
var settingsSaveLabel = document.getElementById('saveSettingsLabel');
var settingsSaveTimer;
document.getElementById('saveSettingsBtn').addEventListener('click', async function () {
  var btn = this;
  var payload = {
    csrf_token: CSRF_TOKEN,
    systemName: document.getElementById('set_systemName').value.trim(),
    institution: document.getElementById('set_institution').value.trim(),
    office: document.getElementById('set_office').value.trim(),
    academicYear: document.getElementById('set_academicYear').value.trim(),
    adminName: document.getElementById('set_adminName').value.trim(),
    email: document.getElementById('set_email').value.trim(),
    slaPendingDays: document.getElementById('set_slaPending').value,
    slaUnderReviewDays: document.getElementById('set_slaUnderReview').value,
    slaEvaluationDays: document.getElementById('set_slaEvaluation').value,
  };
  clearTimeout(settingsSaveTimer);
  btn.disabled = true;
  settingsSaveLabel.textContent = 'Saving…';
  btn.style.background = '#B11226';
  try {
    var response = await fetch(@json(route('admin.settings.save')), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload),
    });
    var result = await response.json();
    if (!response.ok || result.success !== true) {
      showToast(result.error || 'Failed to save settings.', 'error');
      return;
    }
    settingsSaveLabel.textContent = 'Saved!';
    btn.style.background = '#15803D';
    showToast('Settings saved successfully.', 'success');
    settingsSaveTimer = setTimeout(function () {
      settingsSaveLabel.textContent = 'Save Changes';
      btn.style.background = '#B11226';
    }, 2000);
  } catch (error) {
    showToast('Could not save settings. Try again.', 'error');
  } finally {
    btn.disabled = false;
    if (settingsSaveLabel.textContent !== 'Saved!') settingsSaveLabel.textContent = 'Save Changes';
  }
});

// ---------- Charts ----------
document.getElementById('saveTrainerEngagementBtn').addEventListener('click', function () {
  var button = this;
  var payload = {
    csrf_token: CSRF_TOKEN,
    trainer_user_id: parseInt(document.getElementById('engTrainerInput').value, 10) || 0,
    contract_reference: document.getElementById('engContractInput').value.trim(),
    approval_reference: document.getElementById('engApprovalInput').value.trim(),
    status: document.getElementById('engStatusInput').value,
    service_mode: document.getElementById('engModeInput').value.trim(),
    service_place: document.getElementById('engPlaceInput').value.trim(),
    start_date: document.getElementById('engStartInput').value,
    end_date: document.getElementById('engEndInput').value,
    training_plan: document.getElementById('engPlanInput').value.trim(),
    external_consent_reference: document.getElementById('engConsentInput').value.trim(),
    dtr_iawaar_reference: document.getElementById('engDtrInput').value.trim(),
    performance_review_reference: document.getElementById('engReviewInput').value.trim(),
    termination_note: document.getElementById('engTerminationInput').value.trim(),
  };
  button.disabled = true;
  fetch(APP_URL + '/admin/trainer-engagements', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) })
    .then(function (r) { return r.json().then(function (data) { return { ok:r.ok, data:data }; }); })
    .then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to record trainer engagement.', 'error'); button.disabled = false; return; }
      showToast('Trainer engagement recorded.', 'success');
      window.location.href = APP_URL + '/admin/dashboard?section=trainers';
    }).catch(function () { showToast('Failed to record trainer engagement.', 'error'); button.disabled = false; });
});

var QEO_FILTER = 'all';
var QEO_EVIDENCE_CONFIG = {
  9: { numerator:'Categories won', denominator:'Total categories joined' },
  10: { numerator:'Delegates without accident', denominator:'Total delegates' },
  11: { numerator:'Satisfactory or higher', denominator:'Total valid respondents' },
  12: { numerator:'Valid complaint count', denominator:'' },
  13: { numerator:'Confirmed breach count', denominator:'' },
};
function renderQeoMetrics() {
  var query = document.getElementById('qeoMetricSearch').value.toLocaleLowerCase().trim();
  var cards = Array.from(document.querySelectorAll('[data-qeo-card]'));
  var visible = 0;
  cards.forEach(function (card) {
    var matchesQuery = !query || card.dataset.search.indexOf(query) !== -1;
    var matchesFilter = QEO_FILTER === 'all' || card.dataset.source === QEO_FILTER || card.dataset.status === QEO_FILTER;
    var show = matchesQuery && matchesFilter;
    card.hidden = !show;
    if (show) visible++;
  });
  document.getElementById('qeoMetricResultCount').textContent = visible + ' of ' + cards.length + ' objectives';
  document.getElementById('qeoMetricEmpty').classList.toggle('hidden', visible !== 0);
}
document.getElementById('qeoMetricSearch').addEventListener('input', renderQeoMetrics);
document.getElementById('qeoMetricFilters').addEventListener('click', function (event) {
  var button = event.target.closest('button[data-filter]');
  if (!button) return;
  QEO_FILTER = button.dataset.filter;
  document.querySelectorAll('#qeoMetricFilters button').forEach(function (item) {
    var active = item === button;
    item.classList.toggle('is-active', active);
    item.setAttribute('aria-pressed', active ? 'true' : 'false');
  });
  renderQeoMetrics();
});
renderQeoMetrics();

var qeoObjectiveInput = document.getElementById('qeoObjectiveInput');
function syncQeoEvidenceFields() {
  var config = QEO_EVIDENCE_CONFIG[parseInt(qeoObjectiveInput.value, 10)];
  var option = qeoObjectiveInput.selectedOptions[0];
  var denominator = document.getElementById('qeoDenominatorInput');
  var denominatorWrap = document.getElementById('qeoDenominatorWrap');
  document.getElementById('qeoNumeratorLabel').textContent = config.numerator;
  document.getElementById('qeoDenominatorLabel').textContent = config.denominator;
  document.querySelector('#qeoEvidenceHint strong').textContent = option.dataset.documents;
  document.querySelector('#qeoEvidenceHint span').textContent = option.dataset.guidance;
  denominator.disabled = !config.denominator;
  denominatorWrap.classList.toggle('hidden', !config.denominator);
  if (!config.denominator) denominator.value = '';
}
qeoObjectiveInput.addEventListener('change', syncQeoEvidenceFields);
syncQeoEvidenceFields();
var qeoMeasurementDialog = document.getElementById('qeoMeasurementDialog');
document.getElementById('qeoMetricGrid').addEventListener('click', function (event) {
  var button = event.target.closest('[data-qeo-details]');
  if (!button) return;
  qeoMeasurementDialog.replaceChildren(button.closest('[data-qeo-card]').querySelector('template').content.cloneNode(true));
  lucide.createIcons({ root: qeoMeasurementDialog });
  qeoMeasurementDialog.showModal();
});
qeoMeasurementDialog.addEventListener('click', function (event) {
  var action = event.target.closest('[data-qeo-evidence-objective]');
  if (action) {
    qeoObjectiveInput.value = action.dataset.qeoEvidenceObjective;
    syncQeoEvidenceFields();
    qeoMeasurementDialog.close();
    qeoObjectiveInput.focus();
  } else if (event.target.closest('[data-qeo-procurement]')) {
    event.stopPropagation();
    qeoMeasurementDialog.close();
    setSection('equipment');
    document.querySelector('#equipmentViewTabs [data-equipment-tab="procurement"]').click();
  } else if (event.target.closest('[data-qeo-close], [data-section-link]')) {
    qeoMeasurementDialog.close();
  }
});
function openQeoEvidenceRecord(id) {
  var url = new URL(@json(route('admin.qeo.index')));
  url.searchParams.set('focus', 'qeo-evidence-' + id);
  window.location.assign(url.href);
}
document.getElementById('saveQeoEvidenceBtn').addEventListener('click', function () {
  var button = this;
  var payload = {
    csrf_token: CSRF_TOKEN,
    objective_number: parseInt(qeoObjectiveInput.value, 10),
    measurement_date: document.getElementById('qeoDateInput').value,
    numerator: document.getElementById('qeoNumeratorInput').value,
    denominator: document.getElementById('qeoDenominatorInput').value,
    evidence_reference: document.getElementById('qeoReferenceInput').value.trim(),
    notes: document.getElementById('qeoNotesInput').value.trim(),
  };
  if (payload.numerator === '' || !payload.measurement_date || !payload.evidence_reference) {
    showToast('Enter the date, result/count, and evidence reference.', 'error'); return;
  }
  var evidenceConfig = QEO_EVIDENCE_CONFIG[payload.objective_number];
  if (evidenceConfig.denominator && payload.denominator === '') {
    showToast('Enter the total used to calculate this percentage.', 'error'); return;
  }
  if (evidenceConfig.denominator && Number(payload.numerator) > Number(payload.denominator)) {
    showToast('The measured result cannot be greater than the total.', 'error'); return;
  }
  button.disabled = true;
  fetch(APP_URL + '/admin/qeo-measurements', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) })
    .then(function (r) { return r.json().then(function (data) { return { ok:r.ok, data:data }; }); })
    .then(function (res) {
      if (!res.ok) { showToast(res.data.error || 'Failed to save QEO evidence.', 'error'); button.disabled = false; return; }
      openQeoEvidenceRecord(res.data.measurement_id);
    }).catch(function () { showToast('Failed to save QEO evidence.', 'error'); button.disabled = false; });
});
document.querySelector('.qeo-ledger-list').addEventListener('click', function (event) {
  var button = event.target.closest('[data-qeo-verify]');
  if (!button || button.disabled) return;
  button.disabled = true;
  fetch(button.dataset.qeoVerify, {
    method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
  }).then(function (r) { return r.json().then(function (data) { return { ok:r.ok, data:data }; }); })
    .then(function (res) {
      if (!res.ok) {
        showToast(res.data.error || 'Failed to verify QEO evidence.', 'error');
        button.disabled = false;
        return;
      }
      openQeoEvidenceRecord(res.data.measurement_id);
    }).catch(function () { showToast('Failed to verify QEO evidence.', 'error'); button.disabled = false; });
});

// Chart color roles: slate = neutral volume (not a status), green/red/amber/blue/purple = reserved status hues
// (reused consistently from status_badge_html()), maroon = single-series brand identity only.
var CHART_INK = '#1a1a2e', CHART_MUTED = '#4B5563', CHART_GRID = '#f0f0f0', CHART_SURFACE = '#ffffff';
var CHART_NEUTRAL = '#718096', CHART_GOOD = '#2F855A', CHART_CRITICAL = '#C24152', CHART_BRAND = '#9F1023';
var topBarRadius = { topLeft: 4, topRight: 4, bottomLeft: 0, bottomRight: 0 };
var rightBarRadius = { topLeft: 0, bottomLeft: 0, topRight: 4, bottomRight: 4 };
Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
Chart.defaults.color = CHART_MUTED;
Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(35,27,31,0.94)';
Chart.defaults.plugins.tooltip.titleColor = '#fff';
Chart.defaults.plugins.tooltip.bodyColor = 'rgba(255,255,255,0.85)';
Chart.defaults.plugins.tooltip.padding = 12;
Chart.defaults.plugins.tooltip.cornerRadius = 12;
Chart.defaults.plugins.tooltip.boxPadding = 5;
Chart.defaults.plugins.tooltip.titleFont = { size: 12, weight: '600' };
Chart.defaults.plugins.tooltip.bodyFont = { size: 12 };
Chart.defaults.plugins.tooltip.displayColors = true;
Chart.defaults.plugins.tooltip.boxWidth = 8;
Chart.defaults.plugins.tooltip.boxHeight = 8;
Chart.defaults.plugins.tooltip.caretPadding = 8;
Chart.defaults.plugins.tooltip.caretSize = 6;
Chart.defaults.animation.duration = 650;
Chart.defaults.animation.easing = 'easeOutQuart';
Chart.defaults.elements.bar.borderWidth = 0;
Chart.defaults.elements.line.borderCapStyle = 'round';
Chart.defaults.elements.line.borderJoinStyle = 'round';
Chart.defaults.interaction.mode = 'index';
Chart.defaults.interaction.intersect = false;

var monthlyLabels = <?= json_encode(array_column($monthlyData, 'month')) ?>;
@include('partials.admin_dashboard_charts')
new Chart(document.getElementById('approvalTrendChart'), {
  type: 'line',
  data: { labels: monthlyLabels, datasets: [{ label: 'Approval Rate', data: <?= json_encode(array_column($monthlyData, 'rate')) ?>, borderColor: CHART_BRAND, borderWidth: 2, backgroundColor: 'rgba(177,18,38,0.08)', fill: true, tension: 0.35, pointRadius: 4, pointBackgroundColor: CHART_BRAND, pointBorderColor: CHART_SURFACE, pointBorderWidth: 2, pointHoverRadius: 6 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (ctx) { return ctx.parsed.y + '% approval rate'; } } } }, scales: { y: { min: 0, max: 100, ticks: { callback: function (v) { return v + '%'; }, color: CHART_MUTED, font: { size: 11 } }, grid: { color: CHART_GRID } }, x: { ticks: { color: CHART_MUTED, font: { size: 11 } }, grid: { display: false } } } },
});
new Chart(document.getElementById('typeBarChart'), {
  type: 'bar',
  data: { labels: MODULES.map(function (m) { return m.label; }), datasets: [{ label: 'Applications', data: MODULES.map(function (m) { return APPLICATIONS.filter(function (a) { return a.typeCode === m.code; }).length; }), backgroundColor: CHART_BRAND, borderRadius: rightBarRadius, borderSkipped: false, maxBarThickness: 14 }] },
  options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { font: { size: 11 }, color: CHART_MUTED, precision: 0 }, grid: { color: CHART_GRID } }, y: { ticks: { font: { size: 10 }, color: '#6B7280' }, grid: { display: false } } } },
});
new Chart(document.getElementById('monthlyVolumeChart'), {
  type: 'bar',
  data: { labels: monthlyLabels, datasets: [
    { label: 'Submitted', data: <?= json_encode(array_column($monthlyData, 'submitted')) ?>, backgroundColor: CHART_NEUTRAL, borderRadius: topBarRadius, borderSkipped: false, maxBarThickness: 8 },
    { label: 'Approved', data: <?= json_encode(array_column($monthlyData, 'approved')) ?>, backgroundColor: CHART_GOOD, borderRadius: topBarRadius, borderSkipped: false, maxBarThickness: 8 },
    { label: 'Rejected', data: <?= json_encode(array_column($monthlyData, 'rejected')) ?>, backgroundColor: CHART_CRITICAL, borderRadius: topBarRadius, borderSkipped: false, maxBarThickness: 8 },
  ] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, boxWidth: 8, boxHeight: 8, color: '#6B7280', usePointStyle: true, pointStyle: 'circle' } } }, scales: { x: { ticks: { font: { size: 11 }, color: CHART_MUTED }, grid: { display: false } }, y: { beginAtZero: true, ticks: { font: { size: 11 }, color: CHART_MUTED, precision: 0 }, grid: { color: CHART_GRID } } } },
});

var auditionUrl = new URL(window.location.href);
var initialApplicationStatus = auditionUrl.searchParams.get('status');
var applicationStatusSelect = document.getElementById('statusFilterSelect');
if (requestedSection === 'applications' && Array.from(applicationStatusSelect.options).some(function (option) {
  return option.value === initialApplicationStatus;
})) {
  applicationStatusSelect.value = initialApplicationStatus;
  state.filterStatus = initialApplicationStatus;
}
renderApplications();
var decisionId = auditionUrl.searchParams.get('audition_decision');
var auditionId = decisionId || auditionUrl.searchParams.get('video_screening');
if (requestedSection === 'applications' && /^\d+$/.test(auditionId || '')) {
  var auditionApplication = APPLICATIONS.find(function (app) {
    return app.appId === Number(auditionId) && app.typeCode === 'audition_recruitment';
  });
  if (auditionApplication) {
    openViewApp(auditionApplication.code);
    if (decisionId) {
      document.addEventListener('DOMContentLoaded', function () {
        var reviewTab = document.getElementById('reviewDecisionTab');
        reviewTab.click();
        reviewTab.focus({preventScroll: true});
      });
    }
  }
  auditionUrl.searchParams.delete('video_screening');
  auditionUrl.searchParams.delete('audition_decision');
  window.history.replaceState({}, '', auditionUrl.pathname + auditionUrl.search + auditionUrl.hash);
}
</script>

</body>
</html>
