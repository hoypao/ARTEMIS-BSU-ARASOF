@php
  $hasError = (int) session('onboarding_application') === (int) $entry->application_id;
  $fields = [
      ['evaluation_reference', 'Evaluation form reference', 'FO-OCA-02 control or file number.'],
      ['orientation_date', 'Orientation date', 'Date the student completed orientation.'],
      ['performer_profile_reference', 'Performer profile reference', 'FO-OCA-03 control or file number.'],
      ['certificate_reference', 'Membership certificate reference', 'CE-OCA-01 certificate or control number.'],
      ['certificate_issued_on', 'Certificate issue date', 'Date OCA issued the membership certificate.'],
  ];
  $dateFields = ['orientation_date', 'certificate_issued_on'];
@endphp
<header class="rpag-add-dialog-header" data-onboarding-record>
  <div class="rpag-add-dialog-title">
    <span class="rpag-add-dialog-icon"><i data-lucide="clipboard-check" aria-hidden="true"></i></span>
    <div>
      <h3 id="rpagOnboardingDialogTitle">RPAG onboarding</h3>
      <p>{{ $entry->first_name }} {{ $entry->last_name }} &middot; {{ $entry->rpag_group }}</p>
    </div>
  </div>
  <button type="button" class="rpag-add-close" data-rpag-onboarding-close aria-label="Close RPAG onboarding"><i data-lucide="x" aria-hidden="true"></i></button>
</header>

@if ($entry->confirmed_at)
  <div class="rpag-add-dialog-body">
    <p class="rpag-onboarding-context"><strong>Membership confirmed</strong><span>{{ $entry->application_code }} &middot; {{ format_date($entry->confirmed_at, 'M j, Y') }}</span></p>
    <dl class="rpag-onboarding-record">
      @foreach ($fields as [$name, $label])
        <div>
          <dt>{{ $label }}</dt>
          <dd>{{ in_array($name, $dateFields, true) ? format_date($entry->$name, 'M j, Y') : ($entry->$name ?: 'Not recorded') }}</dd>
        </div>
      @endforeach
    </dl>
  </div>
  <footer class="rpag-add-dialog-footer">
    <button type="button" class="rpag-add-secondary" data-rpag-onboarding-close>Close</button>
  </footer>
@else
  <form method="POST" action="{{ route('admin.rpag-members.onboarding.store', ['applicationId' => $entry->application_id]) }}" data-rpag-onboarding-form data-accepted-on="{{ $entry->decision_date }}">
    @csrf
    <input type="hidden" name="revision" value="{{ $entry->revision ?? 0 }}">
    <div class="rpag-add-dialog-body">
      <p class="rpag-onboarding-context"><strong>Accepted {{ format_date($entry->decision_date, 'M j, Y') }}</strong><span>{{ $entry->application_code }}</span></p>
      @if (session('onboarding_success'))
        <p class="rpag-add-feedback" data-state="success" role="status">{{ session('onboarding_success') }}</p>
      @endif
      @if ($hasError && ($errors->onboarding->has('application') || $errors->onboarding->has('action') || $errors->onboarding->has('revision')))
        <p class="rpag-add-feedback" role="alert">{{ $errors->onboarding->first() }}</p>
      @endif
      @if (\App\Services\AuditionOnboarding::membershipConflicts($entry, $entry->rpag_group, $entry->certificate_reference))
        <p class="rpag-add-feedback" role="status">Review the group or certificate already on this student’s RPAG profile before confirming.</p>
      @endif
      <div class="rpag-form-grid">
        @foreach ($fields as [$name, $label, $help])
          @php
            $date = in_array($name, $dateFields, true);
            $value = $hasError ? old($name, $entry->$name) : $entry->$name;
            $fieldError = $hasError ? $errors->onboarding->first($name) : '';
            $minimum = $name === 'certificate_issued_on' ? ($entry->orientation_date ?: $entry->decision_date) : $entry->decision_date;
          @endphp
          <div @class(['rpag-onboarding-field', 'rpag-form-wide' => $name === 'evaluation_reference'])>
            <label for="rpag-onboarding-field-{{ $name }}">{{ $label }}</label>
            <input id="rpag-onboarding-field-{{ $name }}" name="{{ $name }}" value="{{ is_string($value) ? $value : '' }}" required aria-describedby="rpag-onboarding-help-{{ $name }}"
              @if ($date) type="date" min="{{ $minimum }}" max="{{ now()->toDateString() }}" @else maxlength="150" @endif
              @if ($fieldError) aria-invalid="true" @endif>
            <small id="rpag-onboarding-help-{{ $name }}" class="{{ $fieldError ? 'rpag-onboarding-field-error' : 'rpag-onboarding-field-help' }}">{{ $fieldError ?: $help }}</small>
          </div>
        @endforeach
      </div>
      <p class="rpag-onboarding-guidance"><strong data-onboarding-progress aria-live="polite"></strong> Save progress as records come in. Complete all five fields to confirm membership.</p>
    </div>
    <footer class="rpag-add-dialog-footer">
      <button type="button" class="rpag-add-secondary" data-rpag-onboarding-close>Close</button>
      <button type="submit" name="action" value="save" formnovalidate class="rpag-add-secondary">Save progress</button>
      <button type="submit" name="action" value="confirm" class="rpag-add-primary"><i data-lucide="user-check" aria-hidden="true"></i>Confirm membership</button>
    </footer>
  </form>
@endif
