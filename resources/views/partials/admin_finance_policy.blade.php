@if (request()->routeIs('admin.stipends.*'))
  @include('partials.admin_action_feedback')
@endif
@include('partials.stipend_budget', $budgetSnapshot)

@php($actionLabels = ['OCA Verified' => 'Verify with OCA', 'For Release' => 'Queue for release', 'Released' => 'Record completed payment', 'Returned' => 'Return for correction', 'Evidence Review' => 'Reopen evidence review'])
<section class="finance-panel stipend-panel">
  <header><div><h2>Stipend applications <span>{{ count($stipendApplications) }}</span></h2></div>
    <div class="ar-actions">
      <a class="stipend-history-link" href="#stipendTransactionHistory" data-scroll-to="stipendTransactionHistory"><i data-lucide="history" aria-hidden="true"></i>Transaction history</a>
      <button type="button" class="stipend-history-link" data-stipend-dialog="stipendOcaIntake" aria-haspopup="dialog"><i data-lucide="plus" aria-hidden="true"></i>Add stipend application</button>
    </div>
  </header>
  <dialog class="stipend-dialog" id="stipendOcaIntake" aria-labelledby="stipendOcaIntake-title">
    @include('partials.stipend_dialog_header', ['titleId' => 'stipendOcaIntake-title', 'title' => 'Add stipend application', 'subtitle' => 'OCA intake'])
    <div class="stipend-dialog-body">
      <form method="post" action="{{ route('admin.finance.stipend-intake') }}" class="ar-stack stipend-intake-form">
        @csrf
        <label>Student SR code<input name="student_number" required maxlength="20" placeholder="00-00000"></label>
        <p>OCA can attach the required documents after saving this intake.</p>
        <button class="ar-btn" type="submit">Save intake</button>
      </form>
    </div>
  </dialog>
  <div id="stipendApplications">
    <div class="stipend-ledger-head stipend-ledger-row" aria-hidden="true"><span>Student / Application</span><span>Status</span><span>Verified hours</span><span>Stipend</span><span></span></div>
    <?php foreach ($stipendApplications as $application): ?>
      <?php $awaitingIntakeDocuments = $application['oca_intake'] && $application['status'] === 'Incomplete';
      $stipendStatus = $awaitingIntakeDocuments ? 'Awaiting documents' : ($application['disbursement_status'] ?: 'Evidence Review'); $stipendNext = ['Evidence Review'=>['OCA Verified','Returned'],'Returned'=>['Evidence Review'],'OCA Verified'=>['For Release','Returned'],'For Release'=>['Released','Returned']][$stipendStatus] ?? [];
      $awaitingApproval = $application['status'] !== 'Approved' && in_array($stipendStatus, ['OCA Verified','For Release'], true);
      if ($awaitingApproval) $stipendNext = array_diff($stipendNext, ['For Release','Released']); ?>
      <?php $verifiedMinutes = (int) round((float) ($application['verified_hours'] ?? 0) * 60); $verifiedHourPart = intdiv($verifiedMinutes, 60); $verifiedMinutePart = $verifiedMinutes % 60; $verifiedDurationLabel = $verifiedHourPart.'h'.($verifiedMinutePart ? ' '.$verifiedMinutePart.'m' : ''); ?>
      @php($dialogId = 'stipend-application-'.$application['application_id'])
      <div class="stipend-record">
        <button type="button" class="stipend-ledger-row" data-stipend-dialog="{{ $dialogId }}" aria-haspopup="dialog">
          <span class="stipend-student"><span class="stipend-avatar" aria-hidden="true">{{ mb_substr(trim($application['student_name']), 0, 1) }}</span>
            <span><strong>{{ $application['student_name'] }}</strong><small>{{ $application['application_code'] }} · {{ $application['id_number'] }}</small></span>
          </span>
          <span class="stipend-status" data-status="{{ $stipendStatus }}">{{ $stipendStatus }}</span>
          <span class="stipend-hours"><span class="sr-only">Verified duration </span>{{ $verifiedDurationLabel }}</span>
          <strong class="stipend-amount"><span class="sr-only">Computed stipend </span>₱{{ number_format((float) ($application['computed_amount'] ?? 0), 2) }}</strong>
          <i data-lucide="chevron-right" class="stipend-chevron" aria-hidden="true"></i>
        </button>
        <dialog id="{{ $dialogId }}" class="stipend-dialog" aria-labelledby="{{ $dialogId }}-title">
          @include('partials.stipend_dialog_header', ['titleId' => $dialogId.'-title', 'title' => $application['student_name'], 'subtitle' => $application['application_code'].' · '.$application['id_number']])
          <div class="stipend-dialog-body">
            <div class="stipend-dialog-overview">
              <span class="stipend-status">{{ $stipendStatus }}</span>
              <strong>₱{{ number_format((float) ($application['computed_amount'] ?? 0), 2) }}</strong>
            </div>
            @if ($awaitingIntakeDocuments)
              @include('partials.stipend_intake_evidence')
            @else
            <p class="stipend-basis">Verified duration <strong>{{ $verifiedDurationLabel }}</strong> × ₱{{ number_format((float) ($application['rate_per_hour'] ?? 60), 2) }}/hr</p>
            @if (($application['verified_hours'] ?? 0) > 0)
              <a class="finance-file-link" target="_blank" rel="noopener" href="{{ route('admin.finance.payment-request',['kind'=>'stipend','id'=>$application['application_id']]) }}">View payment request <i data-lucide="external-link"></i></a>
            @endif
            @if (in_array('Released', $stipendNext, true))
              <button type="button" class="finance-file-link" data-stipend-dialog="{{ $dialogId }}-preview" aria-haspopup="dialog">
                Preview completed payment
              </button>
            @endif
            @if ($awaitingApproval)
              <p class="finance-reference">Attendance is verified. OCA can record the final decision in Applications using {{ $application['application_code'] }}.</p>
              <a class="finance-file-link" href="{{ route('admin.dashboard', ['section' => 'applications']) }}">Open Applications</a>
            @endif
            @if ($application['committee_reference'] || $application['authority_reference'] || $application['review_note'])
              <div class="stipend-refs">
                @if ($application['committee_reference'])<p>Evaluation · {{ $application['committee_reference'] }}</p>@endif
                @if ($application['authority_reference'])<p>Decision · {{ $application['authority_reference'] }}</p>@endif
                @if ($application['review_note'])<p>{{ $application['review_note'] }}</p>@endif
              </div>
            @endif
            <?php if ($stipendNext): ?>
              <form method="POST" action="{{ route('admin.finance.stipend-disbursements') }}" class="finance-claim-form">
                <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                <input type="hidden" name="application_id" value="{{ $application['application_id'] }}">
                <label class="stipend-next">Next action<select name="next_status" required>
                  <option value="">Choose action…</option>
                  @foreach ($stipendNext as $next)
                    <option value="{{ $next }}" @disabled($next === 'OCA Verified' && $verifiedMinutes === 0)>{{ $actionLabels[$next] }}</option>
                  @endforeach
                </select></label>
                <label data-show-for="OCA Verified">OCA evaluation reference<input name="committee_reference" value="{{ $application['committee_reference'] ?? '' }}"></label>
                <label data-show-for="OCA Verified">OCA decision reference<input name="authority_reference" value="{{ $application['authority_reference'] ?? '' }}"></label>
                <label data-show-for="Released">Payment reference<input name="payment_reference" placeholder="Paid voucher or transaction number"></label>
                <label data-show-for="Released">Payment date<input type="date" name="payment_date" max="{{ today()->toDateString() }}"></label>
                <label data-stipend-note>Review note <span>(optional)</span><input name="review_note"></label>
                <button type="submit">Save status</button>
              </form>
              @if ($stipendStatus === 'Evidence Review' && !$verifiedMinutes)
                <button type="button" class="finance-file-link" data-stipend-dialog="stipendManualEntry" aria-haspopup="dialog" data-stipend-attendance="{{ $application['application_id'] }}">Add verified attendance</button>
              @endif
            <?php elseif ($application['payment_reference']): ?><p class="finance-reference"><i data-lucide="badge-check"></i> Released: <?= e($application['payment_reference']) ?> &middot; <?= e(format_date($application['payment_date'])) ?></p><?php endif; ?>
            @endif
          </div>
        </dialog>
        @if (in_array('Released', $stipendNext, true))
          @include('partials.stipend_payment_preview')
        @endif
      </div>
    <?php endforeach; ?>
    @if (empty($stipendApplications))<p class="stipend-empty">No stipend applications yet.</p>@endif
  </div>
</section>

<section class="finance-panel stipend-tools" aria-label="Attendance">
  <button type="button" class="stipend-tool-button" data-stipend-dialog="stipendAttendanceQueue" aria-haspopup="dialog">
    <i data-lucide="clipboard-check" aria-hidden="true"></i><span>Trainer attendance reports</span><small>{{ $pendingTrainerStipendReports }} pending</small>
    <i data-lucide="chevron-right" class="stipend-chevron" aria-hidden="true"></i>
  </button>
  <dialog class="stipend-dialog stipend-dialog-wide" id="stipendAttendanceQueue" aria-labelledby="stipendAttendanceQueue-title"
    @if (request()->query('focus') === 'stipendAttendanceQueue' || $trainerSubmittedAttendance->currentPage() > 1) data-reopen-dialog @endif>
    @include('partials.stipend_dialog_header', ['titleId' => 'stipendAttendanceQueue-title', 'title' => 'Trainer attendance reports', 'subtitle' => null])
    <div class="stipend-dialog-body">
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
  </dialog>
  @php($verifiedSessions = \App\Services\TrainingAttendance::verifiedForClaims(array_unique(array_column($stipendApplications, 'user_id'))))
  @if ($verifiedSessions->isNotEmpty())
  <button type="button" class="stipend-tool-button" data-stipend-dialog="stipendTrainingHours" aria-haspopup="dialog">
    <i data-lucide="clock" aria-hidden="true"></i><span>Verified training hours</span>
    <i data-lucide="chevron-right" class="stipend-chevron" aria-hidden="true"></i>
  </button>
    <dialog class="stipend-dialog" id="stipendTrainingHours" aria-labelledby="stipendTrainingHours-title">
      @include('partials.stipend_dialog_header', ['titleId' => 'stipendTrainingHours-title', 'title' => 'Verified training hours', 'subtitle' => null])
      <div class="stipend-dialog-body ar-stack">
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
      </div>
    </dialog>
  @endif
  <button type="button" class="stipend-tool-button" data-stipend-dialog="stipendManualEntry" aria-haspopup="dialog">
    <i data-lucide="calendar-plus" aria-hidden="true"></i><span>Add verified attendance</span>
    <i data-lucide="chevron-right" class="stipend-chevron" aria-hidden="true"></i>
  </button>
  <dialog class="stipend-dialog stipend-dialog-wide" id="stipendManualEntry" aria-labelledby="stipendManualEntry-title">
    @include('partials.stipend_dialog_header', ['titleId' => 'stipendManualEntry-title', 'title' => 'Add verified attendance', 'subtitle' => null])
    <div class="stipend-dialog-body">
      <form method="POST" action="<?= e(route('admin.finance.stipend-attendance')) ?>" class="finance-stipend-form" data-hourly-rate="60">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Stipend application<select name="application_id" required><option value="">Select application...</option><?php foreach ($stipendApplications as $application): if ($application['disbursement_status'] === 'Released' || ($application['oca_intake'] && $application['status'] === 'Incomplete')) continue; ?><option value="<?= (int) $application['application_id'] ?>"><?= e($application['application_code'].' · '.$application['student_name']) ?></option><?php endforeach; ?></select></label>
        <label>Activity date<input type="date" name="activity_date" required></label>
        <label>Type<select name="activity_type" required><?php foreach (['Training','Performance','Competition','OCA Service'] as $type): ?><option><?= e($type) ?></option><?php endforeach; ?></select></label>
        <div class="finance-duration-field">
          <span class="finance-duration-title">Verified duration</span>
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
    </div>
  </dialog>
</section>

<script>
(function () {
  var workspace = document.querySelector('.finance-workspace');
  workspace.addEventListener('click', function (event) {
    var closeButton = event.target.closest('[data-close-stipend-dialog]');
    if (closeButton) {
      closeButton.closest('dialog').close();
      return;
    }
    var trigger = event.target.closest('[data-stipend-dialog]');
    if (!trigger) return;
    var dialog = document.getElementById(trigger.dataset.stipendDialog);
    var currentDialog = trigger.closest('dialog');
    if (currentDialog) currentDialog.close();
    if (trigger.dataset.stipendAttendance) {
      dialog.querySelector('select[name="application_id"]').value = trigger.dataset.stipendAttendance;
    }
    dialog.showModal();
  });

  var reportsDialog = document.querySelector('#stipendAttendanceQueue[data-reopen-dialog]');
  if (reportsDialog) document.addEventListener('DOMContentLoaded', function () {
    if (workspace.getClientRects().length) {
      workspace.querySelector('[data-stipend-dialog="stipendAttendanceQueue"]').focus({preventScroll: true});
      reportsDialog.showModal();
    }
  }, {once: true});

  document.querySelectorAll('#stipendApplications .finance-claim-form').forEach(function (stateForm) {
    var fields = stateForm.elements;
    function updateRequiredFields() {
      var next = fields.next_status.value;
      stateForm.querySelectorAll('[data-show-for]').forEach(function (label) {
        var active = label.dataset.showFor === next;
        var input = label.querySelector('input');
        label.hidden = !active;
        input.disabled = !active;
        input.required = active;
      });
      var note = stateForm.querySelector('[data-stipend-note]');
      note.hidden = !next;
      fields.review_note.disabled = !next;
      fields.review_note.required = next === 'Returned';
      note.querySelector('span').textContent = next === 'Returned' ? '(required)' : '(optional)';
      stateForm.querySelector('button[type="submit"]').hidden = !next;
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
