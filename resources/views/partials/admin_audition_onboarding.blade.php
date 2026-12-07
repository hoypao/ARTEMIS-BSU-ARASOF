<section id="audition-onboarding" class="applications-register p-4 sm:p-5" aria-labelledby="audition-onboarding-title">
  <h3 id="audition-onboarding-title" class="text-lg font-bold">RPAG onboarding</h3>
  <p class="mt-1 text-sm text-slate-600">Record orientation, the completed performer profile, and the issued certificate for accepted applicants.</p>

  @if (session('onboarding_success'))
    <p class="mt-3 rounded-xl bg-green-50 p-3 text-sm text-green-800" role="status">{{ session('onboarding_success') }}</p>
  @endif
  @if ($errors->onboarding->any())
    <p class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->onboarding->first() }}</p>
  @endif

  <div class="mt-4 space-y-2">
    @forelse ($onboardingRecords as $entry)
      @php
        $hasError = (int) session('onboarding_application') === (int) $entry->application_id;
      @endphp
      <details id="onboarding-{{ $entry->application_id }}" class="audition-optional-section" @if ($hasError) open @endif>
        <summary>
          <span>
            <strong>{{ $entry->first_name }} {{ $entry->last_name }}</strong>
            <small class="block">{{ $entry->application_code }} &middot; {{ $entry->rpag_group }}</small>
          </span>
          <span class="flex shrink-0 items-center gap-2 text-sm">
            {{ $entry->confirmed_at ? 'Membership confirmed' : ($entry->revision ? 'In progress' : 'Awaiting onboarding') }}
            <i data-lucide="chevron-down" aria-hidden="true"></i>
          </span>
        </summary>
        @if ($entry->confirmed_at)
          <dl class="grid grid-cols-1 gap-3 p-4 text-sm sm:grid-cols-2">
            <div><dt>FO-OCA-02 evaluation reference</dt><dd class="font-semibold break-words">{{ $entry->evaluation_reference }}</dd></div>
            <div><dt>Orientation completed</dt><dd class="font-semibold">{{ format_date($entry->orientation_date, 'M j, Y') }}</dd></div>
            <div><dt>FO-OCA-03 performer profile reference</dt><dd class="font-semibold break-words">{{ $entry->performer_profile_reference }}</dd></div>
            <div><dt>CE-OCA-01 certificate issued {{ format_date($entry->certificate_issued_on, 'M j, Y') }}</dt><dd class="font-semibold break-words">{{ $entry->certificate_reference }}</dd></div>
          </dl>
        @else
          <form method="POST" action="{{ route('admin.audition-onboarding.store', ['applicationId' => $entry->application_id]) }}" class="p-4">
            @csrf
            <input type="hidden" name="revision" value="{{ $entry->revision ?? 0 }}">
            <input type="hidden" name="onboarding_page" value="{{ $onboardingRecords->currentPage() }}">
            <div class="event-form-section">
              <p class="mb-3 text-sm text-slate-600">Accepted {{ format_date($entry->decision_date, 'M j, Y') }}. Enter the references from the completed OCA records.</p>
              <div class="event-form-grid">
                <label><span>FO-OCA-02 evaluation reference</span><input name="evaluation_reference" maxlength="150" class="modern-input" value="{{ $hasError ? old('evaluation_reference', $entry->evaluation_reference) : $entry->evaluation_reference }}"></label>
                <label><span>Orientation completed</span><input type="date" name="orientation_date" min="{{ $entry->decision_date }}" max="{{ now()->toDateString() }}" class="modern-input" value="{{ $hasError ? old('orientation_date', $entry->orientation_date) : $entry->orientation_date }}"></label>
                <label><span>FO-OCA-03 performer profile reference</span><input name="performer_profile_reference" maxlength="150" class="modern-input" value="{{ $hasError ? old('performer_profile_reference', $entry->performer_profile_reference) : $entry->performer_profile_reference }}"></label>
                <label><span>CE-OCA-01 certificate reference</span><input name="certificate_reference" maxlength="150" class="modern-input" value="{{ $hasError ? old('certificate_reference', $entry->certificate_reference) : $entry->certificate_reference }}"></label>
                <label><span>Certificate issued on</span><input type="date" name="certificate_issued_on" min="{{ $entry->decision_date }}" max="{{ now()->toDateString() }}" class="modern-input" value="{{ $hasError ? old('certificate_issued_on', $entry->certificate_issued_on) : $entry->certificate_issued_on }}"></label>
              </div>
            </div>
            <p class="mt-3 text-sm text-slate-600">Confirm membership once all five fields are complete. Confirmation locks this onboarding record.</p>
            <div class="mt-3 flex flex-wrap gap-2">
              <button type="submit" name="action" value="save" class="event-secondary-btn">Save progress</button>
              <button type="submit" name="action" value="confirm" class="events-primary-btn">Confirm membership</button>
            </div>
          </form>
        @endif
      </details>
    @empty
      <p class="text-sm text-slate-600">Accepted applicants appear here after OCA releases a decision with an official reference.</p>
    @endforelse
  </div>

  @if ($onboardingRecords->hasPages())
    <nav class="mt-4 flex flex-wrap gap-2" aria-label="RPAG onboarding pages">
      @if ($onboardingRecords->previousPageUrl())
        <a class="event-secondary-btn" href="{{ $onboardingRecords->previousPageUrl() }}">Previous</a>
      @endif
      @if ($onboardingRecords->nextPageUrl())
        <a class="event-secondary-btn" href="{{ $onboardingRecords->nextPageUrl() }}">Next</a>
      @endif
    </nav>
  @endif
</section>
