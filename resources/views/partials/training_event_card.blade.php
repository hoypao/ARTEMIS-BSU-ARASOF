@php
  $done = in_array($eventCard['status'], ['Completed', 'Cancelled'], true);
  $overdue = !$done && $eventCard['rawDate'] < today()->toDateString();
@endphp
<article class="ar-panel ar-box ar-training-event">
  <header class="ar-head">
    <small>Training · Group only</small>
    <span class="ar-pill {{ $done ? 'neutral' : ($overdue ? 'wait' : 'good') }}">{{ $overdue ? 'Needs closeout' : $eventCard['status'] }}</span>
  </header>
  <div><h3>{{ $eventCard['title'] }}</h3><p>{{ $eventCard['audience'] }}</p></div>
  <div class="ar-schedule">
    <p><i data-lucide="calendar-days"></i> {{ format_date($eventCard['rawDate']) }} · {{ format_date($eventCard['start'], 'g:i A') }} – {{ format_date($eventCard['end'], 'g:i A') }}</p>
    <p><i data-lucide="map-pin"></i> {{ $eventCard['location'] }}</p>
  </div>
  <div class="ar-stats">
    <div><span>Roster</span><strong>{{ $eventCard['members'] }}</strong></div>
    <div><span>Attended</span><strong>{{ $eventCard['attended'] }}</strong></div>
    <div><span>{{ $done ? 'Absent' : 'Checked in' }}</span><strong>{{ $done ? $eventCard['absent'] : $eventCard['checkedIn'] }}</strong></div>
  </div>
  <div class="ar-actions">
    <a class="ar-btn" href="{{ \App\Services\TrainingAttendance::url($eventCard['trainingId']) }}"><i data-lucide="scan-line"></i>Manage roster</a>
    <a class="ar-btn soft" href="{{ \App\Services\TrainingAttendance::reportUrl($eventCard['trainingId']) }}">View report</a>
  </div>
</article>
