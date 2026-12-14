@php
  $cancelled = !empty($training->cancelled_at);
  $closed = $training?->closed_at;
  $canScan = $training && !$cancelled && !$closed && $training->session_date === today()->toDateString();
@endphp
<section class="ar-panel ar-box" aria-labelledby="trainingHeading">
  <header class="ar-head">
    <div class="ar-check">
      <span class="ar-icon"><i data-lucide="scan-line"></i></span>
      <div><small>Events · Training</small>
        <h2 id="trainingHeading">Manage roster</h2>
        <p>{{ $cancelled ? 'Cancelled. The original roster and scans are retained without absences or credit.' : ($training ? ($closed ? 'Check attendance and resolve missing scans before verifying hours.' : 'Scan each member’s personal QR at time in and time out. Close the training to mark absences.') : 'Training unavailable or outside your assigned groups.') }}</p>
      </div>
    </div>
    <div class="ar-actions">
      <a class="ar-btn soft" href="{{ \App\Services\TrainingAttendance::url() }}"><i data-lucide="arrow-left"></i> All events</a>
      @if ($training)
        <a class="ar-btn" href="{{ \App\Services\TrainingAttendance::reportUrl($training->id) }}">View report <i data-lucide="arrow-right"></i></a>
      @endif
    </div>
  </header>
  @if (session('training_success'))<div class="ar-note good" role="status">{{ session('training_success') }}</div>@endif
</section>
@if ($training)
  @php($updateUrl = route('training.update', $training->id))
  <div class="ar-panel ar-stats ar-totals">
    <div><span>On the roster</span><strong>{{ $roster->count() }}</strong></div>
    <div><span>Attended</span><strong data-present>{{ $roster->where('label', 'Attended')->count() }}</strong></div>
    <div><span>Absent</span><strong>{{ $closed ? $roster->where('label', 'Absent')->count() : '—' }}</strong></div>
    <div><span>Excused</span><strong>{{ $roster->where('label', 'Excused')->count() }}</strong></div>
    <div><span>Check records</span><strong data-review>{{ $roster->where('tone', 'wait')->count() }}</strong></div>
  </div>
  <div class="ar-panel ar-columns ar-roster-layout">
    <section class="ar-box" aria-label="Current session">
      <header class="ar-head">
        <div><small>Session #{{ $training->id }} · {{ $training->troupe_name }}</small><h3>{{ $training->title }}</h3>
          <p>{{ format_date($training->session_date) }} · {{ format_date($training->starts_at, 'g:i A') }} – {{ format_date($training->ends_at, 'g:i A') }} · {{ $training->venue }}</p>
          <p>{{ $training->break_minutes }} min break · Only time within the schedule counts.</p>
        </div>
        <span class="ar-pill {{ $cancelled || $closed ? 'neutral' : 'good' }}">{{ $cancelled ? 'Cancelled' : ($closed ? 'Closed' : 'Open') }}</span>
      </header>
      <label>Find a member<input type="search" data-roster-search placeholder="Student name or SR code"></label>
      <div class="ar-stack">
        @foreach ($roster as $entry)
          <article class="ar-person" data-person="{{ $entry->id }}" data-index="{{ $entry->first_name }} {{ $entry->last_name }} {{ $entry->id_number }}">
            <div class="ar-line">
              <div><strong>{{ $entry->first_name }} {{ $entry->last_name }}</strong>
                <p>{{ $entry->id_number }} · <span data-times>{{ $entry->arrival || $entry->departure ? $entry->times : 'No scans' }}</span></p>
                @if ($entry->corrected_at)<p>Sheet correction · Original scans {{ $entry->scan_in ? format_date($entry->scan_in, 'g:i A') : '—' }} – {{ $entry->scan_out ? format_date($entry->scan_out, 'g:i A') : '—' }}</p>@endif
                @if ($entry->reason)<p>{{ $entry->reason }}</p>@endif
                @if ($entry->returned_at)<p>OCA · {{ $entry->review_note }}</p>@endif
              </div>
              <div>
                <span data-label class="ar-pill {{ $entry->tone }}">{{ $entry->label }}</span>
                <p data-duration>{{ $entry->minutes ? \App\Services\TrainingAttendance::duration($entry->minutes) : '' }}</p>
                @if ($entry->attendance_verified_at)<span class="ar-pill good">OCA verified</span>@endif
                @if ($entry->qr_verified_at)<p>Attendance only · No stipend credit</p>@endif
              </div>
            </div>
            @if ($entry->graduation_archived_at)
              <p>Archived graduate · History retained</p>
            @elseif (!$cancelled && !$entry->attendance_verified_at && !$entry->excused_at)
              @if (!$entry->arrival && !$entry->departure)
                <details class="ar-disclosure" data-excuse>
                  <summary>Mark excused</summary>
                  <form class="ar-stack" method="post" action="{{ $updateUrl }}">
                    @csrf
                    <input type="hidden" name="entry" value="{{ $entry->id }}">
                    <label>Approved excuse or reference<input name="reason" maxlength="300" required></label>
                    <button class="ar-btn soft" name="action" value="excuse">Record excused absence</button>
                  </form>
                </details>
              @endif
              @if ($closed && $training->sheet_path && (!$entry->corrected_at || $entry->returned_at))
                <details class="ar-disclosure">
                  <summary>Correct time from certified sheet</summary>
                  <form class="ar-stack" method="post" action="{{ $updateUrl }}">
                    @csrf
                    <input type="hidden" name="entry" value="{{ $entry->id }}">
                    <div class="ar-fields">
                      <label>Time in<input name="corrected_in" type="time" required value="{{ substr((string) $entry->arrival, 0, 5) }}"></label>
                      <label>Time out<input name="corrected_out" type="time" required value="{{ substr((string) $entry->departure, 0, 5) }}"></label>
                    </div>
                    <label>Reason for correction<input name="reason" required maxlength="300"></label>
                    <button class="ar-btn soft" name="action" value="correct">Submit for OCA review</button>
                  </form>
                </details>
              @endif
              @if ($isOca && $closed && $entry->minutes > 0 && !$entry->returned_at)
                @if (\App\Services\TrainingAttendance::canVerifyQrOnly($entry, $training))
                  <form class="ar-stack" method="post" action="{{ $updateUrl }}">
                    @csrf
                    <input type="hidden" name="entry" value="{{ $entry->id }}">
                    <p>Both QR scans are complete. This finalizes attendance without stipend credit.</p>
                    <button class="ar-btn" name="action" value="verify_qr"><i data-lucide="badge-check"></i> Verify {{ $entry->minutes }} min · Attendance only</button>
                  </form>
                @elseif ($training->certified_at || $training->sheet_path)
                  <form method="post" action="{{ $updateUrl }}">
                    @csrf
                    <input type="hidden" name="entry" value="{{ $entry->id }}">
                    <button class="ar-btn" name="action" value="verify"><i data-lucide="badge-check"></i> Verify {{ $entry->minutes }} min</button>
                  </form>
                @endif
                <details class="ar-disclosure">
                  <summary>Return for correction</summary>
                  <form class="ar-stack" method="post" action="{{ $updateUrl }}">
                    @csrf
                    <input type="hidden" name="entry" value="{{ $entry->id }}">
                    <label>Review note<input name="review_note" required maxlength="300"></label>
                    <button class="ar-btn soft" name="action" value="return">Return to trainer</button>
                  </form>
                </details>
              @endif
            @endif
          </article>
        @endforeach
        <p hidden data-roster-empty>No matching member in this session.</p>
      </div>
    </section>
    <aside class="ar-stack">
      @if ($cancelled)
        <section class="ar-box">
          <h3>Session cancelled</h3>
          <p>{{ format_date($training->cancelled_at, 'M j, Y Â· g:i A') }} Â· {{ $training->cancellation_reason }}</p>
        </section>
      @else
      @if (!$closed)
        <section class="ar-box">
          <div><small>Attendance</small><h3>Student QR</h3></div>
          @if ($canScan)
            <div data-scanner class="ar-stack" data-url="{{ route('training.scan', $training->id) }}">
              <div class="ar-fields">
                <button type="button" class="ar-btn" data-mode="in" aria-pressed="true">Time in</button>
                <button type="button" class="ar-btn soft" data-mode="out" aria-pressed="false">Time out</button>
              </div>
              <video playsinline muted hidden aria-label="QR camera"></video>
              <button class="ar-btn" type="button" data-camera><i data-lucide="camera"></i><span>Start scanner</span></button>
              <label>Or read a QR image<input type="file" accept="image/png,image/jpeg,image/webp" data-read-qr></label>
              <p class="ar-note" role="status" data-scan-message>Choose time in or time out first. Scanning opens 15 minutes before training.</p>
            </div>
          @else
            <p>QR scanning is available on the session date only. Use a certified sheet for missed scans after closing.</p>
          @endif
        </section>
      @endif
      <section class="ar-box">
        <div><small>Session review</small><h3>{{ $closed ? 'Attendance evidence' : 'Finalize the roster' }}</h3></div>
        @if (!$closed || (!$isOca && !$training->certified_at))
          <form class="ar-stack" method="post" action="{{ $updateUrl }}">
            @csrf
            @if (!$closed)<p>Close after the scheduled end. Members with no scans are marked absent unless excused. One scan stays under review.</p>@endif
            <label class="ar-confirm"><input type="checkbox" name="confirmed" required value="1"> {{ $isOca ? 'I reviewed this roster.' : 'I certify this attendance record.' }}</label>
            <button class="ar-btn" name="action" value="{{ $closed ? 'certify' : 'close' }}">{{ $closed ? 'Certify roster' : ($isOca ? 'Close session' : 'Certify and close') }}</button>
          </form>
        @endif
        @if ($closed)
          @if ($training->certified_at)<span class="ar-pill good">Trainer certified · {{ format_date($training->certified_at) }}</span>
          @elseif (!$training->sheet_path)<p>Stipend hours require trainer certification or a certified attendance sheet.</p>@endif
          @if ($training->sheet_path)
            <a class="ar-btn soft" href="{{ route('training.sheet', $training->id) }}"><i data-lucide="file-check-2"></i> Open certified sheet</a>
            <p>Use this sheet for time corrections. OCA verifies them before crediting hours.</p>
          @else
            <form method="post" action="{{ $updateUrl }}" class="ar-stack" enctype="multipart/form-data">
              @csrf
              <div><strong>Missed a scan?</strong><p>Attach one certified sheet for the group. Then correct each affected row.</p></div>
              <label>PDF, JPG or PNG · Up to 5 MB<input type="file" name="sheet" accept=".pdf,.jpg,.jpeg,.png" required></label>
              <button class="ar-btn soft" name="action" value="sheet"><i data-lucide="upload"></i> Attach certified sheet</button>
            </form>
          @endif
          <p class="ar-note">Only OCA-verified hours may support a separate stipend claim. Verification does not create a payment.</p>
        @endif
      </section>
      @if ($isOca && !$closed)
        <details class="ar-disclosure ar-box">
          <summary>Cancel training</summary>
          <form method="post" action="{{ $updateUrl }}" class="ar-stack">
            @csrf
            <label>Cancellation reason<input name="reason" required maxlength="300"></label>
            <label class="ar-confirm"><input type="checkbox" name="confirmed" value="1" required> Keep the roster and scans, exclude all attendance and hours, and close this session permanently.</label>
            <button class="ar-btn soft" name="action" value="cancel">Confirm cancellation</button>
          </form>
        </details>
      @endif
      @endif
    </aside>
  </div>
@endif
