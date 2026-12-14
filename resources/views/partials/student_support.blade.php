<x-student-workspace-banner label="Student support" description="Manage your benefits, grade evidence, and class excuse requests.">
  <x-slot:heading>Your support &amp; <span>benefits</span></x-slot:heading>
</x-student-workspace-banner>

@include('partials.student_granted_benefits')
    <section class="student-surface-card grade-standing" aria-labelledby="gradeStandingTitle">
      <header>
        <div><small>ACADEMIC SUPPORT</small><h3 id="gradeStandingTitle">Grade evidence &amp; standing</h3></div>
        <button type="button" class="ar-benefit-link" data-jump="myEligibility"><i data-lucide="badge-check"></i> Check my eligibility</button>
        <span class="student-status-pill <?= $isOnProbation ? 'is-returned' : 'is-verified' ?>">
          <i data-lucide="<?= $isOnProbation ? 'triangle-alert' : 'badge-check' ?>"></i>
          <?= $isOnProbation ? 'Probation' : 'No active probation' ?>
        </span>
      </header>

      <?php if ($isOnProbation): ?>
        <div class="student-guidance-note is-alert">
          <i data-lucide="triangle-alert"></i>
          <div><strong>Verified academic probation</strong><p><?= e($profile['probation_reason'] ?? 'OCA recorded an active probation finding.') ?></p><small>Passing evidence still requires OCA verification before clearance.</small></div>
        </div>
      <?php else: ?>
        <div class="student-guidance-note">
          <i data-lucide="shield-check"></i>
          <div><strong>Official status is clear</strong><p>Grade reports take effect after OCA verification.</p></div>
        </div>
      <?php endif; ?>

      <details class="student-form-drawer" <?= !$academicReports ? 'open' : '' ?>>
        <summary><span><i data-lucide="upload-cloud"></i><strong>Submit grade evidence</strong><small>Midterm or final report</small></span><i data-lucide="chevron-down"></i></summary>
        <form method="POST" action="{{ route('academic.report.submit') }}" enctype="multipart/form-data" data-grade-report-preview="{{ route('academic.report.preview') }}">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label class="is-wide">Report of Grades<input type="file" name="grade_document" accept=".pdf,.jpg,.jpeg,.png" required><small>Upload a BatStateU ARASOF-Nasugbu PDF or a clear photo. Maximum 10 MB.</small></label>
          <p class="is-wide student-grade-file-status" data-grade-file-status role="status" hidden></p>
          <div class="is-wide student-grade-preview" data-grade-import hidden>
            <label>Semester to import<select data-grade-period></select></label>
            <ul data-grade-rows></ul>
          </div>
          <label>Term<select name="term" required><option value="Midterm">Midterm</option><option value="Final">Final</option></select></label>
          <label data-grade-manual-period>Semester<select name="semester" required><option value="1st">1st</option><option value="2nd">2nd</option><option value="Summer">Summer</option></select></label>
          <label data-grade-manual-period>Academic year<input type="text" name="academic_year" required pattern="20\d{2}-20\d{2}" placeholder="2026-2027"></label>
          <label>GWA <span>(optional)</span><input type="number" step="0.0001" min="1" max="5" name="gwa"></label>
          <label class="is-wide">Context note <span>(optional)</span><textarea name="notes" rows="2" placeholder="Course or context OCA should verify"></textarea></label>
          <label class="student-checkbox is-wide"><input type="checkbox" name="has_failing_grade" value="1"><span>I am reporting a possible failing grade for OCA verification.</span></label>
          <div class="student-form-footer is-wide"><p>OCA verifies grades against the portal or Registrar.</p><button type="submit"><i data-lucide="send"></i> Submit for verification</button></div>
        </form>
      </details>

      <div class="student-report-list">
        <?php foreach ($academicReports as $report): ?>
          <?php $reportStatus = $report['verification_status'] ?? 'Submitted'; $gradeImport = json_decode($report['grade_import'] ?? '', true) ?: []; ?>
          <article>
            <span class="is-<?= e(strtolower($reportStatus)) ?>"><i data-lucide="<?= $reportStatus === 'Verified' ? 'badge-check' : ($reportStatus === 'Returned' ? 'rotate-ccw' : 'clock-3') ?>"></i></span>
            <div>
              <strong><?= e($report['term']) ?> &middot; AY <?= e($report['academic_year']) ?></strong>
              <p><?= e($report['semester']) ?> Semester<?= $report['gwa'] !== null ? ' · GWA '.e($gradeImport['gwa'] ?? $report['gwa']) : '' ?></p>
              <small><?= $report['has_failing_grade'] ? ($reportStatus === 'Verified' ? 'Failing grade confirmed' : 'Possible failing grade reported') : 'Grade evidence submitted' ?></small>
              @include('partials.academic_report_courses', ['courses' => $gradeImport['courses'] ?? []])
              @if ($reportStatus === 'Submitted' && !empty($gradeImport['checks']))
                <small>OCA will review the flagged details in this upload.</small>
              @endif
              <?php if (!empty($report['verification_notes'])): ?><em><?= e($report['verification_notes']) ?></em><?php endif; ?>
            </div>
            <div>
              <b><?= e($reportStatus) ?></b>
              <?php if (!empty($report['grade_document_path'])): ?><a href="<?= e(route('academic.reports.document', ['reportId' => $report['report_id']])) ?>" target="_blank" rel="noopener">View file</a><?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      @include('partials.student_eligibility')
    </section>

<div class="student-support-board">
  <div class="student-support-column">
    <section class="student-surface-card">
      <header>
        <div><small>COMPETITION CONTINUITY</small><h3 id="myClassRequests" tabindex="-1">Class excuse requests</h3></div>
        <span class="student-count-pill"><?= count($excuseLetterRequests) ?> request<?= count($excuseLetterRequests) === 1 ? '' : 's' ?></span>
      </header>
      <div class="student-guidance-note">
        <i data-lucide="file-signature"></i>
        <div><strong>Request at least five days before the activity</strong><p>You can open the official letter here once OCA approves the request.</p></div>
      </div>
      <details class="student-form-drawer" <?= !$excuseLetterRequests ? 'open' : '' ?>>
        <summary><span><i data-lucide="file-plus-2"></i><strong>Request class excuse</strong><small>Official registered events only</small></span><i data-lucide="chevron-down"></i></summary>
        <form method="POST" action="<?= e(route('academic.excuse.submit')) ?>">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label class="is-wide">Official event<select name="event_id" required><option value="">Select registered event...</option><?php foreach ($eligibleExcuseEvents as $event): ?><option value="<?= (int) $event['event_id'] ?>"><?= e($event['title']) ?> &middot; <?= e(format_date($event['event_date'], 'M j, Y')) ?></option><?php endforeach; ?></select><small><?= $eligibleExcuseEvents ? 'Events within the required notice window.' : 'No registered event currently meets the five-day notice window.' ?></small></label>
          <label class="is-wide">Affected subject / class<input name="class_details" maxlength="255" placeholder="e.g. IT 401 · BSIT 3-A · 9:00 AM" required></label>
          <label class="is-wide">Note <span>(optional)</span><textarea name="student_note" rows="2" placeholder="Short context for OCA review"></textarea></label>
          <div class="student-form-footer is-wide"><p>OCA will review and record the official references.</p><button type="submit" <?= !$eligibleExcuseEvents ? 'disabled' : '' ?>><i data-lucide="send"></i> Submit request</button></div>
        </form>
      </details>
      <div class="student-report-list student-excuse-list">
        <?php foreach ($excuseLetterRequests as $request): ?>
          <article>
            <span class="is-<?= e(strtolower(str_replace(' ', '-', $request['status']))) ?>"><i data-lucide="<?= $request['status'] === 'Approved' ? 'badge-check' : ($request['status'] === 'Returned' || $request['status'] === 'Rejected' ? 'circle-alert' : 'clock-3') ?>"></i></span>
            <div>
              <strong><?= e($request['event_title']) ?></strong>
              <p><?= e($request['class_details']) ?> &middot; <?= e(format_date($request['event_date'], 'M j, Y')) ?></p>
              <small><?= e($request['request_code']) ?></small>
              <?php if ($request['oca_note']): ?><em><?= e($request['oca_note']) ?></em><?php endif; ?>
            </div>
            <div>
              <b>{{ $request['status'] }}</b>
              <?php if ($request['status'] === 'Approved'): ?>
                <a href="{{ route('academic.excuse.show', ['requestId' => $request['request_id']]) }}" target="_blank" rel="noopener">Open official letter</a>
                @if (!empty($request['acknowledged_at']))<small>Adviser acknowledged &middot; {{ $request['acknowledged_at'] }}</small>@endif
              <?php elseif ($request['status'] === 'Submitted'): ?>
                <form method="POST" action="<?= e(route('academic.excuse.cancel')) ?>">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="request_id" value="<?= (int) $request['request_id'] ?>">
                  <button type="submit">Cancel</button>
                </form>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

    </section>
  </div>

  <div class="student-support-column">
    <section class="student-surface-card student-mentoring-card">
      <header>
        <div><small>MENTORING</small><h3>Active academic support</h3></div>
        <span class="student-count-pill"><?= count($activeMentorships) ?> active</span>
      </header>
      <?php $failingGradeMentorships = array_values(array_filter($activeMentorships, fn ($record) => $record['reason'] === 'Failing Grade')); ?>
      <?php if ((!$isOnProbation && $failingGradeMentorships) || count($activeMentorships) > 1): ?>
        <div class="student-guidance-note is-alert">
          <i data-lucide="triangle-alert"></i>
          <div><strong>Existing support records need OCA review</strong><p>These records need OCA review; your verified academic standing is unchanged.</p></div>
        </div>
      <?php endif; ?>
      <?php if (!$activeMentorships): ?>
        <div class="student-empty-state"><i data-lucide="user-round-check"></i><strong>No active mentorship</strong><span>Your OCA mentor assignment will appear here.</span></div>
      <?php else: ?>
        <div class="student-mentor-list">
          <?php foreach ($activeMentorships as $mentorship): ?>
            <article>
              <div><span><i data-lucide="graduation-cap"></i></span><div><strong><?= e($mentorship['mentor_name']) ?></strong><p><?= e($mentorship['reason']) ?></p></div></div>
              <dl>
                <div><dt>Support plan</dt><dd><?= e($mentorship['support_plan'] ?? 'Legacy record: not recorded') ?></dd></div>
                <div><dt>Target</dt><dd><?= !empty($mentorship['target_completion_date']) ? e(format_date($mentorship['target_completion_date'], 'M j, Y')) : 'Not recorded' ?></dd></div>
              </dl>
              <small>OCA assignment: {{ $mentorship['oca_transmittal_reference'] ?? 'Not recorded' }} @if ($mentorship['dean_assignment_reference']) &middot; Historical Dean reference: {{ $mentorship['dean_assignment_reference'] }} @endif</small>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>


<section class="student-surface-card student-accommodations-card">
      <header class="student-accommodations-head">
        <div><small>OFFICIAL RECORDS</small><h3>Academic accommodations</h3></div>
        <span class="student-count-pill"><?= count($academicAccommodations) ?> notice<?= count($academicAccommodations) === 1 ? '' : 's' ?></span>
      </header>
      <?php if (!$academicAccommodations): ?>
        <div class="student-empty-state"><i data-lucide="calendar-check-2"></i><strong>No accommodation notice</strong><span>Official competition notices and catch-up plans will appear here.</span></div>
      <?php else: ?>
        <div class="student-accommodation-list">
          <?php foreach ($academicAccommodations as $notice): ?>
            <article>
              <div><span><i data-lucide="calendar-range"></i></span><div><strong><?= e($notice['event_title'] ?: 'Official competition notice') ?></strong><p><?= e(format_date($notice['competition_date'], 'M j, Y')) ?></p></div><b><?= e($notice['excuse_status']) ?></b></div>
              <p><?= e($notice['catchup_plan']) ?></p>
              <small><?= e($notice['communication_reference']) ?> &middot; College transmittal: <?= e($notice['dean_transmittal_reference']) ?></small>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

</section>
  </div>
</div>
