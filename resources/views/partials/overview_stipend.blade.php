@php
  $isEstimate = $budget['rate'] === null && isset($budget['manualEstimate']);
  $usage = $isEstimate ? $budget['manualEstimate']['rate'] : $budget['rate'];
@endphp
<button type="button" class="overview-stipend" data-section-link="kpi">
  <i data-lucide="wallet-cards" aria-hidden="true"></i>
  <span><b>Stipend utilization · {{ $budget['year'] }}</b>
    <small>{{ $isEstimate ? 'Manual estimate · Approved allocation pending' : ($usage === null ? 'Approved allocation pending' : 'Approved campus budget') }}</small>
  </span>
  <strong>{{ $usage === null ? 'Not set' : number_format($usage, 2).'%' }}</strong>
  <span class="overview-stipend-link">QEO KPI <i data-lucide="arrow-up-right" aria-hidden="true"></i></span>
</button>
