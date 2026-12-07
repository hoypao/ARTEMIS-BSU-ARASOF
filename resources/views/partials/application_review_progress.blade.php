<section class="review-progress" aria-label="Application progress"
    @isset($progressId) id="{{ $progressId }}" @endisset
    @isset($progressStage) data-review-stage="{{ $progressStage }}" data-review-status="{{ $progressStatus }}" @endisset>
  <div class="review-progress-heading">
    <h4 class="review-progress-title">Application progress</h4>
    <span class="review-progress-count">@isset($progressStage)Stage {{ $progressStage }} of {{ $progressTotal }}@endisset</span>
  </div>
  <ol class="review-progress-steps" role="list"></ol>
</section>
