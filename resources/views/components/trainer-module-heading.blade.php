@props(['icon', 'headingId', 'title', 'description' => null])

<header class="trainer-module-heading">
  <span class="trainer-module-icon"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
  <div class="trainer-module-copy">
    <h2 id="{{ $headingId }}">{{ $title }}</h2>
    @if ($description)<p>{{ $description }}</p>@endif
  </div>
  @if ($slot->isNotEmpty())
    <div class="trainer-module-actions">{{ $slot }}</div>
  @endif
</header>
