@php
  $previewId = $dialogId.'-preview';
  $previewAmount = (int) round((float) $application['computed_amount'] * 100);
  $previewExpenses = $budgetSnapshot['released'] + $previewAmount;
  $previewRate = \App\Services\StipendBudget::amounts($budgetSnapshot['allocation'], $previewExpenses, 0)['rate'];
  $formatPreviewAmount = static fn (int $centavos): string => '₱'.number_format($centavos / 100, 2);
@endphp
<dialog id="{{ $previewId }}" class="stipend-dialog" aria-labelledby="{{ $previewId }}-title">
  @include('partials.stipend_dialog_header', ['titleId' => $previewId.'-title', 'title' => 'Payment preview', 'subtitle' => 'Budget year '.$budgetSnapshot['year']])
  <div class="stipend-dialog-body ar-stack">
    <p class="ar-note">Demo only. This preview does not save a payment.</p>
    <section class="ar-inset ar-stack" aria-labelledby="{{ $previewId }}-history">
      <h3 id="{{ $previewId }}-history">Transaction history preview</h3>
      <div class="ar-line">
        <div><strong>{{ $application['student_name'] }}</strong><p>{{ $application['application_code'] }}</p></div>
        <strong>{{ $formatPreviewAmount($previewAmount) }}</strong>
      </div>
    </section>
    <div class="ar-line">
      <span>Projected expenses after payment</span>
      <strong>{{ $formatPreviewAmount($previewExpenses) }}</strong>
    </div>
    <div class="ar-line">
      <span>Projected utilization</span>
      <strong>{{ $previewRate === null ? 'Not available' : number_format($previewRate, 2).'%' }}</strong>
    </div>
  </div>
</dialog>
