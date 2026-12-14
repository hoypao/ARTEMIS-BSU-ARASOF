<x-student-workspace-banner label="My RPAG" description="Your membership, disciplines, attendance, and development records.">
  <x-slot:heading>Membership &amp; <span>training</span></x-slot:heading>
</x-student-workspace-banner>

@if ($auditionOnboarding->isNotEmpty())
  <section class="student-surface-card" aria-labelledby="student-onboarding-title">
    <header><div><h3 id="student-onboarding-title">Audition onboarding</h3></div></header>
    <div class="student-timeline">
      @foreach ($auditionOnboarding as $entry)
        @php
          $readyForConfirmation = !$entry->confirmed_at && \App\Services\AuditionOnboarding::pendingItems($entry, $profile ? (object) $profile : null) === [];
        @endphp
        <article>
          <span class="{{ $entry->confirmed_at ? 'is-verified' : 'is-pending' }}"><i data-lucide="{{ $entry->confirmed_at ? 'badge-check' : 'clock-3' }}"></i></span>
          <div>
            <div><strong>{{ $entry->rpag_group }}</strong><em>{{ $entry->confirmed_at ? 'Membership confirmed' : ($readyForConfirmation ? 'Ready for OCA confirmation' : 'Onboarding in progress') }}</em></div>
            <p>{{ $entry->application_code }} &middot; Accepted {{ format_date($entry->decision_date, 'M j, Y') }}</p>
            <small>Orientation: {{ $entry->orientation_date ? format_date($entry->orientation_date, 'M j, Y') : 'Pending' }}</small>
            <small>Performer profile: {{ $entry->performer_profile_reference ? 'Recorded' : 'Pending' }}</small>
            <small>Membership certificate:
              @if ($entry->confirmed_at)
                {{ $entry->certificate_reference ?: 'Not recorded' }}@if ($entry->certificate_issued_on) &middot; {{ format_date($entry->certificate_issued_on, 'M j, Y') }}@endif
              @else
                {{ $entry->certificate_reference && $entry->certificate_issued_on ? 'Recorded' : 'Pending' }}
              @endif
            </small>
          </div>
        </article>
      @endforeach
    </div>
  </section>
@endif

<section class="student-metric-grid">
  <article><span class="is-green"><i data-lucide="user-check"></i></span><div><strong>{{ $hasRpagRecord ? ($hasActiveRpagMembership ? 'Active' : 'Inactive') : 'No record' }}</strong><small>Membership</small></div></article>
  <article><span class="is-blue"><i data-lucide="badge-check"></i></span><div><strong>{{ $hasRpagRecord ? ($profile['standing_status'] ?? 'Needs Verification') : 'Not available' }}</strong><small>Standing</small></div></article>
  <article><span class="is-gold"><i data-lucide="calendar-check-2"></i></span><div><strong><?= (int) $verifiedParticipationCount ?></strong><small>Verified activities</small></div></article>
  <article><span class="is-purple"><i data-lucide="clipboard-check"></i></span><div><strong><?= count($progressReviews) ?></strong><small>Progress reviews</small></div></article>
</section>

<div class="student-two-column">
  <section class="student-surface-card student-membership-card">
    <header>
      <div><small>MEMBERSHIP RECORD</small><h3>{{ $hasRpagRecord ? 'Official RPAG profile' : 'RPAG membership' }}</h3></div>
      @if ($hasRpagRecord)
        <span class="student-status-pill <?= !empty($profile['membership_verified_at']) ? 'is-verified' : 'is-pending' ?>"><i data-lucide="<?= !empty($profile['membership_verified_at']) ? 'badge-check' : 'clock-3' ?>"></i><?= !empty($profile['membership_verified_at']) ? 'Verified' : 'Needs verification' ?></span>
      @endif
    </header>
    @if (!$hasRpagRecord)
      <div class="student-empty-state student-rpag-empty">
        <i data-lucide="users-round" aria-hidden="true"></i>
        <h4>No RPAG records found</h4>
        <span>Your membership details will appear here once OCA records them.</span>
      </div>
    @else
    <div class="student-record-grid">
      <div><small>RPAG / group</small><strong><?= e($profile['troupe_name'] ?? 'Not recorded') ?></strong></div>
      <div><small>Member role</small><strong><?= e($profile['member_role'] ?? 'Not recorded') ?></strong></div>
      <div><small>Membership started</small><strong><?= !empty($profile['membership_started_at']) ? e(format_date($profile['membership_started_at'], 'M j, Y')) : 'Not recorded' ?></strong></div>
      <div><small>Active semesters</small><strong><?= $profile && $profile['active_semesters'] !== null ? (int) $profile['active_semesters'] : 'Not recorded' ?></strong></div>
      <div><small>Certificate reference</small><strong><?= e($profile['membership_certificate_reference'] ?? 'Not recorded') ?></strong></div>
      <div><small>Verified on</small><strong><?= !empty($profile['membership_verified_at']) ? e(format_date($profile['membership_verified_at'], 'M j, Y')) : 'Pending OCA verification' ?></strong></div>
    </div>
    <div class="student-evidence-checks">
      <?php foreach ([
        ['Active membership', !empty($profile['active_member'])],
        ['Exact semesters', $profile && $profile['active_semesters'] !== null],
        ['Certificate', !empty($profile['membership_certificate_reference'])],
        ['OCA verification', !empty($profile['membership_verified_at'])],
      ] as [$label, $ready]): ?>
        <span class="<?= $ready ? 'is-ready' : '' ?>"><i data-lucide="<?= $ready ? 'check-circle-2' : 'circle-dashed' ?>"></i><?= e($label) ?></span>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($profile['development_goal']) || !empty($profile['next_review_at'])): ?>
      <div class="student-guidance-note"><i data-lucide="target"></i><div><strong>Current development direction</strong><p><?= e($profile['development_goal'] ?? 'Continue documented training and progress review.') ?></p><?php if (!empty($profile['next_review_at'])): ?><small>Next review: <?= e(format_date($profile['next_review_at'], 'M j, Y')) ?></small><?php endif; ?></div></div>
    <?php endif; ?>
    @endif
  </section>

  <section class="student-surface-card">
    <header><div><small>DISCIPLINES</small><h3>Recorded talent profile</h3></div><i data-lucide="sparkles"></i></header>
    <?php if (!$talents): ?>
      <div class="student-empty-state"><i data-lucide="music-2"></i><strong>No discipline recorded</strong><span>OCA can connect your verified RPAG discipline to this profile.</span></div>
    <?php else: ?>
      <div class="student-talent-list"><?php foreach ($talents as $talent): ?><?php $talentParts = explode(" (", $talent, 2); ?><span><i data-lucide="sparkles"></i><span><strong><?= e($talentParts[0]) ?></strong><?php if (isset($talentParts[1])): ?><small><?= e(rtrim($talentParts[1], ")")) ?></small><?php endif; ?></span></span><?php endforeach; ?></div>
    <?php endif; ?>
    <div class="student-guidance-note is-neutral"><i data-lucide="info"></i><div><strong>Talent-fit guidance is advisory</strong><p>Recorded disciplines do not replace verified membership.</p></div></div>
  </section>
</div>

@include('partials.student_event_attendance')
@include('partials.student_training')

<div class="student-two-column">
  <section class="student-surface-card">
    <header><div><small>TRAINING &amp; PARTICIPATION</small><h3>Verified activity record</h3></div><span class="student-count-pill"><?= count($participationRecords) ?> record<?= count($participationRecords) === 1 ? '' : 's' ?></span></header>
    <?php if (!$participationRecords): ?>
      <div class="student-empty-state"><i data-lucide="calendar-x-2"></i><strong>No participation evidence yet</strong><span>Verified training, rehearsals, performances, and outreach will appear here.</span></div>
    <?php else: ?>
      <div class="student-timeline">
        <?php foreach ($participationRecords as $record): ?>
          <article><span class="<?= $record['verification_status'] === 'Verified' ? 'is-verified' : ($record['verification_status'] === 'Rejected' ? 'is-returned' : '') ?>"><i data-lucide="<?= $record['verification_status'] === 'Verified' ? 'check' : 'clock-3' ?>"></i></span><div><div><strong><?= e($record['title']) ?></strong><em><?= e($record['verification_status']) ?></em></div><p><?= e($record['activity_type']) ?> &middot; <?= e(format_date($record['activity_date'], 'M j, Y')) ?><?= $record['hours'] !== null ? ' &middot; '.e(number_format((float) $record['hours'], 1)).' hr(s)' : '' ?></p><small><?= e($record['evidence_reference']) ?><?= !empty($record['performer_role']) ? ' · '.e($record['performer_role']) : '' ?></small></div></article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="student-surface-card">
    <header><div><small>PROGRESS REVIEW</small><h3>Development feedback</h3></div><span class="student-count-pill"><?= count($progressReviews) ?> review<?= count($progressReviews) === 1 ? '' : 's' ?></span></header>
    <?php if (!$progressReviews): ?>
      <div class="student-empty-state"><i data-lucide="clipboard-list"></i><strong>No progress review yet</strong><span>OCA-recorded strengths, development needs, and action plans will appear here.</span></div>
    <?php else: ?>
      <div class="student-review-list">
        <?php foreach ($progressReviews as $review): ?>
          <article><div><strong><?= e(format_date($review['review_date'], 'M j, Y')) ?></strong><span><?= e($review['reviewed_by_name'] ?: 'Authorized reviewer') ?></span></div><p><?= e($review['progress_summary']) ?></p><?php if (!empty($review['strengths'])): ?><small><b>Strengths:</b> <?= e($review['strengths']) ?></small><?php endif; ?><small><b>Development need:</b> <?= e($review['development_needs']) ?></small><small><b>Action plan:</b> <?= e($review['action_plan']) ?></small></article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
