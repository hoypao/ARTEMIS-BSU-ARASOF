<section class="ar-panel ar-box" aria-labelledby="trainingReportTitle">
  <header class="ar-head">
    <div class="ar-check">
      <span class="ar-icon"><i data-lucide="clipboard-list"></i></span>
      <div><small>RPAG records</small><h2 id="trainingReportTitle">Training attendance</h2>
        <p>Review time stamps and verified hours. Create training events and scan member QR codes in Events.</p>
      </div>
    </div>
    <a class="ar-btn soft" href="{{ \App\Services\TrainingAttendance::url() }}"><i data-lucide="calendar-days"></i> Open events</a>
  </header>
  @if ($sessions->isNotEmpty())
    <label>Training event
      <select data-session-select>
        @unless ($training)<option value="">Select a training event</option>@endunless
        @foreach ($sessions as $item)
          <option value="{{ \App\Services\TrainingAttendance::reportUrl($item->id) }}" @selected($training?->id === $item->id)>{{ format_date($item->session_date) }} · {{ format_date($item->starts_at, 'g:i A') }} · {{ $item->title }} · {{ $item->troupe_name }} · {{ !empty($item->cancelled_at) ? 'Cancelled' : ($item->closed_at ? 'Closed' : 'Open') }}</option>
        @endforeach
      </select>
    </label>
  @else
    <p class="ar-note">No training events yet. Choose Training when creating an event to build the attendance list.</p>
  @endif
</section>
@if ($training)
  @php
    $attendanceTotals = \App\Services\TrainingAttendance::summary($roster);
  @endphp
  <div class="ar-panel ar-stats attendance-totals">
    <div><span>On roster</span><strong>{{ $roster->count() }}</strong></div>
    <div><span>Attended</span><strong>{{ $attendanceTotals['attended'] }}</strong></div>
    <div><span>Absent</span><strong>{{ $training->closed_at && empty($training->cancelled_at) ? $attendanceTotals['absent'] : '—' }}</strong></div>
    <div><span>Excused</span><strong>{{ $attendanceTotals['excused'] }}</strong></div>
    <div><span>Needs review</span><strong>{{ $attendanceTotals['incomplete'] }}</strong></div>
    @if ($attendanceTotals['pending'])
      <div><span>In progress</span><strong>{{ $attendanceTotals['pending'] }}</strong></div>
    @endif
    <div><span>Verified time</span><strong>{{ \App\Services\TrainingAttendance::duration($attendanceTotals['minutes']) }}</strong></div>
  </div>
  @if ($attendanceTotals['incomplete'])
    <p class="ar-note">Missing scans and disputed or incomplete times need review. They do not count as absences.</p>
  @endif
  <section class="ar-panel ar-box" data-attendance-report aria-labelledby="attendanceReportHeading">
    <header class="ar-head">
      <div>
        <small>{{ $training->troupe_name }}</small><h3 id="attendanceReportHeading">{{ $training->title }}</h3>
        <p>{{ format_date($training->session_date) }} · {{ format_date($training->starts_at, 'g:i A') }} – {{ format_date($training->ends_at, 'g:i A') }} · {{ $training->venue }}</p>
        @if (!empty($training->cancelled_at))<p>Cancelled · Excluded from attendance and hours.</p>
        @elseif (!$training->closed_at)<p>Absences appear when the session is closed.</p>@endif
      </div>
      <a class="ar-btn" href="{{ \App\Services\TrainingAttendance::url($training->id) }}"><i data-lucide="users"></i> Manage roster</a>
    </header>
    <div class="ar-fields">
      <label>Find a member<input type="search" data-report-search placeholder="Name or SR code"></label>
      <label>Attendance status
        <select data-report-filter>
          <option value="">All members</option>
          @foreach ($roster->pluck('label')->unique()->sort() as $status)
            <option>{{ $status }}</option>
          @endforeach
        </select>
      </label>
    </div>
    <div class="ar-report-scroll" tabindex="0" role="region" aria-label="Training time records">
      <table class="ar-report-table">
        <thead><tr><th>Student</th><th>Time in</th><th>Time out</th><th>Status</th><th>Verified time</th></tr></thead>
        <tbody>
          @foreach ($roster as $entry)
            <tr data-report-status="{{ $entry->label }}">
              <th scope="row">{{ $entry->first_name }} {{ $entry->last_name }}<p>{{ $entry->id_number }}</p></th>
              <td data-column="Time in">{{ $entry->arrival ? format_date($entry->arrival, 'g:i A') : '—' }}</td>
              <td data-column="Time out">{{ $entry->departure ? format_date($entry->departure, 'g:i A') : '—' }}</td>
              <td data-column="Status"><span class="ar-pill {{ $entry->tone }}">{{ $entry->label }}</span></td>
              <td data-column="Verified time">{{ $entry->attendance_verified_at ? \App\Services\TrainingAttendance::duration($entry->minutes) : '—' }}
                @if ($entry->qr_verified_at)<p>OCA verified · No stipend credit</p>@endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <p data-report-count role="status">{{ $roster->count() }} of {{ $roster->count() }} members</p>
  </section>
@endif
