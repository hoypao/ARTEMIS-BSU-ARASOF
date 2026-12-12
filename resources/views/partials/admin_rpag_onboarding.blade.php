@if (session('onboarding_member_profile'))
  <p class="rpag-add-feedback" data-state="success" role="status">{{ session('onboarding_success') }}</p>
@elseif ($onboardingId && !$selectedOnboarding)
  <p class="rpag-add-feedback" role="alert">{{ $errors->onboarding->first() ?: 'The accepted onboarding record could not be found.' }}</p>
@endif

<dialog id="rpagOnboardingDialog" class="rpag-add-dialog" aria-labelledby="rpagOnboardingDialogTitle">
  @if ($selectedOnboarding)
    @include('partials.admin_rpag_onboarding_form', ['entry' => $selectedOnboarding])
  @endif
</dialog>

@if ($confirmedOnboarding->isNotEmpty() || $confirmedOnboarding->hasPages())
  <details id="rpag-onboarding-history" class="rpag-onboarding-queue" @if(request('focus') === 'rpag-onboarding-history') open @endif>
    <summary class="rpag-onboarding-history-title">Confirmed onboarding records</summary>
    <ul class="rpag-onboarding-list" aria-label="Confirmed onboarding records">
      @foreach ($confirmedOnboarding as $entry)
        <li>
          <div>
            <strong>{{ $entry->first_name }} {{ $entry->last_name }}</strong>
            <p>{{ $entry->rpag_group }} &middot; Confirmed {{ format_date($entry->confirmed_at, 'M j, Y') }}</p>
          </div>
          <a class="rpag-add-secondary" data-rpag-onboarding="{{ $entry->application_id }}" href="{{ \App\Services\AuditionOnboarding::reviewUrl($entry->application_id) }}">View record</a>
        </li>
      @endforeach
    </ul>
    @if ($confirmedOnboarding->hasPages())
      <nav class="mt-3 flex gap-2" aria-label="Confirmed onboarding pages">
        @if ($confirmedOnboarding->previousPageUrl())
          <a class="rpag-add-secondary" href="{{ $confirmedOnboarding->previousPageUrl() }}">Previous</a>
        @endif
        @if ($confirmedOnboarding->nextPageUrl())
          <a class="rpag-add-secondary" href="{{ $confirmedOnboarding->nextPageUrl() }}">Next</a>
        @endif
      </nav>
    @endif
  </details>
@endif
