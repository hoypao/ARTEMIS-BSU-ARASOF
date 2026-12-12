<section class="academic-panel excuse-review-panel">
  <header class="academic-panel-head">
    <div><span>Student requests</span><h3>Class excuse review</h3><p>OCA approves the letter. The adviser can acknowledge receipt.</p></div>
    <span class="academic-count">{{ count($excuseLetterRequests) }} {{ Str::plural('request', count($excuseLetterRequests)) }}</span>
  </header>
  <div class="excuse-review-grid">
    @forelse ($excuseLetterRequests as $request)
      <article>
        <div class="finance-row-head">
          <span><i data-lucide="file-signature"></i></span>
          <div><strong>{{ $request['student_name'] }}</strong><p>{{ $request['request_code'] }} &middot; {{ $request['id_number'] }}</p></div>
          <b>{{ $request['status'] }}</b>
        </div>
        <h4>{{ $request['event_title'] }}</h4>
        <p>{{ format_date($request['event_date'], 'M j, Y') }} &middot; {{ $request['class_details'] }}</p>
        @if ($request['student_note'])<small>{{ $request['student_note'] }}</small>@endif
        @if (in_array($request['status'], ['Submitted', 'OCA Review', 'Returned'], true))
          <form method="POST" action="{{ route('admin.academic.excuse-review') }}" class="excuse-review-form">
            @csrf
            <input type="hidden" name="request_id" value="{{ $request['request_id'] }}">
            <select name="decision" aria-label="OCA action" required>
              <option value="">Next action...</option>
              @if ($request['status'] === 'OCA Review')
                <option>Approved</option>
              @else
                <option>OCA Review</option>
              @endif
              @if ($request['status'] !== 'Returned')
                <option>Returned</option>
                <option>Rejected</option>
              @endif
            </select>
            @if ($request['status'] === 'OCA Review')
              <label>OCA decision reference<input name="communication_reference"></label>
              <label>Catch-up plan<textarea name="catchup_plan" rows="2"></textarea></label>
            @endif
            <label>OCA note or reason<textarea name="oca_note" rows="2"></textarea></label>
            <button type="submit"><i data-lucide="arrow-right"></i> Record OCA action</button>
          </form>
        @elseif ($request['status'] === 'Approved')
          <a class="finance-file-link" href="{{ route('academic.excuse.show', ['requestId' => $request['request_id']]) }}" target="_blank" rel="noopener"><i data-lucide="printer"></i> Open official letter</a>
          @if ($request['adviser_decision'] && $request['adviser_decided_at'])
            <p>Historical adviser review: {{ $request['adviser_decision'] }} &middot; {{ $request['adviser_decided_at'] }}</p>
            @if ($request['adviser_note'])<p>{{ $request['adviser_note'] }}</p>@endif
          @endif
          @if ($request['acknowledged_at'])
            <p>Received by {{ $request['adviser_email'] }} &middot; {{ $request['acknowledged_at'] }}</p>
          @else
            @if ($request['forwarded_at'])<p>Sent to {{ $request['adviser_email'] }} &middot; {{ $request['forwarded_at'] }}</p>@endif
            <form class="excuse-review-form" method="POST" action="{{ route('admin.academic.excuse-forward') }}">
              @csrf
              <input type="hidden" name="request_id" value="{{ $request['request_id'] }}">
              <label>Receiving adviser email<input type="email" name="adviser_email" value="{{ $request['adviser_email'] }}" required></label>
              <button>Send for acknowledgement</button>
            </form>
          @endif
        @endif
      </article>
    @empty
      <div class="academic-empty"><i data-lucide="file-check-2"></i><strong>No excuse requests</strong></div>
    @endforelse
  </div>
</section>
