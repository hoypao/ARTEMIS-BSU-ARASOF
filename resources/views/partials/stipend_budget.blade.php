@php($peso = static fn ($n) => $n === null ? 'Not set' : ($n < 0 ? '−' : '').'₱'.number_format(abs($n) / 100, 2))
<section class="ar-panel ar-box" id="stipendBudget" aria-labelledby="budgetTitle">
  <header class="ar-head">
    <div><small>ARASOF–Nasugbu · January to December {{ $year }}</small>
      <h2 id="budgetTitle">Stipend budget</h2><p>Actual expenses include released stipends with a payment date and reference.</p></div>
    <form method="get" action="{{ route(request()->routeIs('admin.stipends.transactions') ? 'admin.stipends.transactions' : 'admin.stipends.index') }}" class="ar-actions">
      <label class="ar-year">Budget year<input name="budget_year" value="{{ $year }}" min="2000" max="{{ today()->year + 1 }}" type="number" required></label>
      <button class="ar-btn soft">View year</button>
    </form>
  </header>
  @if (session('budget_success') || session('budget_error'))
    <div class="ar-note {{ session('budget_error') ? 'bad' : 'good' }}" role="status">{{ session('budget_success') ?? session('budget_error') }}</div>
  @endif
  <div class="ar-inset ar-stack">
    <div class="ar-stats ar-budget-values">
      <div><span>Actual expenses</span><strong>{{ $peso($released) }}</strong></div>
      <div><span>Budget allocation</span><strong>{{ $peso($allocation) }}</strong></div>
      <div><span>Utilization rate</span><strong>{{ $rate === null ? 'Not available' : number_format($rate, 2).'%' }}</strong></div>
    </div>
    <p>Actual expenses ÷ Budget allocation × 100</p>
    @if ($rate === null)
      <div class="ar-note">Set the approved annual allocation to calculate utilization.</div>
    @else
      <div class="ar-track" aria-hidden="true"><span style="width: {{ min(100, max(0, $rate)) }}%"></span></div>
    @endif
    @if ($remaining < 0)
      <div class="ar-note bad">Actual expenses exceed the budget allocation by {{ $peso(-$remaining) }}.</div>
    @elseif ($afterPending < 0)
      <div class="ar-note bad">Pending payments would exceed the budget allocation by {{ $peso(-$afterPending) }}.</div>
    @endif
  </div>
  <section class="ar-inset ar-stack" id="stipendTransactionHistory" aria-labelledby="stipendHistoryTitle" tabindex="-1">
    <div>
      <h3 id="stipendHistoryTitle">Transaction history</h3>
      <p>Released stipend payments included in actual expenses for {{ $year }}.</p>
    </div>
    @if ($payments->isNotEmpty())
      <div class="stipend-transactions" role="region" aria-labelledby="stipendHistoryTitle" tabindex="0">
        <table>
          <thead>
            <tr><th scope="col">Payment date</th><th scope="col">Application</th><th scope="col">Payment reference</th><th scope="col">Amount</th></tr>
          </thead>
          <tbody>
            @foreach ($payments as $payment)
              <tr>
                <td>{{ format_date($payment->payment_date) }}</td>
                <td>{{ $payment->application_code }}</td>
                <td>{{ $payment->payment_reference }}</td>
                <td>₱{{ number_format($payment->computed_amount, 2) }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr><th scope="row" colspan="3">Total actual expenses</th><td><strong>{{ $peso($released) }}</strong></td></tr>
          </tfoot>
        </table>
      </div>
    @else
      <p>No released stipend payments for {{ $year }}. Payments appear here after OCA records the payment date and reference.</p>
      <div><a class="ar-btn soft" href="#stipendApplications" data-scroll-to="stipendApplications">Review stipend applications</a></div>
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
