@php($peso = static fn ($n) => $n === null ? 'Not set' : ($n < 0 ? '−' : '').'₱'.number_format(abs($n) / 100, 2))
<section class="ar-panel ar-box" id="stipendBudget" aria-labelledby="budgetTitle">
  <header class="ar-head">
    <div><h2 id="budgetTitle">Stipend budget</h2><p>ARASOF–Nasugbu · {{ $year }}</p></div>
    <form method="get" action="{{ route(request()->routeIs('admin.stipends.transactions') ? 'admin.stipends.transactions' : 'admin.stipends.index') }}" class="ar-actions">
      <label class="ar-year">Budget year<input name="budget_year" value="{{ $year }}" min="2000" max="{{ today()->year + 1 }}" type="number" required></label>
      <button class="ar-btn soft">View year</button>
    </form>
  </header>
  @if (session('budget_success') || session('budget_error'))
    <div class="ar-note {{ session('budget_error') ? 'bad' : 'good' }}" role="status">{{ session('budget_success') ?? session('budget_error') }}</div>
  @endif
  <div class="stipend-budget-summary ar-stack">
    <div class="ar-stats ar-budget-values">
      <div><span>Actual expenses</span><strong>{{ $peso($released) }}</strong></div>
      <div><span>Budget allocation</span><strong>{{ $peso($allocation) }}</strong></div>
      <div><span>Utilization rate</span><strong>{{ $rate === null ? 'Not available' : number_format($rate, 2).'%' }}</strong></div>
    </div>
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
      <h3 id="stipendHistoryTitle"><i data-lucide="receipt-text" aria-hidden="true"></i> Transaction history</h3>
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
      <p>No released stipend payments for {{ $year }}.</p>
    @endif
  </section>
  <div class="ar-columns">
    <div class="ar-stack">
      <div class="ar-line">
        <div><strong>For release</strong><p>Queued for payment in {{ $year }}.</p></div>
        <strong>{{ $peso($pending) }}</strong>
      </div>
      <div class="ar-line">
        <div><small>Recipients per half-year</small></div>
        <div class="ar-actions"><span class="ar-pill neutral">Jan–Jun · {{ $first }}/20</span><span class="ar-pill neutral">Jul–Dec · {{ $second }}/20</span></div>
      </div>
    </div>
    <div class="ar-stack">
      @php($allocationAction = $current ? 'Update allocation' : 'Set approved campus allocation')
  <button type="button" class="stipend-tool-button" data-stipend-dialog="stipendAllocation" aria-haspopup="dialog">
    <i data-lucide="wallet" aria-hidden="true"></i><span>{{ $allocationAction }}</span>
    <i data-lucide="chevron-right" class="stipend-chevron" aria-hidden="true"></i>
  </button>
      <dialog class="stipend-dialog" id="stipendAllocation" aria-labelledby="stipendAllocation-title">
        @include('partials.stipend_dialog_header', ['titleId' => 'stipendAllocation-title', 'title' => $allocationAction, 'subtitle' => null])
        <div class="stipend-dialog-body">
        <form class="ar-stack" method="post" action="{{ route('admin.stipend-budget') }}">
          @csrf
          <input type="hidden" name="budget_year" value="{{ $year }}">
          <input type="hidden" name="revision" value="{{ $current?->revision ?? 0 }}">
          <label>Annual budget for {{ $year }} (₱)<input type="number" name="allocation" value="{{ $current?->allocation }}" required min="0.01" max="999999999999.99" step="0.01" placeholder="Enter approved amount"></label>
          <label>Approval reference<input name="reference" maxlength="150" required placeholder="Memo or allocation number"></label>
          <button class="ar-btn"><i data-lucide="save"></i> Save {{ $year }} allocation</button>
        </form>
        </div>
      </dialog>
      @if ($current)
  <button type="button" class="stipend-tool-button" data-stipend-dialog="stipendAllocationHistory" aria-haspopup="dialog">
    <i data-lucide="history" aria-hidden="true"></i><span>Allocation history</span><small>{{ $revisions->count() }}</small>
    <i data-lucide="chevron-right" class="stipend-chevron" aria-hidden="true"></i>
  </button>
        <dialog class="stipend-dialog" id="stipendAllocationHistory" aria-labelledby="stipendAllocationHistory-title">
          @include('partials.stipend_dialog_header', ['titleId' => 'stipendAllocationHistory-title', 'title' => 'Allocation history', 'subtitle' => null])
          <div class="stipend-dialog-body ar-stack">
          @foreach ($revisions as $revision)
            <div class="ar-line"><div><strong>₱{{ number_format($revision->allocation, 2) }} · {{ $revision->reference }}</strong><p>{{ $revision->first_name }} {{ $revision->last_name }} · {{ format_date($revision->recorded_at, 'M j, Y · g:i A') }}</p></div></div>
          @endforeach
          </div>
        </dialog>
      @endif
    </div>
  </div>
</section>
