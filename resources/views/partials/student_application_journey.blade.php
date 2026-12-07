<?php
  $registerTimeline = $registerTimeline ?? false;
  $journeyApplication = $registerTimeline ? ($applicationPayload[0] ?? null) : collect($applicationPayload)->firstWhere('typeCode', 'audition_recruitment');
  $titleId = $registerTimeline ? 'applicationTimelineTitle' : 'studentJourneyTitle';
?>
<section class="student-journey" aria-labelledby="{{ $titleId }}" data-student-id="<?= (int) $user['user_id'] ?>" data-progress-url="<?= e(route('student.applications.progress')) ?>">
  <header>
    <div><small>{{ $registerTimeline ? 'Applications' : 'Latest audition' }}</small><h2 id="{{ $titleId }}">Application progress</h2></div>
    @if ($registerTimeline && count($applicationPayload) > 1)
      <label class="journey-picker">Track an application
        <select data-journey-picker>
          @foreach ($applicationPayload as $item)
            <option value="{{ $item['id'] }}">{{ $item['group'] ?: $item['type'] }} · {{ $item['code'] }}</option>
          @endforeach
        </select>
      </label>
    @endif
    <span class="student-sync-state" data-progress-sync role="status">Updates automatically</span>
  </header>
  <div data-journey-summary>
    <?php if ($journeyApplication): ?>
      <div class="student-journey-record"><div><strong><?= e($journeyApplication['code']) ?></strong><span>{{ $journeyApplication['group'] ?: $journeyApplication['type'] }}</span></div><span data-journey-status><?= status_badge_html($journeyApplication['status']) ?></span></div>
    <?php else: ?>
      <p class="student-journey-intro">Your path to the student artist community. Start with an open audition call.</p>
    <?php endif; ?>
  </div>
  <ol class="student-journey-stages" data-journey-stages aria-label="Application stages">
    <?php $journeySteps = $journeyApplication['steps'] ?? array_map(fn ($label, $index) => ['number' => $index + 1, 'label' => $label, 'state' => 'upcoming'], \App\Services\StudentApplicationProgress::stages('audition_recruitment'), range(0, 4)); ?>
    <?php foreach ($journeySteps as $step): ?>
      <li class="is-<?= e($step['state']) ?>" <?= in_array($step['state'], ['current', 'action', 'closed']) ? 'aria-current="step"' : '' ?>><b><?= $step['state'] === 'complete' ? '<i data-lucide="check" aria-hidden="true"></i>' : (int) $step['number'] ?></b><span><?= e($step['label']) ?><small><?= e(['complete' => 'Completed', 'current' => 'Current stage', 'action' => 'Action needed', 'closed' => 'Not approved', 'upcoming' => $journeyApplication ? 'Upcoming' : 'Not started'][$step['state']]) ?></small></span></li>
    <?php endforeach; ?>
  </ol>
  <footer><p data-journey-action><?= e($journeyApplication['studentAction'] ?? ($registerTimeline ? 'Choose an open audition call below to apply.' : 'Choose Applications to view open calls and submit your audition.')) ?></p><span data-journey-updated><?= $journeyApplication ? 'Updated '.e(end($journeyApplication['history'])['date']) : 'OCA releases the official result' ?></span></footer>
  @if ($registerTimeline)
    <div data-approved-benefits @if (!(($journeyApplication['typeCode'] ?? '') === 'audition_recruitment' && $journeyApplication['status'] === 'Approved' && $journeyApplication['stage'] === 5)) hidden @endif>
      @include('partials.audition_applicant_guidance', ['approvedAudition' => true])
    </div>
  @endif
</section>
