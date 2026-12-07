<section id="adminOverview" class="admin-command-hero workspace-command-hero" data-attention-url="<?= e(APP_URL) ?>/admin/dashboard/attention" aria-label="OCA overview">
  <div class="admin-command-copy">
    <span class="admin-command-eyebrow">OCA overview</span>
    <h2>Your priorities,<br><span>in focus.</span></h2>
    <p>Start with applications and urgent office follow-ups.</p>
    <div class="overview-workload">
      <span><strong id="overviewOpenApplications"><?= (int) $attentionSnapshot['openApplications'] ?></strong><span>open applications</span></span>
      <span class="overview-overdue"><strong id="overviewOverdueApplications"><?= (int) $attentionSnapshot['overdueApplications'] ?></strong><span>overdue stages</span></span>
    </div>
    <div class="overview-actions">
      <button type="button" class="overview-primary" data-section-link="applications">Review applications <i data-lucide="arrow-up-right"></i></button>
      <button type="button" class="overview-secondary" data-overview-all>All follow-ups <i data-lucide="arrow-down"></i></button>
    </div>
  </div>
  <aside class="admin-command-attention" aria-label="Current attention areas">
    <div class="admin-command-attention-head">
      <span><i data-lucide="radar"></i> Today&rsquo;s attention</span>
      <strong id="overviewAttentionCount"><?= (int) $priorityDomainCount ?></strong>
      <small id="overviewAttentionLabel"><?= $priorityDomainCount === 1 ? 'area needs' : 'areas need' ?> follow-up</small>
    </div>
    <div class="admin-command-top-priorities" id="overviewAttentionItems">
      <?php $visibleHeroPriorities = array_slice($attentionSnapshot['priorities'], 0, 3); ?>
      <?php if (!$visibleHeroPriorities): ?>
        <div class="admin-command-all-clear"><i data-lucide="circle-check-big"></i><span><strong>All caught up</strong><small>No recorded follow-up areas.</small></span></div>
      <?php else: foreach ($visibleHeroPriorities as $priority): ?>
        <button type="button" data-section-link="<?= e($priority['section']) ?>" class="overview-priority is-<?= e($priority['tone']) ?>" title="<?= e($priority['note']) ?>"><i data-lucide="<?= e($priority['icon']) ?>"></i><span><?= e($priority['label']) ?></span><b><?= (int) $priority['value'] ?></b><i data-lucide="chevron-right"></i></button>
      <?php endforeach; endif; ?>
    </div>
    <div class="overview-sync"><span id="overviewSyncStatus" role="status" aria-live="polite">Updated <?= e(now()->format('g:i A')) ?></span><button type="button" id="overviewRefresh" aria-label="Refresh today's attention"><i data-lucide="refresh-cw"></i><span>Refresh</span></button></div>
  </aside>
</section>
<script type="application/json" id="overviewInitialData"><?= json_encode($attentionSnapshot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
