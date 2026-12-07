@php
  $correctionKey = $kind . '-' . $recordId;
  $lastCorrection = $trainerCorrections->get($correctionKey);
  $returned = ($record['verification_status'] ?? $record['status']) === 'Returned';
  $retry = session('trainer_correction_record') === $correctionKey;
  $title = match ($kind) {
    'attendance' => 'Correct service attendance',
    'students' => 'Correct student attendance',
    'documents' => 'Replace trainer document',
    'claims' => 'Resubmit payment request',
  };
@endphp

@if ($lastCorrection)
  <details class="trainer-correction-history">
    <summary>Last correction</summary>
    <p>{{ format_date($lastCorrection->resubmitted_at, 'M j, Y g:i A') }}</p>
    @if ($lastCorrection->return_reason)
      <p><strong>OCA return reason</strong> {{ $lastCorrection->return_reason }}</p>
    @endif
    <p><strong>Trainer response</strong> {{ $lastCorrection->correction_note }}</p>
  </details>
@endif

@if ($returned && ($record['can_correct'] ?? true) && !($record['has_verified_stipend'] ?? false))
  <button type="button" class="review-toggle trainer-correction-trigger" data-dialog-open
    data-trainer-correction="{{ $correctionKey }}" aria-controls="trainer-correction-{{ $correctionKey }}" aria-haspopup="dialog">
    Fix &amp; resubmit
  </button>
  @push('trainerDialogs')
    <dialog id="trainer-correction-{{ $correctionKey }}" class="trainer-dialog reference-dialog trainer-correction-dialog" aria-labelledby="trainer-correction-title-{{ $correctionKey }}">
      <header class="dialog-heading">
        <div>
          <h2 id="trainer-correction-title-{{ $correctionKey }}">{{ $title }}</h2>
          <p>{{ $record['evidence_reference'] ?? $record['request_reference'] ?? $record['original_name'] }}</p>
        </div>
        <button type="button" data-dialog-close aria-label="Close correction"><i data-lucide="x" aria-hidden="true"></i></button>
      </header>
      <div class="dialog-content">
        @if ($record['review_note'])
          <div class="trainer-correction-reason"><strong>OCA return reason</strong><p>{{ $record['review_note'] }}</p></div>
        @endif
        @if ($retry && $flashError)
          <p class="trainer-correction-reason" role="alert">{{ $flashError }}</p>
        @endif
        <form method="POST" enctype="multipart/form-data" class="record-form trainer-mutation-form"
          action="{{ route('trainer.service-records.resubmit', ['kind' => $kind, 'recordId' => $recordId]) }}">
          @csrf
          <input type="hidden" name="correction_version" value="{{ $lastCorrection->id ?? 0 }}">
          @if ($kind === 'attendance')
            <label>Service date<input type="date" name="service_date" value="{{ $retry ? old('service_date', $record['service_date']) : $record['service_date'] }}" max="{{ now()->toDateString() }}" required></label>
            <label>Hours<input type="number" name="hours_rendered" value="{{ $retry ? old('hours_rendered', $record['hours_rendered']) : $record['hours_rendered'] }}" min="0.01" max="24" step="0.01" required></label>
            <label class="is-wide">Activity<input name="activity" value="{{ $retry ? old('activity', $record['activity']) : $record['activity'] }}" maxlength="180" required></label>
          @elseif ($kind === 'students')
            <label class="is-wide">Activity<input name="activity_name" value="{{ $retry ? old('activity_name', $record['activity_name']) : $record['activity_name'] }}" maxlength="180" required></label>
            <label>Activity date<input type="date" name="activity_date" value="{{ $retry ? old('activity_date', $record['activity_date']) : $record['activity_date'] }}" max="{{ now()->toDateString() }}" required></label>
            <label>Activity type
              <select name="activity_type" required>
                @foreach (['Training','Performance','Competition','OCA Service'] as $activityType)
                  <option @selected($activityType === ($retry ? old('activity_type', $record['activity_type']) : $record['activity_type']))>{{ $activityType }}</option>
                @endforeach
              </select>
            </label>
            <label>Time in<input type="time" name="time_in" value="{{ $retry ? old('time_in', substr($record['time_in'] ?? '', 0, 5)) : substr($record['time_in'] ?? '', 0, 5) }}" required></label>
            <label>Time out<input type="time" name="time_out" value="{{ $retry ? old('time_out', substr($record['time_out'] ?? '', 0, 5)) : substr($record['time_out'] ?? '', 0, 5) }}" required></label>
            <label>Break
              <select name="break_minutes" required>
                @foreach ([0,15,30,45,60] as $minutes)
                  <option value="{{ $minutes }}" @selected($minutes === (int) ($retry ? old('break_minutes', $record['break_minutes']) : $record['break_minutes']))>{{ $minutes }} min</option>
                @endforeach
              </select>
            </label>
            <label>Score <span>(optional)</span><input type="number" name="performance_score" min="0" max="100" step="0.01" value="{{ $retry ? old('performance_score', $record['performance_score']) : $record['performance_score'] }}"></label>
            <label class="is-wide">Student activity remarks <span>(optional)</span><input name="trainer_remarks" maxlength="1000" value="{{ $retry ? old('trainer_remarks', $record['trainer_remarks']) : $record['trainer_remarks'] }}"></label>
          @elseif ($kind === 'documents')
            <label class="is-wide">Academic year / season<input name="period_label" value="{{ $retry ? old('period_label', $record['period_label']) : $record['period_label'] }}" maxlength="80" required></label>
          @else
            <p class="is-wide">The request keeps its original contract, period, and reference. OCA reviews the hours and payment details again.</p>
          @endif

          @if (in_array($kind, ['students', 'documents'], true))
            @php($needsFile = $kind === 'documents' || !$record['trainer_document_id'] || $record['document_status'] === 'Returned')
            <label class="is-wide">Corrected attachment @unless ($needsFile)<span>(optional)</span>@endunless
              <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" @required($needsFile)>
              <small>PDF, JPG, or PNG, up to 10 MB.</small>
            </label>
          @endif
          <label class="is-wide">What did you correct?
            <textarea name="correction_note" maxlength="1000" rows="3" required>{{ $retry ? old('correction_note') : '' }}</textarea>
          </label>
          <button type="submit" data-loading-label="Submitting correction...">Resubmit to OCA</button>
        </form>
      </div>
    </dialog>
  @endpush
@elseif ($returned && ($record['has_verified_stipend'] ?? false))
  <p class="trainer-correction-history">This sheet supports verified attendance. Replace it from the specific returned student attendance entry.</p>
@elseif ($returned && !($record['can_correct'] ?? true))
  <p class="trainer-correction-history">This stipend record is closed or assigned to another trainer.</p>
@endif
