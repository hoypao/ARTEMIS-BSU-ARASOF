@php($formatPesos = static fn (int $centavos) => '₱'.number_format($centavos / 100, 2))
<section class="qeo-metric-section qeo-stipend-summary" aria-labelledby="stipendSnapshotTitle">
  <header class="qeo-section-heading">
    <div class="qeo-objective-identity">
      <span class="qeo-objective-icon"><i data-lucide="wallet-cards" aria-hidden="true"></i></span>
      <div>
        <h3 id="stipendSnapshotTitle">Stipend budget utilization</h3>
        <p>{{ \App\Services\StipendBudget::CAMPUS }} · January–December {{ $year }}</p>
      </div>
    </div>
    <a class="qeo-stipend-link" href="{{ route('admin.dashboard', ['section' => 'finance', 'budget_year' => $year]) }}#stipendTransactionHistory">
      Transaction history <i data-lucide="arrow-up-right" aria-hidden="true"></i>
    </a>
  </header>

  <dl class="qeo-stipend-metrics">
    <div><dt>Actual expenses</dt><dd>{{ $formatPesos($released) }}</dd></div>
    <div><dt>Budget allocation</dt><dd>{{ $allocation === null ? 'Not set' : $formatPesos($allocation) }}</dd></div>
    <div><dt>Utilization rate</dt><dd>{{ $rate === null ? 'Not available' : number_format($rate, 2).'%' }}</dd></div>
  </dl>
  @if ($rate === null)
    <p class="qeo-stipend-note">
      <span class="qeo-status is-awaiting">Allocation pending</span>
      <span>Set the approved annual allocation in Finance to calculate utilization.</span>
    </p>
  @elseif ($remaining < 0)
    <p class="qeo-stipend-note"><span class="qeo-status is-critical">Over budget</span> Actual expenses exceed the allocation by {{ $formatPesos(-$remaining) }}.</p>
  @endif
  <p class="qeo-stipend-note">Actual expenses ÷ Budget allocation × 100</p>
  @if (($showStipendReleasePreview ?? false) && $year === 2026)
    @include('partials.stipend_release_preview')
  @endif
</section>
