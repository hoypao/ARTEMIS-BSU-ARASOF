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
  <details id="rpag-onboarding-history" class="rpag-onboarding-history" @if(request('focus') === 'rpag-onboarding-history') open @endif>
    <summary class="rpag-onboarding-history-title">
      <span class="rpag-onboarding-icon"><i data-lucide="badge-check" aria-hidden="true"></i></span>
      <span><strong>Confirmed onboarding records</strong><small>Review completed memberships and certificates.</small></span>
      <i data-lucide="chevron-down" class="rpag-onboarding-chevron" aria-hidden="true"></i>
    </summary>
    <div class="rpag-onboarding-history-content">
    <ul class="rpag-onboarding-list" aria-label="Confirmed onboarding records">
      @foreach ($confirmedOnboarding as $entry)
        <li class="rpag-onboarding-entry">
          <span class="rpag-onboarding-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($entry->first_name, 0, 1).mb_substr($entry->last_name, 0, 1)) }}</span>
          <div class="rpag-onboarding-identity">
            <strong>{{ $entry->first_name }} {{ $entry->last_name }}</strong>
            <p>{{ $entry->rpag_group }}</p>
            <small class="rpag-onboarding-code">{{ $entry->application_code }}</small>
          </div>
          <div class="rpag-onboarding-actions">
            <span class="rpag-onboarding-status"><i data-lucide="badge-check" aria-hidden="true"></i> Confirmed {{ format_date($entry->confirmed_at, 'M j, Y') }}</span>
            <a class="rpag-add-secondary" aria-haspopup="dialog" data-rpag-onboarding="{{ $entry->application_id }}" href="{{ \App\Services\AuditionOnboarding::reviewUrl($entry->application_id) }}">View record <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
          </div>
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
    </div>
  </details>
@endif
