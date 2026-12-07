<section class="trainer-module-surface" aria-labelledby="trainerServiceTitle">
  <x-trainer-module-heading icon="receipt-text" heading-id="trainerServiceTitle" title="Attendance, documents & honoraria"
    description="Submit evidence, track OCA verification, and review honorarium payment requests." />
  <nav class="service-switch trainer-segmented" aria-label="Service record categories">
    @foreach ($serviceCategories as $category => [$label, $icon])
      <button type="button" data-service="{{ $category }}" aria-controls="service-{{ $category }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
        <i data-lucide="{{ $icon }}" aria-hidden="true"></i>{{ $label }}
      </button>
    @endforeach
  </nav>
</section>

<div class="record-metrics">
  <article><span class="is-blue"><i data-lucide="briefcase-business"></i></span><div><strong><?= count($trainerEngagements) ?></strong><small>Engagements</small></div></article>
  <article><span class="is-amber"><i data-lucide="clock-3"></i></span><div><strong><?= count(array_filter($trainerAttendance, fn ($row) => $row['verification_status'] === 'Submitted')) ?></strong><small>Attendance to verify</small></div></article>
  <article><span class="is-purple"><i data-lucide="files"></i></span><div><strong><?= count($trainerDocuments) ?></strong><small>Private documents</small></div></article>
  <article><span class="is-green"><i data-lucide="wallet-cards"></i></span><div><strong><?= count($trainerHonorariumClaims) ?></strong><small>Claims</small></div></article>
</div>

@if ($returnedServiceCount)
  <section class="trainer-module-surface trainer-correction-queue" id="trainerNeedsCorrection" aria-labelledby="trainerCorrectionTitle">
    <x-trainer-module-heading icon="rotate-ccw" heading-id="trainerCorrectionTitle" title="Returned by OCA"
      description="Open a record to read the return reason and submit a correction." />
    <ul>
      @foreach ($returnedServiceRecords as $category => $records)
        @foreach ($records as $record)
          @php([$label, $icon, , $recordId] = $serviceCategories[$category])
          <li>
            <div>
              <strong>{{ $record['activity'] ?? $record['student_name'] ?? $record['original_name'] ?? $record['request_reference'] }}</strong>
              <span>{{ $label }}</span>
            </div>
            <button type="button" class="review-toggle" data-dialog-open aria-haspopup="dialog"
              aria-controls="trainer-correction-{{ $category }}-{{ $record[$recordId] }}">Fix &amp; resubmit <i data-lucide="arrow-up-right" aria-hidden="true"></i></button>
          </li>
        @endforeach
      @endforeach
    </ul>
  </section>
@endif

<div id="service-students" class="service-group">
<section class="record-panel student-activity-panel">
  <header><div><small>STUDENT ACTIVITY REPORT</small><h3>Submit attendance and performance evidence</h3><p>Upload one certified sheet, select the students listed in it, and enter their actual duration. ARTEMIS previews the stipend automatically; OCA verification makes the hours payable.</p></div><i data-lucide="users-round"></i></header>
  <?php if (!$trainerStipendMembers): ?>
    <div class="record-empty"><i data-lucide="user-round-x"></i><strong>No assigned stipend record</strong><span>Assigned RPAG members with an active stipend application will appear here.</span></div>
  <?php else: ?>
    <form method="POST" action="<?= e(route('trainer.student-activities.submit')) ?>" enctype="multipart/form-data" class="record-form trainer-mutation-form trainer-student-activity-form" data-hourly-rate="60">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label class="is-wide">Activity name<input name="activity_name" maxlength="180" placeholder="Regular dance training, rehearsal, or actual performance" required></label>
      <label>Activity date<input type="date" name="activity_date" required></label>
      <label>Activity type<select name="activity_type" required><?php foreach (['Training','Performance','Competition','OCA Service'] as $type): ?><option><?= e($type) ?></option><?php endforeach; ?></select></label>
      <label class="is-wide">Related event <span>(optional)</span><select name="event_id"><option value="">No linked event</option><?php foreach ($trainerActivityEvents as $event): ?><option value="<?= (int) $event['event_id'] ?>"><?= e(format_date($event['event_date']).' - '.$event['title']) ?></option><?php endforeach; ?></select></label>
      <label>Sheet reference<input name="evidence_reference" maxlength="180" placeholder="DTR / attendance sheet reference" required></label>
      <label class="record-file"><input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required><span><i data-lucide="file-up"></i><b>Certified attendance sheet</b><small>PDF or image, maximum 10MB</small></span></label>

      <div class="student-activity-roster is-wide">
        <div class="student-activity-roster-head"><div><strong>Students in this sheet</strong><small>Score is optional and never changes the Php 60/hour stipend.</small></div><span><?= count($trainerStipendMembers) ?> assigned</span></div>
        <?php foreach ($trainerStipendMembers as $member): ?>
          <article class="student-activity-row" data-student-activity-row>
            <label class="student-activity-select">
              <input type="checkbox" name="entries[<?= (int) $member['application_id'] ?>][selected]" value="1" data-student-selected>
              <span><strong><?= e($member['first_name'].' '.$member['last_name']) ?></strong><small><?= e($member['id_number'].' - '.$member['application_code']) ?></small></span>
            </label>
            <label><span>Time in</span><input type="time" name="entries[<?= (int) $member['application_id'] ?>][time_in]" data-student-time-in></label>
            <label><span>Time out</span><input type="time" name="entries[<?= (int) $member['application_id'] ?>][time_out]" data-student-time-out></label>
            <label><span>Break</span><select name="entries[<?= (int) $member['application_id'] ?>][break_minutes]" data-student-break><?php foreach ([0,15,30,45,60] as $minute): ?><option value="<?= $minute ?>"><?= $minute ?>m</option><?php endforeach; ?></select></label>
            <label><span>Score <em>optional</em></span><input type="number" name="entries[<?= (int) $member['application_id'] ?>][performance_score]" min="0" max="100" step="0.01" placeholder="0-100"></label>
            <label class="student-activity-remarks"><span>Remarks</span><input name="entries[<?= (int) $member['application_id'] ?>][trainer_remarks]" maxlength="1000" placeholder="Performance or participation note"></label>
            <output data-student-stipend>Not selected</output>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="student-activity-submit is-wide"><p><strong data-student-summary>Select students to calculate.</strong><small>Submitted rows remain pending until OCA checks the certified evidence.</small></p><button type="submit" data-loading-label="Submitting report..."><i data-lucide="calculator"></i> Submit and calculate</button></div>
    </form>
  <?php endif; ?>
</section>
<section class="record-panel">
  <header><div><small>STUDENT ATTENDANCE LEDGER</small><h3>Submitted reports</h3><p>Potential amounts become verified stipend only after OCA review.</p></div><span class="record-count"><?= count($trainerStudentActivities) ?> entries</span></header>
  <div class="record-list student-activity-history">
    <?php if (!$trainerStudentActivities): ?><div class="record-empty compact"><span>No student activity report submitted.</span></div><?php endif; ?>
    <?php foreach ($trainerStudentActivities as $entry): ?><article id="student-attendance-<?= (int) $entry['attendance_id'] ?>"><span class="is-<?= e(strtolower($entry['verification_status'])) ?>"><i data-lucide="<?= $entry['verification_status']==='Verified'?'badge-check':($entry['verification_status']==='Returned'?'rotate-ccw':'clock-3') ?>"></i></span><div><strong><?= e($entry['student_name']) ?></strong><p><?= e(($entry['activity_name'] ?: $entry['activity_type']).' - '.format_date($entry['activity_date'])) ?></p><small><?php if ($entry['time_in'] && $entry['time_out']): ?><?= e(format_date($entry['time_in'],'g:i A').' - '.format_date($entry['time_out'],'g:i A')) ?> &middot; <?php endif; ?><?= e(rtrim(rtrim(number_format((float)$entry['hours_rendered'],2),'0'),'.')) ?> hour(s) &middot; Php <?= number_format((float)$entry['hours_rendered']*60,2) ?><?php if ($entry['performance_score'] !== null): ?> &middot; Score <?= e(rtrim(rtrim(number_format((float)$entry['performance_score'],2),'0'),'.')) ?><?php endif; ?></small><?php if ($entry['review_note']): ?><em><?= e($entry['review_note']) ?></em><?php endif; ?>
      @include('partials.trainer_record_correction', ['kind' => 'students', 'recordId' => $entry['attendance_id'], 'record' => $entry])
      </div><b><?= e($entry['verification_status']) ?></b></article><?php endforeach; ?>
  </div>
</section>
</div>

<div id="service-attendance" class="service-group" hidden>
<section class="record-panel">
    <header><div><small>SERVICE EVIDENCE</small><h3>Record attendance</h3><p>Use the DTR/IAWAAR or official activity reference for each entry.</p></div><i data-lucide="calendar-check-2"></i></header>
    <?php if (!$eligibleEngagements): ?>
      <div class="record-empty"><i data-lucide="briefcase-off"></i><strong>No approved service engagement</strong><span>Attendance can be submitted once OCA records an approved contract.</span></div>
    <?php else: ?>
      <form method="POST" action="<?= e(route('trainer.attendance.submit')) ?>" class="record-form trainer-mutation-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label class="is-wide">Service engagement<select name="engagement_id" required><option value="">Select contract...</option><?php foreach ($eligibleEngagements as $engagement): ?><option value="<?= (int) $engagement['engagement_id'] ?>"><?= e($engagement['contract_reference']) ?> &middot; <?= e(format_date($engagement['start_date'], 'M j')) ?>-<?= e(format_date($engagement['end_date'], 'M j, Y')) ?></option><?php endforeach; ?></select></label>
        <label>Service date<input type="date" name="service_date" required></label>
        <label>Hours<input type="number" name="hours_rendered" min="0.01" max="24" step="0.01" placeholder="0.00" required></label>
        <label class="is-wide">Activity<input name="activity" maxlength="180" placeholder="Training, rehearsal, or performance" required></label>
        <label class="is-wide">DTR / IAWAAR reference<input name="evidence_reference" maxlength="180" placeholder="Official reference number" required></label>
        <button type="submit" data-loading-label="Submitting..."><i data-lucide="send"></i> Submit attendance</button>
      </form>
    <?php endif; ?>
  </section>
<section class="record-panel">
    <header><div><small>ATTENDANCE LEDGER</small><h3>Service history</h3></div><span class="record-count"><?= count($trainerAttendance) ?> entries</span></header>
    <div class="record-list">
      <?php if (!$trainerAttendance): ?><div class="record-empty compact"><span>No attendance submitted.</span></div><?php endif; ?>
      <?php foreach ($trainerAttendance as $entry): ?><article id="trainer-attendance-<?= (int) $entry['attendance_id'] ?>"><span class="is-<?= e(strtolower($entry['verification_status'])) ?>"><i data-lucide="<?= $entry['verification_status'] === 'Verified' ? 'badge-check' : ($entry['verification_status'] === 'Returned' ? 'rotate-ccw' : 'clock-3') ?>"></i></span><div><strong><?= e($entry['activity']) ?></strong><p><?= e($entry['contract_reference']) ?> &middot; <?= e(format_date($entry['service_date'])) ?></p><small><?= e($entry['evidence_reference']) ?> &middot; <?= e(rtrim(rtrim(number_format((float) $entry['hours_rendered'], 2), '0'), '.')) ?> hour(s)</small><?php if ($entry['review_note']): ?><em><?= e($entry['review_note']) ?></em><?php endif; ?>
      @include('partials.trainer_record_correction', ['kind' => 'attendance', 'recordId' => $entry['attendance_id'], 'record' => $entry])
      </div><b><?= e($entry['verification_status']) ?></b></article><?php endforeach; ?>
    </div>
  </section>
</div>

<div id="service-documents" class="service-group" hidden>
@push('trainerDialogs')
  <dialog id="trainerDocumentUpload" class="trainer-dialog reference-dialog" aria-labelledby="documentUploadTitle">
    <header class="dialog-heading"><div><h2 id="documentUploadTitle">Upload trainer document</h2><p>OCA verifies each uploaded file.</p></div>
      <button type="button" data-dialog-close aria-label="Close upload"><i data-lucide="x"></i></button></header>
    <form method="POST" action="<?= e(route('trainer.documents.upload')) ?>" enctype="multipart/form-data" class="record-form trainer-mutation-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label>Document type<select name="document_type" required><?php foreach (['Contract','Training Plan','DTR','IAWAAR','Performance Review','Credentials','Other'] as $type): ?><option><?= e($type) ?></option><?php endforeach; ?></select></label>
      <label>Academic year / season<input name="period_label" maxlength="80" placeholder="AY 2026-2027 · 1st Sem" required></label>
      <label class="is-wide">Related engagement <span>(optional)</span><select name="engagement_id"><option value="">General trainer record</option><?php foreach ($trainerEngagements as $engagement): ?><option value="<?= (int) $engagement['engagement_id'] ?>"><?= e($engagement['contract_reference']) ?></option><?php endforeach; ?></select></label>
      <label class="is-wide record-file"><input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required><span><i data-lucide="upload-cloud"></i><b>Select PDF or image</b><small>Maximum 10MB</small></span></label>
      <button type="submit" data-loading-label="Uploading..."><i data-lucide="file-up"></i> Upload document</button>
    </form>
  </dialog>
@endpush
<section class="record-panel">
  <header><div><h3>Uploaded files</h3><p>{{ count($trainerDocuments) }} files</p></div>
    <button type="button" class="workspace-action" data-dialog-open aria-haspopup="dialog" aria-controls="trainerDocumentUpload"><i data-lucide="upload"></i> Upload document</button>
  </header>
  <div class="record-document-grid">
    <?php if (!$trainerDocuments): ?><div class="record-empty compact"><span>No trainer document uploaded.</span></div><?php endif; ?>
    @foreach ($trainerDocuments as $document)
      <div class="trainer-document-card" id="trainer-document-{{ $document['document_id'] }}">
        <a href="{{ route('trainer.documents.view', ['documentId' => $document['document_id']]) }}" target="_blank" rel="noopener">
          <span><i data-lucide="file-lock-2"></i></span>
          <div><strong>{{ $document['document_type'] }}</strong><p>{{ $document['period_label'] }}{{ $document['contract_reference'] ? ' · '.$document['contract_reference'] : '' }}</p><small>{{ $document['verification_status'] }} &middot; {{ format_date($document['created_at']) }}</small></div>
          <i data-lucide="arrow-up-right"></i>
        </a>
        @if ($document['review_note'])<p class="trainer-correction-history">{{ $document['review_note'] }}</p>@endif
        @include('partials.trainer_record_correction', ['kind' => 'documents', 'recordId' => $document['document_id'], 'record' => $document])
      </div>
    @endforeach
  </div>
</section>
</div>

<div id="service-claims" class="service-group" hidden>
<section class="record-panel">
  <header><div><small>HONORARIUM REQUEST</small><h3>Payment requests from attendance</h3><p>OCA verification prepares the request automatically. Use the date form for earlier verified hours without a request.</p></div><i data-lucide="calculator"></i></header>
  <?php if (!$eligibleEngagements): ?>
    <div class="record-empty compact"><span>No eligible engagement is available.</span></div>
  <?php else: ?>
    <form method="POST" action="<?= e(route('trainer.claims.submit')) ?>" class="record-inline-form trainer-mutation-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label>Engagement<select name="engagement_id" required><option value="">Select contract...</option><?php foreach ($eligibleEngagements as $engagement): ?><option value="<?= (int) $engagement['engagement_id'] ?>"><?= e($engagement['contract_reference']) ?></option><?php endforeach; ?></select></label>
      <label>Period start<input type="date" name="period_start" required></label>
      <label>Period end<input type="date" name="period_end" required></label>
      <button type="submit" data-loading-label="Generating..."><i data-lucide="receipt"></i> Generate claim</button>
    </form>
  <?php endif; ?>
</section>
<section class="record-panel">
    <header><div><small>PAYMENT TRACKER</small><h3>Honorarium claims</h3></div><span class="record-count"><?= count($trainerHonorariumClaims) ?> claims</span></header>
    <div class="record-list">
      <?php if (!$trainerHonorariumClaims): ?><div class="record-empty compact"><span>No generated claim yet.</span></div><?php endif; ?>
      <?php foreach ($trainerHonorariumClaims as $claim): ?><article id="trainer-claim-<?= (int) $claim['claim_id'] ?>"><span class="is-<?= e(strtolower(str_replace(' ', '-', $claim['status']))) ?>"><i data-lucide="receipt-text"></i></span><div><strong><?= e($claim['request_reference']) ?></strong><p><?= e($claim['contract_reference']) ?> &middot; <?= e(format_date($claim['period_start'], 'M j')) ?>-<?= e(format_date($claim['period_end'], 'M j, Y')) ?></p><small><?= e(rtrim(rtrim(number_format((float) $claim['verified_hours'], 2), '0'), '.')) ?> verified hour(s) &middot; Php <?= number_format((float) $claim['gross_amount'], 2) ?></small><?php if ($claim['review_note']): ?><em><?= e($claim['review_note']) ?></em><?php elseif ($claim['payment_reference']): ?><em>Payment ref: <?= e($claim['payment_reference']) ?></em><?php endif; ?>
      @include('partials.trainer_record_correction', ['kind' => 'claims', 'recordId' => $claim['claim_id'], 'record' => $claim])
      </div><b><?= e($claim['status']) ?></b></article><?php endforeach; ?>
    </div>
  </section>
</div>

<script>
(function () {
  var form = document.querySelector('.trainer-student-activity-form');
  if (!form) return;
  var rate = Number(form.dataset.hourlyRate || 60);
  var summary = form.querySelector('[data-student-summary]');
  function update() {
    var selectedCount = 0;
    var total = 0;
    form.querySelectorAll('[data-student-activity-row]').forEach(function (row) {
      var selected = row.querySelector('[data-student-selected]').checked;
      var timeIn = row.querySelector('[data-student-time-in]').value;
      var timeOut = row.querySelector('[data-student-time-out]').value;
      var breakMinutes = Number(row.querySelector('[data-student-break]').value || 0);
      var duration = 0;
      if (timeIn && timeOut) {
        var startParts = timeIn.split(':').map(Number);
        var endParts = timeOut.split(':').map(Number);
        var renderedMinutes = ((endParts[0] * 60 + endParts[1]) - (startParts[0] * 60 + startParts[1])) - breakMinutes;
        if (renderedMinutes > 0) duration = renderedMinutes / 60;
      }
      var output = row.querySelector('[data-student-stipend]');
      row.classList.toggle('is-selected', selected);
      if (!selected) { output.textContent = 'Not selected'; return; }
      selectedCount++;
      total += duration * rate;
      output.textContent = duration > 0 ? duration.toFixed(2) + 'h - Php ' + (duration * rate).toFixed(2) : 'Enter duration';
    });
    summary.textContent = selectedCount ? selectedCount + ' student(s) - Potential stipend Php ' + total.toFixed(2) : 'Select students to calculate.';
  }
  form.addEventListener('change', update);
  form.addEventListener('input', update);
  update();
})();
</script>
