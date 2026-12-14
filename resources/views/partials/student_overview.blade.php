<section class="student-overview-intro">
  <img class="student-welcome-seal" src="{{ asset('assets/images/bsulogo.jpg') }}" width="176" height="176" alt="">
  <div class="student-welcome-copy">
    <small><span aria-hidden="true"></span> ARTEMIS &middot; Student workspace</small>
    <h2>Welcome back, <span>{{ $user['first_name'] }}.</span></h2>
    <p>Your applications, next steps, and campus updates.</p>
  </div>
  <button type="button" class="apply-trigger student-primary-action"><i data-lucide="plus" aria-hidden="true"></i> New application</button>
</section>

<section class="student-overview-stats" aria-label="My application summary">
  <?php foreach ([['total', $statTotal, 'Applications', 'files'], ['open', $statPending, 'In progress', 'clock-3'], ['Approved', $statApproved, 'Approved', 'circle-check'], ['Rejected', $statRejected, 'Not approved', 'circle-x']] as [$key, $value, $label, $icon]): ?>
    <article><i data-lucide="<?= e($icon) ?>"></i><strong data-student-count="<?= e($key) ?>"><?= (int) $value ?></strong><span><?= e($label) ?></span></article>
  <?php endforeach; ?>
</section>

<div class="student-overview-board">
  <div class="student-overview-column">
    @include('partials.student_application_journey')
    <section class="student-surface-card student-recent-applications">
    <header><div><small>APPLICATIONS</small><h3>Recent applications</h3></div><button type="button" data-tab-link="applications" class="student-text-action">View all <i data-lucide="arrow-up-right"></i></button></header>
    <?php if (!$applications): ?>
      <div class="student-empty-state"><i data-lucide="inbox"></i><strong>No applications yet</strong><span>Start with an open audition call in Applications.</span></div>
    <?php else: ?>
      <div class="student-recent-list">
        <?php foreach (array_slice($applications, 0, 4) as $app): ?>
          <article>
            <span class="student-recent-icon"><i data-lucide="<?= e($typeIcons[$app['type_code']] ?? 'file-text') ?>"></i></span>
            <div><strong><?= e($app['type_name']) ?></strong><small><?= e($app['application_code']) ?> &middot; <?= e(format_date($app['submitted_at'])) ?></small></div>
            <span data-progress-status="<?= (int) $app['application_id'] ?>"><?= status_badge_html($app['status']) ?></span>
            <button type="button" class="view-app-btn student-icon-action" data-app="<?= (int) $app['application_id'] ?>" aria-label="View <?= e($app['application_code']) ?>"><i data-lucide="arrow-up-right"></i></button>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    </section>
  </div>

  <div class="student-overview-column">
    <?php if ($studentTasks): ?>
      <section class="student-overview-actions" aria-labelledby="studentNextActionsTitle">
        <header><div><span class="student-section-icon"><i data-lucide="bell-dot"></i></span><h3 id="studentNextActionsTitle">Needs your attention</h3></div><span><?= count($studentTasks) ?> to do</span></header>
        <?php foreach (array_slice($studentTasks, 0, 4) as $task): ?>
          <button type="button" data-tab-link="<?= e($task['tab']) ?>" <?= !empty($task['target']) ? 'data-student-target="'.e($task['target']).'"' : '' ?>><span><i data-lucide="<?= e($task['icon']) ?>"></i></span><div><strong><?= e($task['title']) ?></strong><small><?= e($task['detail']) ?></small></div><i data-lucide="arrow-up-right"></i></button>
        <?php endforeach; ?>
      </section>
    <?php else: ?><section class="student-overview-actions is-clear"><header><div><span class="student-section-icon"><i data-lucide="circle-check"></i></span><h3>You’re all caught up</h3></div></header><p>No tasks need your attention right now.</p></section><?php endif; ?>

    <section class="student-surface-card student-overview-events">
  <header><div><small>YOUR CAMPUS</small><h3><?= in_array('Ongoing', array_column($upcomingEvents, 'status'), true) ? 'Current &amp; upcoming events' : 'Upcoming events' ?></h3></div><a href="<?= e(route('events')) ?>">View calendar <i data-lucide="arrow-up-right"></i></a></header>
  @php
    $nextTraining = \App\Services\TrainingAttendance::nextTraining($trainingHistory, today()->toDateString());
  @endphp
  @if ($nextTraining)
    <div class="ar-panel ar-inset ar-stack">
      <div><small>Next training · {{ $nextTraining->troupe_name }}</small>
        <h3>{{ $nextTraining->title }}</h3>
        <p>{{ format_date($nextTraining->session_date) }} · {{ format_date($nextTraining->starts_at, 'g:i A') }} – {{ format_date($nextTraining->ends_at, 'g:i A') }}</p>
        <p>{{ $nextTraining->venue }} · You’re on the roster.</p>
      </div>
      <div class="ar-actions">
        <button type="button" class="ar-btn" data-tab-link="rpag" data-jump="studentCheckinCard"><i data-lucide="qr-code"></i> Show my QR</button>
        <button type="button" class="ar-btn soft" data-tab-link="rpag" data-jump="myTraining">My training</button>
      </div>
    </div>
  @endif
  @if ($upcomingEvents)<p class="student-order-caption">Campus events · Soonest first</p>@endif
  <?php if (!$upcomingEvents && !$nextTraining): ?><div class="student-empty-state"><i data-lucide="calendar-days"></i><strong>No upcoming events</strong><span>Published schedules will appear here. Explore Music, Dance, Theater, Film, and Visual Arts while you wait.</span><a class="student-text-action" href="{{ route('events', ['focus' => 'programs']) }}">Explore HULMAHAN programs <i data-lucide="arrow-up-right" aria-hidden="true"></i></a></div><?php endif; ?>
  <div class="student-event-preview-list">
    <?php foreach ($upcomingEvents as $event): ?>
      <article><span class="student-event-date"><b><?= e(format_date($event['event_date'], 'j')) ?></b><small><?= e(format_date($event['event_date'], 'M')) ?></small></span><div><strong><?= e($event['title']) ?></strong><p><?= e(format_date($event['event_date'], 'M j, Y')) ?><?= $event['event_time'] ? ' · '.e(format_date($event['event_time'], 'g:i A')) : '' ?></p><small><?= e($event['location'] ?: 'Venue to be announced') ?></small><?php if (\App\Services\PublicFeedVisibility::isRescheduledSample($event)): ?><em>Sample schedule · Confirm with OCA</em><?php endif; ?></div></article>
    <?php endforeach; ?>
  </div>
  @if ($hasEventPractice)
    <a class="student-text-action" href="{{ route('events', ['practice' => 1]) }}">Practice RSVP <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
  @endif
    </section>
  </div>
</div>

<section id="student-announcements" class="student-surface-card student-overview-announcements">
    <header><div><small>CAMPUS UPDATES</small><h3>Announcements</h3></div></header>
    @if ($announcements)
      @include('partials.student_post_order', ['field' => 'announcement_order', 'scope' => 'announcements', 'order' => $announcementOrder, 'tab' => 'dashboard', 'anchor' => 'student-announcements'])
    @endif
    <?php if (!$announcements): ?><div class="student-empty-state"><i data-lucide="bell"></i><strong>No new announcements</strong><span>Published OCA notices will appear here.</span></div><?php endif; ?>
    <div class="student-announcement-list">
      <?php foreach ($announcements as $ann): ?>
        <article class="ann-row" data-ann-id="<?= (int) $ann['announcement_id'] ?>">
          <?php if ($ann['is_urgent']): ?><b class="student-notice-priority">Action required</b><?php endif; ?>
          <time datetime="<?= e(date('Y-m-d', strtotime($ann['created_at']))) ?>">Posted <?= e(format_date($ann['created_at'], 'M j, Y')) ?></time>
          @if (trim((string) $ann['content']) !== '')
            <details>
              <summary><strong>{{ $ann['title'] }}</strong><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
              <p class="student-announcement-message">{{ $ann['content'] }}</p>
            </details>
          @else
            <strong>{{ $ann['title'] }}</strong>
          @endif
        </article>
      <?php endforeach; ?>
    </div>
  </section>
