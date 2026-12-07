@php
  $notificationKeys = array_map([\App\Services\NotificationReadState::class, 'itemKey'], $notifItems);
  $readNotificationKeys = array_fill_keys(\App\Services\NotificationReadState::keysForUser((int) current_user()['user_id'], $notificationKeys), true);
  $unreadNotificationCount = count(array_diff($notificationKeys, array_keys($readNotificationKeys)));
@endphp
<div class="workspace-notifications">
  <button type="button" id="notifBtn" class="admin-notification-trigger" aria-label="Notifications, {{ $unreadNotificationCount ? $unreadNotificationCount . ' unread' : 'none unread' }}" aria-haspopup="dialog" aria-expanded="false" aria-controls="notifDropdown">
    <i data-lucide="bell"></i>
    <span id="notifBadge" class="notification-badge" @if (!$unreadNotificationCount) hidden @endif>{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
  </button>
  <div id="notifDropdown" class="hidden admin-notification-panel" role="dialog" aria-labelledby="notifPanelTitle" data-notification-context="dashboard" data-notification-csrf="{{ csrf_token() }}" data-notification-url="{{ route('notifications.read-state', absolute: false) }}"
    @if (!empty($liveVideoNotifications)) data-live-notification-url="{{ route('notifications.audition-videos', absolute: false) }}" @endif>
    <header class="admin-notification-header">
      <span class="admin-notification-heading-icon"><i data-lucide="bell-dot"></i></span>
      <div class="admin-notification-heading">
        <span class="admin-notification-eyebrow">{{ $centerLabel }}</span>
        <h2 id="notifPanelTitle">Notifications</h2>
      </div>
      <button type="button" id="notifCloseBtn" class="admin-notification-close" aria-label="Close notifications"><i data-lucide="x"></i></button>
    </header>
    <div class="admin-notification-context">
      <div>
        <strong id="notifContextTitle">All activity</strong>
        <span id="notifContextMeta">{{ $unreadNotificationCount }} unread</span>
      </div>
      <button type="button" id="markAllReadBtn" class="notification-mark-all" data-notification-mark-all="true" title="Mark visible notifications as read"><i data-lucide="check-check"></i><span>Mark all as read</span></button>
    </div>
    <div id="notifList" class="admin-notification-list" aria-live="polite">
      @include('partials.workspace_notification_items')
      <div id="notifEmptyState" class="admin-notification-empty<?= $notifItems ? ' hidden' : '' ?>">
        <span><i data-lucide="bell-check"></i></span>
        <strong>You're all caught up</strong>
        <p id="notifEmptyMessage">No notifications are available.</p>
      </div>
    </div>
    <footer class="admin-notification-footer"><i data-lucide="{{ $scopeIcon }}"></i><span>{{ $scopeLabel }}</span></footer>
  </div>
</div>
