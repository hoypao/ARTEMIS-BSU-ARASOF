@props(['title'])
@php($workspaceNow = now('Asia/Manila'))

<header id="shellTopbar" class="shell-topbar workspace-topbar float-glass float-shadow z-20">
  <div class="workspace-topbar-row">
    <div class="workspace-topbar-brand lg:hidden">
      <img src="{{ asset('assets/images/bsulogo.jpg') }}" alt="">
      <span>ARTEMIS</span>
    </div>
    <div class="workspace-topbar-heading hidden lg:block">
      <h1 class="workspace-topbar-title" id="pageTitleDesktop" tabindex="-1">{{ $title }}</h1>
      <p class="workspace-topbar-context">
        <span class="workspace-topbar-section">{{ $context }}</span>
        <span class="workspace-topbar-separator" aria-hidden="true">&middot;</span>
        <time data-workspace-date datetime="{{ $workspaceNow->toDateString() }}">{{ $workspaceNow->format('F j, Y') }}</time>
      </p>
    </div>
    <div class="workspace-topbar-actions">{{ $slot }}</div>
  </div>
  <div class="workspace-topbar-mobile-heading lg:hidden">
    <p class="workspace-topbar-title" id="pageTitleMobile" tabindex="-1">{{ $title }}</p>
    <p class="workspace-topbar-context">
      <span class="workspace-topbar-section">{{ $mobileContext ?? $context }}</span>
      <span class="workspace-topbar-separator" aria-hidden="true">&middot;</span>
      <time data-workspace-date datetime="{{ $workspaceNow->toDateString() }}">{{ $workspaceNow->format('F j, Y') }}</time>
    </p>
  </div>
  <div class="workspace-topbar-clock" title="Philippine Standard Time (UTC+8)">
    <span class="workspace-topbar-clock-icon" aria-hidden="true"><i data-lucide="clock-3"></i></span>
    <time datetime="{{ $workspaceNow->toIso8601String() }}" data-workspace-clock="{{ $workspaceNow->getTimezone()->getName() }}">{{ $workspaceNow->format('g:i A') }}</time>
    <span class="workspace-topbar-timezone">PHT</span>
  </div>
</header>
