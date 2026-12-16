@php
  $sampleAmount = \App\Services\StipendBudget::RELEASE_PREVIEW_AMOUNT;
  $previewExpenses = $released + $sampleAmount;
  $previewRate = \App\Services\StipendBudget::amounts($allocation, $previewExpenses, 0)['rate'];
@endphp
<section class="ar-panel ar-inset ar-stack" aria-label="Sample stipend release">
  <div>
    <span class="ar-pill wait">Sample only</span>
    <h3>Stipend release preview</h3>
    <p>{{ \App\Services\StipendBudget::RELEASE_PREVIEW_APPLICATION }} · {{ format_date(\App\Services\StipendBudget::RELEASE_PREVIEW_DATE) }} · {{ \App\Services\StipendBudget::RELEASE_PREVIEW_REFERENCE }}</p>
  </div>
  <div class="ar-stats ar-budget-values">
    <div><span>Sample payment</span><strong>₱{{ number_format($sampleAmount / 100, 2) }}</strong></div>
    <div><span>Expenses with sample</span><strong>₱{{ number_format($previewExpenses / 100, 2) }}</strong></div>
    <div><span>Utilization with sample</span><strong>{{ $previewRate === null ? 'Not available' : number_format($previewRate, 2).'%' }}</strong></div>
  </div>
</section>
