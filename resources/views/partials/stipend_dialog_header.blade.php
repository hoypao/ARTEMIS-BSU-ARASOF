<header class="stipend-dialog-header">
  <div>
    <h2 id="{{ $titleId }}">{{ $title }}</h2>
    @if (!empty($subtitle))<p>{{ $subtitle }}</p>@endif
  </div>
  <button type="button" class="stipend-dialog-close" data-close-stipend-dialog aria-label="Close" autofocus>
    <i data-lucide="x" aria-hidden="true"></i>
  </button>
</header>
