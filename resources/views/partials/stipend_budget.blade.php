@php
  $peso = static fn ($n) => $n === null ? 'Not set' : ($n < 0 ? '−' : '').'₱'.number_format(abs($n) / 100, 2);
  $demo = $stipendDemo ?? null;
  $displayRate = $demo['rate'] ?? $rate;
  $usingSample = isset($demo['sample']);
  $expenseLabel = $usingSample ? 'Demo expenses' : 'Actual expenses';
@endphp
<section class="ar-panel ar-box" id="stipendBudget" aria-labelledby="budgetTitle">
  <header class="ar-head">
    <div><small>ARASOF–Nasugbu · January to December {{ $year }}</small>
      <h2 id="budgetTitle">Stipend budget</h2><p>Actual expenses include released stipends with a payment date and reference.</p></div>
    @if ($demo)
      <div class="ar-actions">
        <a class="ar-btn soft" href="{{ route('admin.dashboard', ['section' => 'kpi', 'budget_year' => $year, 'stipend_demo' => 1, 'demo_expenses' => $demo['sample']]) }}">QEO KPI preview</a>
        <a class="ar-btn soft" href="{{ route('admin.dashboard', ['section' => 'finance', 'budget_year' => $year]) }}">Exit preview</a>
      </div>
    @else
      <form method="get" action="{{ route('admin.dashboard') }}" class="ar-actions">
        <input type="hidden" name="section" value="finance">
        <label class="ar-year">Budget year<input name="budget_year" value="{{ $year }}" min="2000" max="{{ today()->year + 1 }}" type="number" required></label>
        <button class="ar-btn soft">View year</button>
      </form>
    @endif
  </header>
  @if (session('budget_success') || session('budget_error'))
    <div class="ar-note {{ session('budget_error') ? 'bad' : 'good' }}" role="status">{{ session('budget_success') ?? session('budget_error') }}</div>
  @endif
  <div class="ar-inset ar-stack">
    @if ($demo)
      <div class="ar-note"><span class="ar-pill wait">Demo only</span> Budget estimate from the Culture and Arts Development Manual, p. 48.</div>
      @include('partials.stipend_demo_expenses', ['previewSection' => 'finance'])
    @endif
    <div class="ar-stats ar-budget-values">
      <div><span>{{ $expenseLabel }}</span><strong>{{ $peso($demo['expenses'] ?? $released) }}</strong></div>
      <div><span>{{ $demo ? 'Demo budget allocation' : 'Budget allocation' }}</span><strong>{{ $peso($demo['allocation'] ?? $allocation) }}</strong></div>
      <div><span>{{ $demo ? 'Demo utilization rate' : 'Utilization rate' }}</span><strong>{{ $displayRate === null ? 'Not available' : number_format($displayRate, 2).'%' }}</strong></div>
    </div>
    <p>{{ $expenseLabel }} ÷ {{ $demo ? 'Demo budget allocation' : 'Budget allocation' }} × 100</p>
    @if ($displayRate === null)
      <div class="ar-note">Set the approved annual allocation to calculate utilization.</div>
    @else
      <div class="ar-track" aria-hidden="true"><span style="width: {{ min(100, max(0, $displayRate)) }}%"></span></div>
    @endif
    @if (!$demo && $remaining < 0)
      <div class="ar-note bad">Actual expenses exceed the budget allocation by {{ $peso(-$remaining) }}.</div>
    @elseif (!$demo && $afterPending < 0)
      <div class="ar-note bad">Pending payments would exceed the budget allocation by {{ $peso(-$afterPending) }}.</div>
    @endif
  </div>
  <section class="ar-inset ar-stack" id="stipendTransactionHistory" aria-labelledby="stipendHistoryTitle">
    <header class="ar-head">
      <div>
        <h3 id="stipendHistoryTitle">Transaction history</h3>
        <p>{{ $usingSample ? 'Sample transaction for this preview.' : 'Released stipend payments included in actual expenses for '.$year.'.' }}</p>
      </div>
      @if (!$demo && $year === \App\Services\StipendBudget::DEMO_YEAR)
        <a class="ar-btn soft" href="{{ route('admin.dashboard', [
          'section' => 'finance', 'budget_year' => $year, 'stipend_demo' => 1,
          'demo_expenses' => \App\Services\StipendBudget::DEMO_SAMPLE_EXPENSE_PESOS,
        ]) }}">Open demo with sample data</a>
      @endif
    </header>
    @if ($usingSample ? $demo['expenses'] > 0 : $payments->isNotEmpty())
      <div class="stipend-transactions" role="region" aria-labelledby="stipendHistoryTitle" tabindex="0">
        <table>
          <thead>
            <tr><th scope="col">Payment date</th><th scope="col">Application</th><th scope="col">Payment reference</th><th scope="col">Amount</th></tr>
          </thead>
          <tbody>
            @if ($usingSample)
              <tr><td>—</td><td><span class="ar-pill wait">Demo only</span></td><td>—</td><td>{{ $peso($demo['expenses']) }}</td></tr>
            @else
              @foreach ($payments as $payment)
                <tr>
                  <td>{{ format_date($payment->payment_date) }}</td>
                  <td>{{ $payment->application_code }}</td>
                  <td>{{ $payment->payment_reference }}</td>
                  <td>₱{{ number_format($payment->computed_amount, 2) }}</td>
                </tr>
              @endforeach
            @endif
          </tbody>
        </table>
      </div>
    @else
      @if ($usingSample)
        <p>Enter a positive demo expense to preview a transaction.</p>
      @else
        <p>No released stipend payments for {{ $year }}. Payments appear here after OCA records the payment date and reference.</p>
      @endif
    @endif
  </section>
  <div class="ar-columns">
    <div class="ar-stack">
      <div class="ar-line">
        <div><strong>For release</strong><p>Unpaid stipends verified in {{ $year }}.</p></div>
        <strong>{{ $peso($pending) }}</strong>
      </div>
      <div class="ar-line">
        <div><small>QEO · Unique recipients per half-year</small><p>Each student counts once per period, even with multiple payments.</p></div>
        <div class="ar-actions"><span class="ar-pill neutral">Jan–Jun · {{ $first }}/20</span><span class="ar-pill neutral">Jul–Dec · {{ $second }}/20</span></div>
      </div>
    </div>
    <div class="ar-stack">
      @unless ($demo)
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
      @endunless
      <div class="ar-stack">
        <h3>From attendance to payment</h3>
        @foreach (['Trainer certifies the hours and supporting attendance sheet.', 'OCA verifies eligibility, hours at ₱60 each and endorsement before release.', 'After payment, OCA records the reference and date to update the budget.'] as $step)
          <div class="ar-check"><span class="ar-pill neutral">{{ $loop->iteration }}</span><p>{{ $step }}</p></div>
        @endforeach
      </div>
    </div>
  </div>
</section>
