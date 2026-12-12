<section class="student-surface-card student-attendance-card">
      <header>
        <div><small>EVENT PARTICIPATION</small><h3>My events &amp; attendance</h3></div>
        <a href="<?= e(route('events')) ?>">Open events <i data-lucide="arrow-up-right"></i></a>
      </header>
      <div class="student-event-support">
        <div class="student-qr-card" id="studentCheckinCard" tabindex="-1"><div id="checkinQrBox" role="img" aria-label="Personal check-in QR code"></div><span><strong>Personal check-in QR</strong><small>Show this to OCA staff at the venue. Do not share it.</small></span></div>
        <div class="student-event-list">
          <?php if (!$eventParticipation): ?><div class="student-empty-state"><i data-lucide="ticket"></i><strong>No RSVP history</strong><span>Your event registration and final attendance will appear here.</span></div><?php endif; ?>
          <?php foreach (array_slice($eventParticipation, 0, 5) as $event): ?>
            <article>
              <span class="is-<?= e(strtolower($event['status'])) ?>"><i data-lucide="<?= $event['status'] === 'Attended' ? 'check-circle-2' : 'ticket-check' ?>"></i></span>
              <div><strong><?= e($event['title']) ?></strong><p><?= e(format_date($event['event_date'], 'M j, Y')) ?><?= !empty($event['location']) ? ' · '.e($event['location']) : '' ?></p></div>
              <b><?= e($event['status']) ?></b>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
