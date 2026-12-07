<?php if ($culturalPrograms): ?>
<section class="events-directory program-interest-register" aria-labelledby="programInterestTitle">
  <header class="events-section-heading"><div><span class="events-section-kicker">HULMAHAN program planning</span><h3 id="programInterestTitle">Student expressions of interest</h3><p>These requests are interest only. Publish an approved dated event before collecting RSVP or recording attendance.</p></div><span class="events-result-count"><?= count($programInterests) ?> active interest<?= count($programInterests) === 1 ? '' : 's' ?></span></header>
  <?php if (!$programInterests): ?><p class="program-interest-empty">No students have expressed interest yet. The five manual-based training components are available on the public Events page.</p><?php else: ?>
  <div class="program-interest-table"><table><thead><tr><th scope="col">Student</th><th scope="col">Course</th><th scope="col">Training component</th><th scope="col">Last updated</th></tr></thead><tbody>
    <?php foreach ($programInterests as $interest): ?><tr><td><strong><?= e(trim($interest['first_name'].' '.$interest['last_name'])) ?></strong><small><?= e($interest['id_number']) ?></small></td><td><?= e($interest['course'] ?: 'Not recorded') ?></td><td><?= e($interest['title']) ?></td><td><?= e(format_date($interest['updated_at'], 'M j, Y g:i A')) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
