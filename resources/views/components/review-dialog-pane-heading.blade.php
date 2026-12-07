@props(['headingId', 'icon'])

<header class="review-dialog-pane-heading">
  <span class="review-dialog-icon" aria-hidden="true"><i data-lucide="{{ $icon }}"></i></span>
  <h3 id="{{ $headingId }}">{{ $slot }}</h3>
</header>
