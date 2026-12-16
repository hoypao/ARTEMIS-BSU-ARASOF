@php($usage = $budget['rate'])
<button type="button" class="overview-stipend" data-section-link="kpi">
  <i data-lucide="wallet-cards" aria-hidden="true"></i>
  <span><b>Stipend utilization · {{ $budget['year'] }}</b>
    <small>{{ $usage === null ? 'Approved allocation pending' : 'Actual expenses ÷ Budget allocation' }}</small>
  </span>
  <strong>{{ $usage === null ? 'Not available' : number_format($usage, 2).'%' }}</strong>
  <span class="overview-stipend-link">QEO KPI <i data-lucide="arrow-up-right" aria-hidden="true"></i></span>
</button>
