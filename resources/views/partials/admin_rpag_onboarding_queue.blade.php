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
          <li>
            <div>
              <strong>{{ $entry->first_name }} {{ $entry->last_name }}</strong>
              <p>{{ $entry->rpag_group }} &middot; {{ $entry->application_code }}</p>
              @if ($entry->pending_items)
                <p class="rpag-onboarding-requirements">{{ count($entry->pending_items) }} {{ Str::plural('check', count($entry->pending_items)) }} pending</p>
              @endif
            </div>
            <a class="{{ $status === 'ready' ? 'rpag-add-primary' : 'rpag-add-secondary' }}"
               aria-haspopup="dialog"
               data-rpag-onboarding="{{ $entry->application_id }}"
               href="{{ \App\Services\AuditionOnboarding::reviewUrl($entry->application_id) }}">{{ $action }}</a>
          </li>
        @endforeach
      </ul>
    </div>
  @endforeach
</section>
