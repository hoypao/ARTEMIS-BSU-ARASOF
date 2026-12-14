@php
    $onboardingGroups = [
        'ready' => ['Ready for RPAG', 'Review and confirm', $pendingRpagConfirmation],
        'pending' => ['Pending onboarding', 'Open onboarding', $incompleteRpagOnboarding],
    ];
@endphp

<section class="rpag-onboarding-queue" aria-labelledby="rpagOnboardingQueueTitle">
  <header class="rpag-onboarding-head">
    <span class="rpag-onboarding-icon"><i data-lucide="clipboard-check" aria-hidden="true"></i></span>
    <div>
      <h3 id="rpagOnboardingQueueTitle">RPAG onboarding</h3>
      <p>Review accepted applicants and confirm membership once their requirements are complete.</p>
    </div>
  </header>

  @if ($pendingRpagConfirmation->isEmpty() && $incompleteRpagOnboarding->isEmpty())
    <p class="rpag-onboarding-empty">No accepted students are awaiting onboarding.</p>
  @endif

  @foreach ($onboardingGroups as $status => [$heading, $action, $entries])
    @continue($entries->isEmpty())
    <div class="rpag-onboarding-group">
      <h4 id="rpagOnboardingGroup-{{ $status }}">
        {{ $heading }}
        <span class="rpag-onboarding-count is-{{ $status }}">{{ $entries->count() }}</span>
      </h4>
      <ul class="rpag-onboarding-list" aria-labelledby="rpagOnboardingGroup-{{ $status }}">
        @foreach ($entries as $entry)
          @php($outstanding = count($entry->pending_items))
          <li class="rpag-onboarding-entry">
            <span class="rpag-onboarding-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($entry->first_name, 0, 1).mb_substr($entry->last_name, 0, 1)) }}</span>
            <div class="rpag-onboarding-identity">
              <strong>{{ $entry->first_name }} {{ $entry->last_name }}</strong>
              <p>{{ $entry->rpag_group }}</p>
              <small class="rpag-onboarding-code">{{ $entry->application_code }}</small>
            </div>
            <div class="rpag-onboarding-actions">
              <span @class(['rpag-onboarding-status', 'is-pending' => $outstanding > 0])>
                <i data-lucide="{{ $outstanding ? 'clock-3' : 'circle-check' }}" aria-hidden="true"></i>
                {{ $outstanding ? $outstanding.' '.Str::plural('check', $outstanding).' pending' : 'Ready to confirm' }}
              </span>
              <a class="{{ $status === 'ready' ? 'rpag-add-primary' : 'rpag-add-secondary' }}"
                 aria-haspopup="dialog"
                 data-rpag-onboarding="{{ $entry->application_id }}"
                 href="{{ \App\Services\AuditionOnboarding::reviewUrl($entry->application_id) }}">{{ $action }} <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
            </div>
          </li>
        @endforeach
      </ul>
    </div>
  @endforeach
</section>
