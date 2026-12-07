<?php
$pathfitNotifications = [];
foreach ($applications as $notificationApp) {
    if (!$notificationApp['actionable']) continue;
    $pathfitNotifications[] = [
        'id' => 'pathfit-' . $notificationApp['application_id'] . '-stage-' . $notificationApp['current_stage'],
        'message' => (int) $notificationApp['current_stage'] === 1
            ? $notificationApp['first_name'] . ' ' . $notificationApp['last_name'] . ' submitted a PATHFit request for initial qualification.'
            : $notificationApp['first_name'] . ' ' . $notificationApp['last_name'] . ' submitted final evidence for your review.',
        'time' => time_ago($notificationApp['updated_at'] ?? $notificationApp['submitted_at']),
        'application_id' => (int) $notificationApp['application_id'],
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
<script src="<?= APP_URL ?>/assets/js/modern.js" defer></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern.css">
<script src="<?= APP_URL ?>/assets/js/shell-scroll.js" defer></script>
<style>
  /* `clip` rather than `hidden`: both stop sideways scrolling, but `hidden`
     makes html/body a scroll container, which silently kills position:sticky
     for every descendant — the top bar just scrolls away with the content.
     `clip` has no scrollport, so the floating bar actually sticks. */
  html, body { overflow-x: clip; scrollbar-width: none; -ms-overflow-style: none; }
  html::-webkit-scrollbar, body::-webkit-scrollbar { display: none; width: 0; height: 0; }
  body { font-family: 'Inter', system-ui, sans-serif; background:#F7F5F2; }
  .dash-input:focus { border-color:#B11226; }
  pre.justification { white-space: pre-wrap; font-family: inherit; }
  .pathfit-modal-grid { display:grid; grid-template-columns:minmax(0,1fr); align-items:start; }
  .pathfit-modal-main, .pathfit-modal-sidebar { min-width:0; background:#fff; border:1px solid #E5E7EB; border-radius:1rem; padding:1rem; box-shadow:0 8px 24px rgba(15,23,42,.06); }
  .pathfit-panel-heading { display:flex; align-items:center; gap:.75rem; min-height:52px; padding-bottom:.75rem; border-bottom:1px solid #F1F5F9; }
  .pathfit-panel-icon { display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; flex:0 0 40px; border-radius:.75rem; }
  .pathfit-panel-icon svg { display:block; width:20px; height:20px; }
  .pathfit-panel-title { display:flex; min-width:0; flex-direction:column; justify-content:center; line-height:1.25; }
  .pathfit-modal-copy, .pathfit-modal-copy p, .pathfit-modal-copy pre { overflow-wrap:anywhere; word-break:break-word; }
  .pathfit-modal-print { display:inline-flex; align-items:center; justify-content:center; gap:.45rem; min-height:40px; line-height:1; }
  .pathfit-modal-print svg { display:block; width:15px; height:15px; flex:0 0 15px; }
  .pathfit-history-list { margin-left:.5rem; padding-left:1.5rem; border-left:1px solid #E5E7EB; }
  .pathfit-history-item { position:relative; }
  .pathfit-history-dot { position:absolute; left:-1.82rem; top:.18rem; display:block; width:.65rem; height:.65rem; border:2px solid #B11226; border-radius:9999px; background:#fff; }
  .pathfit-modal-body, .pathfit-modal-scrollbox { scrollbar-width:none; -ms-overflow-style:none; }
  .pathfit-modal-body::-webkit-scrollbar, .pathfit-modal-scrollbox::-webkit-scrollbar { display:none; width:0; height:0; }
  .pathfit-modal-scrollbox { max-height:none; overflow:visible; }
  @media (min-width:1024px) { .pathfit-modal-grid { grid-template-columns:minmax(0,1.12fr) minmax(360px,.88fr); } }
  @media print { body.printing-pathfit-modal * { visibility:hidden!important; } body.printing-pathfit-modal .pathfit-review-modal.print-target, body.printing-pathfit-modal .pathfit-review-modal.print-target * { visibility:visible!important; } body.printing-pathfit-modal .pathfit-review-modal.print-target { position:absolute!important;display:block!important;inset:0!important;padding:0!important;background:#fff!important; } body.printing-pathfit-modal .pathfit-review-modal.print-target>button, body.printing-pathfit-modal .pathfit-review-modal.print-target header button { display:none!important; } body.printing-pathfit-modal .pathfit-review-modal.print-target>section { max-width:none!important;max-height:none!important;box-shadow:none!important; } }
</style>
</head>
<body data-notification-scope="pathfit:<?= (int) $faculty['user_id'] ?>">
@include('partials.loading_screen')
<div id="scrollProgressBar"></div>

<div class="min-h-screen flex bg-background">
  <!-- Sidebar - desktop only -->
  <aside class="shell-sidebar role-sidebar role-sidebar--pathfit float-shadow-brand hidden lg:flex flex-col w-64 pt-0 fixed z-30">
    <div class="role-sidebar-head">
      <div class="role-sidebar-brand">
        <span class="role-sidebar-brand-logo"><img src="<?= e(APP_URL) ?>/assets/images/bsulogo.jpg" alt="BatStateU OCA Logo"></span>
        <div class="role-sidebar-brand-copy"><strong>ARTEMIS</strong><small>Faculty Review Portal</small></div>
        <span class="role-sidebar-secure" title="Secure faculty session"><i data-lucide="shield-check"></i></span>
      </div>
      <div class="role-sidebar-user">
        <span class="role-sidebar-user-avatar"><?= e($initials) ?></span>
        <div><strong><?= e($fullName) ?></strong><small>PATHFit Faculty</small></div>
      </div>
    </div>

    <nav class="role-sidebar-nav" aria-label="PATHFit faculty workspace">
      <div class="role-nav-caption">Workspace</div>
      <button type="button" data-active="true" aria-current="page" class="role-nav-btn">
        <i data-lucide="clipboard-check"></i><span>Evidence Review</span>
      </button>
    </nav>

  </aside>

  <!-- Main Content -->
  <div class="shell-main flex-1 flex flex-col min-h-screen">
    <header id="shellTopbar" class="shell-topbar float-glass float-shadow z-20">
      <div class="flex items-center justify-between px-4 sm:px-6 py-3">
        <div class="flex items-center gap-3">
          <div class="lg:hidden flex items-center gap-2">
            <div class="w-7 h-7 rounded-full bg-white flex items-center justify-center overflow-hidden flex-shrink-0" style="border:1px solid #eee;">
              <img src="<?= APP_URL ?>/assets/images/bsulogo.jpg" alt="BatStateU OCA Logo" class="w-full h-full object-cover">
            </div>
            <span class="font-bold text-sm" style="color:#B11226;">ARTEMIS</span>
          </div>
          <div class="hidden lg:block">
            <h1 class="font-bold text-base" style="color:#1a1a2e;">PATHFit Faculty Dashboard</h1>
            <p class="text-xs text-gray-500"><?= e(date('l, F j, Y')) ?></p>
          </div>
        </div>
        <div class="flex items-center gap-2">
          <div class="relative">
            <button type="button" id="notifBtn" class="relative w-10 h-10 flex items-center justify-center rounded-xl bg-gray-50 border border-gray-200" aria-label="Notifications" aria-expanded="false" aria-controls="notifDropdown"><i data-lucide="bell" class="w-4 h-4 text-gray-600"></i><?php if ($pathfitNotifications): ?><span id="notifBadge" class="notification-badge"><?= count($pathfitNotifications) ?></span><?php endif; ?></button>
            <div id="notifDropdown" class="hidden absolute top-11 right-0 w-80 max-w-[calc(100vw-2rem)] bg-white rounded-2xl border border-gray-100 z-50 overflow-hidden" style="box-shadow:0 16px 40px rgba(0,0,0,.14);">
              <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between"><span class="font-semibold text-sm" style="color:#1a1a2e;">PATHFit tasks</span><div class="flex items-center gap-2"><button type="button" data-notification-mark-all class="text-xs" style="color:#B11226;">Mark all read</button><button type="button" id="notifCloseBtn" aria-label="Close notifications"><i data-lucide="x" class="w-4 h-4 text-gray-500"></i></button></div></div>
              <?php if (!$pathfitNotifications): ?><div class="px-4 py-6 text-center text-xs text-gray-500">You're all caught up.</div><?php endif; ?>
              <?php foreach ($pathfitNotifications as $notification): ?><button type="button" class="notif-item pathfit-modal-open w-full text-left px-4 py-3 border-b border-gray-50 flex gap-3 hover:bg-gray-50" data-id="<?= e($notification['id']) ?>" data-application-id="<?= (int) $notification['application_id'] ?>"><div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0" style="background:#FEE2E2;color:#B11226;"><i data-lucide="file-check-2" class="w-4 h-4"></i></div><div class="flex-1 min-w-0"><div class="text-xs font-medium leading-snug" style="color:#1a1a2e;"><?= e($notification['message']) ?></div><div class="text-[10px] text-gray-400 mt-1"><?= e($notification['time']) ?></div></div><span class="notif-dot w-2 h-2 rounded-full mt-1" style="background:#B11226;"></span></button><?php endforeach; ?>
            </div>
          </div>
          @include('partials.role_profile_menu', [
            'profileId' => 'pathfit',
            'profileName' => $fullName,
            'profileEmail' => $faculty['email'] ?? '',
            'profileRole' => 'PATHFit Faculty',
            'profileInitials' => $initials,
          ])
        </div>
      </div>
    </header>

    <main class="flex-1 p-4 sm:p-6 flex flex-col gap-4 sm:gap-6">
      <?php if ($flashSuccess = flash_get('success')): ?>
        <div class="rounded-2xl p-4 border text-sm font-medium" style="background:#DCFCE7; border-color:#22C55E; color:#15803D;"><?= e($flashSuccess) ?></div>
      <?php endif; ?>
      <?php if ($flashError = flash_get('error')): ?>
        <div class="rounded-2xl p-4 border text-sm font-medium" style="background:#FEE2E2; border-color:#EF4444; color:#B91C1C;"><?= e($flashError) ?></div>
      <?php endif; ?>
      <div id="jsFlash"></div>

      <div class="modern-card rounded-2xl p-5 sm:p-6 text-white" style="background: linear-gradient(135deg, #B11226 0%, #7a0d1a 100%);">
        <h2 class="text-lg sm:text-xl font-bold mb-1">Welcome back, <?= e($faculty['first_name']) ?></h2>
        <p class="text-red-100 text-sm">Students named you as their PATHFit instructor when requesting a training equivalency exemption (Art. X, WI-OCA-04). Review each request below.</p>
      </div>

      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="modern-card bg-white rounded-2xl p-4 sm:p-5 border border-gray-100" style="box-shadow: 0 1px 4px rgba(0,0,0,0.06);">
          <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center mb-3" style="background:#DBEAFE;"><i data-lucide="file-text" class="w-4 h-4 sm:w-5 sm:h-5" style="color:#3B82F6;"></i></div>
          <div class="text-xl sm:text-2xl font-bold mb-0.5" style="color:#1a1a2e;"><?= count($applications) ?></div>
          <div class="text-xs text-gray-500 leading-tight">Assigned to Me</div>
        </div>
        <div class="modern-card bg-white rounded-2xl p-4 sm:p-5 border border-gray-100" style="box-shadow: 0 1px 4px rgba(0,0,0,0.06);">
          <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center mb-3" style="background:#FEF9C3;"><i data-lucide="clock" class="w-4 h-4 sm:w-5 sm:h-5" style="color:#F59E0B;"></i></div>
          <div class="text-xl sm:text-2xl font-bold mb-0.5" style="color:#1a1a2e;"><?= $actionableCount ?></div>
          <div class="text-xs text-gray-500 leading-tight">Awaiting My Review</div>
        </div>
        <div class="modern-card bg-white rounded-2xl p-4 sm:p-5 border border-gray-100" style="box-shadow: 0 1px 4px rgba(0,0,0,0.06);">
          <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center mb-3" style="background:#DCFCE7;"><i data-lucide="check-circle" class="w-4 h-4 sm:w-5 sm:h-5" style="color:#22C55E;"></i></div>
          <div class="text-xl sm:text-2xl font-bold mb-0.5" style="color:#1a1a2e;"><?= $approvedCount ?></div>
          <div class="text-xs text-gray-500 leading-tight">Granted</div>
        </div>
        <div class="modern-card bg-white rounded-2xl p-4 sm:p-5 border border-gray-100" style="box-shadow: 0 1px 4px rgba(0,0,0,0.06);">
          <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center mb-3" style="background:#FEE2E2;"><i data-lucide="x-circle" class="w-4 h-4 sm:w-5 sm:h-5" style="color:#EF4444;"></i></div>
          <div class="text-xl sm:text-2xl font-bold mb-0.5" style="color:#1a1a2e;"><?= $rejectedCount ?></div>
          <div class="text-xs text-gray-500 leading-tight">Denied</div>
        </div>
      </div>

      <section class="modern-card bg-white rounded-2xl border border-gray-100 p-4">
        <div class="flex items-center justify-between gap-3 mb-3"><div><h2 class="text-sm font-semibold" style="color:#1a1a2e;">Assigned applications</h2><p class="text-xs text-gray-500">Filter the queue or export the matching records.</p></div><button type="button" id="pathfitExport" class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold"><i data-lucide="download" class="w-4 h-4"></i>Export CSV</button></div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
          <input type="search" id="pathfitSearch" placeholder="Search student, ID, course, or code" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none">
          <select id="pathfitPhaseFilter" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><option value="">All phases</option><option value="1">Initial Qualification</option><option value="2">Waiting for Evidence</option><option value="3">Final Evidence Review</option><option value="5">Final Decision</option></select>
          <select id="pathfitStatusFilter" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><option value="">All statuses</option><option>Pending</option><option>Under Review</option><option>Evaluation</option><option>Approved</option><option>Rejected</option></select>
          <select id="pathfitSort" class="dash-input modern-input w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white"><option value="newest">Newest first</option><option value="oldest">Oldest first</option><option value="name">Student name</option></select>
        </div>
      </section>

      <div id="pathfitApplicationList" class="flex flex-col gap-4">
        <?php if (!$applications): ?>
          <div class="modern-card bg-white rounded-2xl border border-gray-100 p-8 text-center text-sm text-gray-400">No students have named you as their PATHFit instructor yet.</div>
        <?php endif; ?>

        <?php foreach ($applications as $app): ?>
          <div class="pathfit-application-card modern-card bg-white rounded-2xl border border-gray-100 overflow-hidden" style="box-shadow: 0 1px 4px rgba(0,0,0,0.06);" data-app-id="<?= (int) $app['application_id'] ?>" data-search="<?= e(strtolower($app['first_name'] . ' ' . $app['last_name'] . ' ' . ($app['id_number'] ?? '') . ' ' . ($app['course'] ?? '') . ' ' . $app['application_code'])) ?>" data-status="<?= e($app['status']) ?>" data-stage="<?= (int) $app['current_stage'] ?>" data-submitted="<?= e($app['submitted_at']) ?>" data-name="<?= e(strtolower($app['last_name'] . ' ' . $app['first_name'])) ?>" data-student="<?= e($app['first_name'] . ' ' . $app['last_name']) ?>" data-student-id="<?= e($app['id_number'] ?? '') ?>" data-course="<?= e($app['course'] ?? '') ?>" data-code="<?= e($app['application_code']) ?>">
            <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 border-b border-gray-100">
              <div>
                <div class="font-semibold text-sm" style="color:#1a1a2e;"><?= e($app['first_name'] . ' ' . $app['last_name']) ?> <span class="text-gray-400 font-normal">&middot; <?= e($app['id_number'] ?? '—') ?></span></div>
                <div class="text-xs text-gray-500"><?= e($app['course'] ?? '—') ?> &middot; <?= e($app['application_code']) ?> &middot; Submitted <?= e(format_date($app['submitted_at'])) ?></div>
              </div>
              <span class="app-status-badge inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium"
                style="background:<?= $app['status'] === 'Approved' ? '#DCFCE7' : ($app['status'] === 'Rejected' ? '#FEE2E2' : '#FEF9C3') ?>; color:<?= $app['status'] === 'Approved' ? '#16A34A' : ($app['status'] === 'Rejected' ? '#DC2626' : '#B45309') ?>;">
                <?= e($app['status']) ?>
              </span>
            </div>

            <div class="p-5 flex flex-col gap-4">
              <div>
                <div class="text-xs font-semibold mb-2" style="color:#1a1a2e;">Eligibility Check (Art. X Sec. 35)</div>
                <?php if ($app['legacy_evidence_gap']): ?>
                  <div class="rounded-xl p-3 text-xs" style="background:#EEF2FF;color:#4338CA;">Historical decision — the record predates the current digital evidence checklist, so absent legacy uploads are not marked as failed requirements.</div>
                <?php else: ?>
                <div class="flex flex-col gap-1.5">
                  <?php foreach ($app['eligibility']['checks'] as $check): ?>
                    <div class="flex items-start gap-2 text-xs">
                      <?php if ($check['pass'] === true): ?>
                        <i data-lucide="check-circle" class="w-3.5 h-3.5 flex-shrink-0 mt-0.5" style="color:#22C55E;"></i>
                      <?php elseif ($check['pass'] === false): ?>
                        <i data-lucide="x-circle" class="w-3.5 h-3.5 flex-shrink-0 mt-0.5" style="color:#EF4444;"></i>
                      <?php else: ?>
                        <i data-lucide="minus-circle" class="w-3.5 h-3.5 flex-shrink-0 mt-0.5" style="color:#9CA3AF;"></i>
                      <?php endif; ?>
                      <span><span class="font-medium" style="color:#1a1a2e;"><?= e($check['label']) ?>:</span> <span class="text-gray-500"><?= e($check['detail']) ?></span></span>
                    </div>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
              </div>

              <details>
                <summary class="text-xs font-semibold cursor-pointer select-none" style="color:#B11226;">View auto-generated equivalency justification</summary>
                <pre class="justification text-xs text-gray-600 mt-2 p-3 rounded-xl" style="background:#F9FAFB;"><?= e($app['justification']) ?></pre>
              </details>

              <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-gray-100">
                <div class="text-xs text-gray-500"><?= e(application_progress_stages('pathfit_exemption')[(int) $app['current_stage'] - 1] ?? 'Review') ?><?= in_array($app['status'], ['Approved', 'Rejected'], true) ? ' &middot; ' . e(format_date($app['decided_at'])) : '' ?></div>
                <button type="button" class="pathfit-modal-open inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-white" style="background:#B11226;" data-application-id="<?= (int) $app['application_id'] ?>"><i data-lucide="clipboard-check" class="w-4 h-4"></i><?= $app['actionable'] ? 'Review now' : 'View details' ?></button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div id="pathfitNoResults" class="hidden modern-card bg-white rounded-2xl border border-gray-100 p-8 text-center text-sm text-gray-400">No applications match the selected filters.</div>
      <div id="pathfitPagination" class="flex items-center justify-center gap-3"><button type="button" id="pathfitPrev" class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold">Previous</button><span id="pathfitPageInfo" class="text-xs text-gray-500"></span><button type="button" id="pathfitNext" class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold">Next</button></div>

      <?php foreach ($applications as $app): ?>
        <?php
          $modalStageLabel = application_progress_stages('pathfit_exemption')[(int) $app['current_stage'] - 1] ?? 'Review';
          $modalVerdict = $app['legacy_evidence_gap'] ? 'Historical Decision' : $app['eligibility']['verdict'];
          $modalStatusBg = $app['status'] === 'Approved' ? '#DCFCE7' : ($app['status'] === 'Rejected' ? '#FEE2E2' : '#FEF3C7');
          $modalStatusColor = $app['status'] === 'Approved' ? '#15803D' : ($app['status'] === 'Rejected' ? '#B91C1C' : '#92400E');
        ?>
        <div class="pathfit-review-modal fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-6" data-application-id="<?= (int) $app['application_id'] ?>" aria-hidden="true">
          <button type="button" class="pathfit-modal-close absolute inset-0" style="background:rgba(15,23,42,.50);" aria-label="Close application details"></button>
          <section class="relative bg-white rounded-2xl w-full overflow-hidden flex flex-col" role="dialog" aria-modal="true" aria-labelledby="pathfitModalTitle<?= (int) $app['application_id'] ?>" style="max-width:1180px;max-height:calc(100vh - 2rem);box-shadow:0 24px 80px rgba(15,23,42,.3);">
            <header class="px-5 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
              <div class="min-w-0"><h2 id="pathfitModalTitle<?= (int) $app['application_id'] ?>" class="font-bold text-base truncate" style="color:#1a1a2e;">PATHFit Application Review</h2><p class="text-xs text-gray-500 truncate"><?= e($app['application_code']) ?> &middot; <?= e($app['first_name'] . ' ' . $app['last_name']) ?></p></div>
              <div class="flex items-center gap-2"><button type="button" class="pathfit-modal-print px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600"><i data-lucide="printer"></i><span>Print</span></button><button type="button" class="pathfit-modal-close w-9 h-9 rounded-xl border border-gray-200 flex items-center justify-center" aria-label="Close"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            </header>
            <div class="pathfit-modal-body overflow-y-auto p-5 bg-[#F7F5F2]" style="min-height:0;background:#F7F5F2;">
              <section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><div class="flex items-center gap-2"><span class="text-xs font-mono text-gray-400"><?= e($app['application_code']) ?></span><span class="px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background:<?= $modalStatusBg ?>;color:<?= $modalStatusColor ?>;"><?= e($app['status']) ?></span></div><h3 class="text-xl font-bold mt-2" style="color:#1a1a2e;"><?= e($app['first_name'] . ' ' . $app['last_name']) ?></h3><p class="text-sm text-gray-500"><?= e($app['id_number'] ?? 'No student ID') ?> &middot; <?= e($app['course'] ?? 'Course not recorded') ?></p></div><div class="text-right"><div class="text-xs text-gray-400">Current phase</div><div class="text-sm font-semibold mt-1" style="color:#B11226;"><?= e($modalStageLabel) ?></div><div class="text-xs text-gray-500 mt-1">Submitted <?= e(format_date($app['submitted_at'])) ?></div></div></div>
                <div class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-3 rounded-xl p-3 bg-gray-50 text-xs"><div><div class="text-gray-400">PATHFit subject</div><div class="font-semibold mt-1"><?= e($app['pathfit_subject_code'] ?? 'Not recorded') ?></div></div><div><div class="text-gray-400">Section</div><div class="font-semibold mt-1"><?= e($app['pathfit_section'] ?? 'Not recorded') ?></div></div><div><div class="text-gray-400">Term</div><div class="font-semibold mt-1"><?= e(($app['pathfit_semester'] ?? 'Not recorded') . (($app['pathfit_academic_year'] ?? null) ? ' · AY ' . $app['pathfit_academic_year'] : '')) ?></div></div><div><div class="text-gray-400">Grade transmittal</div><div class="font-semibold mt-1"><?= e($app['legacy_evidence_gap'] ? 'Historical record' : ($app['pathfit_grade_transmittal_status'] ?? 'Not Ready')) ?></div></div></div>
                <div class="mt-5"><?= admin_progress_tracker_html((int) $app['current_stage'], 'pathfit_exemption') ?></div>
              </section>

              <div class="pathfit-modal-grid gap-5">
                <div class="pathfit-modal-main flex flex-col gap-5">
                  <div class="pathfit-panel-heading"><span class="pathfit-panel-icon" style="background:#DBEAFE;color:#1D4ED8;"><i data-lucide="folder-check"></i></span><span class="pathfit-panel-title"><span class="font-bold text-sm" style="color:#1a1a2e;">Application &amp; Evidence</span><span class="text-xs text-gray-500 mt-0.5">Student information and submitted requirements</span></span></div>
                  <section class="bg-white rounded-2xl border border-gray-100 p-5"><div class="flex items-start justify-between gap-3 mb-4"><div><h3 class="font-semibold text-sm" style="color:#1a1a2e;">Evidence readiness</h3><p class="text-xs text-gray-500 mt-1"><?= $app['legacy_evidence_gap'] ? 'This decision predates the current digital checklist.' : 'This is a review aid only; the faculty member verifies the evidence and decides.' ?></p></div><span class="px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background:<?= $modalVerdict === 'Eligible' ? '#DCFCE7' : '#EEF2FF' ?>;color:<?= $modalVerdict === 'Eligible' ? '#15803D' : '#4338CA' ?>;"><?= e($modalVerdict) ?></span></div><?php if ($app['legacy_evidence_gap']): ?><div class="rounded-xl p-3 text-xs" style="background:#EEF2FF;color:#4338CA;">Historical decision preserved without treating absent legacy uploads as failed requirements.</div><?php else: ?><div class="flex flex-col gap-2"><?php foreach ($app['eligibility']['checks'] as $check): ?><div class="flex items-start gap-2 text-xs"><i data-lucide="<?= $check['pass'] === true ? 'check-circle' : ($check['pass'] === false ? 'x-circle' : 'minus-circle') ?>" class="w-4 h-4 mt-0.5 flex-shrink-0" style="color:<?= $check['pass'] === true ? '#16A34A' : ($check['pass'] === false ? '#DC2626' : '#9CA3AF') ?>;"></i><div><span class="font-medium"><?= e($check['label']) ?></span><span class="text-gray-500"> &mdash; <?= e($check['detail']) ?></span></div></div><?php endforeach; ?></div><?php endif; ?></section>

                  <section class="bg-white rounded-2xl border border-gray-100 overflow-hidden"><div class="px-5 py-4 border-b border-gray-100"><h3 class="font-semibold text-sm">Submitted evidence</h3><p class="text-xs text-gray-500 mt-1">Open each file and verify its contents before recording a decision.</p></div><?php foreach ([['Initial request',$app['initial_documents']],['End-of-semester',$app['final_documents']],['Other supporting',$app['other_documents']]] as [$group,$docs]): ?><div class="px-5 py-4 border-b border-gray-100 last:border-0"><div class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2"><?= e($group) ?></div><?php if (!$docs): ?><div class="text-xs text-gray-400 py-2"><?= $app['legacy_evidence_gap'] ? 'No digital documents retained for this historical record.' : 'No documents in this group.' ?></div><?php else: ?><div class="grid sm:grid-cols-2 gap-2"><?php foreach ($docs as $doc): ?><a href="<?= e($doc['view_url']) ?>" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 hover:bg-gray-50"><i data-lucide="file-text" class="w-4 h-4" style="color:#B11226;"></i><div class="min-w-0"><div class="text-xs font-medium truncate"><?= e($doc['document_type']) ?></div><div class="text-[10px] text-gray-400 truncate"><?= e($doc['file_name']) ?></div></div></a><?php endforeach; ?></div><?php endif; ?></div><?php endforeach; ?></section>

                </div>

                <aside class="pathfit-modal-sidebar pathfit-modal-copy flex flex-col gap-4">
                  <div class="pathfit-panel-heading"><span class="pathfit-panel-icon" style="background:#FEE2E2;color:#B11226;"><i data-lucide="clipboard-check"></i></span><span class="pathfit-panel-title"><span class="font-bold text-sm" style="color:#1a1a2e;">Faculty Decision &amp; History</span><span class="text-xs text-gray-500 mt-0.5">Assessment, notes, and audit trail</span></span></div>
                  <section class="bg-white rounded-2xl border border-gray-100 p-5"><h3 class="font-semibold text-sm">Faculty decision</h3><p class="text-xs text-gray-500 mt-1 mb-4"><?php if ((int)$app['current_stage']===1): ?>Review the initial request evidence.<?php elseif ((int)$app['current_stage']===2): ?>Waiting for the student's evidence.<?php elseif ((int)$app['current_stage']===3): ?>Verify the final evidence and PATHFit alignment.<?php else: ?>A final decision has already been recorded.<?php endif; ?></p><?php if ($app['actionable']): ?><div class="review-actions flex flex-col gap-2"><textarea class="decision-notes dash-input w-full px-3 py-2 rounded-xl border border-gray-200 text-sm" rows="4" placeholder="Assessment / decision basis (required)"></textarea><?php if ((int)$app['current_stage']===1): ?><button type="button" class="qualify-btn py-2.5 rounded-xl text-sm font-semibold text-white" style="background:#2563EB;">Record Initial Qualification</button><?php else: ?><button type="button" class="approve-btn py-2.5 rounded-xl text-sm font-semibold text-white" style="background:#15803D;">Grant PATHFit Exemption</button><button type="button" class="evidence-toggle-btn py-2.5 rounded-xl text-sm font-semibold border" style="color:#1D4ED8;border-color:#BFDBFE;background:#EFF6FF;">Request Additional Evidence</button><div class="evidence-panel hidden flex-col gap-2"><textarea class="evidence-remarks dash-input w-full px-3 py-2 rounded-xl border border-gray-200 text-sm" rows="3" placeholder="Specify the additional evidence."></textarea><button type="button" class="evidence-confirm-btn py-2 rounded-xl text-sm font-semibold text-white" style="background:#1D4ED8;">Send Evidence Request</button></div><?php endif; ?><button type="button" class="reject-toggle-btn py-2.5 rounded-xl text-sm font-semibold border" style="color:#B91C1C;border-color:#FECACA;">Deny Request</button><div class="reject-panel hidden flex-col gap-2"><textarea class="reject-remarks dash-input w-full px-3 py-2 rounded-xl border border-gray-200 text-sm" rows="3" placeholder="Reason for denial (required)"></textarea><button type="button" class="reject-confirm-btn py-2 rounded-xl text-sm font-semibold text-white" style="background:#B91C1C;">Confirm Denial</button></div></div><?php elseif ((int)$app['current_stage']===2 && !in_array($app['status'],['Approved','Rejected'],true)): ?><div class="rounded-xl p-3 text-xs" style="background:#EFF6FF;color:#1D4ED8;">Waiting for final evidence from the student.</div><?php else: ?><div class="pathfit-modal-scrollbox rounded-xl p-3 text-xs" style="background:<?= $modalStatusBg ?>;color:<?= $modalStatusColor ?>;"><div class="font-semibold"><?= e($app['status']) ?></div><p class="mt-1"><?= e(format_date($app['decided_at'])) ?><?= $app['remarks'] ? ' — '.e($app['remarks']) : '' ?></p></div><?php endif; ?></section>
                  <?php if ($app['status']==='Approved' && ($app['pathfit_grade_transmittal_status']??'Not Ready')==='Pending'): ?><section class="grade-transmittal bg-white rounded-2xl border border-gray-100 p-5"><h3 class="font-semibold text-sm">Grade transmittal</h3><p class="text-xs text-gray-500 mt-1 mb-3">Record where the grade of 1.00 was transmitted.</p><textarea class="grade-transmittal-note dash-input w-full px-3 py-2 rounded-xl border border-gray-200 text-sm" rows="3"></textarea><button type="button" class="grade-transmit-btn mt-2 w-full py-2.5 rounded-xl text-xs font-semibold text-white" style="background:#7C3AED;">Mark Grade as Transmitted</button></section><?php endif; ?>
                  <?php if (!in_array($app['status'],['Approved','Rejected'],true)): ?><section class="workflow-note bg-white rounded-2xl border border-gray-100 p-5"><h3 class="font-semibold text-sm">Workflow note</h3><select class="workflow-note-type dash-input w-full px-3 py-2 mt-3 rounded-xl border border-gray-200 text-sm bg-white"><option value="oca_consultation">OCA consultation</option><option value="follow_up">Evidence follow-up</option><option value="grade_withheld">Grade release withheld</option></select><textarea class="workflow-note-text dash-input w-full px-3 py-2 mt-2 rounded-xl border border-gray-200 text-sm" rows="3"></textarea><button type="button" class="workflow-note-save mt-2 w-full py-2.5 rounded-xl text-xs font-semibold text-white" style="background:#475569;">Save workflow note</button></section><?php endif; ?>
                  <section class="bg-white rounded-2xl border border-gray-100 p-5"><details><summary class="text-sm font-semibold cursor-pointer" style="color:#B11226;">Equivalency review aid</summary><div class="pathfit-modal-scrollbox mt-3"><pre class="justification text-xs text-gray-600 p-4 rounded-xl bg-gray-50 whitespace-pre-wrap"><?= e($app['justification']) ?></pre></div></details></section>
                  <section class="bg-white rounded-2xl border border-gray-100 p-5"><h3 class="font-semibold text-sm mb-4">Review history</h3><?php if (!$app['history']): ?><p class="text-xs text-gray-400">No history recorded.</p><?php else: ?><div class="pathfit-modal-scrollbox pr-2"><ol class="pathfit-history-list flex flex-col gap-4"><?php foreach ($app['history'] as $history): ?><li class="pathfit-history-item text-xs"><span class="pathfit-history-dot" aria-hidden="true"></span><div class="font-semibold"><?= e($history['status']) ?> <span class="font-normal text-gray-400">&middot; Stage <?= (int) $history['stage'] ?></span></div><div class="text-gray-500 mt-0.5"><?= e(trim($history['actor_name']) ?: 'System') ?> &middot; <?= e(format_date($history['changed_at'], 'M j, Y g:i A')) ?></div><?php if ($history['remarks']): ?><p class="text-gray-600 mt-1 leading-relaxed"><?= e($history['remarks']) ?></p><?php endif; ?></li><?php endforeach; ?></ol></div><?php endif; ?></section>
                </aside>
              </div>
            </div>
          </section>
        </div>
      <?php endforeach; ?>

    </main>
  </div>
</div>

<script>
  var CSRF_TOKEN=<?= json_encode(csrf_token()) ?>,APP_URL=<?= json_encode(APP_URL) ?>;
  lucide.createIcons();

  var notifBtn=document.getElementById('notifBtn'),notifDropdown=document.getElementById('notifDropdown'),notifClose=document.getElementById('notifCloseBtn');
  function toggleNotifications(open){notifDropdown.classList.toggle('hidden',!open);notifBtn.setAttribute('aria-expanded',open?'true':'false');}
  notifBtn.addEventListener('click',function(event){event.stopPropagation();toggleNotifications(notifDropdown.classList.contains('hidden'));});
  notifDropdown.addEventListener('click',function(event){event.stopPropagation();});
  notifClose.addEventListener('click',function(){toggleNotifications(false);notifBtn.focus();});
  document.addEventListener('click',function(){toggleNotifications(false);});
  document.addEventListener('keydown',function(event){if(event.key==='Escape')toggleNotifications(false);});

  function showFlash(message,type){var el=document.getElementById('jsFlash'),error=type==='error';el.innerHTML='<div class="rounded-2xl p-4 border text-sm font-medium" style="background:'+(error?'#FEE2E2':'#DCFCE7')+';border-color:'+(error?'#FCA5A5':'#86EFAC')+';color:'+(error?'#B91C1C':'#15803D')+'">'+message+'</div>';}
  function openPathfitModal(applicationId){var modal=document.querySelector('.pathfit-review-modal[data-application-id="'+applicationId+'"]');if(!modal)return;toggleNotifications(false);modal.classList.remove('hidden');modal.classList.add('flex');modal.setAttribute('aria-hidden','false');document.body.style.overflow='hidden';var close=modal.querySelector('.pathfit-modal-close');if(close)close.focus();}
  function closePathfitModal(modal){if(!modal)return;modal.classList.add('hidden');modal.classList.remove('flex');modal.setAttribute('aria-hidden','true');document.body.style.overflow='';}
  function pathfitAction(modal,action,remarks,extra){return fetch(APP_URL+'/applications/review',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.assign({csrf_token:CSRF_TOKEN,application_id:parseInt(modal.dataset.applicationId,10),action:action,remarks:remarks||''},extra||{}))}).then(function(response){return response.json().then(function(data){return{ok:response.ok,data:data};});});}
  function finishPathfitAction(result,failure,success,button){if(!result.ok){showFlash(result.data.error||failure,'error');button.disabled=false;return;}showFlash(success,'success');setTimeout(function(){window.location.reload();},650);}
  document.querySelectorAll('.pathfit-modal-open').forEach(function(button){button.addEventListener('click',function(){openPathfitModal(button.dataset.applicationId);});});
  document.querySelectorAll('.pathfit-modal-close').forEach(function(button){button.addEventListener('click',function(){closePathfitModal(button.closest('.pathfit-review-modal'));});});
  document.addEventListener('keydown',function(event){if(event.key==='Escape')closePathfitModal(document.querySelector('.pathfit-review-modal.flex'));});
  document.querySelectorAll('.pathfit-modal-print').forEach(function(button){button.addEventListener('click',function(){var modal=button.closest('.pathfit-review-modal');document.body.classList.add('printing-pathfit-modal');modal.classList.add('print-target');window.print();modal.classList.remove('print-target');document.body.classList.remove('printing-pathfit-modal');});});
  document.querySelectorAll('.qualify-btn').forEach(function(button){button.addEventListener('click',function(){var modal=button.closest('.pathfit-review-modal'),note=modal.querySelector('.decision-notes').value.trim();if(!note){showFlash('Record your assessment before confirming initial qualification.','error');return;}if(!confirm('Record initial qualification and continue to end-of-semester evidence?'))return;button.disabled=true;pathfitAction(modal,'pathfit_qualify',note).then(function(result){finishPathfitAction(result,'Failed to record qualification.','Initial qualification recorded.',button);});});});
  document.querySelectorAll('.approve-btn').forEach(function(button){button.addEventListener('click',function(){var modal=button.closest('.pathfit-review-modal'),note=modal.querySelector('.decision-notes').value.trim();if(!note){showFlash('Record the decision basis before granting the exemption.','error');return;}if(!confirm('Grant this PATHFit exemption after verifying all final evidence?'))return;button.disabled=true;pathfitAction(modal,'approve',note).then(function(result){finishPathfitAction(result,'Failed to grant exemption.','PATHFit exemption granted.',button);});});});
  document.querySelectorAll('.evidence-toggle-btn').forEach(function(button){button.addEventListener('click',function(){var panel=button.closest('.review-actions').querySelector('.evidence-panel');panel.classList.toggle('hidden');panel.classList.toggle('flex');});});
  document.querySelectorAll('.evidence-confirm-btn').forEach(function(button){button.addEventListener('click',function(){var modal=button.closest('.pathfit-review-modal'),note=modal.querySelector('.evidence-remarks').value.trim();if(!note){showFlash('Specify the additional evidence required.','error');return;}button.disabled=true;pathfitAction(modal,'pathfit_request_evidence',note).then(function(result){finishPathfitAction(result,'Failed to request evidence.','Evidence request sent.',button);});});});
  document.querySelectorAll('.reject-toggle-btn').forEach(function(button){button.addEventListener('click',function(){var panel=button.closest('.review-actions').querySelector('.reject-panel');panel.classList.toggle('hidden');panel.classList.toggle('flex');});});
  document.querySelectorAll('.reject-confirm-btn').forEach(function(button){button.addEventListener('click',function(){var modal=button.closest('.pathfit-review-modal'),note=modal.querySelector('.reject-remarks').value.trim();if(!note){showFlash('Enter the reason for denial.','error');return;}button.disabled=true;pathfitAction(modal,'reject',note).then(function(result){finishPathfitAction(result,'Failed to deny request.','PATHFit request denied.',button);});});});
  document.querySelectorAll('.workflow-note-save').forEach(function(button){button.addEventListener('click',function(){var modal=button.closest('.pathfit-review-modal'),box=button.closest('.workflow-note'),note=box.querySelector('.workflow-note-text').value.trim();if(!note){showFlash('Enter the workflow note details.','error');return;}button.disabled=true;pathfitAction(modal,'pathfit_note',note,{note_type:box.querySelector('.workflow-note-type').value}).then(function(result){finishPathfitAction(result,'Failed to save note.','Workflow note recorded.',button);});});});
  document.querySelectorAll('.grade-transmit-btn').forEach(function(button){button.addEventListener('click',function(){var modal=button.closest('.pathfit-review-modal'),note=modal.querySelector('.grade-transmittal-note').value.trim();if(!note){showFlash('Record the grade-transmittal reference or recipient.','error');return;}button.disabled=true;pathfitAction(modal,'pathfit_transmit_grade',note).then(function(result){finishPathfitAction(result,'Failed to record transmittal.','Grade transmittal recorded.',button);});});});

  var list=document.getElementById('pathfitApplicationList'),cards=Array.from(document.querySelectorAll('.pathfit-application-card'));
  var search=document.getElementById('pathfitSearch'),phase=document.getElementById('pathfitPhaseFilter'),statusFilter=document.getElementById('pathfitStatusFilter'),sort=document.getElementById('pathfitSort');
  var page=1,pageSize=10,visible=[];
  function renderApplications(){
    var query=search.value.trim().toLowerCase();
    visible=cards.filter(function(card){return(!query||card.dataset.search.indexOf(query)!==-1)&&(!phase.value||card.dataset.stage===phase.value)&&(!statusFilter.value||card.dataset.status===statusFilter.value);});
    visible.sort(function(a,b){if(sort.value==='name')return a.dataset.name.localeCompare(b.dataset.name);var comparison=a.dataset.submitted.localeCompare(b.dataset.submitted);return sort.value==='oldest'?comparison:-comparison;});
    visible.forEach(function(card){list.appendChild(card);});
    var pages=Math.max(1,Math.ceil(visible.length/pageSize));if(page>pages)page=pages;
    cards.forEach(function(card){card.classList.add('hidden');});
    visible.slice((page-1)*pageSize,page*pageSize).forEach(function(card){card.classList.remove('hidden');});
    document.getElementById('pathfitNoResults').classList.toggle('hidden',visible.length!==0||cards.length===0);
    document.getElementById('pathfitPagination').classList.toggle('hidden',visible.length<=pageSize);
    document.getElementById('pathfitPageInfo').textContent='Page '+page+' of '+pages;
    document.getElementById('pathfitPrev').disabled=page<=1;document.getElementById('pathfitNext').disabled=page>=pages;
  }
  [search,phase,statusFilter,sort].forEach(function(control){if(!control)return;control.addEventListener(control===search?'input':'change',function(){page=1;renderApplications();});});
  document.getElementById('pathfitPrev').addEventListener('click',function(){if(page>1){page--;renderApplications();}});
  document.getElementById('pathfitNext').addEventListener('click',function(){if(page*pageSize<visible.length){page++;renderApplications();}});
  document.getElementById('pathfitExport').addEventListener('click',function(){
    var quote=function(value){return '"'+String(value||'').replace(/"/g,'""')+'"';};
    var rows=[['Application Code','Student','Student ID','Course','Status','Stage','Submitted']];
    visible.forEach(function(card){rows.push([card.dataset.code,card.dataset.student,card.dataset.studentId,card.dataset.course,card.dataset.status,card.dataset.stage,card.dataset.submitted]);});
    var blob=new Blob(['\uFEFF'+rows.map(function(row){return row.map(quote).join(',');}).join('\r\n')],{type:'text/csv;charset=utf-8'}),link=document.createElement('a');
    link.href=URL.createObjectURL(blob);link.download='pathfit-faculty-applications.csv';link.click();URL.revokeObjectURL(link.href);
  });
  renderApplications();
</script>
</body>
</html>
