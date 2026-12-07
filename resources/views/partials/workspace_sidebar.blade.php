<aside class="shell-sidebar role-sidebar admin-sidebar float-shadow-brand hidden lg:flex flex-col w-64 fixed z-30">
  <div class="role-sidebar-head admin-sidebar-head">
    <div class="role-sidebar-brand admin-sidebar-brand">
      <span class="role-sidebar-brand-logo"><img src="{{ asset('assets/images/bsulogo.jpg') }}" width="1436" height="1418" decoding="sync" fetchpriority="high" alt="Office of Culture and Arts — Batangas State University seal"></span>
      <div class="role-sidebar-brand-copy"><strong>ARTEMIS</strong><small>{{ $sidebarSubtitle }}</small></div>
      <span class="role-sidebar-secure admin-sidebar-status" title="{{ $sidebarSessionLabel }}"><i data-lucide="shield-check" aria-hidden="true"></i></span>
    </div>
  </div>
  <nav class="role-sidebar-nav admin-sidebar-nav flex-1 overflow-y-auto" aria-label="{{ $sidebarLabel }}">
    @foreach ($sidebarGroups as $group)
      @php($collapsible = count($group['items']) > 1)
      @php($standalone = !$collapsible)
      <section class="admin-nav-group{{ $standalone ? ' admin-nav-standalone' : '' }}" @unless ($standalone) aria-labelledby="workspaceNavGroup{{ $loop->index }}" @endunless>
        @if ($collapsible)
          <details class="admin-nav-disclosure" name="{{ $sidebarIsTrainer ? 'trainer' : 'admin' }}-sidebar-groups">
            <summary id="workspaceNavGroup{{ $loop->index }}">
              <span class="admin-nav-icon"><i data-lucide="{{ $group['icon'] ?? $group['items'][0]['icon'] }}" aria-hidden="true"></i></span>
              <span>{{ $group['label'] }}</span>
              <i class="admin-nav-chevron" data-lucide="chevron-down" aria-hidden="true"></i>
            </summary>
            <div class="admin-nav-children">
        @endif
        @foreach ($group['items'] as $item)
          <button type="button" class="admin-nav-btn role-nav-btn{{ $sidebarIsTrainer ? ' dash-nav-btn' : '' }}"
            @if ($sidebarIsTrainer) data-tab="{{ $item['key'] }}"
            @else data-section="{{ $item['key'] }}" data-group="{{ $group['label'] }}" title="{{ $item['purpose'] }}"
            @endif
            @if ($item['key'] === 'dashboard') data-active="true" aria-current="page" @endif>
            @if ($standalone)
              <span class="admin-nav-icon"><i data-lucide="{{ $item['icon'] }}" aria-hidden="true"></i></span>
            @else
              <i data-lucide="{{ $item['icon'] }}" aria-hidden="true"></i>
            @endif
            <span>{{ $item['label'] }}</span>
          </button>
        @endforeach
        @if ($collapsible)
            </div>
          </details>
        @endif
      </section>
    @endforeach
  </nav>
  @isset($sidebarProfile)
    <div class="admin-sidebar-account">
      @include('partials.role_profile_menu', $sidebarProfile)
    </div>
  @endisset
</aside>
