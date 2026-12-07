@props(['label', 'description', 'showApplicationAction' => false])

<section class="student-workspace-hero student-brand-banner">
  <div class="student-banner-copy">
    <p class="student-banner-label">{{ $label }}</p>
    <h2>{{ $heading }}</h2>
    <p class="student-banner-description">{{ $description }}</p>
  </div>
  @if ($showApplicationAction)
    <button type="button" class="apply-trigger student-primary-action student-banner-action">
      <i data-lucide="plus" aria-hidden="true"></i> New application
    </button>
  @endif
  <img class="student-banner-seal" src="{{ asset('assets/images/bsulogo.jpg') }}" width="88" height="88" alt="">
</section>
