<section class="finance-panel trainer-payment-center" aria-labelledby="trainerPaymentHeading">
  <header>
    <div><small>TRAINER SERVICE &amp; PAYMENT</small><h3 id="trainerPaymentHeading">Attendance, evidence, and honorarium claims</h3><p>Continue the trainer record from approved engagement through verified service and payment.</p></div>
    <span>Trainer service records</span>
  </header>
  <div class="finance-metrics p-4">
    <article><span class="is-amber"><i data-lucide="clock-3"></i></span><div><strong><?= count(array_filter($trainerServiceAttendance, fn ($row) => $row['verification_status'] === 'Submitted')) ?></strong><small>Attendance to verify</small></div></article>
    <article><span class="is-blue"><i data-lucide="file-lock-2"></i></span><div><strong><?= count(array_filter($trainerDocuments, fn ($row) => $row['verification_status'] === 'Submitted')) ?></strong><small>Documents to verify</small></div></article>
    <article><span class="is-purple"><i data-lucide="receipt-text"></i></span><div><strong><?= count(array_filter($honorariumClaims, fn ($row) => !in_array($row['status'], ['Paid','Cancelled'], true))) ?></strong><small>Open trainer claims</small></div></article>
    <article><span class="is-green"><i data-lucide="badge-check"></i></span><div><strong><?= count(array_filter($honorariumClaims, fn ($row) => $row['status'] === 'Paid')) ?></strong><small>Paid trainer claims</small></div></article>
  </div>
</section>

<div class="finance-layout">
  <section class="finance-panel">
    <header><div><small>TRAINER ATTENDANCE</small><h3>Verification queue</h3><p>DTR/IAWAAR-backed service entries.</p></div><span><?= count($trainerServiceAttendance) ?></span></header>
    <div class="finance-list">
      <?php if (!$trainerServiceAttendance): ?><div class="finance-empty"><i data-lucide="calendar-check"></i><span>No service attendance yet.</span></div><?php endif; ?>
      <?php foreach (array_slice($trainerServiceAttendance, 0, 12) as $entry): ?>
        <?php $submitted = $entry['verification_status'] === 'Submitted'; ?>
        <?php $returnable = $entry['verification_status'] === 'Verified' && $entry['can_return_verified']; ?>
        <article>
          <div class="finance-row-head"><span><i data-lucide="clock-3"></i></span><div><strong><?= e($entry['trainer_name']) ?></strong><p><?= e($entry['activity']) ?> &middot; <?= e(format_date($entry['service_date'])) ?></p></div><b class="is-<?= e(strtolower($entry['verification_status'])) ?>"><?= e($entry['verification_status']) ?></b></div>
          <dl><div><dt>Hours</dt><dd><?= e(rtrim(rtrim(number_format((float) $entry['hours_rendered'], 2), '0'), '.')) ?></dd></div><div><dt>Contract</dt><dd><?= e($entry['contract_reference']) ?></dd></div><div><dt>Evidence</dt><dd><?= e($entry['evidence_reference']) ?></dd></div></dl>
          <?php if ($entry['trainer_correction_note']): ?><p class="finance-reference"><strong>Trainer correction</strong> <?= e($entry['trainer_correction_note']) ?></p><?php endif; ?>
          <?php if ($submitted || $returnable): ?><form method="POST" action="<?= e(route('admin.finance.trainer-attendance')) ?>" class="finance-action-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="attendance_id" value="<?= (int) $entry['attendance_id'] ?>"><input name="review_note" placeholder="Reason for returning" <?= $returnable ? 'required' : '' ?>><button name="decision" value="Returned" class="is-return">Return</button><?php if ($submitted): ?><button name="decision" value="Verified" class="is-verify">Verify</button><?php endif; ?></form><?php elseif ($entry['review_note']): ?><em><?= e($entry['review_note']) ?></em><?php endif; ?>
          </article>
          <?php endforeach; ?>
    </div>
  </section>

  <section class="finance-panel">
    <header><div><small>TRAINER DOCUMENTS</small><h3>Private evidence queue</h3><p>Contract, plans, DTR, IAWAAR, and reviews.</p></div><span><?= count($trainerDocuments) ?></span></header>
    <div class="finance-list">
      <?php if (!$trainerDocuments): ?><div class="finance-empty"><i data-lucide="folder-check"></i><span>No uploaded trainer documents.</span></div><?php endif; ?>
      <?php foreach (array_slice($trainerDocuments, 0, 12) as $document): ?><article><div class="finance-row-head"><span><i data-lucide="file-lock-2"></i></span><div><strong><?= e($document['trainer_name']) ?></strong><p><?= e($document['document_type']) ?> &middot; <?= e($document['period_label']) ?></p></div><b class="is-<?= e(strtolower($document['verification_status'])) ?>"><?= e($document['verification_status']) ?></b></div><a class="finance-file-link" href="<?= e(route('trainer.documents.view', ['documentId' => $document['document_id']])) ?>" target="_blank" rel="noopener"><i data-lucide="paperclip"></i> View private file</a><?php if ($document['trainer_correction_note']): ?><p class="finance-reference"><strong>Trainer correction</strong> <?= e($document['trainer_correction_note']) ?></p><?php endif; ?><?php if ($document['verification_status'] === 'Submitted'): ?><form method="POST" action="<?= e(route('admin.finance.trainer-documents')) ?>" class="finance-action-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="document_id" value="<?= (int) $document['document_id'] ?>"><input name="review_note" placeholder="Return note only"><button name="decision" value="Returned" class="is-return">Return</button><button name="decision" value="Verified" class="is-verify">Verify</button></form><?php elseif ($document['review_note']): ?><em><?= e($document['review_note']) ?></em><?php endif; ?></article><?php endforeach; ?>
    </div>
  </section>
</div>

<section class="finance-panel">
  <header><div><small>TRAINER HONORARIUM</small><h3>Requests for payment</h3><p>Verified hours multiplied by the approved hourly rate. Verification and payment remain separate decisions.</p></div><span><?= count($honorariumClaims) ?> claims</span></header>
  <div class="finance-claim-grid">
    <?php if (!$honorariumClaims): ?><div class="finance-empty"><i data-lucide="receipt"></i><span>No trainer honorarium claim generated.</span></div><?php endif; ?>
    <?php foreach ($honorariumClaims as $claim): ?>
      <?php $claimNext = ['Submitted'=>['OCA Verified','Returned','Cancelled'],'OCA Verified'=>['For Payment','Returned'],'For Payment'=>['Paid','Returned']][$claim['status']] ?? []; ?>
      <article><div class="finance-row-head"><span><i data-lucide="receipt-text"></i></span><div><strong><?= e($claim['trainer_name']) ?></strong><p><?= e($claim['request_reference']) ?> &middot; <?= e($claim['contract_reference']) ?></p></div><b><?= e($claim['status']) ?></b></div><dl><div><dt>Verified hours</dt><dd><?= number_format((float) $claim['verified_hours'], 2) ?></dd></div><div><dt>Rate</dt><dd><?= (float)$claim['hourly_rate']>0 ? 'Php '.number_format((float)$claim['hourly_rate'],2) : 'Awaiting approved rate' ?></dd></div><div><dt>Gross</dt><dd><?= (float)$claim['hourly_rate']>0 ? 'Php '.number_format((float)$claim['gross_amount'],2) : 'Pending rate' ?></dd></div></dl><a target="_blank" rel="noopener" href="{{ route('admin.finance.payment-request',['kind'=>'honorarium','id'=>$claim['claim_id']]) }}">Open request for payment</a><?php if ($claim['trainer_correction_note']): ?><p class="finance-reference"><strong>Trainer correction</strong> <?= e($claim['trainer_correction_note']) ?></p><?php endif; ?><?php if ($claimNext): ?><form method="POST" action="<?= e(route('admin.finance.honorarium-claims')) ?>" class="finance-claim-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="claim_id" value="<?= (int) $claim['claim_id'] ?>"><select name="next_status" required><option value="">Next state...</option><?php foreach ($claimNext as $next): ?><option><?= e($next) ?></option><?php endforeach; ?></select><input name="reference" placeholder="Verification / payment reference"><input type="date" name="payment_date"><input name="review_note" placeholder="Review note"><button type="submit"><i data-lucide="arrow-right"></i> Record state</button></form><?php elseif ($claim['payment_reference']): ?><p class="finance-reference"><i data-lucide="badge-check"></i> Payment ref: <?= e($claim['payment_reference']) ?><?= $claim['payment_date'] ? ' · '.e(format_date($claim['payment_date'])) : '' ?></p><?php endif; ?></article>
    <?php endforeach; ?>
  </div>
</section>
