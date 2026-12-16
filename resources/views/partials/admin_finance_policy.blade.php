@if (request()->routeIs('admin.stipends.*'))
  @include('partials.admin_action_feedback')
@endif
<section class="admin-page-hero finance-hero">
  <div class="admin-page-hero-copy"><span class="admin-page-hero-icon"><i data-lucide="wallet-cards"></i></span><div><span class="admin-page-eyebrow">Student artist benefit</span><h2>Student stipends</h2><p>Verify eligible activity hours, compute the allowance, and preserve release references.</p></div></div>
  <div class="admin-page-hero-side"><i data-lucide="shield-check"></i><span><strong>This is an allowance, not a student payment</strong>ARTEMIS calculates only from OCA-verified participation.</span></div>
</section>

@include('partials.stipend_budget', $budgetSnapshot)

<section class="finance-metrics">
  <article><span class="is-blue"><i data-lucide="files"></i></span><div><strong><?= count($stipendApplications) ?></strong><small>Stipend applications</small></div></article>
  <article><span class="is-amber"><i data-lucide="search-check"></i></span><div><strong><?= count(array_filter($stipendApplications, fn ($row) => in_array(($row['disbursement_status'] ?? 'Evidence Review'), ['Evidence Review','Returned'], true))) ?></strong><small>Evidence review</small></div></article>
  <article><span class="is-purple"><i data-lucide="send"></i></span><div><strong><?= count(array_filter($stipendApplications, fn ($row) => $row['status'] === 'Approved' && in_array(($row['disbursement_status'] ?? ''), ['OCA Verified','For Release'], true))) ?></strong><small>Pending release</small></div></article>
  <article><span class="is-green"><i data-lucide="badge-check"></i></span><div><strong><?= count(array_filter($stipendApplications, fn ($row) => ($row['disbursement_status'] ?? '') === 'Released')) ?></strong><small>Released</small></div></article>
</section>

<section class="finance-panel stipend-panel">
  <header><div><small>STUDENT ARTIST STIPEND</small><h3>Verified attendance &amp; release</h3><p>₱60 per verified hour.</p></div><span><?= count($stipendApplications) ?> applications</span></header>
  <div class="trainer-stipend-review" id="stipendAttendanceQueue">
    <div class="trainer-stipend-review-head"><div><small>TRAINER-SUBMITTED EVIDENCE</small><h4>Attendance verification queue</h4><p>Verify the certified sheet before its hours enter the automatic stipend calculation.</p></div><span>{{ $pendingTrainerStipendReports }} pending</span></div>
    <div class="finance-list">
      @if ($trainerSubmittedAttendance->isEmpty())
        <div class="finance-empty"><i data-lucide="inbox"></i><span>{{ $trainerSubmittedAttendance->total() ? 'No attendance reports on this page.' : 'No trainer-submitted student attendance yet.' }}</span></div>
      @endif
      <?php foreach ($trainerSubmittedAttendance as $entry): ?>
        <article>
          <div class="finance-row-head"><span><i data-lucide="users-round"></i></span><div><strong><?= e($entry['student_name']) ?></strong><p><?= e(($entry['activity_name'] ?: $entry['activity_type']).' - '.format_date($entry['activity_date'])) ?></p></div><b class="is-<?= e(strtolower($entry['verification_status'])) ?>"><?= e($entry['verification_status']) ?></b></div>
          <dl><div><dt>Trainer</dt><dd><?= e($entry['trainer_name'] ?: 'Not recorded') ?></dd></div><?php if ($entry['time_in'] && $entry['time_out']): ?><div><dt>Time record</dt><dd><?= e(format_date($entry['time_in'],'g:i A').' - '.format_date($entry['time_out'],'g:i A')) ?><?= (int)$entry['break_minutes'] ? ' (-'.(int)$entry['break_minutes'].'m)' : '' ?></dd></div><?php endif; ?><div><dt>Computed duration</dt><dd><?= e(rtrim(rtrim(number_format((float)$entry['hours_rendered'],2),'0'),'.')) ?>h</dd></div><div><dt>Automatic amount</dt><dd>Php <?= number_format((float)$entry['hours_rendered']*60,2) ?></dd></div><?php if ($entry['performance_score'] !== null): ?><div><dt>Performance score</dt><dd><?= e(rtrim(rtrim(number_format((float)$entry['performance_score'],2),'0'),'.')) ?>/100</dd></div><?php endif; ?></dl>
          <p class="finance-reference"><i data-lucide="hash"></i> <?= e($entry['evidence_reference']) ?><?php if ($entry['event_title']): ?> &middot; <?= e($entry['event_title']) ?><?php endif; ?></p>
          <?php if ($entry['trainer_document_id']): ?><a class="finance-file-link" href="<?= e(route('trainer.documents.view',['documentId'=>$entry['trainer_document_id']])) ?>" target="_blank" rel="noopener"><i data-lucide="paperclip"></i> View certified sheet<?= $entry['trainer_document_status'] ? ' - '.e($entry['trainer_document_status']) : '' ?></a><?php endif; ?>
          <?php if ($entry['trainer_correction_note']): ?><p class="finance-reference"><strong>Trainer correction</strong> <?= e($entry['trainer_correction_note']) ?></p><?php endif; ?>
          <?php if ($entry['trainer_remarks']): ?><em><?= e($entry['trainer_remarks']) ?></em><?php endif; ?>
          <?php if ($entry['verification_status']==='Submitted'): ?><form method="POST" action="<?= e(route('admin.finance.stipend-attendance.review')) ?>" class="finance-action-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="attendance_id" value="<?= (int)$entry['attendance_id'] ?>"><input name="review_note" placeholder="Required only when returned"><button name="decision" value="Returned" class="is-return">Return</button><button name="decision" value="Verified" class="is-verify">Verify &amp; calculate</button></form><?php elseif ($entry['review_note']): ?><em><?= e($entry['review_note']) ?></em><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
    @if ($trainerSubmittedAttendance->hasPages() && $trainerSubmittedAttendance->count())
      <nav class="mt-3 flex flex-wrap items-center gap-2" aria-label="Trainer attendance queue pages">
        @if ($trainerSubmittedAttendance->previousPageUrl())
          <a class="event-secondary-btn" href="{{ $trainerSubmittedAttendance->previousPageUrl() }}">Previous</a>
        @endif
        <span>Page {{ $trainerSubmittedAttendance->currentPage() }} of {{ $trainerSubmittedAttendance->lastPage() }}</span>
        @if ($trainerSubmittedAttendance->nextPageUrl())
          <a class="event-secondary-btn" href="{{ $trainerSubmittedAttendance->nextPageUrl() }}">Next</a>
        @endif
      </nav>
    @elseif ($trainerSubmittedAttendance->total() && $trainerSubmittedAttendance->isEmpty())
      <a class="event-secondary-btn" href="{{ $trainerSubmittedAttendance->url(1) }}">First page</a>
    @endif
  </div>
  @php($verifiedSessions = \App\Services\TrainingAttendance::verifiedForClaims(array_unique(array_column($stipendApplications, 'user_id'))))
  @if ($verifiedSessions->isNotEmpty())
    <details class="ar-panel ar-disclosure">
      <summary>Check verified training hours by student</summary>
      <p>Compare the dates and certified sheet with the claim. Only enter qualifying time once, even when a trainer also submitted a report.</p>
      @foreach (collect($stipendApplications)->unique('user_id') as $claim)
        @foreach ($verifiedSessions->get($claim['user_id'], []) as $record)
          <div class="ar-line">
            <div><strong>{{ $claim['student_name'] }} · {{ $claim['id_number'] }}</strong>
              <p>{{ format_date($record->session_date) }} · {{ $record->title }} · {{ $record->minutes }} min verified</p>
            </div>
            <a class="ar-btn soft" href="{{ \App\Services\TrainingAttendance::url($record->session_id) }}">Session #{{ $record->session_id }}</a>
          </div>
        @endforeach
      @endforeach
    </details>
  @endif
  <form method="POST" action="<?= e(route('admin.finance.stipend-attendance')) ?>" class="finance-stipend-form" data-hourly-rate="60">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Stipend application<select name="application_id" required><option value="">Select application...</option><?php foreach ($stipendApplications as $application): if ($application['disbursement_status'] === 'Released') continue; ?><option value="<?= (int) $application['application_id'] ?>"><?= e($application['application_code'].' · '.$application['student_name']) ?></option><?php endforeach; ?></select></label>
    <label>Activity date<input type="date" name="activity_date" required></label>
    <label>Type<select name="activity_type" required><?php foreach (['Training','Performance','Competition','OCA Service'] as $type): ?><option><?= e($type) ?></option><?php endforeach; ?></select></label>
    <div class="finance-duration-field">
      <span class="finance-duration-title">Verified duration <small>Choose hours and minutes</small></span>
      <div class="finance-duration-controls">
        <label><span>Hours</span><select name="hours_whole" id="stipendHoursWhole" required><option value="">Select</option><?php for ($hour = 0; $hour <= 24; $hour++): ?><option value="<?= $hour ?>"><?= $hour ?> hr<?= $hour === 1 ? '' : 's' ?></option><?php endfor; ?></select></label>
        <label><span>Minutes</span><select name="minutes_rendered" id="stipendMinutesRendered" required><?php foreach ([0, 15, 30, 45] as $minute): ?><option value="<?= $minute ?>"><?= str_pad((string) $minute, 2, '0', STR_PAD_LEFT) ?> min</option><?php endforeach; ?></select></label>
      </div>
      <div class="finance-duration-presets" aria-label="Quick duration choices">
        <?php foreach ([1, 2, 4, 8] as $presetHour): ?><button type="button" data-duration-minutes="<?= $presetHour * 60 ?>"><?= $presetHour ?>h</button><?php endforeach; ?>
      </div>
      <input type="hidden" name="hours_rendered" id="stipendHoursDecimal">
      <output id="stipendDurationPreview" class="finance-duration-preview">Select the verified duration.</output>
    </div>
    <label>Related event <span>(optional)</span><select name="event_id"><option value="">Unlinked evidence</option><?php foreach ($events as $event): ?><option value="<?= (int) $event['event_id'] ?>"><?= e($event['title']) ?></option><?php endforeach; ?></select></label>
    <label>Evidence reference<input name="evidence_reference" maxlength="180" required placeholder="Attendance / DTR reference"></label>
    <button type="submit"><i data-lucide="plus"></i> Add verified attendance</button>
  </form>
  <div class="finance-stipend-grid" id="stipendApplications">
    <?php foreach ($stipendApplications as $application): ?>
      <?php $stipendStatus = $application['disbursement_status'] ?: 'Evidence Review'; $stipendNext = ['Evidence Review'=>['OCA Verified','Returned'],'Returned'=>['Evidence Review'],'OCA Verified'=>['For Release','Returned'],'For Release'=>['Released','Returned']][$stipendStatus] ?? [];
      $awaitingApproval = $application['status'] !== 'Approved' && in_array($stipendStatus, ['OCA Verified','For Release'], true);
      if ($awaitingApproval) $stipendNext = array_diff($stipendNext, ['For Release','Released']); ?>
      <?php $verifiedMinutes = (int) round((float) ($application['verified_hours'] ?? 0) * 60); $verifiedHourPart = intdiv($verifiedMinutes, 60); $verifiedMinutePart = $verifiedMinutes % 60; $verifiedDurationLabel = $verifiedHourPart.'h'.($verifiedMinutePart ? ' '.$verifiedMinutePart.'m' : ''); ?>
      <article><div class="finance-row-head"><span><i data-lucide="wallet-cards"></i></span><div><strong><?= e($application['student_name']) ?></strong><p><?= e($application['application_code']) ?> &middot; <?= e($application['id_number']) ?></p></div><b><?= e($stipendStatus) ?></b></div><dl><div><dt>Verified duration</dt><dd><?= e($verifiedDurationLabel) ?></dd></div><div><dt>Rate</dt><dd>Php <?= number_format((float) ($application['rate_per_hour'] ?? 60), 2) ?></dd></div><div><dt>Computed</dt><dd>Php <?= number_format((float) ($application['computed_amount'] ?? 0), 2) ?></dd></div></dl>@if (($application['verified_hours'] ?? 0) > 0)<a target="_blank" rel="noopener" href="{{ route('admin.finance.payment-request',['kind'=>'stipend','id'=>$application['application_id']]) }}">Open request for payment</a>@endif
          @if ($awaitingApproval)
            <p class="finance-reference">Attendance is verified. OCA can record the final decision in Applications using {{ $application['application_code'] }}.</p>
            <a class="finance-file-link" href="{{ route('admin.dashboard', ['section' => 'applications']) }}">Open Applications</a>
          @endif
          @if ($stipendStatus === 'Evidence Review' && $application['review_note'])<p class="finance-reference">{{ $application['review_note'] }}</p>@endif
          <?php if ($stipendNext): ?>
            <form method="POST" action="{{ route('admin.finance.stipend-disbursements') }}" class="finance-claim-form">
              <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
              <input type="hidden" name="application_id" value="{{ $application['application_id'] }}">
              <select name="next_status" aria-label="Next state" required>
                <option value="">Next state...</option>
                @foreach ($stipendNext as $next)
                  <option>{{ $next }}</option>
                @endforeach
              </select>
              <input name="committee_reference" value="{{ $application['committee_reference'] ?? '' }}" aria-label="OCA evaluation reference" placeholder="OCA evaluation reference">
              <input name="authority_reference" value="{{ $application['authority_reference'] ?? '' }}" aria-label="OCA decision reference" placeholder="OCA decision reference">
              <input name="payment_reference" aria-label="Payment reference" placeholder="Payment reference">
              <input type="date" name="payment_date" aria-label="Payment date" max="{{ today()->toDateString() }}">
              <input name="review_note" aria-label="Review note" placeholder="Review note">
              <button type="submit"><i data-lucide="arrow-right"></i> Record state</button>
            </form>
          <?php elseif ($application['payment_reference']): ?><p class="finance-reference"><i data-lucide="badge-check"></i> Released: <?= e($application['payment_reference']) ?> &middot; <?= e(format_date($application['payment_date'])) ?></p><?php endif; ?></article>
    <?php endforeach; ?>
  </div>
</section>

<script>
(function () {
  document.querySelectorAll('#stipendApplications .finance-claim-form').forEach(function (stateForm) {
    var fields = stateForm.elements;
    function updateRequiredFields() {
      var next = fields.next_status.value;
      fields.committee_reference.required = next === 'OCA Verified';
      fields.authority_reference.required = next === 'OCA Verified';
      fields.payment_reference.required = next === 'Released';
      fields.payment_date.required = next === 'Released';
      fields.review_note.required = next === 'Returned';
    }
    fields.next_status.addEventListener('change', updateRequiredFields);
    updateRequiredFields();
  });

  var form = document.querySelector('.finance-stipend-form');
  if (!form) return;
  var hours = document.getElementById('stipendHoursWhole');
  var minutes = document.getElementById('stipendMinutesRendered');
  var decimal = document.getElementById('stipendHoursDecimal');
  var preview = document.getElementById('stipendDurationPreview');
  var rate = Number(form.dataset.hourlyRate || 60);

  function updateDuration() {
    if (hours.value === '') {
      decimal.value = '';
      preview.textContent = 'Select the verified duration.';
      preview.classList.remove('is-ready', 'is-invalid');
      return;
    }
    var wholeHours = Number(hours.value);
    var minuteValue = Number(minutes.value);
    var totalHours = wholeHours + (minuteValue / 60);
    if (totalHours <= 0 || totalHours > 24) {
      decimal.value = '';
      preview.textContent = totalHours > 24 ? 'Maximum duration is 24 hours.' : 'Duration must be more than zero.';
      preview.classList.remove('is-ready');
      preview.classList.add('is-invalid');
      return;
    }
    decimal.value = totalHours.toFixed(2);
    var durationText = wholeHours + ' hr' + (wholeHours === 1 ? '' : 's');
    if (minuteValue) durationText += ' ' + minuteValue + ' min';
    preview.textContent = durationText + ' · Allowance: Php ' + (totalHours * rate).toFixed(2);
    preview.classList.remove('is-invalid');
    preview.classList.add('is-ready');
  }

  hours.addEventListener('change', updateDuration);
  minutes.addEventListener('change', updateDuration);
  form.querySelectorAll('[data-duration-minutes]').forEach(function (button) {
    button.addEventListener('click', function () {
      var totalMinutes = Number(button.dataset.durationMinutes);
      hours.value = String(Math.floor(totalMinutes / 60));
      minutes.value = String(totalMinutes % 60);
      updateDuration();
    });
  });
  form.addEventListener('submit', updateDuration);
  updateDuration();
})();
</script>
