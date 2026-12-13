<section id="announcements" data-nav-tone="light" aria-labelledby="campusUpdatesTitle">
  <div class="home-updates-container">
    <header class="home-updates-intro student-updates-intro">
      <div><span class="student-updates-eyebrow">Student home</span><h2 id="campusUpdatesTitle">Your ARTEMIS updates, in one view.</h2><p>See campus events, OCA notices, and student guides.</p></div>
      <a class="home-student-workspace-link" href="{{ route('student.dashboard') }}">Open my workspace <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    </header>

    <div class="home-feed-grid">
      <section id="events" class="home-campus-events" aria-labelledby="campusEventsTitle">
        <header class="home-feed-heading"><h2 id="campusEventsTitle">Campus events</h2><a href="<?= e(route('events')) ?>">View calendar <i data-lucide="arrow-up-right" aria-hidden="true"></i></a></header>
        <div class="home-events-list">
          <?php if (!$upcomingEvents): ?>
            <div class="home-feed-empty"><strong>No upcoming events scheduled</strong><p>New dates will appear here once the schedule is published.</p></div>
          <?php endif; ?>
          <?php foreach ($upcomingEvents as $i=>$ev): $evJs=$eventsForJs[$i]; ?>
            <article class="home-event-card event-card" data-idx="<?= $i ?>" data-event-id="<?= (int)$ev['event_id'] ?>" data-closing-soon="<?= $evJs['closingSoon']?'1':'0' ?>">
              <div class="home-event-state">
                <span class="<?= $ev['status']==='Ongoing'?'is-ongoing':'' ?>"><?= $ev['status']==='Ongoing'?'Happening now':'Coming up' ?></span>
                <span>{{ match (true) {
                    $evJs['practiceOpen'] => 'Practice RSVP open',
                    $evJs['registered'] => 'You’re registered',
                    $evJs['registrationMode'] === 'external' => 'Organizer registration',
                    !empty($evJs['registrationReason']) => 'Registration closed',
                    default => 'See registration details',
                } }}</span>
              </div>
              <div class="home-event-main">
                <div class="home-event-date" aria-hidden="true"><span><?= e(format_date($ev['event_date'],'M')) ?></span><strong><?= e(format_date($ev['event_date'],'j')) ?></strong></div>
                <div class="home-event-copy">
                  <?php if (($ev['source_key']??'')==='pssfns3-2026'): ?><h3>PSSFNS 3</h3><p class="home-event-full-title">Third Philippine Small-Scale Fisheries National Symposium</p><?php else: ?><h3><?= e($ev['title']) ?></h3><?php endif; ?>
                  <p class="home-event-meta"><i data-lucide="calendar-days" aria-hidden="true"></i><span><?= e($evJs['date']) ?><?= $ev['event_time']?' · '.e(format_date($ev['event_time'],'g:i A')):'' ?></span></p>
                  <p class="home-event-meta"><i data-lucide="map-pin" aria-hidden="true"></i><span title="<?= e($ev['location']??'') ?>"><?= e(\App\Services\EventSchedule::campusLabel($ev)) ?></span></p>
                </div>
              </div>
              <div class="home-event-actions"><button type="button" class="event-peek-trigger" aria-label="View details: <?= e($ev['title']) ?>">View event details <i data-lucide="arrow-right" aria-hidden="true"></i></button><?php if (!empty($evJs['sourceUrl']) && preg_match('~^https?://~i',$evJs['sourceUrl'])): ?><a href="<?= e($evJs['sourceUrl']) ?>" target="_blank" rel="noopener noreferrer">Official event page <i data-lucide="arrow-up-right" aria-hidden="true"></i></a><?php endif; ?></div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($recentEvents): ?>
          <section class="home-recent-activities" aria-labelledby="recentActivitiesTitle">
            <header><h3 id="recentActivitiesTitle">Recent activities</h3><span>Already concluded</span></header>
            <div class="home-recent-list">
              <?php foreach ($recentEvents as $i=>$ev): $idx=count($upcomingEvents)+$i; ?>
                <article class="event-card home-recent-activity" data-idx="<?= $idx ?>" data-event-id="<?= (int)$ev['event_id'] ?>">
                  <span class="home-recent-date"><strong><?= e(format_date($ev['event_date'],'j')) ?></strong><span><?= e(format_date($ev['event_date'],'M')) ?></span></span>
                  <button type="button" class="event-peek-trigger"><strong><?= e($ev['title']) ?></strong><span><?= e(\App\Services\EventSchedule::campusLabel($ev)) ?> · <?= e(\App\Services\EventSchedule::dateLabel($ev)) ?></span></button>
                  <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
      </section>

      <aside class="home-office-updates" aria-label="OCA notices and student guides">
        <section class="home-notices-panel" aria-labelledby="ocaNoticesTitle">
          <header class="home-feed-heading"><h2 id="ocaNoticesTitle">OCA notices</h2></header>
          <?php if (!$announcements): ?><p class="home-notices-empty">No current OCA notices.</p><?php endif; ?>
          <div class="home-feed-list">
            <?php foreach ($announcements as $a): ?>
              <article class="home-announcement-card ann-row" data-ann-id="<?= (int)$a['announcement_id'] ?>">
                <div class="home-announcement-meta"><time datetime="<?= e(date('Y-m-d',strtotime($a['created_at']))) ?>">Posted <?= e(format_date($a['created_at'],'M j, Y')) ?></time><?php if ($a['is_urgent']): ?><strong>Important</strong><?php endif; ?></div>
                <h3><?= e($a['title']) ?></h3>
                <?php $noticeText=trim((string)$a['content']); ?>
                <?php if (mb_strlen($noticeText)>190): ?><details class="home-notice-details"><summary><span class="home-notice-preview"><?= e(\Illuminate\Support\Str::limit(preg_replace('/\s+/u',' ',$noticeText),155)) ?></span><span class="home-notice-toggle"><span class="when-closed">Read notice</span><span class="when-open">Close notice</span><i data-lucide="chevron-down" aria-hidden="true"></i></span></summary><p class="home-notice-body"><?= e($noticeText) ?></p></details><?php else: ?><p><?= e($noticeText) ?></p><?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
          <a class="home-feed-link" href="{{ route('student.dashboard', ['tab' => 'applications']) }}">View my application updates <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
        </section>

        <?php if ($studentGuides): ?>
          <section class="home-guides-panel" aria-labelledby="studentGuidesTitle">
            <header><h2 id="studentGuidesTitle">Student guides</h2><p>Program and benefit information from the OCA manual.</p></header>
            <?php foreach ($studentGuides as $guide): ?>
              <details class="home-student-guide">
                <summary><span><strong><?= e($guide['title']) ?></strong><span><?= e($guide['summary']) ?></span></span><i data-lucide="plus" aria-hidden="true"></i></summary>
                <div class="home-guide-body"><p><?= e($guide['body']) ?></p><p class="home-guide-source"><strong>Reference</strong> <?= e($guide['source']) ?></p><?php if ($guide['url']): ?><a href="<?= e($guide['url']) ?>"><?= e($guide['action']) ?><i data-lucide="arrow-up-right" aria-hidden="true"></i></a><?php endif; ?></div>
              </details>
            <?php endforeach; ?>
          </section>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>
