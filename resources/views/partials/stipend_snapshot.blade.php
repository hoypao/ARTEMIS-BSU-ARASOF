@php
  $formatPesos = static fn (int $centavos) => ($centavos < 0 ? '−' : '').'₱'.number_format(abs($centavos) / 100, 2);
  $usesEstimate = $rate === null && isset($manualEstimate);
  $displayRate = $usesEstimate ? $manualEstimate['rate'] : $rate;
  $displayBalance = $usesEstimate ? $manualEstimate['remaining'] : $remaining;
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
    <a class="qeo-stipend-link" href="{{ route('admin.dashboard', ['section' => 'finance', 'budget_year' => $year]) }}#stipendBudget">
      Review in Finance <i data-lucide="arrow-up-right" aria-hidden="true"></i>
    </a>
  </header>

  @if ($displayRate !== null)
    <dl class="qeo-stipend-metrics">
      <div><dt>{{ $usesEstimate ? 'Manual estimate' : 'Approved allocation' }}</dt><dd>{{ $formatPesos($usesEstimate ? $manualEstimate['allocation'] : $allocation) }}</dd></div>
      <div><dt>Documented releases</dt><dd>{{ $formatPesos($released) }}</dd></div>
      <div><dt>{{ $usesEstimate ? 'Estimated remaining balance' : 'Remaining balance' }}</dt><dd>{{ $formatPesos($displayBalance) }}</dd></div>
      <div><dt>{{ $usesEstimate ? 'Estimated utilization' : 'Utilization rate' }}</dt><dd>{{ number_format($displayRate, 2) }}%</dd></div>
    </dl>
    @if ($usesEstimate)
      <p class="qeo-stipend-note">
        <span class="qeo-status is-warning">Planning only</span>
        <span>{{ $manualEstimate['source'] }} · Approved campus allocation pending</span>
      </p>
    @elseif ($displayBalance < 0)
      <p class="qeo-stipend-note"><span class="qeo-status is-critical">Over budget</span> Released payments exceed the allocation by {{ $formatPesos(-$displayBalance) }}.</p>
    @endif
  @else
    <p class="qeo-stipend-note">
      <span class="qeo-status is-awaiting">Allocation pending</span>
      <span>{{ $formatPesos($released) }} in documented releases. Set the approved annual allocation in Finance to calculate utilization.</span>
    </p>
  @endif
</section>
