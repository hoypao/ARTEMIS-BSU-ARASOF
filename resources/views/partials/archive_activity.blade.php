@foreach ([
    'training' => ['scan-line', 'Training attendance'],
    'evaluations' => ['clipboard-check', 'Trainer evaluations'],
    'assessments' => ['scan-eye', 'Video assessments'],
    'payments' => ['wallet', 'Stipend history'],
    'actions' => ['history', 'Archive & restore log'],
] as $key => [$icon, $heading])
  <details @if ($key === 'training' && $archiveStudent->demo_archive_id && $archiveRecords[$key]->isNotEmpty()) open @endif>
    <summary><i data-lucide="{{ $icon }}"></i><span>{{ $heading }}</span><span class="student-archive-pill">{{ $archiveRecords[$key]->count() }}</span><i data-lucide="chevron-down"></i></summary>
    <ul class="student-archive-history-list">
      @forelse ($archiveRecords[$key] as $item)
        <li>
          @if ($key === 'training')
            <div class="student-archive-history-item"><strong>{{ $item->title }}</strong><span class="student-archive-pill">{{ $item->label }}</span></div>
            <p>{{ format_date($item->session_date) }} · {{ $item->times }} · {{ $item->attendance_verified_at ? $item->minutes.' min verified' : 'No verified hours' }}{{ $item->qr_verified_at ? ' · No stipend credit' : '' }}</p>
            <a class="student-archive-file" href="{{ \App\Services\TrainingAttendance::url($item->session_id) }}">View session and evidence</a>
          @elseif ($key === 'evaluations')
            <div class="student-archive-history-item"><strong>{{ $item->application_code }} · Video {{ $item->video_revision }}</strong><span class="student-archive-pill">{{ $item->decision }}</span></div>
            <p>{{ format_date($item->rated_at) }} · {{ $item->score === null ? 'No numeric score' : $item->score.'/100' }}</p>
          @elseif ($key === 'assessments')
            <div class="student-archive-history-item"><strong>{{ $item->application_code }}</strong><span class="student-archive-pill">{{ $item->total === null ? 'No complete score' : $item->total.'/100' }}</span></div>
            <p>AI assessment · {{ format_date($item->analyzed_at) }}</p>
          @elseif ($key === 'payments')
            <div class="student-archive-history-item"><strong>{{ $item->application_code }} · {{ $item->verified_hours }} verified hours</strong><span class="student-archive-pill">{{ $item->status }}</span></div>
            @if ($item->status === 'Released' && $item->payment_date && trim((string) $item->payment_reference))
              <p>₱{{ number_format($item->computed_amount, 2) }} released · {{ format_date($item->payment_date) }} · {{ $item->payment_reference }}</p>
            @else
              <p>No documented payment</p>
            @endif
          @else
            <strong>{{ $item->action === 'archive' ? 'Archived' : 'Restored' }}</strong> · {{ $item->first_name }} {{ $item->last_name }} · {{ format_date($item->recorded_at, 'M j, Y · g:i A') }}
          @endif
        </li>
      @empty
        <li class="student-archive-muted">{{ $key === 'actions' ? 'New archive and restore actions will appear here.' : 'No records on file.' }}</li>
      @endforelse
    </ul>
  </details>
@endforeach
