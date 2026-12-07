<section class="academic-panel excuse-review-panel">
  <header class="academic-panel-head"><div><span>Student requests</span><h3>Class excuse review</h3><p>A student submission is not an official excuse until OCA records all required references.</p></div><span class="academic-count"><?= count($excuseLetterRequests) ?> request<?= count($excuseLetterRequests) === 1 ? '' : 's' ?></span></header>
  <div class="excuse-review-grid">
    <?php if (!$excuseLetterRequests): ?><div class="academic-empty"><i data-lucide="file-check-2"></i><strong>No excuse request</strong><span>Registered Student Artist requests will appear here.</span></div><?php endif; ?>
    <?php foreach ($excuseLetterRequests as $request): ?>
      <?php $reviewable = in_array($request['status'], ['Submitted','OCA Review','Returned'], true); ?>
      <article><div class="finance-row-head"><span><i data-lucide="file-signature"></i></span><div><strong><?= e($request['student_name']) ?></strong><p><?= e($request['request_code']) ?> &middot; <?= e($request['id_number']) ?></p></div><b><?= e($request['status']) ?></b></div><h4><?= e($request['event_title']) ?></h4><p><?= e(format_date($request['event_date'], 'M j, Y')) ?> &middot; <?= e($request['class_details']) ?></p><?php if ($request['student_note']): ?><small><?= e($request['student_note']) ?></small><?php endif; ?><?php if ($reviewable): ?><form method="POST" action="<?= e(route('admin.academic.excuse-review')) ?>" class="excuse-review-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="request_id" value="<?= (int) $request['request_id'] ?>"><select name="decision" required><option value="">Next action...</option><?php if ($request['status'] !== 'OCA Review'): ?><option>OCA Review</option><?php endif; ?><?php if ($request['status'] === 'OCA Review'): ?><option>Approved</option><?php endif; ?><option>Returned</option><option>Rejected</option></select><input name="communication_reference" placeholder="Official communication"><input name="vcaa_reference" placeholder="VCAA reference"><input name="chancellor_reference" placeholder="Chancellor approval"><input name="dean_transmittal_reference" placeholder="Dean transmittal"><textarea name="catchup_plan" rows="2" placeholder="Catch-up plan"></textarea><textarea name="oca_note" rows="2" placeholder="OCA note / reason"></textarea><button type="submit"><i data-lucide="arrow-right"></i> Record action</button></form><?php elseif ($request['status'] === 'Approved'): ?><a class="finance-file-link" href="<?= e(route('academic.excuse.show', ['requestId' => $request['request_id']])) ?>" target="_blank" rel="noopener"><i data-lucide="printer"></i> Open official letter</a>
        @if ($request['acknowledged_at'])
          <p>Received by {{ $request['adviser_email'] }} · {{ $request['acknowledged_at'] }}</p>
        @else
          @if ($request['forwarded_at'])<p>Sent to {{ $request['adviser_email'] }} · {{ $request['forwarded_at'] }} · Awaiting receipt</p>@endif
          <form class="excuse-review-form" method="POST" action="{{ route('admin.academic.excuse-forward') }}">@csrf
            <input type="hidden" name="request_id" value="{{ $request['request_id'] }}">
            <label>Receiving adviser email<input type="email" name="adviser_email" value="{{ $request['adviser_email'] }}" required></label>
            <button>Forward approved letter</button>
          </form>
        @endif
<?php endif; ?></article>
    <?php endforeach; ?>
  </div>
</section>
