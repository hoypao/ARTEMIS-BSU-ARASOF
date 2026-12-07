<?php
$guideTitle = $guideTitle ?? 'Controlled administrative workflow';
$guideReference = $guideReference ?? 'Current ARTEMIS operating controls';
$guideSteps = array_values($guideSteps ?? []);
$guideNote = $guideNote ?? 'Every recorded action remains subject to authorized human review.';
$guideIcon = $guideIcon ?? 'route';
$guideNoteIcon = $guideNoteIcon ?? 'archive';
$guideAriaLabel = $guideAriaLabel ?? $guideTitle;
?>
<section class="admin-workflow-guide" aria-label="<?= e($guideAriaLabel) ?>">
  <div class="admin-workflow-heading">
    <span class="admin-workflow-heading-icon"><i data-lucide="<?= e($guideIcon) ?>"></i></span>
    <div><strong><?= e($guideTitle) ?></strong><p><?= e($guideReference) ?></p></div>
  </div>
  <div class="admin-workflow-steps">
    <?php foreach ($guideSteps as $guideIndex => $guideStep): ?>
      <span class="admin-workflow-step"><b><?= e(str_pad((string) ($guideIndex + 1), 2, '0', STR_PAD_LEFT)) ?></b><em><?= e($guideStep) ?></em></span>
      <?php if ($guideIndex < count($guideSteps) - 1): ?><i data-lucide="chevron-right" aria-hidden="true"></i><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="admin-workflow-boundary"><i data-lucide="<?= e($guideNoteIcon) ?>"></i><span><?= e($guideNote) ?></span></div>
</section>
