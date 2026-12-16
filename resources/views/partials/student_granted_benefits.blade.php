<section id="student-granted-benefits" class="student-surface-card student-benefits-card">
  <header>
    <div><small>BENEFITS &amp; ACCOUNTABILITY</small><h3>Your granted benefits</h3></div>
    <span class="student-count-pill"><?= count($benefits) ?> record<?= count($benefits) === 1 ? '' : 's' ?></span>
  </header>
  @php($stipendSampleApplication = collect($applications)->firstWhere('application_code', \App\Services\StipendBudget::RELEASE_PREVIEW_APPLICATION))
  @if ($stipendSampleApplication && ($stipendWorkflowByApplication[(int) $stipendSampleApplication['application_id']]['status'] ?? null) !== 'Released')
    <div class="student-benefit-complete" id="student-stipend-release-preview">
      <i data-lucide="receipt-text" aria-hidden="true"></i>
      <span>
        <strong>Sample only · Stipend release</strong>
        <small>Released (sample) · ₱{{ number_format(\App\Services\StipendBudget::RELEASE_PREVIEW_AMOUNT / 100, 2) }} · {{ \App\Services\StipendBudget::RELEASE_PREVIEW_APPLICATION }}</small>
      </span>
    </div>
  @endif
  <?php if (!$benefits): ?>
    <div class="student-empty-state"><i data-lucide="award"></i><strong>No granted benefit yet</strong><span>Approved stipend, PATHFit, and BANTOG records will appear here.</span></div>
  <?php else: ?>
    <div class="student-benefit-grid">
      <?php foreach ($benefits as $benefit): ?>
        <?php $stipendWorkflow = $benefit['benefit_type'] === 'Stipend' && $benefit['application_id']
            ? ($stipendWorkflowByApplication[(int) $benefit['application_id']] ?? null) : null; ?>
        <article>
          <div>
            <span><i data-lucide="<?= $benefit['benefit_type'] === 'Stipend' ? 'wallet-cards' : ($benefit['benefit_type'] === 'PATHFit Exemption' ? 'book-open-check' : 'award') ?>"></i></span>
            <div><strong><?= e($benefit['benefit_type']) ?></strong><p><?= e($benefit['academic_year']) ?><?= $benefit['semester'] ? ' · '.e($benefit['semester']).' Semester' : '' ?></p></div>
            <b><?= e($benefit['status']) ?></b>
          </div>
          <?php if ($benefit['amount'] !== null && !$stipendWorkflow): ?>
            <p class="student-benefit-value"><span>Recorded benefit amount</span><strong>Php <?= number_format((float) $benefit['amount'], 2) ?></strong></p>
          <?php elseif ($benefit['grade'] !== null): ?>
            <p class="student-benefit-value"><span>Recorded grade</span><strong><?= number_format((float) $benefit['grade'], 2) ?></strong></p>
          <?php endif; ?>

          <?php if ($stipendWorkflow): ?>
            <div class="student-benefit-complete"><i data-lucide="receipt-text"></i><span><strong><?= e($stipendWorkflow['status']) ?></strong><small><?= e(rtrim(rtrim(number_format((float) $stipendWorkflow['verified_hours'], 2), '0'), '.')) ?> verified hour(s) &middot; Php <?= number_format((float) $stipendWorkflow['computed_amount'], 2) ?></small></span></div>
          <?php endif; ?>

          <?php if ($benefit['benefit_type'] === 'Stipend' && empty($benefit['completion_submitted_at'])): ?>
            <details id="benefit-report-<?= (int) $benefit['benefit_id'] ?>" class="student-form-drawer">
              <summary><span><i data-lucide="file-up"></i><strong>Completion report due</strong><small>Article IX, Section 34</small></span><i data-lucide="chevron-down"></i></summary>
              <form method="POST" action="<?= e(APP_URL) ?>/benefits/report" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="benefit_id" value="<?= (int) $benefit['benefit_id'] ?>">
                <label class="is-wide">Completion report<textarea name="completion_report" rows="3" required placeholder="Activities completed and how the stipend supported your development"></textarea></label>
                <label class="is-wide">Supporting file <span>(optional)</span><input type="file" name="completion_file" accept=".pdf,.jpg,.jpeg,.png,.mp4,.mov"></label>
                <div class="student-form-footer is-wide"><p>Private file, up to 20MB.</p><button type="submit"><i data-lucide="send"></i> Submit report</button></div>
              </form>
            </details>
          <?php elseif ($benefit['benefit_type'] === 'Stipend'): ?>
            <div class="student-benefit-complete">
              <i data-lucide="check-circle-2"></i>
              <span><strong>Completion report submitted</strong><small><?= e(format_date($benefit['completion_submitted_at'], 'M j, Y')) ?></small></span>
              <?php if ($benefit['completion_file_path']): ?><a href="<?= e(route('benefits.completion-file.view', ['benefitId' => $benefit['benefit_id']])) ?>" target="_blank" rel="noopener">View file</a><?php endif; ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
