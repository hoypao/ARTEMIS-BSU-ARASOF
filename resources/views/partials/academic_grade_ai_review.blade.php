@php
    $review = json_decode($report['grade_ai_findings'] ?? '', true) ?: [];
    $duplicate = !empty($review['crossAccountMatch']);
    $observations = $review['observations'] ?? [];
    $checks = $gradeImport['checks'] ?? [];
    $hasFlag = $duplicate || $checks || in_array('review', array_column($observations, 'level'), true);
    $statusLabel = match (true) {
        $hasFlag => 'Follow-up needed',
        $report['grade_ai_status'] === 'pending' => 'Pending',
        $report['grade_ai_status'] === 'ready' => 'Feedback ready',
        default => 'Manual review needed',
    };
@endphp
<details class="academic-grade-ai" @if ($hasFlag) open @endif>
  <summary>AI feedback <span @class(['is-flagged' => $hasFlag])>{{ $statusLabel }}</span></summary>
  @if (!empty($report['grade_document_check']))
    <small>Upload check · {{ $report['grade_document_check'] }}</small>
  @endif
  @if (!empty($gradeImport['visionImported']))
    <p>Course rows were read with local AI and checked against printed totals.</p>
  @endif
  @foreach ($checks as $check)
    <p>{{ $check }}</p>
  @endforeach
  @if ($report['grade_ai_status'] === 'pending')
    <p>Screening is in progress. Reload this page to see the result.</p>
  @else
    @if ($duplicate)<p><strong>The same file appears under another student account.</strong></p>@endif
    @if (!empty($review['reason']))<p>{{ $review['reason'] }}</p>@endif
    @if ($observations)
      <ul>
        @foreach ($observations as $observation)
          <li>
            <strong>{{ $observation['level'] === 'review' ? 'Check' : 'Observed' }}</strong>
            <div>{{ $observation['message'] }}</div>
            <q>{{ $observation['excerpt'] }}</q>
          </li>
        @endforeach
      </ul>
    @endif
    <p>Confirm the grades against the portal or Registrar before verifying.</p>
  @endif
</details>
