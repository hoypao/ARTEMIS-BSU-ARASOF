@php
  $amount = static fn ($value) => $value === null ? 'Not set' : ($value < 0 ? '−' : '').'₱'.number_format(abs($value) / 100, 2);
@endphp
<section class="ar-panel ar-box" aria-labelledby="stipendSnapshotTitle">
  <header class="ar-head">
    <div><small>{{ \App\Services\StipendBudget::CAMPUS }} · January–December {{ $year }}</small>
      <h2 id="stipendSnapshotTitle">Stipend budget utilization</h2>
      <p>Only payments released in {{ $year }} with a payment date and reference count toward the total.</p>
    </div>
    <button class="ar-btn soft" type="button" data-section-link="finance" data-jump="stipendBudget">
      Review budget <i data-lucide="arrow-up-right"></i>
    </button>
  </header>
  <div class="ar-stats ar-budget-values">
    <div><span>Annual allocation</span><strong>{{ $amount($allocation) }}</strong></div>
    <div><span>Released</span><strong>{{ $amount($released) }}</strong></div>
    <div><span>Remaining balance</span><strong>{{ $amount($remaining) }}</strong></div>
    <div><span>Utilization rate</span><strong class="ar-rate">{{ $rate === null ? 'Not available' : number_format($rate, 2).'%' }}</strong></div>
  </div>
  @if ($rate !== null)
    <div class="ar-track" aria-hidden="true"><span style="width: {{ min(100, max(0, $rate)) }}%"></span></div>
    @if ($remaining < 0)<p class="ar-note bad">Released payments exceed the allocation by {{ $amount(-$remaining) }}.</p>@endif
  @else
    <p class="ar-note">Enter a positive annual allocation in Stipends to calculate utilization and the remaining balance.</p>
  @endif
</section>
