<?php if ($culturalPrograms): ?>
<section id="programExplorer" class="cultural-programs" aria-labelledby="culturalProgramsTitle">
  <header class="cultural-programs-heading"><div><span>HULMAHAN · CULTURE AND ARTS TRAINING</span><h2 id="culturalProgramsTitle">Choose your creative direction.</h2><p>Explore the five HULMAHAN practice areas. Training dates and venues are announced by OCA once confirmed.</p></div><p class="program-schedule-note"><i data-lucide="calendar-clock" aria-hidden="true"></i>Schedules posted by OCA</p></header>
  @if (session('program_status'))
    <p class="program-feedback" role="status">{{ session('program_status') }}</p>
  @endif
  @if ($errors->any())
    <p class="program-feedback is-error" role="alert">{{ $errors->first() }}</p>
  @endif
  <div class="cultural-program-grid">
    <?php foreach ($culturalPrograms as $program): ?>
      <article class="cultural-program-card" id="program-<?= (int) $program['program_id'] ?>">
        <span class="cultural-program-icon"><i data-lucide="<?= e($program['icon']) ?>" aria-hidden="true"></i></span>
        <h3><?= e($program['title']) ?></h3><p><?= e($program['description']) ?></p>
        <div class="cultural-program-action">
          <?php if ($isStudent): ?>
            <?php if ($program['interested']): ?><span class="program-interest-saved"><i data-lucide="check" aria-hidden="true"></i> Interest saved</span><?php endif; ?>
            <form method="POST" action="<?= e(route('programs.interest')) ?>">
              @csrf
              <input type="hidden" name="program_id" value="<?= (int) $program['program_id'] ?>">
              <input type="hidden" name="action" value="<?= $program['interested'] ? 'withdraw' : 'interested' ?>">
              <button type="submit" class="<?= $program['interested'] ? 'program-withdraw' : 'program-interest-button' ?>" aria-label="<?= e(($program['interested'] ? 'Withdraw interest in ' : 'Express interest in ').$program['title']) ?>"><?= $program['interested'] ? 'Withdraw interest' : 'Express interest' ?><?php if (!$program['interested']): ?> <i data-lucide="arrow-up-right" aria-hidden="true"></i><?php endif; ?></button>
            </form>
          <?php else: ?>
            <a class="program-interest-button" href="<?= e($user ? $portalUrl : route('login')) ?>"><?= $user ? 'Open workspace' : 'Sign in to express interest' ?><i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
