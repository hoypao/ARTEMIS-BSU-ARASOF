@php($peso = static fn ($n) => $n === null ? 'Not set' : ($n < 0 ? '−' : '').'₱'.number_format(abs($n) / 100, 2))
<section class="ar-panel ar-box" id="stipendBudget" aria-labelledby="budgetTitle">
  <header class="ar-head">
    <div><small>ARASOF–Nasugbu · January to December {{ $year }}</small>
      <h2 id="budgetTitle">Stipend budget</h2><p>Only released payments with a date and reference count toward utilization.</p></div>
    <form method="get" action="{{ route('admin.dashboard') }}" class="ar-actions">
      <input type="hidden" name="section" value="finance">
      <label class="ar-year">Budget year<input name="budget_year" value="{{ $year }}" min="2000" max="{{ today()->year + 1 }}" type="number" required></label>
      <button class="ar-btn soft">View year</button>
    </form>
  </header>
  @if (session('budget_success') || session('budget_error'))
    <div class="ar-note {{ session('budget_error') ? 'bad' : 'good' }}" role="status">{{ session('budget_success') ?? session('budget_error') }}</div>
  @endif
  @if ($manualEstimate ?? null)
    <section class="ar-inset ar-stack" aria-labelledby="stipendEstimateTitle">
      <div class="ar-head">
        <div>
          <h3 id="stipendEstimateTitle">{{ $year }} stipend estimate</h3>
          <p>{{ $manualEstimate['source'] }} · Annual stipend scholarship estimates across five programs</p>
        </div>
        <span class="ar-pill neutral">Planning only</span>
      </div>
      <div class="ar-stats ar-budget-values">
        <div><span>Manual estimate</span><strong>{{ $peso($manualEstimate['allocation']) }}</strong></div>
        <div><span>Estimated utilization rate</span><strong>{{ number_format($manualEstimate['rate'], 2) }}%</strong></div>
        <div><span>Estimated remaining balance</span><strong>{{ $peso($manualEstimate['remaining']) }}</strong></div>
      </div>
      <p>Calculated using {{ $peso($released) }} in documented releases for {{ $year }}. Approved allocation is recorded separately below.</p>
    </section>
  @endif
  <div class="ar-columns">
    <div class="ar-stack">
      <div class="ar-inset ar-stack">
        <div class="ar-head">
          <div><h3>Budget utilization rate</h3><p>{{ $allocation ? $peso($released).' released ÷ '.$peso($allocation).' approved × 100' : 'Enter the approved annual allocation to calculate the rate.' }}</p></div>
          <strong class="ar-rate">{{ $rate === null ? 'Not set' : number_format($rate, 2).'%' }}</strong>
        </div>
        <div class="ar-track"><span style="width: {{ min(100, $rate ?? 0) }}%"></span></div>
        <div class="ar-stats">
          <div><span>Released</span><strong>{{ $peso($released) }}</strong></div>
          <div><span>Remaining</span><strong>{{ $peso($remaining) }}</strong></div>
          <div><span>For release</span><strong>{{ $peso($pending) }}</strong></div>
        </div>
        @if ($afterPending !== null)
          <div class="ar-note {{ $afterPending < 0 ? 'bad' : 'good' }}">
            @if ($remaining < 0) Released payments exceed the allocation by {{ $peso(-$remaining) }}.
            @elseif ($afterPending < 0) Pending payments exceed the balance by {{ $peso(-$afterPending) }}.
            @else Projected balance after pending payments <strong>{{ $peso($afterPending) }}</strong>
            @endif
          </div>
        @endif
        <p>For release includes unpaid records verified in {{ $year }} and marked For Release. Payment date determines the year charged.</p>
      </div>
      <details class="ar-disclosure">
        <summary>Documented releases · {{ $payments->count() }}</summary>
        @forelse ($payments as $payment)
          <div class="ar-line"><div><strong>{{ $payment->application_code }}</strong><p>{{ format_date($payment->payment_date) }} · {{ $payment->payment_reference }}</p></div><strong>₱{{ number_format($payment->computed_amount, 2) }}</strong></div>
        @empty
          <p>No documented releases for {{ $year }}.</p>
        @endforelse
      </details>
      <div class="ar-line">
        <div><small>QEO · Unique recipients per half-year</small><p>Each student counts once per period, even with multiple payments.</p></div>
        <div class="ar-actions"><span class="ar-pill neutral">Jan–Jun · {{ $first }}/20</span><span class="ar-pill neutral">Jul–Dec · {{ $second }}/20</span></div>
      </div>
    </div>
    <div class="ar-stack">
      <details class="ar-disclosure" @if (!$current) open @endif>
        <summary>{{ $current ? 'Update allocation · '.$peso($allocation) : 'Set approved campus allocation' }}</summary>
        <form class="ar-stack" method="post" action="{{ route('admin.stipend-budget') }}">
          @csrf
          <input type="hidden" name="budget_year" value="{{ $year }}">
          <input type="hidden" name="revision" value="{{ $current?->revision ?? 0 }}">
          <label>Annual budget for {{ $year }} (₱)<input type="number" name="allocation" value="{{ $current?->allocation }}" required min="0.01" max="999999999999.99" step="0.01" placeholder="Enter approved amount"></label>
          <label>Approval reference<input name="reference" maxlength="150" required placeholder="Memo or allocation number"></label>
          <button class="ar-btn"><i data-lucide="save"></i> Save {{ $year }} allocation</button>
        </form>
      </details>
      @if ($current)
        <details class="ar-disclosure">
          <summary>Allocation history · {{ $revisions->count() }}</summary>
          @foreach ($revisions as $revision)
            <div class="ar-line"><div><strong>₱{{ number_format($revision->allocation, 2) }} · {{ $revision->reference }}</strong><p>{{ $revision->first_name }} {{ $revision->last_name }} · {{ format_date($revision->recorded_at, 'M j, Y · g:i A') }}</p></div></div>
          @endforeach
        </details>
      @endif
      <div class="ar-stack">
        <h3>From attendance to payment</h3>
        @foreach (['Trainer certifies the hours and supporting attendance sheet.', 'OCA verifies eligibility, hours at ₱60 each and endorsement before release.', 'After payment, OCA records the reference and date to update the budget.'] as $step)
          <div class="ar-check"><span class="ar-pill neutral">{{ $loop->iteration }}</span><p>{{ $step }}</p></div>
        @endforeach
      </div>
    </div>
  </div>
</section>
