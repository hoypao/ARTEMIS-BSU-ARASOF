<section id="myTraining" tabindex="-1" class="ar-panel ar-box" aria-labelledby="trainingHistoryTitle">
  <header class="ar-head">
    <div><small>My RPAG</small><h2 id="trainingHistoryTitle">My training attendance</h2><p>Show your personal QR to your trainer or OCA when you arrive and leave.</p></div>
    <button type="button" class="ar-btn" data-jump="studentCheckinCard"><i data-lucide="qr-code"></i> Show my QR</button>
  </header>
  @php
    $attendanceTotals = \App\Services\TrainingAttendance::summary($trainingHistory);
  @endphp
  <div class="ar-panel ar-stats attendance-totals">
    <div><span>Attended</span><strong>{{ $attendanceTotals['attended'] }}</strong></div>
    <div><span>Absent</span><strong>{{ $attendanceTotals['absent'] }}</strong></div>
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
  @forelse ($trainingHistory as $entry)
    <div class="ar-line"><div><strong>{{ $entry->title }}</strong>
      <p>{{ format_date($entry->session_date) }} · {{ format_date($entry->starts_at, 'g:i A') }} – {{ format_date($entry->ends_at, 'g:i A') }} · {{ $entry->venue }}</p>
      @if ($entry->arrival || $entry->departure)<p>{{ $entry->corrected_at ? 'Certified sheet' : 'QR' }} · {{ $entry->times }}</p>@endif
      @if ($entry->label === 'Cancelled')<p>This session does not count toward attendance or training hours.</p>@endif
      @if ($entry->tone === 'wait')<p>Ask your trainer to review the certified sheet. Hours stay pending until OCA verification.</p>@endif
    </div>
    <div><span class="ar-pill {{ $entry->tone }}">{{ $entry->label }}</span>
      @if ($entry->label === 'Attended')<p>{{ \App\Services\TrainingAttendance::duration($entry->minutes) }} · {{ $entry->attendance_verified_at ? 'OCA verified' : 'Pending verification' }}</p>@endif
      @if ($entry->qr_verified_at)<p>Attendance only · No stipend credit</p>@endif
    </div></div>
  @empty
    <p class="ar-note">No training sessions on your roster yet. Your trainer or OCA adds your group when scheduling training.</p>
  @endforelse
  <div class="ar-line"><p>Only verified time from qualifying activities can be considered for a stipend.</p>
    <button type="button" class="ar-benefit-link" data-tab-link="support" data-jump="myEligibility">Check my eligibility <i data-lucide="arrow-right"></i></button>
  </div>
</section>
