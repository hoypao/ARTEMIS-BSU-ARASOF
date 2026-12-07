@php
  $notificationKeys ??= array_map([\App\Services\NotificationReadState::class, 'itemKey'], $notifItems);
  $readNotificationKeys ??= array_fill_keys(\App\Services\NotificationReadState::keysForUser((int) current_user()['user_id'], $notificationKeys), true);
@endphp
@foreach ($notifItems as $i => $n)
  @php
    $readKey = $notificationKeys[$i];
    $isRead = isset($readNotificationKeys[$readKey]);
    $element = isset($n['href']) ? 'a' : 'button';
  @endphp
  <{{ $element }} @class(['notif-item admin-notification-item', 'notification-is-read' => $isRead])
    data-id="{{ $n['id'] }}" data-read-key="{{ $readKey }}"
    @if ($isRead) data-server-read @endif
    @if (isset($n['href']))
      href="{{ $n['href'] }}" data-live-notification
    @else
      type="button"
      @if(isset($n['announcementId']) || (isset($n['appCode']) && !isset($n['section'])))
        data-app-code="{{ $n['appCode'] ?? '' }}" data-ann-id="{{ $n['announcementId'] ?? '' }}"
      @elseif(isset($n['dialog']))
        data-dialog-open aria-haspopup="dialog" aria-controls="{{ $n['dialog'] }}"
      @elseif(isset($n['tab']))
        data-notification-tab="{{ $n['tab'] }}" data-record-ids="{{ implode(',', $n['records'] ?? []) }}"
      @else
        data-idx="{{ $i }}" data-section="{{ $n['section'] }}"
        data-filter="{{ $n['filter'] }}" data-module="{{ $n['module'] }}"
        data-app-code="{{ $n['appCode'] }}" data-call-id="{{ $n['callId'] }}"
        data-notification-target="{{ $n['target'] ?? '' }}"
      @endif
    @endif
  >
    <span class="admin-notification-item-icon" style="background:{{ $n['color'] }}18;color:{{ $n['color'] }};"><i data-lucide="{{ $n['icon'] }}"></i></span>
    <span class="admin-notification-item-copy">
      <span class="admin-notification-item-meta"><span>{{ $n['category'] }}</span><time>{{ $n['time'] ?? '' }}</time></span>
      <span class="notif-msg">{{ $n['msg'] }}</span>
      <span class="admin-notification-open"><span class="sr-only">Open</span><i data-lucide="chevron-right"></i></span>
    </span>
    <span class="notif-dot" aria-hidden="true" @if ($isRead) hidden @endif></span>
  </{{ $element }}>
@endforeach
