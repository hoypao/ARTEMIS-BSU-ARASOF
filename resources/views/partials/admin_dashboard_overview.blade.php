
@include('partials.admin_overview')
<section class="admin-command-kpis" aria-label="OCA operational indicators">
          <?php foreach ($dashboardKpis as [$label,$value,$note,$icon,$section,$tone]): ?>
            <button type="button" class="admin-command-kpi is-<?= e($tone) ?>" data-section-link="<?= e($section) ?>"><span class="admin-command-kpi-icon"><i data-lucide="<?= e($icon) ?>"></i></span><span><strong><?= e((string)$value) ?></strong><b><?= e($label) ?></b><small><?= e($note) ?></small></span><i data-lucide="arrow-up-right"></i></button>
          <?php endforeach; ?>
        </section>
@php
    $campusBudget = $budgetSnapshot['year'] === now()->year
        ? $budgetSnapshot : \App\Services\StipendBudget::report(now()->year);
@endphp
@include('partials.overview_stipend', ['budget' => $campusBudget])


<section class="dashboard-work-section" aria-labelledby="dashboardWorkTitle">
  <header class="dashboard-section-heading"><div><span>Application operations</span><h2 id="dashboardWorkTitle">Your review desk.</h2></div><button type="button" data-section-link="applications">Open applications <i data-lucide="arrow-up-right"></i></button></header>
  <div class="dashboard-work-grid">
    <div class="dashboard-recent-card modern-card bg-white rounded-2xl border border-gray-100 overflow-hidden" style="box-shadow: 0 1px 6px rgba(0,0,0,0.06);">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
              <h3 class="font-semibold text-sm" style="color:#1a1a2e;">Recent Applications</h3>
              <button type="button" data-section-link="applications" class="admin-nav-jump text-xs flex items-center gap-1 hover:opacity-80" style="color:#B11226;">View All &rarr;</button>
            </div>
            <div class="sm:hidden flex flex-col divide-y divide-gray-50">
              <?php foreach ($recentApplications as $app): $nameInit = collect(explode(' ', $app['name']))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''); ?>
                <div class="px-4 py-3 flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0" style="background:#B11226;"><?= e($nameInit) ?></div>
                  <div class="flex-1 min-w-0"><div class="text-xs font-semibold truncate" style="color:#1a1a2e;"><?= e($app['name']) ?></div><div class="text-xs text-gray-600 truncate"><?= e($app['type']) ?></div></div>
                  <div class="flex items-center gap-2 flex-shrink-0"><?= status_badge_html($app['status']) ?><button type="button" class="view-app-btn p-1.5 rounded-lg" style="background:#DBEAFE; color:#2563EB;" data-app="<?= e($app['key']) ?>" aria-label="View application"><i data-lucide="eye" class="w-3.5 h-3.5"></i></button></div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="hidden sm:block overflow-x-auto">
              <table class="w-full text-sm">
                <thead><tr style="background:#F9FAFB;"><th class="text-left px-4 py-3 text-xs font-medium text-gray-500">App ID</th><th class="text-left px-4 py-3 text-xs font-medium text-gray-500">Student</th><th class="text-left px-4 py-3 text-xs font-medium text-gray-500">Type</th><th class="text-left px-4 py-3 text-xs font-medium text-gray-500">Status</th><th class="text-left px-4 py-3 text-xs font-medium text-gray-500">Action</th></tr></thead>
                <tbody>
                  <?php foreach ($recentApplications as $app): ?>
                    <tr class="border-t border-gray-50 hover:bg-gray-50 transition-colors">
                      <td class="px-4 py-3 text-xs font-mono text-gray-500"><?= e($app['code']) ?></td>
                      <td class="px-4 py-3"><div class="text-xs font-medium" style="color:#1a1a2e;"><?= e($app['name']) ?></div><div class="text-xs text-gray-600"><?= e($app['studentId'] ?? '') ?></div></td>
                      <td class="px-4 py-3 text-xs text-gray-600"><?= e($app['type']) ?></td>
                      <td class="px-4 py-3"><?= status_badge_html($app['status']) ?></td>
                      <td class="px-4 py-3"><button type="button" class="view-app-btn text-xs px-2.5 py-1.5 rounded-lg hover:bg-red-50 transition-colors" style="color:#B11226;" data-app="<?= e($app['key']) ?>" aria-label="View application"><i data-lucide="eye" class="w-3.5 h-3.5"></i></button></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
    <article class="dashboard-chart-card dashboard-status-card">
      <header><div><span>All recorded applications</span><h3>Applications by status</h3></div><strong class="dashboard-chart-total" data-dashboard-total>{{ $attentionSnapshot['analytics']['total'] }}</strong></header>
      <div class="dashboard-status-chart"><canvas id="dashboardStatusChart" role="img" aria-label="Application counts by current status"></canvas></div>
      <p class="dashboard-chart-note" id="dashboardStatusSummary">{{ $statusCounts['Approved'] + $statusCounts['Rejected'] }} of {{ $attentionSnapshot['analytics']['total'] }} applications resolved.</p>
      <div class="dashboard-module-links" aria-label="Application types">
        <?php foreach ($modules as $mod): ?><button type="button" class="admin-module-jump" data-module="<?= e($mod['code']) ?>"><i data-lucide="<?= e($mod['icon']) ?>"></i><?= e($mod['label']) ?></button><?php endforeach; ?>
      </div>
    </article>
  </div>
</section>

<section class="dashboard-trends-section analytics-suite" aria-labelledby="dashboardAnalyticsTitle">
  <header class="dashboard-section-heading"><div><span>Application trends</span><h2 id="dashboardAnalyticsTitle">See how work is moving.</h2></div><button type="button" data-section-link="reports">Full reports <i data-lucide="arrow-up-right"></i></button></header>
  <div class="dashboard-trends-grid">
    <article class="dashboard-chart-card">
      <header><div><h3>Applications over time</h3><p><?= e($monthlyData[0]['month']) ?> &ndash; <?= e($monthlyData[count($monthlyData) - 1]['month']) ?> <?= date('Y') ?></p></div><i data-lucide="chart-line"></i></header>
      <div class="dashboard-chart-key"><span class="is-submitted">Submitted</span><span class="is-approved">Approved</span></div>
      <div class="dashboard-trend-chart"><canvas id="monthlyChart" role="img" aria-label="Monthly application submissions and approvals"></canvas></div>
    </article>
    <article class="dashboard-chart-card">
      <header><div><h3>Applications by service</h3><p>Where students are applying</p></div><i data-lucide="chart-no-axes-combined"></i></header>
      <div class="dashboard-service-chart"><canvas id="dashboardTypeChart" role="img" aria-label="Application counts by service"></canvas></div>
    </article>
  </div>
</section>

<section class="dashboard-office-section" aria-labelledby="dashboardOfficeTitle">
  <header class="dashboard-section-heading"><div><span>Office snapshot</span><h2 id="dashboardOfficeTitle">People &amp; activities.</h2></div></header>
  <section class="admin-command-grid admin-program-grid">
          <article class="admin-command-panel admin-member-monitor">
            <header><div><span>Student artists</span><h3>RPAG participation</h3><p>Participation and membership records.</p></div><button type="button" data-section-link="talent">Open members <i data-lucide="arrow-up-right"></i></button></header>
            <div class="admin-member-summary"><div><strong><?= $activeMemberCount ?></strong><small>Active members</small></div><div><strong><?= $membersWithRecentParticipation ?></strong><small>Recent participation</small></div><div><strong><?= $memberReviewDueCount ?></strong><small>Review follow-ups</small></div><div><strong><?= $memberEvidenceGapCount ?></strong><small>Evidence gaps</small></div></div>
            <div class="admin-member-distribution">
              <?php foreach ([['Core RPAG member','core'],['Established active member','established'],['Developing active member','developing'],['Needs membership verification','verification']] as [$classification,$tone]): $memberClassCount=(int)($memberStrengthDistribution[$classification] ?? 0); $memberClassPct=$activeMemberCount>0?round(($memberClassCount/$activeMemberCount)*100):0; ?>
                <div><span><strong><?= e($classification) ?></strong><b><?= $memberClassCount ?></b></span><i><em class="is-<?= e($tone) ?>" style="width:<?= $memberClassPct ?>%;"></em></i></div>
              <?php endforeach; ?>
            </div>
          </article>

          <article class="admin-command-panel admin-event-monitor">
            <header><div><span>Campus activities</span><h3>Events &amp; attendance</h3><p>Scheduled activities and recorded attendance.</p></div><button type="button" data-section-link="events">Open events <i data-lucide="arrow-up-right"></i></button></header>
            <div class="admin-event-statuses">
              <?php foreach ([['Planning','clipboard-list'],['Upcoming','calendar-clock'],['Ongoing','radio'],['Completed','circle-check-big']] as [$status,$icon]): ?><div><i data-lucide="<?= e($icon) ?>"></i><strong><?= (int)$eventStatusCounts[$status] ?></strong><small><?= e($status) ?></small></div><?php endforeach; ?>
              @if ($eventCloseoutCount > 0)
                <p class="admin-event-closeout">
                  <i data-lucide="calendar-check" aria-hidden="true"></i>
                  <span><strong>Needs closeout</strong><span>Past events still marked Upcoming or Ongoing.</span></span>
                  <span class="admin-event-closeout-count" aria-label="{{ $eventCloseoutCount }} {{ Str::plural('event', $eventCloseoutCount) }}">{{ $eventCloseoutCount }}</span>
                </p>
              @endif
            </div>
            <div class="admin-event-lower"><div><span>Attendance recording for completed events</span><strong><?= $attendanceRecordingCoverage ?>%</strong><i><em style="width:<?= $attendanceRecordingCoverage ?>%;"></em></i><small><?= $finalizedAttendanceRecords ?> finalized of <?= $completedAttendanceRecords ?> non-cancelled registration(s)</small></div><div class="admin-program-mix"><span>Recorded program mix</span><?php if (!$eventTypeCounts): ?><small>No events recorded.</small><?php else: ?><?php foreach (array_slice($eventTypeCounts,0,4,true) as $type=>$count): ?><b><?= e($type) ?><em><?= (int)$count ?></em></b><?php endforeach; ?><?php endif; ?></div></div>
          </article>
        </section>
</section>

<div class="dashboard-detail-grid">
  <details class="dashboard-disclosure" id="dashboardFollowupDetails"><summary><span><i data-lucide="list-checks"></i><span>All office follow-ups<small>Priorities across every service</small></span></span><i data-lucide="chevron-down"></i></summary><article class="admin-command-panel admin-priority-panel" id="overviewPriorityQueue" tabindex="-1">
            <header><div><span>Office follow-ups</span><h3>All current follow-ups</h3><p>Urgent areas first, then recorded workload.</p></div><i data-lucide="list-checks"></i></header>
            <div class="admin-priority-list">
              <?php foreach (array_values(array_filter($dashboardPriorities, fn ($priority) => $priority['value'] > 0)) as $priority): ?>
                <button type="button" data-section-link="<?= e($priority['section']) ?>" class="is-<?= e($priority['tone']) ?>"><span><i data-lucide="<?= e($priority['icon']) ?>"></i></span><span><strong><?= e($priority['label']) ?></strong><small><?= e($priority['note']) ?></small></span><b><?= (int) $priority['value'] ?></b><i data-lucide="arrow-up-right"></i></button>
              <?php endforeach; ?>
            </div>
          </article></details>
  <details class="dashboard-disclosure"><summary><span><i data-lucide="folder-check"></i><span>Evidence coverage<small>Supporting records and completion</small></span></span><i data-lucide="chevron-down"></i></summary><article class="admin-command-panel admin-coverage-panel">
            <header><div><span>Supporting records</span><h3>Evidence coverage</h3><p>Recorded evidence across office services.</p></div><i data-lucide="scan-line"></i></header>
            <div class="admin-coverage-list">
              <?php foreach ($dashboardCoverageMetrics as $metric): ?>
                <button type="button" class="admin-coverage-row" data-section-link="<?= e($metric['section']) ?>"><span class="admin-coverage-label"><strong><?= e($metric['label']) ?></strong><small><?= e($metric['note']) ?></small></span><span class="admin-coverage-bar"><i class="is-<?= e($metric['tone']) ?>" style="width:<?= max(0,min(100,(int)$metric['value'])) ?>%;"></i></span><b><?= (int) $metric['value'] ?>%</b><i data-lucide="chevron-right"></i></button>
              <?php endforeach; ?>
            </div>
          </article></details>
</div>
