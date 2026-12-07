@php
    $applicationTotal = count($memberApplications);
    $submissionMonths = [];
    foreach ($memberApplications as $application) {
        $month = format_date($application['submitted_at'], 'Y-m');
        if ($month !== '') {
            $submissionMonths[$month] = format_date($application['submitted_at'], 'F Y');
        }
    }
    krsort($submissionMonths);
    $statusColors = ['Approved' => '#358267', 'Pending' => '#bd8734', 'Under Review' => '#537fa3',
        'Evaluation' => '#86658b', 'Incomplete' => '#b66946', 'Rejected' => '#b54353'];
    $segments = [];
    $runningCount = 0;
    foreach (array_filter($memberStatusCounts) as $status => $count) {
        $start = 100 * $runningCount / $applicationTotal;
        $runningCount += $count;
        $segments[] = sprintf('%s %.4F%% %.4F%%', $statusColors[$status] ?? '#687483', $start, 100 * $runningCount / $applicationTotal);
    }
@endphp
<section class="application-insights" aria-labelledby="applicationInsightsTitle">
  <header class="insights-toolbar">
    <h2 id="applicationInsightsTitle"><i aria-hidden="true" data-lucide="chart-no-axes-combined"></i>Application analytics</h2>
    @if ($submissionMonths)
      <label class="insights-period">
        <i aria-hidden="true" data-lucide="calendar-days"></i>
        <select id="analyticsMonth" aria-label="Filter analytics by submission month">
          <option value="">All months</option>
          @foreach ($submissionMonths as $month => $label)<option value="{{ $month }}">{{ $label }}</option>@endforeach
        </select>
      </label>
    @endif
  </header>
  @if (!$applicationTotal)
    <p class="analytics-empty">No member applications yet.</p>
  @else
<div class="trainer-chart-grid grid grid-cols-1 sm:grid-cols-2">
  @foreach (['status' => $memberStatusCounts, 'type' => $memberTypeCounts] as $dimension => $counts)
    <section class="analytics-card">
      <header>
        <h3>By {{ $dimension }}</h3>
          <button type="button" class="analytics-expand" data-dialog-open aria-controls="trainerAnalytics" aria-haspopup="dialog"
            data-analytics-group="{{ $dimension }}" aria-label="View applications by {{ $dimension }}" title="View applications by {{ $dimension }}"><i data-lucide="expand"></i></button>
      </header>
      @if ($dimension === 'status')
        <div class="analytics-distribution">
          <button type="button" class="analytics-ring" style="--segments: conic-gradient({{ implode(', ', $segments) }})"
            data-dialog-open data-analytics-group="status" aria-controls="trainerAnalytics" aria-haspopup="dialog" aria-label="View all {{ $applicationTotal }} member applications">
            <span><strong>{{ $applicationTotal }}</strong><small>Total</small></span>
          </button>
          <div class="analytics-legend">
            @foreach (array_filter($counts) as $label => $count)
              <button type="button" data-dialog-open data-analytics-group="status" data-analytics-value="{{ $label }}" aria-haspopup="dialog" aria-controls="trainerAnalytics">
                <i style="--status-color: {{ $statusColors[$label] ?? '#687483' }}" aria-hidden="true"></i><span>{{ $label }}</span><b>{{ $count }}</b>
              </button>
            @endforeach
          </div>
        </div>
      @else
        <div class="analytics-bars">
          @foreach ($counts as $label => $count)
            <button type="button" data-dialog-open data-analytics-group="type" data-analytics-value="{{ $label }}" aria-haspopup="dialog" aria-controls="trainerAnalytics">
              <span>{{ $label }}</span><span><b>{{ $count }}</b> <small>({{ round(100 * $count / $applicationTotal) }}%)</small></span>
              <i aria-hidden="true"><i style="width: {{ 100 * $count / $applicationTotal }}%"></i></i>
            </button>
          @endforeach
        </div>
      @endif
    </section>
  @endforeach
</div>
  @endif
</section>
@if ($applicationTotal)
  @push('trainerDialogs')
    <dialog id="trainerAnalytics" class="trainer-dialog reference-dialog" aria-labelledby="trainerAnalyticsTitle">
      <header class="dialog-heading"><div><h2 id="trainerAnalyticsTitle">Member applications</h2><p data-breakdown-period>All months</p></div>
        <button type="button" data-dialog-close aria-label="Close analytics"><i data-lucide="x"></i></button></header>
      <div class="analytics-breakdown">
        <div class="analytics-filter">
          @foreach (['status' => $memberStatusCounts, 'type' => $memberTypeCounts] as $dimension => $counts)
            <label data-breakdown-filter="{{ $dimension }}" hidden>Filter by {{ $dimension }}
              <select><option value="">All {{ $dimension === 'status' ? 'statuses' : 'types' }}</option>
                @foreach ($counts as $label => $count)<option value="{{ $label }}">{{ $label }} ({{ $count }})</option>@endforeach
              </select></label>
          @endforeach
          <span data-breakdown-count role="status"></span>
        </div>
        <ul>
          @foreach ($memberApplications as $app)
            <li data-status="{{ $app['status'] }}" data-type="{{ $app['type_name'] }}" data-month="{{ format_date($app['submitted_at'], 'Y-m') }}">
              <div><strong>{{ $app['first_name'] }} {{ $app['last_name'] }}</strong>
                <small>{{ $app['application_code'] }} · {{ $app['type_name'] }}</small>
                @if ($app['submitted_at'])<small>Submitted {{ format_date($app['submitted_at'], 'M j, Y') }}</small>@endif</div>
              <span>{{ $app['status'] }}</span>
            </li>
          @endforeach
        </ul>
        <p data-breakdown-empty hidden>No member applications match this filter.</p>
      </div>
    </dialog>
  @endpush
@endif
