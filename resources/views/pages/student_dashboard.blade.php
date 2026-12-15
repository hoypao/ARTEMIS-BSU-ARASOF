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
<script src="<?= APP_URL ?>/assets/js/qrcode-core.js"></script>
<script src="<?= APP_URL ?>/assets/js/qrcode-utf8.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern.css?v=<?= filemtime(public_path('assets/css/modern.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/student-journey.css?v=<?= filemtime(public_path('assets/css/student-journey.css')) ?>">
<script src="<?= APP_URL ?>/assets/js/student-journey.js?v=<?= filemtime(public_path('assets/js/student-journey.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/student-workspace.css?v=<?= filemtime(public_path('assets/css/student-workspace.css')) ?>">
<script src="<?= APP_URL ?>/assets/js/student-workspace.js?v=<?= filemtime(public_path('assets/js/student-workspace.js')) ?>" defer></script>
@include('partials.section_navigation')
<link rel="stylesheet" href="{{ asset('assets/css/workspace-topbar.css') }}?v={{ filemtime(public_path('assets/css/workspace-topbar.css')) }}">
<script src="<?= APP_URL ?>/assets/js/shell-scroll.js" defer></script>
<style>
  .role-sidebar--student .role-sidebar-user { grid-template-columns:40px minmax(0,1fr) 24px; gap:.6rem; margin-top:0; padding-top:0; border-top:0; }
  .role-sidebar--student .role-sidebar-user-avatar { width:40px; height:40px; border-radius:12px; font-size:.8rem; }
  .role-sidebar--student .role-sidebar-user strong { font-size:.875rem; line-height:1.35; white-space:normal; overflow-wrap:anywhere; }
  .role-sidebar--student .role-sidebar-user small { margin-top:.15rem; color:#fff; font-size:.75rem; line-height:1.4; font-weight:600; white-space:normal; overflow-wrap:anywhere; }
  .role-sidebar--student .role-sidebar-user .student-sidebar-course { color:#ffe7ec; font-weight:500; }
  .role-sidebar--student .role-sidebar-secure { width:24px; height:24px; }
  .role-sidebar--student .role-sidebar-secure svg { width:16px; height:16px; }
  /* Scroll progress bar — sits above the sidebar/header, fills with scroll depth */

  /* Hide the native scrollbar while keeping scroll behavior — the bar above is the scroll indicator, matching the landing page.
     `clip` rather than `hidden`: both stop sideways scrolling, but `hidden`
     makes html/body a scroll container, which silently kills position:sticky
     for every descendant — the top bar would just scroll away with the
     content. `clip` has no scrollport, so the floating bar actually sticks. */
  html, body { overflow-x: clip; scrollbar-width: none; -ms-overflow-style: none; }
  html::-webkit-scrollbar, body::-webkit-scrollbar { display: none; width: 0; height: 0; }
  body { font-family: 'Inter', system-ui, sans-serif; background:#F7F5F2; }
  .dash-input:focus { border-color:#B11226; }

</style>
<link rel="stylesheet" href="{{ asset('assets/css/student-records.css') }}?v={{ filemtime(public_path('assets/css/student-records.css')) }}">
<script defer src="{{ asset('assets/js/student-records.js') }}?v={{ filemtime(public_path('assets/js/student-records.js')) }}"></script>
</head>
<body class="student-liquid" data-notification-scope="student:<?= (int) (current_user()['user_id'] ?? 0) ?>">
@include('partials.loading_screen')
<div id="scrollProgressBar"></div>

<div class="min-h-screen flex bg-background">
  <!-- Sidebar - desktop only -->
  <aside class="shell-sidebar role-sidebar role-sidebar--student float-shadow-brand hidden lg:flex flex-col w-64 pt-0 fixed z-30">
    <div class="role-sidebar-head">
      <div class="role-sidebar-user">
        <span class="role-sidebar-user-avatar">
          <?php if ($profilePhotoUrl): ?><img src="<?= e($profilePhotoUrl) ?>" alt="<?= e($fullName) ?>"><?php else: ?><?= e($initials) ?><?php endif; ?>
        </span>
        <div>
          <strong>{{ $fullName }}</strong>
          <small>{{ $studentRoleLabel }}</small>
          @if (!empty($user['course']))
            <small class="student-sidebar-course">{{ $user['course'] }}</small>
          @endif
        </div>
        <span class="role-sidebar-secure" title="Secure student session"><i data-lucide="shield-check"></i></span>
      </div>
    </div>

    <nav class="role-sidebar-nav" aria-label="{{ $studentWorkspaceLabel }} workspace">
      <div class="role-nav-caption">Workspace</div>
      <button type="button" data-tab="dashboard" data-active="true" aria-current="page" class="role-nav-btn dash-nav-btn">
        <i data-lucide="layout-dashboard"></i><span>Overview</span>
      </button>
      <button type="button" data-tab="rpag" class="role-nav-btn dash-nav-btn">
        <i data-lucide="users-round"></i><span>My RPAG</span>
      </button>
      <button type="button" data-tab="applications" class="role-nav-btn dash-nav-btn">
        <i data-lucide="files"></i><span>Applications</span>
      </button>
      <button type="button" data-tab="support" class="role-nav-btn dash-nav-btn">
        <i data-lucide="life-buoy"></i><span>Support</span>
      </button>
      <button type="button" data-tab="profile" class="role-nav-btn dash-nav-btn">
        <i data-lucide="circle-user-round"></i><span>Profile</span>
      </button>
    </nav>

    <div class="student-sidebar-actions">
      <button type="button" id="sidebarApplyBtn" class="student-sidebar-apply">
        <span><i data-lucide="file-plus-2"></i></span>
        <span><strong>Submit application</strong><small>Start a service request</small></span>
        <i data-lucide="arrow-up-right"></i>
      </button>
    </div>
  </aside>

  <!-- Main Content -->
  <div class="shell-main flex-1 flex flex-col min-h-screen">
    <x-workspace-topbar :title="$studentWorkspaceLabel . ' Overview'">
      <x-slot:context>Student workspace</x-slot:context>

      <div class="student-topbar-search relative hidden sm:block">
        <label for="appSearchInput" class="sr-only">Search applications</label>
        <i data-lucide="search" aria-hidden="true"></i>
        <input id="appSearchInput" placeholder="Search applications...">
      </div>

      <button type="button" id="mobileApplyBtn" class="workspace-topbar-new lg:hidden" aria-label="New application">
        <i data-lucide="plus" aria-hidden="true"></i>
      </button>

      @include('partials.workspace_notifications', [
        'notifItems' => $notifications, 'centerLabel' => 'Student activity center',
        'liveVideoNotifications' => true,
        'scopeLabel' => 'Your applications and announcements', 'scopeIcon' => 'inbox',
      ])
      @include('partials.role_profile_menu', [
        'profileId' => 'student',
        'profileName' => $fullName,
        'profileEmail' => $user['email'] ?? '',
        'profileRole' => $studentRoleLabel,
        'profileInitials' => $initials,
        'profilePhotoUrl' => $profilePhotoUrl,
        'profileShowHome' => true,
      ])
    </x-workspace-topbar>

    <main class="flex-1 p-4 sm:p-6 lg:p-8 pb-24 lg:pb-8">

      <?php if ($flashSuccess = flash_get('success')): ?>
        <div class="rounded-2xl p-4 mb-4 sm:mb-6 border text-sm font-medium" style="background:#DCFCE7; border-color:#22C55E; color:#15803D;"><?= e($flashSuccess) ?></div>
      <?php endif; ?>
      <?php if ($flashError = flash_get('error')): ?>
        <div class="rounded-2xl p-4 mb-4 sm:mb-6 border text-sm font-medium" style="background:#FEE2E2; border-color:#EF4444; color:#B91C1C;"><?= e($flashError) ?></div>
      <?php endif; ?>

      <!-- DASHBOARD TAB -->
      <div class="tab-panel flex flex-col gap-4 sm:gap-6" data-panel="dashboard">
        @include('partials.student_overview')
      </div>

      <!-- MY RPAG TAB -->
      <div class="tab-panel hidden flex-col gap-4 sm:gap-5" data-panel="rpag">
        @include('partials.student_rpag')
      </div>

      <!-- APPLICATIONS TAB -->
      <div class="tab-panel hidden flex-col gap-4 sm:gap-6" data-panel="applications">
        <x-student-workspace-banner label="Your submissions" description="Find an audition, submit your evidence, and follow your progress." :show-application-action="true">
          <x-slot:heading>My <span>applications</span></x-slot:heading>
        </x-student-workspace-banner>


        @include('partials.student_application_journey', ['registerTimeline' => true])
        @include('partials.student_recruitment_guide')

        <section class="student-application-summary" aria-label="Application summary">
          <article><span class="is-blue"><i data-lucide="files"></i></span><div><strong data-student-count="total"><?= count($applications) ?></strong><small>Total records</small></div></article>
          <article><span class="is-gold"><i data-lucide="scan-search"></i></span><div><strong data-student-count="review"><?= (int) $statusCounts['Under Review'] + (int) $statusCounts['Evaluation'] ?></strong><small>In review</small></div></article>
          <article><span class="is-green"><i data-lucide="badge-check"></i></span><div><strong data-student-count="Approved"><?= (int) $statusCounts['Approved'] ?></strong><small>Approved</small></div></article>
          <article><span class="is-gold"><i data-lucide="file-warning"></i></span><div><strong data-student-count="Incomplete"><?= (int) $statusCounts['Incomplete'] ?></strong><small>Needs correction</small></div></article>
        </section>

        <section class="student-applications-register">
          <header class="student-applications-register-head">
            <div><small>APPLICATION REGISTER</small><h2>My application records</h2><p>Track every submission, its current owner, and your next required action.</p></div>
          </header>

        <?php if (!$applications): ?>
          <div class="student-applications-empty"><i data-lucide="inbox"></i><strong>No applications yet</strong><span>Choose New application to start a service request.</span></div>
        <?php endif; ?>

        <div class="student-applications-mobile sm:hidden flex flex-col gap-3">
          <?php foreach ($applications as $app): ?>
            <article class="app-row student-application-card" data-code="<?= e($app['application_code']) ?>" data-progress-app="<?= (int) $app['application_id'] ?>" data-search="<?= e(strtolower($app['application_code'] . ' ' . $app['type_name'] . ' ' . $app['status'] . ' ' . $app['current_owner'])) ?>">
              <header>
                <span class="student-application-type-icon"><i data-lucide="<?= e($typeIcons[$app['type_code']] ?? 'file-text') ?>"></i></span>
                <div>
                  <div class="student-application-card-title"><?= e($app['type_name']) ?></div>
                  <div class="student-application-code"><?= e($app['application_code']) ?></div>
                </div>
                <span data-progress-status="<?= (int) $app['application_id'] ?>"><?= status_badge_html($app['status']) ?></span>
              </header>
              <div class="student-application-card-progress" data-progress-bars="<?= (int) $app['application_id'] ?>" aria-label="Application progress">
                <?php foreach (\App\Services\StudentApplicationProgress::steps($app) as $step): ?><span class="is-<?= e($step['state']) ?>" title="<?= e($step['label'].' · '.$step['state']) ?>"></span><?php endforeach; ?>
              </div>
              <div class="student-application-owner">
                <i data-lucide="user-round-check"></i><div><small>Current owner</small><strong><span data-progress-owner><?= e($app['current_owner']) ?></span></strong><p><span data-progress-next><?= e($app['next_action']) ?></span></p></div>
              </div>
              <footer><span><i data-lucide="calendar-days"></i><?= format_date($app['submitted_at']) ?> &middot; <span data-progress-label="<?= (int) $app['application_id'] ?>"><?= e(\App\Services\StudentApplicationProgress::stages($app['type_code'])[$app['current_stage'] - 1]) ?></span></span><button type="button" class="view-app-btn student-secondary-action" data-app="<?= (int) $app['application_id'] ?>"><i data-lucide="file-search"></i> Open details</button></footer>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($applications): ?>
        <div class="student-applications-table-wrap hidden sm:block">
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead><tr style="background:#F9FAFB;">

                <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500">Application</th>
                <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500">Submitted</th>
                <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500">Status</th>
                <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500">Progress</th>
                <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500">Current reviewer</th>
                <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500">Action</th>
              </tr></thead>
              <tbody>
                <?php foreach ($applications as $app): ?>
                  <tr class="app-row" data-code="<?= e($app['application_code']) ?>" data-progress-app="<?= (int) $app['application_id'] ?>" data-search="<?= e(strtolower($app['application_code'] . ' ' . $app['type_name'] . ' ' . $app['status'] . ' ' . $app['current_owner'])) ?>">

                    <td class="px-5 py-4"><div class="student-table-type"><span><i data-lucide="<?= e($typeIcons[$app['type_code']] ?? 'file-text') ?>"></i></span><div><strong><?= e($app['type_name']) ?></strong><span class="student-application-code"><?= e($app['application_code']) ?></span></div></div></td>
                    <td class="px-5 py-4 text-xs text-gray-500"><?= format_date($app['submitted_at']) ?></td>
                    <td class="px-5 py-4"><span data-progress-status="<?= (int) $app['application_id'] ?>"><?= status_badge_html($app['status']) ?></span></td>
                    <td class="px-5 py-4 w-48">
              <div class="student-table-progress" data-progress-bars="<?= (int) $app['application_id'] ?>" aria-label="Application progress">
                <?php foreach (\App\Services\StudentApplicationProgress::steps($app) as $step): ?><span class="is-<?= e($step['state']) ?>" title="<?= e($step['label'].' · '.$step['state']) ?>"></span><?php endforeach; ?>
              </div>
                      <div class="text-xs text-gray-400 mt-0.5"><span data-progress-label="<?= (int) $app['application_id'] ?>"><?= e(\App\Services\StudentApplicationProgress::stages($app['type_code'])[$app['current_stage'] - 1]) ?></span></div>
                    </td>
                    <td class="px-5 py-4 min-w-48"><div class="text-xs font-semibold" style="color:#1a1a2e;"><span data-progress-owner><?= e($app['current_owner']) ?></span></div><div class="mt-0.5 text-[10px] leading-relaxed text-gray-400"><span data-progress-next><?= e($app['next_action']) ?></span></div></td>
                    <td class="px-5 py-4"><button type="button" class="view-app-btn student-table-action" data-app="<?= (int) $app['application_id'] ?>" aria-label="Open <?= e($app['application_code']) ?> details"><i data-lucide="file-search"></i><span>Open</span></button></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php endif; ?>
        </section>

        <?php $correctionRequests = array_values(array_filter($applications, fn ($item) => $item['status'] === 'Incomplete' && !in_array($item['type_code'], ['pathfit_exemption', 'appeal_admission'], true))); ?>
        <?php foreach ($correctionRequests as $correctionApp): ?>
          <?php $replaceVideo = (bool) $correctionApp['audition_video_correction_requested']; ?>
          <section id="application-evidence-<?= (int) $correctionApp['application_id'] ?>" class="modern-card rounded-2xl border p-4 sm:p-5" style="background:#FFF7ED;border-color:#FED7AA;">
            <div class="flex items-start gap-3 mb-4">
              <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#FFEDD5;color:#C2410C;"><i data-lucide="file-warning" class="w-5 h-5"></i></div>
              <div><h3 class="text-sm font-semibold" style="color:#9A3412;"><?= $replaceVideo ? 'Replace your audition video' : 'Corrections required before OCA can continue' ?></h3><p class="text-xs mt-0.5 text-gray-600">Application <?= e($correctionApp['application_code']) ?></p><p class="text-xs font-medium mt-2" style="color:#C2410C;">OCA instruction: <?= e($correctionApp['remarks'] ?: 'Upload the corrected or missing supporting evidence requested by OCA.') ?></p></div>
            </div>
            <form method="POST" action="<?= e(APP_URL) ?>/applications/resubmit" enctype="multipart/form-data" class="flex flex-col gap-3">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="application_id" value="<?= (int) $correctionApp['application_id'] ?>">
              <?php if ($replaceVideo): ?>
                <input type="hidden" name="video_revision" value="<?= (int) $correctionApp['audition_video_revision'] ?>">
                <label class="rounded-xl border border-orange-100 bg-white p-3 text-sm text-gray-600">
                  <span class="font-medium block mb-1 text-gray-900">Replacement video <span class="text-red-700 text-xs">Required</span></span>
                  <span class="block mb-2 text-xs">MP4 or MOV · up to 100 MB</span>
                  <input type="file" name="audition_video" required accept=".mp4,.mov,video/mp4,video/quicktime" class="block w-full text-sm">
                </label>
                <label class="text-sm font-medium text-gray-700">
                  Note for OCA <span class="text-xs font-normal text-gray-500">(optional)</span>
                  <textarea name="correction_note" rows="2" maxlength="1000" class="modern-input mt-1.5 w-full rounded-xl border border-orange-100 px-3 py-2.5 text-sm"><?= e(old('correction_note', '')) ?></textarea>
                </label>
                <div class="flex flex-wrap items-center justify-between gap-3">
                  <p class="text-xs text-gray-600">The video is stored privately on ARTEMIS and goes to OCA for screening on this application.</p>
                  <button type="submit" class="modern-btn px-4 py-2.5 rounded-xl text-sm font-semibold text-white" style="background:#C2410C;">Submit replacement video</button>
                </div>
              <?php else: ?>
              <div class="grid sm:grid-cols-2 gap-3">
                <label class="rounded-xl border border-orange-100 bg-white p-3 text-xs text-gray-600"><span class="font-medium block mb-2" style="color:#1a1a2e;">Document type *</span><select name="document_type" required class="modern-input w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs"><option value="Corrected / Supplemental Document">General correction / supplemental evidence</option><?php foreach (array_keys(application_document_requirements()[$correctionApp['type_code']] ?? []) as $docKey): ?><option value="<?= e(ARTEMIS_DOCUMENT_CATALOG[$docKey] ?? $docKey) ?>"><?= e(ARTEMIS_DOCUMENT_CATALOG[$docKey] ?? $docKey) ?></option><?php endforeach; ?></select></label>
                <label class="rounded-xl border border-orange-100 bg-white p-3 text-xs text-gray-600"><span class="font-medium block mb-2" style="color:#1a1a2e;">Corrected / supplemental documents *</span><input type="file" name="documents[]" multiple required accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-xs"></label>
              </div>
              <div><label class="text-xs font-medium text-gray-600 block mb-1.5">Updated explanation (optional)</label><textarea name="details" rows="2" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-orange-100 text-sm focus:outline-none" placeholder="Add a corrected explanation only if OCA requested one."><?= e($correctionApp['details'] ?? '') ?></textarea></div>
              <div class="flex flex-wrap items-center justify-between gap-3"><p class="text-xs text-gray-600">Upload a PDF or image up to 10 MB. Your application goes back to OCA when all required files are available.</p><button type="submit" class="modern-btn px-4 py-2.5 rounded-xl text-xs font-semibold text-white" style="background:#C2410C;">Save corrected files</button></div>
              <?php endif; ?>
            </form>
          </section>
        <?php endforeach; ?>

        <?php $pathfitEvidenceRequests = array_values(array_filter($applications, fn ($item) => $item['type_code'] === 'pathfit_exemption' && (int) $item['current_stage'] === 2 && !in_array($item['status'], ['Approved', 'Rejected'], true))); ?>
        <?php foreach ($pathfitEvidenceRequests as $pathfitApp): ?>
          <section id="application-evidence-<?= (int) $pathfitApp['application_id'] ?>" class="modern-card rounded-2xl border p-4 sm:p-5" style="background:#EFF6FF;border-color:#BFDBFE;">
            <div class="flex items-start gap-3 mb-4">
              <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#DBEAFE;color:#1D4ED8;"><i data-lucide="clipboard-check" class="w-5 h-5"></i></div>
              <div><h3 class="text-sm font-semibold" style="color:#1E3A8A;">Submit end-of-semester PATHFit evidence</h3><p class="text-xs mt-0.5" style="color:#475569;"><?= e($pathfitApp['application_code']) ?> passed initial qualification. Submit the final records for OCA review.</p><?php if (!empty($pathfitApp['remarks'])): ?><p class="text-xs font-medium mt-2" style="color:#1D4ED8;">OCA instruction: <?= e($pathfitApp['remarks']) ?></p><?php endif; ?></div>
            </div>
            <form method="POST" action="<?= e(APP_URL) ?>/applications/pathfit-evidence" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-3">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="application_id" value="<?= (int) $pathfitApp['application_id'] ?>">
              <?php foreach (pathfit_final_document_requirements() as $key => $required): ?>
                <?php $label = ARTEMIS_DOCUMENT_CATALOG[$key]; $alreadySubmitted = in_array($label, array_column($documentsByApp[$pathfitApp['application_id']] ?? [], 'document_type'), true); ?>
                <label class="rounded-xl border border-blue-100 bg-white p-3 text-xs text-gray-600"><span class="font-medium block mb-2" style="color:#1a1a2e;"><?= e($label) ?><?= $alreadySubmitted ? ' (already submitted; upload only to supplement or replace)' : ($required ? ' *' : ' (optional)') ?></span><input type="file" name="doc_<?= e($key) ?>" accept=".pdf,.jpg,.jpeg,.png" <?= $required && !$alreadySubmitted ? 'required' : '' ?> class="block w-full text-xs"></label>
              <?php endforeach; ?>
              <div class="sm:col-span-2 flex items-center justify-between gap-3"><p class="text-[10px] text-gray-500">PDF or image, up to 10MB each. OCA reviews the final evidence.</p><button type="submit" class="modern-btn px-4 py-2.5 rounded-xl text-xs font-semibold text-white flex-shrink-0" style="background:#1D4ED8;">Submit Evidence</button></div>
            </form>
          </section>
        <?php endforeach; ?>

      </div>

      <!-- SUPPORT TAB -->
      <div class="tab-panel hidden flex-col gap-4 sm:gap-5" data-panel="support">
        @include('partials.student_support')
      </div>

      <!-- PROFILE TAB -->
      <div class="tab-panel hidden flex-col gap-4 sm:gap-5" data-panel="profile">
        @include('partials.student_profile')
        <button type="button" class="ar-benefit-link" data-tab-link="support" data-jump="myEligibility"><i data-lucide="badge-check"></i> Benefits &amp; eligibility <i data-lucide="arrow-right"></i></button>
        <a href="<?= e(APP_URL) ?>" class="student-text-action lg:hidden"><i data-lucide="house"></i> Back to Home</a>
      </div>
    </main>

    <!-- Mobile Bottom Navigation -->
    <nav class="shell-mobilenav float-glass float-shadow lg:hidden fixed z-30">
      <div class="flex items-stretch">
        <button type="button" data-tab-link="dashboard" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="dashboard">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all" style="background:#FEE2E2;"><i data-lucide="layout-dashboard" class="w-4 h-4 transition-all" style="color:#B11226;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#B11226;">Overview</span>
        </button>
        <button type="button" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="rpag">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="users-round" class="w-4 h-4 transition-all" style="color:#4B5563;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">My RPAG</span>
        </button>
        <button type="button" data-tab-link="applications" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="applications">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="file-text" class="w-4 h-4 transition-all" style="color:#4B5563;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Applications</span>
        </button>
        <button type="button" data-tab-link="support" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="support">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="life-buoy" class="w-4 h-4 transition-all" style="color:#4B5563;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Support</span>
        </button>
        <button type="button" data-tab-link="profile" class="mobile-nav-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 transition-all" data-tab="profile">
          <div class="mobile-nav-icon-wrap w-10 h-8 flex items-center justify-center rounded-xl transition-all"><i data-lucide="user" class="w-4 h-4 transition-all" style="color:#4B5563;"></i></div>
          <span class="mobile-nav-label text-[10px] font-medium leading-none" style="color:#4B5563;">Profile</span>
        </button>
      </div>
    </nav>
  </div>
</div>

<!-- New application -->
<dialog id="studentApplicationDialog" class="student-apply-dialog" aria-labelledby="applyTypeTitle">
  <div id="applyTypeModal" class="student-apply-step">
    <header class="student-application-modal-header">
      <div class="student-application-modal-title">
        <span aria-hidden="true"><i data-lucide="file-plus-2"></i></span>
        <div><small>Student Artist Services</small><h3 id="applyTypeTitle" tabindex="-1">Submit a new application</h3><p>Choose a service to see what you need to submit.</p></div>
      </div>
      <div class="student-application-modal-header-side"><span><i data-lucide="shield-check" aria-hidden="true"></i> OCA coordinated</span><button type="button" class="apply-modal-close" aria-label="Close new application"><i data-lucide="x" aria-hidden="true"></i></button></div>
    </header>
    <div class="student-application-type-grid">
      <?php foreach ($applicationTypes as $type): ?>
        <button type="button" class="apptype-btn student-application-type-card"
          data-type-id="<?= (int) $type['type_id'] ?>" data-type-code="<?= e($type['code']) ?>" data-type-name="<?= e($type['name']) ?>">
          <span class="student-application-type-card-icon"><i data-lucide="<?= e($typeIcons[$type['code']] ?? 'file-text') ?>"></i></span>
          <span class="student-application-type-card-copy"><strong><?= e($type['name']) ?></strong><small>{{ $type['code'] === 'pathfit_exemption' ? 'Submit your requirements for OCA review.' : $type['description'] }}</small></span>
          <i data-lucide="chevron-right" class="student-application-type-arrow" aria-hidden="true"></i>
        </button>
      <?php endforeach; ?>
    </div>
    <footer class="student-application-type-footer"><i data-lucide="info" aria-hidden="true"></i><span>Your saved profile is used automatically. Each service lists the documents you need.</span></footer>
  </div>

  <div id="applyFormModal" class="student-apply-step student-application-form-panel" hidden>
    <form method="POST" action="{{ route('applications.apply') }}" enctype="multipart/form-data" data-upload-complete-url="{{ route('student.dashboard', ['tab' => 'applications']) }}">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="type_id" id="selectedTypeId">
      <header class="student-application-modal-header">
        <div class="student-application-modal-title">
          <span aria-hidden="true" id="selectedTypeIcon"><i data-lucide="file-text"></i></span>
          <div><small id="applicationStepLabel">Step 1 of 2</small><h3 id="selectedTypeName" tabindex="-1" aria-describedby="applicationStepLabel">Application</h3><p id="applicationStepHint">Review your profile and fill in your application details.</p></div>
        </div>
        <div class="student-application-modal-header-side"><span><i data-lucide="lock-keyhole" aria-hidden="true"></i> Private evidence</span><button type="button" class="apply-modal-close" aria-label="Close application form"><i data-lucide="x" aria-hidden="true"></i></button></div>
      </header>

      <ol class="student-application-form-progress" aria-label="Application steps">
        <li data-application-progress="details" aria-current="step"><b><span>1</span><i data-lucide="check" aria-hidden="true"></i></b><strong>Application details</strong></li>
        <li data-application-progress="evidence"><b>2</b><strong>Evidence</strong></li>
      </ol>

      <div id="applyDetailsScreen" data-application-screen="details" class="student-application-form-body px-5 py-4 flex flex-col gap-3.5 overflow-y-auto">
        <section class="student-apply-profile" aria-labelledby="studentApplyProfileTitle">
          <div class="student-form-section-heading"><span><i data-lucide="user-round" aria-hidden="true"></i></span><div><strong id="studentApplyProfileTitle">Student profile</strong><small>Filled from your ARTEMIS account</small></div></div>
          <dl class="student-application-profile-summary">
          <?php foreach ([
              ['First Name', $user['first_name']],
              ['Last Name', $user['last_name']],
              ['Student ID', $user['id_number'] ?? ''],
              ['Course & Year', $user['course'] ?? ''],
              ['Contact Number', $user['contact_number'] ?? ''],
              ['GWA', $profile['gwa'] ?? ''],
          ] as [$label, $value]): ?>
            <div><dt><?= e($label) ?></dt><dd><?= e(trim((string) $value) !== '' ? (string) $value : 'Not recorded') ?></dd></div>
          <?php endforeach; ?>
          </dl>
        </section>

        <div id="profileFieldsContainer" class="student-service-form-section hidden flex-col">
          <div class="student-service-form-heading"><span><i data-lucide="mic-vocal" aria-hidden="true"></i></span><div><strong>Audition details</strong><small>Choose one open audition call per application.</small></div></div>
          <div>
            <label for="auditionCallInput" class="text-xs font-medium text-gray-600 block mb-1">Published Audition Call</label>
            <select name="audition_call_id" id="auditionCallInput" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
              <option value="">Select an open audition call&hellip;</option>
              <?php foreach ($publishedAuditionCalls as $call): ?>
                @php($alreadyApplied = isset($applicationsByCall[$call['audition_call_id']]))
                <option value="{{ $call['audition_call_id'] }}" data-category-id="{{ $call['talent_category_id'] }}" data-criteria="{{ $call['selection_criteria'] ?? '' }}" data-conflict="{{ isset($auditionTimes[$call['audition_at']]) && !$alreadyApplied ? 'Another audition you applied for starts at this time.' : '' }}" @disabled($alreadyApplied)>{{ $auditionLabels[$call['audition_call_id']]['option'] }}{{ $alreadyApplied ? ' · Already applied' : '' }}</option>
              <?php endforeach; ?>
            </select>
            <div class="student-audition-criteria">
              <i data-lucide="clipboard-list" aria-hidden="true"></i>
              <div><strong>Audition criteria</strong><p id="selectedCallCriteria" aria-live="polite"></p></div>
            </div>
            <p id="selectedCallConflict" class="audition-call-note" aria-live="polite"></p>
            <?php if (!$publishedAuditionCalls): ?><p class="text-xs mt-1" style="color:#B45309;">No approved audition call is currently open for registration.</p><?php endif; ?>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="talentCategoryInput" class="text-xs font-medium text-gray-600 block mb-1">Talent / Discipline</label>
              <select name="talent_category_id" id="talentCategoryInput" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <option value="">Select a discipline&hellip;</option>
                <?php foreach ($talentCategories as $cat): ?>
                  <option value="<?= (int) $cat['category_id'] ?>" data-name="<?= e(mb_strtolower($cat['name'])) ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="auditionProficiencyInput" class="text-xs font-medium text-gray-600 block mb-1">Proficiency Level</label>
              <select id="auditionProficiencyInput" name="proficiency_level" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
                <?php foreach (['Beginner', 'Intermediate', 'Advanced', 'Expert'] as $level): ?>
                  <option value="<?= e($level) ?>" <?= $level === 'Intermediate' ? 'selected' : '' ?>><?= e($level) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          @include('partials.audition_applicant_guidance')
          <div class="student-multitalent-block">
            <div class="student-upload-field-heading"><div><label>Additional talents</label><p>Optional — add up to four more disciplines. The résumé analysis suggests categories, but a trainer confirms them.</p></div><button type="button" id="addTalentDeclaration" class="student-inline-action"><i data-lucide="plus"></i>Add talent</button></div>
            <div id="additionalTalentDeclarations" class="student-additional-talents"></div>
            <template id="additionalTalentTemplate">
              <div class="student-additional-talent-row">
                <select name="additional_talent_category_ids[]" class="dash-input modern-input additional-talent-category">
                  <option value="">Select another discipline&hellip;</option>
                  <?php foreach ($talentCategories as $cat): ?><option value="<?= (int) $cat['category_id'] ?>" data-name="<?= e(mb_strtolower($cat['name'])) ?>"><?= e($cat['name']) ?></option><?php endforeach; ?>
                </select>
                <select name="additional_proficiency_levels[]" class="dash-input modern-input"><option>Beginner</option><option selected>Intermediate</option><option>Advanced</option><option>Expert</option></select>
                <button type="button" class="student-remove-talent" aria-label="Remove additional talent"><i data-lucide="x"></i></button>
              </div>
            </template>
          </div>
          <div>
            <label for="portfolioNoteInput" class="text-xs font-medium text-gray-600 block mb-1">Portfolio / Notes <span class="text-gray-400">(optional)</span></label>
            <input type="text" id="portfolioNoteInput" name="portfolio_note" placeholder="Link to a reel, or a short note about your experience" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none">
          </div>
        </div>

        <div id="stipendFieldsContainer" class="student-service-form-section hidden flex-col">
          <div class="student-service-form-heading"><span><i data-lucide="wallet-cards"></i></span><div><strong>Stipend details</strong><small>Declare the hours for initial screening.</small></div></div>
          <div>
            <label for="hoursClaimedInput" class="text-xs font-medium text-gray-600 block mb-1">Claimed training and performance hours</label>
            <input type="number" id="hoursClaimedInput" name="hours_claimed" min="0" step="0.5" placeholder="e.g. 24" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none">
            <p class="text-xs text-gray-400 mt-1">This declaration is not the payable amount. OCA computes the stipend at Php 60.00/hour only from verified attendance records (Art. IX, Sec. 29).</p>
          </div>
        </div>

        <div id="bantogFieldsContainer" class="student-service-form-section hidden flex-col">
          <div class="student-service-form-heading"><span><i data-lucide="award"></i></span><div><strong>BANTOG category</strong><small>Select the discipline supported by your evidence.</small></div></div>
          <div>
            <label for="bantogCategoryInput" class="text-xs font-medium text-gray-600 block mb-1">Larangan (Discipline Applied For)</label>
            <select id="bantogCategoryInput" name="bantog_category" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white">
              <option value="">Select a discipline&hellip;</option>
              <?php foreach ([
                  'BANTOG sa Larangan ng Katutubong Sayaw',
                  'BANTOG sa Larangan ng Modernong Sayaw',
                  'BANTOG sa Larangan ng Teatro',
                  'BANTOG sa Larangan ng Koro',
                  'BANTOG sa Larangan ng Rondalla',
                  'BANTOG sa Larangan ng Banda',
                  'BANTOG sa Larangan ng Sining Biswal',
                  'BANTOG sa Larangan ng Arkitektura',
                  'BANTOG sa Larangan ng Panitikan',
              ] as $bantogCat): ?>
                <option value="<?= e($bantogCat) ?>"><?= e($bantogCat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div id="pathfitFieldsContainer" class="student-service-form-section hidden flex-col">
          <div class="student-service-form-heading"><span><i data-lucide="book-open-check"></i></span><div><strong>PATHFit class details</strong><small>Enter the class and term for your OCA request.</small></div></div>
          <div class="grid sm:grid-cols-2 gap-3">
            <div>
              <label class="text-xs font-medium text-gray-600 block mb-1">PATHFit subject code</label>
              <input type="text" name="pathfit_subject_code" maxlength="50" placeholder="e.g. PATHFIT 2" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none">
            </div>
            <div>
              <label class="text-xs font-medium text-gray-600 block mb-1">Section</label>
              <input type="text" name="pathfit_section" maxlength="100" placeholder="e.g. BSCpE-2201" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none">
            </div>
            <div>
              <label class="text-xs font-medium text-gray-600 block mb-1">Semester</label>
              <select name="pathfit_semester" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none bg-white"><option value="">Select semester&hellip;</option><option value="1st">1st</option><option value="2nd">2nd</option><option value="Summer">Summer</option></select>
            </div>
            <div>
              <label class="text-xs font-medium text-gray-600 block mb-1">Academic year</label>
              <input type="text" name="pathfit_academic_year" maxlength="20" pattern="\d{4}-\d{4}" placeholder="e.g. 2026-2027" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none">
            </div>
          </div>
        </div>

        <details class="student-optional-application-field" id="optionalApplicationNote">
          <summary><span><i data-lucide="message-square-more" aria-hidden="true"></i><span><strong>Add an optional note</strong><small>Share any context that would help OCA review your application.</small></span></span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
          <div><label class="text-xs font-medium text-gray-600 block mb-1" id="detailsLabel" for="detailsInput">Note for OCA <span class="text-gray-400">(optional)</span></label><textarea name="details" id="detailsInput" rows="3" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none resize-none"></textarea></div>
        </details>
      </div>

      <div id="applyEvidenceScreen" data-application-screen="evidence" class="student-application-form-body px-5 py-4 flex flex-col gap-3.5 overflow-y-auto" hidden>
        <div class="student-evidence-summary">
          <div><strong>Required files</strong><span id="requiredEvidenceCount" role="status"></span></div>
          <progress id="requiredEvidenceProgress" aria-label="Required files attached" max="1" value="0"></progress>
        </div>
        <section class="student-intelligence-evidence" id="auditionEvidenceFields" hidden>
          <div class="student-intelligence-title"><span><i data-lucide="scan-text" aria-hidden="true"></i></span><div><strong>Audition files</strong><small>Your trainer reviews these files using the audition criteria.</small></div></div>
          @include('partials.student_evidence_upload', [
            'uploadId' => 'auditionResumeInput', 'uploadName' => 'audition_resume', 'uploadLabel' => 'Performer résumé',
            'uploadHelp' => 'PDF, DOCX, JPG, or PNG · include your performance experience',
            'uploadAccept' => '.pdf,.docx,.jpg,.jpeg,.png', 'uploadIcon' => 'file-user', 'uploadRequired' => true,
          ])
          <div id="danceEvidenceFields" class="student-dance-evidence hidden">
            <div class="student-dance-note" data-dance-only><i data-lucide="info"></i><p><strong>Dance video</strong><span>Keep your full body in frame and include clear music so the trainer can review your timing and movement.</span></p></div>
            @include('partials.student_evidence_upload', [
              'uploadId' => 'auditionVideoInput', 'uploadName' => 'audition_video', 'uploadLabel' => 'Performance video',
              'uploadHelp' => 'MP4 or MOV · up to 100 MB · include performance audio for music',
              'uploadAccept' => '.mp4,.mov,video/mp4,video/quicktime', 'uploadIcon' => 'video',
            ])
            <div class="student-video-storage">
              <i data-lucide="lock-keyhole" aria-hidden="true"></i>
              <div>
                <strong>ARTEMIS server · Default</strong>
                <p>Your video is saved privately on the ARTEMIS server. You, OCA administrators, and trainers assigned to this audition can open it in ARTEMIS.</p>
              </div>
            </div>
            <details class="student-optional-application-field student-drive-media" id="auditionDriveMedia" data-client-id="{{ config('services.audition_drive.client_id') }}">
              <summary>
                <span><i data-lucide="hard-drive" aria-hidden="true"></i><span><strong>Google Drive · Optional</strong><small>Keep your video in Drive and submit its link</small></span></span>
                <i data-lucide="chevron-down" aria-hidden="true"></i>
              </summary>
              <div class="student-drive-body">
                <p id="auditionDriveHelp">Paste a Google Drive file link that allows downloads without sign-in. If access is restricted, attach the same video above. ARTEMIS saves a private copy for review.</p>
                <div class="student-drive-links">
                  <label>Performance video link<input type="url" name="audition_video_link" placeholder="Paste a Drive file link" aria-describedby="auditionDriveHelp" autocomplete="off" spellcheck="false"></label>
                </div>
                @if (config('services.audition_drive.client_id'))
                  <label class="student-consent-row"><input type="checkbox" name="save_to_my_drive" value="1"><span><strong>Save a copy to My Drive</strong><small>ARTEMIS uploads the file to the Google account you choose at submission.</small></span></label>
                @endif
                <p class="student-drive-status" role="status" data-drive-status></p>
              </div>
            </details>
            @if (\App\Services\PerformerIdentityCheck::offersStudentOptIn() && \App\Services\PerformerIdentityCheck::referencePhoto((int) $user['user_id'], $profile['photo_path'] ?? null))
              <label class="student-consent-row" data-dance-only>
                <input type="checkbox" name="performer_identity_consent" value="1" disabled>
                <span><strong>Check if I am the performer (optional)</strong>
                <small>I confirm I am the dancer and that my existing profile photo shows me. I allow ARTEMIS to compare my photo with the dancer’s face in this video on the local worker. OCA reviews the result.</small></span>
              </label>
            @endif
            <script defer src="{{ asset('assets/js/audition-drive.js') }}?v={{ filemtime(public_path('assets/js/audition-drive.js')) }}"></script>
          </div>
          <label class="student-consent-row"><input type="checkbox" id="intelligenceConsentInput" name="intelligence_consent" value="1"><span><strong>I understand how the review works.</strong><small>{{ app(\App\Services\GeminiDanceVideoAnalyzer::class)->configured() ? 'ARTEMIS sends your video and audio to Google Gemini for an advisory review.' : 'ARTEMIS may analyze video frames and audio locally.' }} A trainer confirms the performance score and OCA records the final decision.</small></span></label>
        </section>

        <section class="student-evidence-section">
          <div class="student-service-form-heading"><span><i data-lucide="folder-lock" aria-hidden="true"></i></span><div><strong>Supporting documents</strong><small>Only authorized reviewers can access these files.</small></div></div>
          <?php if (config('artemis.audition_intelligence.video_ai_enabled') && config('artemis.audition_intelligence.video_ai_provider') === 'gemini'): ?><p class="text-xs text-gray-600 mb-3">Audition videos may be sent to Google Gemini for advisory video and audio analysis. Trainers confirm the results.</p><?php endif; ?>
          <?php if (config('artemis.document_screening.ocr_provider') === 'azure'): ?><p class="text-xs text-gray-600 mb-3">Unreadable scanned documents may be sent to Microsoft Azure Document Intelligence for text extraction.</p><?php endif; ?>
          <div id="requiredDocsContainer" class="student-upload-list"></div>
          <template id="supportingEvidenceUploadTemplate">
            @include('partials.student_evidence_upload', [
              'uploadId' => 'supportingEvidenceInput', 'uploadName' => '', 'uploadLabel' => '',
              'uploadHelp' => 'PDF, JPG, or PNG · up to 10 MB', 'uploadAccept' => '.pdf,.jpg,.jpeg,.png',
            ])
          </template>
          @include('partials.student_evidence_upload', [
            'uploadId' => 'documentsInput', 'uploadName' => 'documents[]', 'uploadLabel' => 'Attach another file',
            'uploadHelp' => 'PDF, JPG, or PNG · up to 10 MB each', 'uploadAccept' => '.pdf,.jpg,.jpeg,.png',
            'uploadIcon' => 'files', 'uploadMultiple' => true,
          ])
        </section>

      </div>

      <section class="student-application-upload" data-application-upload hidden aria-label="Submission status">
        <div class="student-application-upload-meter" data-upload-meter>
          <div><strong role="status" data-upload-status></strong><span aria-hidden="true" data-upload-percent></span></div>
          <progress aria-label="Application upload progress" max="100"></progress>
        </div>
        <p role="alert" data-upload-error hidden></p>
        <a href="{{ route('login') }}" target="_blank" rel="noopener" data-upload-login hidden>Sign in in a new tab</a>
      </section>

      <footer class="student-application-form-footer">
        <button type="button" id="applyBackBtn" class="student-secondary-action"><i data-lucide="arrow-left" aria-hidden="true"></i> <span id="applyBackLabel">Back to services</span></button>
        <button type="button" id="applyContinueBtn" class="student-primary-action">Continue to evidence <i data-lucide="arrow-right" aria-hidden="true"></i></button>
        <button type="submit" id="applySubmitBtn" class="student-primary-action" hidden disabled><i data-lucide="send" aria-hidden="true"></i> <span>Submit application</span></button>
      </footer>
    </form>
  </div>
</dialog>
<script defer src="{{ asset('assets/js/student-application-upload.js') }}?v={{ filemtime(public_path('assets/js/student-application-upload.js')) }}"></script>

<!-- View Application Modal -->
<div id="viewAppModal" class="student-application-modal hidden fixed inset-0 z-50 items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="viewAppTitle">
  <div class="student-application-details-panel">
    <header class="student-application-modal-header">
      <div class="sm:hidden absolute top-2.5 left-1/2 -translate-x-1/2 w-10 h-1 bg-gray-200 rounded-full"></div>
      <div class="student-application-modal-title">
        <span><i data-lucide="file-search" id="viewAppTypeIcon"></i></span>
        <div><small>STUDENT APPLICATION</small><h3 id="viewAppTitle">Application details</h3><p id="viewAppId"></p></div>
      </div>
      <div class="student-application-modal-header-side"><span><i data-lucide="eye"></i> Read-only tracking</span><button type="button" class="view-modal-close" aria-label="Close application details"><i data-lucide="x"></i></button></div>
    </header>
    <div class="student-application-details-body">
      <main class="student-application-details-primary">
        <section class="student-detail-section student-detail-progress">
          <div class="student-detail-section-heading"><span><i data-lucide="route"></i></span><div><strong>Application progress</strong><small id="viewAppProgressSummary">Current application stage</small></div><div id="viewAppStatus"></div></div>
          <div id="viewAppProgress"></div>
          <div id="viewAppBenefits" hidden>@include('partials.audition_applicant_guidance', ['approvedAudition' => true])</div>
        </section>

        <section class="student-detail-section">
          <div class="student-detail-section-heading"><span><i data-lucide="contact"></i></span><div><strong>Submission record</strong><small>Application and student information</small></div></div>
          <div class="student-detail-grid">
            <div><small>Application type</small><strong id="viewAppType"></strong></div>
            <div><small>Date submitted</small><strong id="viewAppDate"></strong></div>
            <div><small>Applicant</small><strong><?= e($fullName) ?></strong></div>
            <div><small>Student ID</small><strong><?= e($user['id_number'] ?? '') ?></strong></div>
          </div>
        </section>

        <section id="viewAppDocs" class="student-detail-section hidden">
          <div class="student-detail-section-heading"><span><i data-lucide="folder-lock"></i></span><div><strong>Submitted evidence</strong><small>Private documents attached to this record</small></div></div>
          <div class="student-detail-document-list" id="viewAppDocsList"></div>
        </section>

        <section id="viewAppHistory" class="student-detail-section hidden">
          <div class="student-detail-section-heading"><span><i data-lucide="history"></i></span><div><strong>Progress updates</strong><small>Application status changes and dates</small></div></div>
          <div class="student-detail-history" id="viewAppHistoryList"></div>
        </section>
      </main>

      <aside class="student-application-details-side">
        <section class="student-current-action-card">
          <div class="student-current-action-label"><i data-lucide="user-round-check"></i><span><small>Current workflow owner</small><strong id="viewAppOwner"></strong></span></div>
          <div class="student-current-stage"><span><small>Current stage</small><strong id="viewAppStage"></strong></span><i data-lucide="arrow-down"></i></div>
          <div class="student-next-action"><i data-lucide="list-checks"></i><div><small>What happens next</small><p id="viewAppNextAction"></p><p id="viewAppStudentAction" class="mt-3 font-semibold"></p><button id="viewAppEvidenceAction" type="button" class="student-primary-action mt-3 hidden">Go to requested evidence</button></div></div>
        </section>
        <section id="viewAppRemarks" class="student-remarks-card hidden"><i data-lucide="message-square-text"></i><div><small>Correction instructions</small><p id="viewAppRemarksText"></p></div></section>
        <section id="viewAppDecision" class="student-remarks-card hidden" tabindex="-1" aria-labelledby="viewAppDecisionLabel" aria-describedby="viewAppDecisionText"><i data-lucide="stamp"></i><div><small id="viewAppDecisionLabel">Official decision record</small><p id="viewAppDecisionText"></p></div></section>
        <section class="student-readonly-note"><i data-lucide="shield-check"></i><div><strong>Your record is protected</strong><p>Only the authorized OCA, trainer/evaluator, or faculty role can record official review actions.</p></div></section>
      </aside>
    </div>
    <footer class="student-application-details-footer"><span><i data-lucide="info"></i> This view shows the recorded decision.</span><button type="button" class="view-modal-close student-primary-action">Done</button></footer>
  </div>
</div>

@include('partials.ask_spartan_widget')

<script>
var APPLICATIONS = <?= json_encode($applicationPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var STATUS_COLORS = { Approved: '#22C55E', Pending: '#F59E0B', 'Under Review': '#3B82F6', Evaluation: '#A855F7', Incomplete: '#F97316', Rejected: '#EF4444' };
var STATUS_BG = { Approved: '#DCFCE7', Pending: '#FEF9C3', 'Under Review': '#DBEAFE', Evaluation: '#F3E8FF', Incomplete: '#FFEDD5', Rejected: '#FEE2E2' };
var STATUS_TEXT = { Approved: '#15803D', Pending: '#92400E', 'Under Review': '#1D4ED8', Evaluation: '#7C3AED', Incomplete: '#9A3412', Rejected: '#B91C1C' };
var PROGRESS_STAGES = <?= json_encode(\App\Services\StudentApplicationProgress::stages('')) ?>;
var PROGRESS_STAGES_BY_TYPE = <?= json_encode(array_map(fn ($type) => \App\Services\StudentApplicationProgress::stages($type), array_combine(array_keys(application_progress_stages_by_type()), array_keys(application_progress_stages_by_type())))) ?>;
function stagesFor(typeCode) { return PROGRESS_STAGES_BY_TYPE[typeCode] || PROGRESS_STAGES; }
var DOC_CATALOG = <?= json_encode(ARTEMIS_DOCUMENT_CATALOG) ?>;
var DOC_REQUIREMENTS = <?= json_encode(application_document_requirements()) ?>;
function escapeHtml(value) {
  return String(value == null ? '' : value).replace(/[&<>'"]/g, function (character) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[character];
  });
}

lucide.createIcons();

// Event Check-In QR (Art. XII attendance) — encodes the account's unguessable
// check-in token; OCA staff scan this at the venue to mark real attendance.
(function () {
  var box = document.getElementById('checkinQrBox');
  if (!box) return;
  var qr = qrcode(0, 'M');
  qr.addData(<?= json_encode($user['qr_token']) ?>);
  qr.make();
  box.innerHTML = qr.createSvgTag(6, 24);
})();

// Tab switching
var titles = {
  dashboard: @json($studentWorkspaceLabel . ' Overview'),
  rpag: 'My RPAG',
  applications: 'My Applications',
  support: @json($studentWorkspaceLabel . ' Support'),
  profile: 'My Profile'
};
function setTab(tab) {
  if (!Object.hasOwn(titles, tab)) tab = 'dashboard';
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
    } else {
      b.removeAttribute('data-active');
      b.removeAttribute('aria-current');
    }
  });
  document.querySelectorAll('.mobile-nav-btn').forEach(function (b) {
    var active = b.dataset.tab === tab;
    var iconWrap = b.querySelector('.mobile-nav-icon-wrap');
    if (iconWrap) {
      iconWrap.style.background = active ? '#FEE2E2' : 'transparent';
      var icon = iconWrap.querySelector('svg, i');
      if (icon) icon.style.color = active ? '#B11226' : '#4B5563';
    }
    var label = b.querySelector('.mobile-nav-label');
    if (label) label.style.color = active ? '#B11226' : '#4B5563';
  });
  document.getElementById('pageTitleDesktop').textContent = titles[tab];
  document.getElementById('pageTitleMobile').textContent = titles[tab];
}
document.querySelectorAll('[data-tab-link]').forEach(function (b) { b.addEventListener('click', function () { setTab(b.dataset.tabLink); }); });
document.querySelectorAll('.dash-nav-btn').forEach(function (b) { b.addEventListener('click', function () { setTab(b.dataset.tab); }); });
document.querySelectorAll('.mobile-nav-btn').forEach(function (b) { b.addEventListener('click', function () { setTab(b.dataset.tab); }); });

// Deep-link support: ?tab=applications from the personalized home page's alerts
var requestedTab = new URLSearchParams(window.location.search).get('tab');
if (requestedTab) { setTab(requestedTab); }
if (requestedTab === 'rpag' && new URLSearchParams(window.location.search).get('focus') === 'event-check-in') {
  requestAnimationFrame(function () {
    var card = document.getElementById('studentCheckinCard');
    card?.scrollIntoView({ block: 'center' });
    card?.focus({ preventScroll: true });
  });
}
const videoCorrectionId = new URLSearchParams(window.location.search).get('video_correction');
if (requestedTab === 'applications' && /^\d+$/.test(videoCorrectionId || '')) {
  document.addEventListener('DOMContentLoaded', function () {
    const correction = document.getElementById('application-evidence-' + videoCorrectionId);
    const targets = correction ? [correction] : document.querySelectorAll('.app-row[data-progress-app="' + videoCorrectionId + '"]');
    highlightNotificationTargets(targets);
  });
}

document.querySelectorAll('#notifList .notif-item').forEach(function (item) {
  item.addEventListener('click', function () {
    if (item.dataset.appCode) {
      setTab('applications');
      if (appSearchInput.value) {
        appSearchInput.value = '';
        appSearchInput.dispatchEvent(new Event('input'));
      }
      highlightNotificationTargets(document.querySelectorAll('.student-applications-register .app-row[data-code="' + CSS.escape(item.dataset.appCode) + '"]'));
    } else if (item.dataset.annId) {
      setTab('dashboard');
      var notice = document.querySelector('.ann-row[data-ann-id="' + CSS.escape(item.dataset.annId) + '"]');
      var details = notice && notice.querySelector('details');
      if (details) details.open = true;
      highlightNotificationTargets([notice]);
    }
  });
});

// Help & Support quick action -> open Ask Spartan
var helpBtn = document.getElementById('helpQuickBtn');
if (helpBtn) helpBtn.addEventListener('click', function () { document.querySelector('.spartan-fab').click(); });

// Apply modal flow
var applyDialog = document.getElementById('studentApplicationDialog');
var applyTypeStep = document.getElementById('applyTypeModal');
var applyFormStep = document.getElementById('applyFormModal');
var applyForm = applyFormStep.querySelector('form');
var applyDetailsScreen = document.getElementById('applyDetailsScreen');
var applyEvidenceScreen = document.getElementById('applyEvidenceScreen');
var applyContinue = document.getElementById('applyContinueBtn');
var applySubmit = document.getElementById('applySubmitBtn');
var selectedService = null;
var applyTrigger = null;
function showApplicationScreen(screen, moveFocus = true) {
  var evidence = screen === 'evidence';
  applyDetailsScreen.hidden = evidence;
  applyEvidenceScreen.hidden = !evidence;
  if (evidence) updateEvidenceUploads();
  applyContinue.hidden = evidence;
  applySubmit.hidden = !evidence;
  applySubmit.disabled = !evidence;
  document.getElementById('applyBackLabel').textContent = evidence ? 'Back to details' : 'Back to services';
  document.getElementById('applicationStepLabel').textContent = evidence ? 'Step 2 of 2' : 'Step 1 of 2';
  document.getElementById('applicationStepHint').textContent = evidence ? 'Attach your evidence, then submit it for OCA review.' : 'Review your profile and fill in your application details.';
  applyForm.querySelectorAll('[data-application-progress]').forEach(function (indicator) {
    if (indicator.dataset.applicationProgress === screen) indicator.setAttribute('aria-current', 'step');
    else indicator.removeAttribute('aria-current');
    indicator.classList.toggle('is-complete', evidence && indicator.dataset.applicationProgress === 'details');
  });
  (evidence ? applyEvidenceScreen : applyDetailsScreen).scrollTop = 0;
  if (moveFocus) document.getElementById('selectedTypeName').focus();
}
function showApplyStep(showForm) {
  applyTypeStep.hidden = showForm;
  applyFormStep.hidden = !showForm;
  applyDialog.setAttribute('aria-labelledby', showForm ? 'selectedTypeName' : 'applyTypeTitle');
  if (showForm) {
    showApplicationScreen('details');
  } else if (applyDialog.open) {
    (selectedService || document.getElementById('applyTypeTitle')).focus();
  }
}
function openApplyFlow(trigger) {
  if (applyDialog.open) return;
  applyTrigger = trigger;
  showApplyStep(false);
  applyDialog.showModal();
  document.body.classList.add('student-modal-open');
  document.getElementById('applyTypeTitle').focus();
}
applyDialog.addEventListener('close', function () {
  document.body.classList.remove('student-modal-open');
  if (applyTrigger) applyTrigger.focus({preventScroll:true});
});
document.querySelectorAll('.apply-trigger, #sidebarApplyBtn, #mobileApplyBtn').forEach(function (button) {
  button.addEventListener('click', function () { openApplyFlow(button); });
});
applyDialog.querySelectorAll('.apply-modal-close').forEach(function (button) {
  button.addEventListener('click', function () { applyDialog.close(); });
});

function renderRequiredDocs(typeCode) {
  var container = document.getElementById('requiredDocsContainer');
  var template = document.getElementById('supportingEvidenceUploadTemplate');
  container.replaceChildren();
  var reqs = DOC_REQUIREMENTS[typeCode] || {};
  Object.entries(reqs).sort(function (a, b) { return Number(b[1]) - Number(a[1]); }).forEach(function ([key, required]) {
    var upload = template.content.cloneNode(true);
    var label = upload.querySelector('[data-evidence-label]');
    var input = upload.querySelector('input');
    input.id = 'application-doc-' + key;
    input.name = 'doc_' + key;
    input.required = required;
    label.id = input.id + 'Title';
    label.textContent = DOC_CATALOG[key] || key;
    input.setAttribute('aria-labelledby', label.id);
    container.appendChild(upload);
  });
  lucide.createIcons();
}

function updateEvidenceUploads() {
  var requiredCount = 0;
  var attachedCount = 0;
  applyEvidenceScreen.querySelectorAll('[data-evidence-upload]').forEach(function (upload) {
    var input = upload.querySelector('input[type=file]');
    var attached = input.files.length > 0;
    var linked = input.name === 'audition_video' && !input.disabled && Boolean(document.querySelector('[name="audition_video_link"]')?.value.trim());
    var required = input.required || input.dataset.evidenceRequired === 'true';
    var requirement = upload.querySelector('[data-evidence-requirement]');
    requirement.textContent = required ? 'Required' : 'Optional';
    requirement.classList.toggle('is-required', required);
    upload.querySelector('.student-upload-dropzone').classList.toggle('is-selected', attached || linked);
    upload.querySelector('[data-evidence-attached]').hidden = !attached && !linked;
    var filenames = upload.querySelector('[data-evidence-filenames]');
    var names = attached ? Array.from(input.files, function (file) { return file.name; }).join('\n') : (linked ? 'Drive video link added' : 'No file attached');
    if (filenames.textContent !== names) filenames.textContent = names;
    var action = input.multiple ? 'files' : 'file';
    upload.querySelector('[data-evidence-action]').textContent = (attached ? 'Change ' : 'Choose ') + action;

    if (required && !input.disabled) {
      requiredCount++;
      if (attached || linked) attachedCount++;
    }
  });

  var count = document.getElementById('requiredEvidenceCount');
  var progress = document.getElementById('requiredEvidenceProgress');
  var label = requiredCount ? attachedCount + ' of ' + requiredCount + ' attached' : 'None for this service';
  if (count.textContent !== label) count.textContent = label;
  progress.hidden = requiredCount === 0;
  progress.max = requiredCount || 1;
  progress.value = attachedCount;
}
applyEvidenceScreen.addEventListener('change', function (event) {
  if (event.target.matches('input[type=file]')) updateEvidenceUploads();
});

document.querySelectorAll('.apptype-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    if (selectedService === btn) {
      showApplyStep(true);
      return;
    }
    if (selectedService) {
      applyForm.reset();
      document.getElementById('additionalTalentDeclarations').replaceChildren();
      document.getElementById('auditionCallInput').dispatchEvent(new Event('change'));
    }
    selectedService = btn;
    var typeCode = btn.dataset.typeCode;
    document.getElementById('selectedTypeId').value = btn.dataset.typeId;
    document.getElementById('selectedTypeName').textContent = btn.dataset.typeName;
    document.getElementById('selectedTypeIcon').replaceChildren(btn.querySelector('.student-application-type-card-icon').firstElementChild.cloneNode(true));

    var profileFields = document.getElementById('profileFieldsContainer');
    var auditionCallInput = document.getElementById('auditionCallInput');
    var talentCategoryInput = document.getElementById('talentCategoryInput');
    var auditionResumeInput = document.getElementById('auditionResumeInput');
    var intelligenceConsentInput = document.getElementById('intelligenceConsentInput');
    var isAudition = typeCode === 'audition_recruitment';
    profileFields.classList.toggle('hidden', !isAudition);
    profileFields.classList.toggle('flex', isAudition);
    document.getElementById('auditionEvidenceFields').hidden = !isAudition;
    auditionCallInput.required = talentCategoryInput.required = auditionResumeInput.required = intelligenceConsentInput.required = isAudition;

    updateDanceEvidence();
    var stipendFields = document.getElementById('stipendFieldsContainer');
    if (typeCode === 'stipend') { stipendFields.classList.remove('hidden'); stipendFields.classList.add('flex'); }
    else { stipendFields.classList.add('hidden'); stipendFields.classList.remove('flex'); }

    var bantogFields = document.getElementById('bantogFieldsContainer');
    if (typeCode === 'bantog_recognition') { bantogFields.classList.remove('hidden'); bantogFields.classList.add('flex'); }
    else { bantogFields.classList.add('hidden'); bantogFields.classList.remove('flex'); }

    var pathfitFields = document.getElementById('pathfitFieldsContainer');
    if (typeCode === 'pathfit_exemption') { pathfitFields.classList.remove('hidden'); pathfitFields.classList.add('flex'); }
    else { pathfitFields.classList.add('hidden'); pathfitFields.classList.remove('flex'); }
    pathfitFields.querySelectorAll('input, select').forEach(function (input) { input.required = typeCode === 'pathfit_exemption'; });

    renderRequiredDocs(typeCode);

    showApplyStep(true);
  });
});
document.getElementById('applyBackBtn').addEventListener('click', function () {
  if (applyEvidenceScreen.hidden) showApplyStep(false);
  else showApplicationScreen('details');
});
applyContinue.addEventListener('click', function () {
  var invalid = applyDetailsScreen.querySelector(':is(input, select, textarea):invalid');
  if (invalid) invalid.reportValidity();
  else showApplicationScreen('evidence');
});
var reportingInvalidApplicationField = false;
applyForm.addEventListener('invalid', function (event) {
  if (reportingInvalidApplicationField) return;
  reportingInvalidApplicationField = true;
  var screen = event.target.closest('[data-application-screen]');
  if (screen?.hidden) showApplicationScreen(screen.dataset.applicationScreen, false);
  var disclosure = event.target.closest('details');
  if (disclosure) disclosure.open = true;
  queueMicrotask(function () { reportingInvalidApplicationField = false; });
}, true);

var auditionCallInput = document.getElementById('auditionCallInput');
var talentCategoryInput = document.getElementById('talentCategoryInput');
if (auditionCallInput && talentCategoryInput) {
  auditionCallInput.addEventListener('change', function () {
    var selected = this.options[this.selectedIndex];
    var categoryId = selected ? selected.dataset.categoryId : '';
    talentCategoryInput.value = categoryId || '';
    document.getElementById('selectedCallCriteria').textContent = selected?.dataset.criteria || '';
    document.getElementById('selectedCallConflict').textContent = selected && selected.dataset.conflict || '';
    updateDanceEvidence();
  });
}
document.querySelectorAll('[data-apply-call]').forEach(function (button) {
  button.addEventListener('click', function () {
    var auditionType = document.querySelector('.apptype-btn[data-type-code="audition_recruitment"]');
    if (!auditionType) return;
    openApplyFlow(button);
    auditionType.click();
    auditionCallInput.value = button.dataset.applyCall;
    auditionCallInput.dispatchEvent(new Event('change'));
    auditionCallInput.focus();
  });
});

var additionalTalentContainer = document.getElementById('additionalTalentDeclarations');
var additionalTalentTemplate = document.getElementById('additionalTalentTemplate');
var addTalentButton = document.getElementById('addTalentDeclaration');
function updateDanceEvidence() {
  var selections = [document.getElementById('talentCategoryInput')].concat(Array.from(document.querySelectorAll('.additional-talent-category')));
  var hasDance = selections.some(function (select) {
    var option = select && select.options[select.selectedIndex];
    return option && String(option.dataset.name || option.textContent || '').toLowerCase().includes('dance');
  });
  var danceFields = document.getElementById('danceEvidenceFields');
  var video = document.getElementById('auditionVideoInput');
  var videoLink = danceFields.querySelector('[name="audition_video_link"]');
  var primary = selections[0]?.selectedOptions[0]?.textContent || '';
  var music = /band|choir|chorus|rondalla|music/i.test(primary);
  var audition = document.getElementById('auditionCallInput')?.required;
  hasDance = Boolean(audition && hasDance);
  music = Boolean(audition && music);
  danceFields.classList.toggle('hidden', !hasDance && !music);
  danceFields.querySelectorAll('[data-dance-only]').forEach(el => { el.style.display = hasDance ? '' : 'none'; });
  video.dataset.evidenceRequired = String(hasDance);
  video.required = hasDance && !videoLink.value.trim();
  video.disabled = !hasDance && !music;
  videoLink.disabled = video.disabled;
  const driveChoice = danceFields.querySelector('[name="save_to_my_drive"]');
  if (driveChoice) driveChoice.disabled = video.disabled;
  const performerCheck = danceFields.querySelector('[name="performer_identity_consent"]');
  if (performerCheck) {
    performerCheck.disabled = !hasDance;
    if (!hasDance) performerCheck.checked = false;
  }
}
if (addTalentButton && additionalTalentTemplate) {
  addTalentButton.addEventListener('click', function () {
    if (additionalTalentContainer.children.length >= 4) return;
    additionalTalentContainer.appendChild(additionalTalentTemplate.content.cloneNode(true));
    if (window.lucide) lucide.createIcons();
    updateDanceEvidence();
  });
  additionalTalentContainer.addEventListener('click', function (event) {
    var remove = event.target.closest('.student-remove-talent');
    if (!remove) return;
    remove.closest('.student-additional-talent-row').remove();
    updateDanceEvidence();
  });
  additionalTalentContainer.addEventListener('change', updateDanceEvidence);
}
if (talentCategoryInput) talentCategoryInput.addEventListener('change', updateDanceEvidence);
document.querySelector('[name="audition_video_link"]')?.addEventListener('input', function () {
  updateDanceEvidence();
  updateEvidenceUploads();
});

// Profile photo — picking a file uploads it immediately, no separate "Save" step.
var photoUploadInput = document.getElementById('photoUploadInput');
if (photoUploadInput) {
  photoUploadInput.addEventListener('change', function () {
    if (this.files && this.files.length) {
      document.getElementById('photoUploadForm').submit();
    }
  });
}
document.querySelectorAll('.dash-input').forEach(function (el) {
  el.addEventListener('focus', function () { el.style.borderColor = '#B11226'; });
  el.addEventListener('blur', function () { el.style.borderColor = '#e5e7eb'; });
});

// View application modal
var viewAppModal = document.getElementById('viewAppModal');
function progressTrackerHtml(stage, typeCode, app) {
  if (window.StudentJourney && app) return StudentJourney.progressHtml(app);
  var stages = stagesFor(typeCode);
  var currentStage = Math.max(1, Math.min(parseInt(stage, 10) || 1, stages.length));
  var progressWidth = stages.length > 1 ? ((currentStage - 1) / (stages.length - 1)) * (100 - (100 / stages.length)) : 0;
  var html = '<div class="student-application-progress" style="--stage-count:' + stages.length + ';--progress-width:' + progressWidth + '%"><span class="student-application-progress-fill"></span>';
  stages.forEach(function (label, i) {
    var n = i + 1;
    var state = n < currentStage ? ' is-complete' : (n === currentStage ? ' is-current' : '');
    html += '<div class="student-progress-step' + state + '"><b>' + (n < currentStage ? '<i data-lucide="check"></i>' : n) + '</b><span>' + escapeHtml(label) + '</span></div>';
  });
  return html + '</div>';
}
function renderViewApplication(app) {
    document.getElementById('viewAppId').textContent = app.code;
    document.getElementById('viewAppType').textContent = app.type;
    document.getElementById('viewAppTypeIcon').setAttribute('data-lucide', app.icon || 'file-search');
    document.getElementById('viewAppStatus').innerHTML = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium" style="background:' + STATUS_BG[app.status] + ';color:' + STATUS_TEXT[app.status] + ';"><span class="w-1.5 h-1.5 rounded-full" style="background:' + STATUS_COLORS[app.status] + ';"></span>' + app.status + '</span>';
    document.getElementById('viewAppProgress').innerHTML = progressTrackerHtml(app.stage, app.typeCode, app);
    document.getElementById('viewAppBenefits').hidden = !(app.typeCode === 'audition_recruitment' && app.stage === 5 && app.status === 'Approved');
    document.getElementById('viewAppDate').textContent = app.date;
    document.getElementById('viewAppStage').textContent = stagesFor(app.typeCode)[app.stage - 1];
    document.getElementById('viewAppOwner').textContent = app.owner;
    document.getElementById('viewAppNextAction').textContent = app.nextAction;
    document.getElementById('viewAppStudentAction').textContent = app.studentAction;
    document.getElementById('viewAppProgressSummary').textContent = 'Stage ' + app.stage + ' of ' + stagesFor(app.typeCode).length + ' · Updated ' + app.history[app.history.length - 1].date;
    var evidenceAction = document.getElementById('viewAppEvidenceAction');
    var evidenceTarget = document.getElementById('application-evidence-' + app.id);
    evidenceAction.classList.toggle('hidden', !app.actionRequired || !evidenceTarget);
    evidenceAction.onclick = function () {
      closeViewApplication();
      setTab('applications');
      evidenceTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
      var input = evidenceTarget.querySelector('input[type="file"], select');
      if (input) input.focus({ preventScroll: true });
    };
    var remarksBox = document.getElementById('viewAppRemarks');
    if (app.remarks) { remarksBox.classList.remove('hidden'); document.getElementById('viewAppRemarksText').textContent = app.remarks; }
    else remarksBox.classList.add('hidden');
    var decisionBox = document.getElementById('viewAppDecision');
    if (app.decisionRecord) {
      document.getElementById('viewAppDecisionLabel').textContent = 'Official decision record';
      decisionBox.classList.remove('hidden');
      document.getElementById('viewAppDecisionText').textContent = app.decisionRecord.outcome + ' · ' + app.decisionRecord.authorityRole + ' · ' + app.decisionRecord.referenceNumber + ' · ' + app.decisionRecord.decisionDate;
    } else {
      decisionBox.classList.add('hidden');
    }
    var docsBox = document.getElementById('viewAppDocs');
    var evidence = app.docs.slice();
    if (/^https:\/\/drive\.google\.com\/file\/d\//.test(app.videoSourceUrl || '')) {
      evidence.push({ name: 'Audition video', type: 'Google Drive', url: app.videoSourceUrl });
    }
    if (/^https:\/\/drive\.google\.com\/file\/d\//.test(app.photoSourceUrl || '')) {
      evidence.push({ name: 'Presentation photo', type: 'Google Drive', url: app.photoSourceUrl });
    }
    if (evidence.length) {
      docsBox.classList.remove('hidden');
      document.getElementById('viewAppDocsList').innerHTML = evidence.map(function (d) {
        return '<a class="student-detail-document" href="' + escapeHtml(d.url) + '" target="_blank" rel="noopener"><span><i data-lucide="file-lock-2"></i></span><div><strong>' + escapeHtml(d.name) + '</strong><small>' + escapeHtml(d.type || 'Supporting document') + '</small></div><i data-lucide="arrow-up-right"></i></a>';
      }).join('');
    } else docsBox.classList.add('hidden');
    var historyBox = document.getElementById('viewAppHistory');
    if (app.history.length) {
      historyBox.classList.remove('hidden');
      document.getElementById('viewAppHistoryList').innerHTML = app.history.map(function (item) {
        return '<article><span><i data-lucide="history"></i></span><div><header><strong>' + escapeHtml(item.status) + '</strong><time>' + escapeHtml(item.date) + '</time></header><small>Stage ' + item.stage + ' &middot; ' + escapeHtml(item.label) + '</small>' + '</div></article>';
      }).join('');
    } else historyBox.classList.add('hidden');

    lucide.createIcons();
}
function openViewApplication(app) {
  viewAppModal.dataset.applicationId = app.id;
  renderViewApplication(app);
  viewAppModal.classList.remove('hidden'); viewAppModal.classList.add('flex');
  document.body.classList.add('student-modal-open');
}
document.querySelectorAll('.view-app-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var app = APPLICATIONS.find(function (a) { return a.id === parseInt(btn.dataset.app, 10); });
    if (app) openViewApplication(app);
  });
});
const resultUrl = new URL(window.location.href);
const auditionResultId = resultUrl.searchParams.get('audition_result');
if (requestedTab === 'applications' && /^\d+$/.test(auditionResultId || '')) {
  const resultApplication = APPLICATIONS.find(function (app) {
    return app.id === Number(auditionResultId) && app.typeCode === 'audition_recruitment' && app.decisionRecord;
  });
  if (resultApplication) {
    openViewApplication(resultApplication);
    document.getElementById('viewAppDecision').focus();
  }
  resultUrl.searchParams.delete('audition_result');
  window.history.replaceState({}, '', resultUrl.pathname + resultUrl.search + resultUrl.hash);
}
function closeViewApplication() {
  viewAppModal.classList.add('hidden'); viewAppModal.classList.remove('flex');
  document.body.classList.remove('student-modal-open');
}
document.querySelectorAll('.view-modal-close').forEach(function (b) { b.addEventListener('click', closeViewApplication); });
viewAppModal.addEventListener('click', function (event) { if (event.target === viewAppModal) closeViewApplication(); });
applyDialog.addEventListener('click', function (event) {
  if (event.target !== applyDialog) return;
  var bounds = applyDialog.getBoundingClientRect();
  if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) applyDialog.close();
});
document.addEventListener('keydown', function (event) {
  if (event.key !== 'Escape') return;
  if (!viewAppModal.classList.contains('hidden')) closeViewApplication();
});

// The shell search filters the Student Artist's own application register.
var appSearchInput = document.getElementById('appSearchInput');
if (appSearchInput) {
  var filterEmpty = document.createElement('div');
  filterEmpty.className = 'student-application-filter-empty';
  filterEmpty.innerHTML = '<strong>No matching application</strong><div>Try an application ID, service, status, or current owner.</div>';
  var applicationRegister = document.querySelector('.student-applications-register');
  if (applicationRegister) applicationRegister.appendChild(filterEmpty);
  appSearchInput.addEventListener('input', function () {
    var query = this.value.trim().toLowerCase();
    if (query) setTab('applications');
    var visibleCount = 0;
    document.querySelectorAll('.app-row').forEach(function (row) {
      var matches = !query || (row.dataset.search || row.textContent.toLowerCase()).indexOf(query) !== -1;
      row.style.display = matches ? '' : 'none';
      if (matches && row.tagName === 'TR') visibleCount++;
    });
    filterEmpty.style.display = query && visibleCount === 0 ? 'block' : 'none';
  });
}

</script>
<script src="<?= APP_URL ?>/assets/js/modern.js?v=<?= filemtime(public_path('assets/js/modern.js')) ?>"></script>

</body>
</html>
