@php
  $trainerPriorities = [
      ['label' => 'Auditions to rate', 'icon' => 'clipboard-check', 'count' => $auditionPendingCount, 'tab' => 'auditions'],
      ['label' => 'Applications to endorse', 'icon' => 'files', 'count' => $pendingEndorsementCount, 'tab' => 'applications'],
      ['label' => 'Service records to correct', 'icon' => 'rotate-ccw', 'count' => $returnedServiceCount, 'tab' => 'records', 'target' => 'trainerNeedsCorrection'],
  ];
  $trainerPriorities = array_filter($trainerPriorities, fn ($priority) => $priority['count'] > 0);
  $trainerPriorityCount = array_sum(array_column($trainerPriorities, 'count'));
  $trainerMetrics = [
      ['label' => 'RPAG members', 'value' => count($members), 'note' => $activeCount . ' active', 'icon' => 'users', 'tone' => 'green', 'target' => 'trainerMembers'],
      ['label' => 'Member applications', 'value' => count($memberApplications), 'note' => $pendingEndorsementCount . ' awaiting endorsement', 'icon' => 'files', 'tone' => 'blue', 'tab' => 'applications'],
      ['label' => 'Assigned evaluations', 'value' => count($auditionApplications), 'note' => $auditionPendingCount . ' need' . ($auditionPendingCount === 1 ? 's' : '') . ' your rating', 'icon' => 'clipboard-check', 'tone' => 'purple', 'tab' => 'auditions'],
      ['label' => 'Trainer level', 'value' => $latestEvaluation['recommended_level'] ?? '—', 'note' => $latestEvaluation ? 'OCA recommendation' : 'Awaiting evaluation', 'icon' => 'award', 'tone' => 'gold', 'tab' => 'evaluation'],
      ['label' => 'Service engagements', 'value' => count($trainerEngagements), 'note' => $pendingAttendanceCount . ' attendance for verification', 'icon' => 'receipt-text', 'tone' => 'teal', 'tab' => 'records', 'service' => 'attendance'],
      ['label' => 'Latest honorarium claim', 'value' => $latestHonorariumClaim ? '₱' . number_format((float) $latestHonorariumClaim['gross_amount'], 2) : '—', 'note' => $latestHonorariumClaim['status'] ?? 'No claim recorded', 'icon' => 'wallet', 'tone' => 'red', 'tab' => 'records', 'service' => 'claims'],
  ];
@endphp

<section class="admin-command-hero workspace-command-hero trainer-command-hero" aria-labelledby="trainerGreeting">
  <div class="admin-command-copy">
    <span class="admin-command-eyebrow">Trainer overview</span>
    <h2 id="trainerGreeting">Welcome back, <span>{{ $trainer['first_name'] ?: $fullName }}.</span></h2>
    <div class="overview-actions">
      <a class="trainer-overview-link" href="{{ route('trainer.dashboard', ['focus' => 'trainerMembers']) }}" data-scroll-to="trainerMembers">View RPAG roster <i data-lucide="arrow-down" aria-hidden="true"></i></a>
      <a class="trainer-overview-link" href="{{ route('trainer.dashboard', ['focus' => 'applicationInsightsTitle']) }}" data-scroll-to="applicationInsightsTitle">Application analytics <i data-lucide="arrow-down" aria-hidden="true"></i></a>
    </div>
  </div>
  <aside class="admin-command-attention" aria-label="Training follow-ups">
    <div class="admin-command-attention-head">
      <span><i data-lucide="list-checks" aria-hidden="true"></i> Needs your attention</span>
      <strong aria-label="{{ $trainerPriorityCount }} pending tasks">{{ $trainerPriorityCount }}</strong>
      <small>Trainer tasks</small>
    </div>
    <div class="admin-command-top-priorities">
      @forelse ($trainerPriorities as $priority)
        <button type="button" class="overview-priority is-critical" data-tab-link="{{ $priority['tab'] }}" data-trainer-action-queue
          @isset($priority['target']) data-trainer-target="{{ $priority['target'] }}" @endisset>
          <i data-lucide="{{ $priority['icon'] }}" aria-hidden="true"></i><span>{{ $priority['label'] }}</span>
          <b>{{ $priority['count'] }}</b><i data-lucide="chevron-right" aria-hidden="true"></i>
        </button>
      @empty
        <p class="trainer-attention-empty"><i data-lucide="circle-check" aria-hidden="true"></i> You’re all caught up.</p>
      @endforelse
    </div>
  </aside>
</section>

<section class="admin-command-kpis trainer-command-kpis" aria-label="Trainer workspace summary">
  @foreach ($trainerMetrics as $metric)
    @if (isset($metric['target']))
      <a class="admin-command-kpi is-{{ $metric['tone'] }}" href="{{ route('trainer.dashboard', ['focus' => $metric['target']]) }}" data-scroll-to="{{ $metric['target'] }}">
    @else
      <button type="button" class="admin-command-kpi is-{{ $metric['tone'] }}" data-tab-link="{{ $metric['tab'] }}"
        @isset($metric['service']) data-trainer-service="{{ $metric['service'] }}" @endisset>
    @endif
      <span class="admin-command-kpi-icon"><i data-lucide="{{ $metric['icon'] }}" aria-hidden="true"></i></span>
      <span><strong>{{ $metric['value'] }}</strong><b>{{ $metric['label'] }}</b><small>{{ $metric['note'] }}</small></span>
      <i data-lucide="arrow-up-right" aria-hidden="true"></i>
    @if (isset($metric['target']))
      </a>
    @else
      </button>
    @endif
  @endforeach
</section>
