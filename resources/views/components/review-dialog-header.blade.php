@props(['headingId', 'title' => '', 'subtitle' => '', 'subtitleId' => null])

<header class="review-dialog-header">
  <span class="review-dialog-icon" aria-hidden="true"><i data-lucide="file-search"></i></span>
  <div class="review-dialog-identity">
    <h2 id="{{ $headingId }}">{{ $title }}</h2>
    <p @if ($subtitleId) id="{{ $subtitleId }}" @endif>{{ $subtitle }}</p>
  </div>
  {{ $slot }}
</header>
