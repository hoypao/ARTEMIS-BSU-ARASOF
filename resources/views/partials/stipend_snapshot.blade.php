@php
  $formatPesos = static fn (int $centavos) => '₱'.number_format($centavos / 100, 2);
  $demo = $stipendDemo ?? null;
  $displayRate = $demo['rate'] ?? $rate;
  $displayAllocation = $demo['allocation'] ?? $allocation;
@endphp
<section class="qeo-metric-section qeo-stipend-summary" aria-labelledby="stipendSnapshotTitle">
  <header class="qeo-section-heading">
    <div class="qeo-objective-identity">
      <span class="qeo-objective-icon"><i data-lucide="wallet-cards" aria-hidden="true"></i></span>
      <div>
        <h3 id="stipendSnapshotTitle">Stipend budget utilization</h3>
        <p>{{ \App\Services\StipendBudget::CAMPUS }} · January–December {{ $year }}</p>
      </div>
    </div>
    <a class="qeo-stipend-link" href="{{ route('admin.dashboard', ['section' => 'finance', 'budget_year' => $year] + ($demo ? ['stipend_demo' => 1] : [])) }}#stipendBudget">
      {{ $demo ? 'Finance preview' : 'Review in Finance' }} <i data-lucide="arrow-up-right" aria-hidden="true"></i>
    </a>
  </header>

  @if ($demo)
    <p class="qeo-stipend-note">
      <span class="qeo-status is-warning">Demo only</span>
      <span>Read-only preview using the stipend estimate from the Culture and Arts Development Manual, p. 48.</span>
      <a class="qeo-stipend-link" href="{{ route('admin.dashboard', ['section' => 'kpi']) }}">Exit preview</a>
    </p>
  @endif
  <dl class="qeo-stipend-metrics">
    <div><dt>Actual expenses</dt><dd>{{ $formatPesos($released) }}</dd></div>
    <div><dt>{{ $demo ? 'Demo budget allocation' : 'Budget allocation' }}</dt><dd>{{ $displayAllocation === null ? 'Not set' : $formatPesos($displayAllocation) }}</dd></div>
    <div><dt>{{ $demo ? 'Demo utilization rate' : 'Utilization rate' }}</dt><dd>{{ $displayRate === null ? 'Not available' : number_format($displayRate, 2).'%' }}</dd></div>
  </dl>
  @if ($displayRate === null)
    <p class="qeo-stipend-note">
      <span class="qeo-status is-awaiting">Allocation pending</span>
      <span>Set the approved annual allocation in Finance to calculate utilization.</span>
    </p>
  @elseif (!$demo && $remaining < 0)
    <p class="qeo-stipend-note"><span class="qeo-status is-critical">Over budget</span> Actual expenses exceed the allocation by {{ $formatPesos(-$remaining) }}.</p>
  @endif
  <p class="qeo-stipend-note">Actual expenses ÷ {{ $demo ? 'Demo budget allocation' : 'Budget allocation' }} × 100</p>
</section>
