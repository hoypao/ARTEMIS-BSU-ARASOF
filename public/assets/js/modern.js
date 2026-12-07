/* Scroll-reveal utility — pairs with .reveal / .reveal-N in modern.css */
(function () {
  function init() {
    var els = document.querySelectorAll('.reveal');
    if (!els.length) return;
    if (!('IntersectionObserver' in window)) {
      els.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach(function (el) { io.observe(el); });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

/* Bring the record opened from a notification into view after its workspace renders. */
(function () {
  var highlighted = [];
  var frame;
  var clearTimer;

  window.highlightNotificationTargets = function (targets, moveFocus = true) {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(function () {
      clearTimeout(clearTimer);
      highlighted.forEach(function (target) { target.classList.remove('notification-target-highlight'); });
      highlighted = Array.from(targets).filter(function (target) { return target && target.getClientRects().length; });
      if (!highlighted.length) return;

      var first = highlighted[0];
      if (moveFocus) {
        if (!first.hasAttribute('tabindex')) first.tabIndex = -1;
        first.focus({ preventScroll: true });
      }
      first.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'center', inline: 'nearest' });
      highlighted.forEach(function (target) { target.classList.add('notification-target-highlight'); });
      clearTimer = setTimeout(function () {
        highlighted.forEach(function (target) { target.classList.remove('notification-target-highlight'); });
        highlighted = [];
      }, 4000);
    });
  };
})();

/* Workspace notification display, read receipts, and audition video updates. */
(function () {
  function initNotifications() {
    var button = document.getElementById('notifBtn') || document.getElementById('trainerNotifBtn');
    var menu = document.getElementById('notifDropdown') || document.getElementById('trainerNotifDropdown');
    if (!button || !menu || !document.body.dataset.notificationScope) return;

    var notificationControl = button.closest('.workspace-notifications');
    var notificationList = menu.querySelector('#notifList');
    var visibleOnScreen = new Set();
    var seenTimer;
    var seenObserver = notificationControl && notificationList && 'IntersectionObserver' in window
      ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting && entry.intersectionRatio >= 0.6) visibleOnScreen.add(entry.target);
          else visibleOnScreen.delete(entry.target);
        });
        clearTimeout(seenTimer);
        seenTimer = setTimeout(function () {
          if (!document.hidden && !menu.classList.contains('hidden')) markRead(Array.from(visibleOnScreen));
        }, 450);
      }, { root: notificationList, threshold: 0.6 }) : null;

    function watchVisibleItems() {
      if (!seenObserver) return;
      clearTimeout(seenTimer);
      visibleOnScreen.clear();
      seenObserver.disconnect();
      if (document.hidden || menu.classList.contains('hidden')) return;
      visibleItems().forEach(function (item) {
        if (!readIds.includes(readKey(item))) seenObserver.observe(item);
      });
    }
    if (notificationControl) {
      var dismiss = menu.querySelector('#notifCloseBtn');
      function setOpen(open, restoreFocus) {
        if (open === !menu.classList.contains('hidden')) return;
        menu.classList.toggle('hidden', !open);
        button.setAttribute('aria-expanded', String(open));
        watchVisibleItems();
        if (open) persistServer([]);
        if (open) dismiss.focus({ preventScroll: true });
        else if (restoreFocus) button.focus({ preventScroll: true });
      }

      button.addEventListener('click', function () { setOpen(menu.classList.contains('hidden')); });
      dismiss.addEventListener('click', function () { setOpen(false, true); });
      document.addEventListener('click', function (event) {
        if (!notificationControl.contains(event.target)) setOpen(false);
      });
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !menu.classList.contains('hidden')) {
          event.preventDefault();
          setOpen(false, true);
        }
      });
      menu.addEventListener('click', function (event) {
        var item = event.target.closest('.notif-item');
        if (item) setOpen(false, document.activeElement === item);
      });
      document.addEventListener('visibilitychange', watchVisibleItems);
    }

    var storageKey = 'artemis.notifications.read.v1.' + document.body.dataset.notificationScope;
    var readIds = [];
    try { readIds = JSON.parse(window.localStorage.getItem(storageKey) || '[]'); } catch (error) { readIds = []; }
    if (!Array.isArray(readIds)) readIds = [];
    var serverIds = new Set(items().filter(function (item) { return item.hasAttribute('data-server-read'); }).map(readKey));
    var pendingIds = new Set();
    var saving = false;
    var readUrl = menu.dataset.notificationUrl || '/notifications/read-state';
    readIds = readIds.filter(function (id) { return typeof id === 'string'; }).concat(Array.from(serverIds));

    function fingerprint(item) {
      var tab = item.dataset.notificationTab || '';
      var id = item.dataset.id || '';
      var label = item.textContent || '';
      // The previous trainer list stored the message immediately followed by its time.
      if (item.dataset.readKey && document.body.dataset.notificationScope.startsWith('trainer:')) {
        tab = tab || 'dashboard';
        label = item.querySelector('.notif-msg').textContent + item.querySelector('time').textContent;
      }
      // The previous student list had no item ID and separated the message and time with whitespace.
      if (item.dataset.readKey && document.body.dataset.notificationScope.startsWith('student:')) {
        id = '';
        label = item.querySelector('.notif-msg').textContent + ' ' + item.querySelector('time').textContent;
      }
      var source = [
        id, item.dataset.appCode || '',
        item.dataset.annId || '', tab,
        label.replace(/\s+/g, ' ').trim()
      ].join('|');
      var hash = 2166136261;
      for (var i = 0; i < source.length; i++) {
        hash ^= source.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
      }
      return (hash >>> 0).toString(36);
    }
    function readKey(item) { return item.dataset.readKey || fingerprint(item); }
    function items() { return Array.prototype.slice.call(menu.querySelectorAll('.notif-item, .trainer-notification-item')); }
    function visibleItems() { return items().filter(function (item) { return !item.hidden; }); }
    function save() {
      readIds = Array.from(new Set(readIds));
      try { window.localStorage.setItem(storageKey, JSON.stringify(readIds.slice(-500))); } catch (error) {}
    }
    function csrfToken() {
      if (menu.dataset.notificationCsrf) return menu.dataset.notificationCsrf;
      if (typeof window.CSRF_TOKEN === 'string' && window.CSRF_TOKEN) return window.CSRF_TOKEN;
      var field = document.querySelector('input[name="csrf_token"]');
      return field ? field.value : '';
    }
    function persistServer(keys) {
      var token = csrfToken();
      keys.forEach(function (key) { if (!serverIds.has(key)) pendingIds.add(key); });
      if (!token || !pendingIds.size || !window.fetch || saving) return;
      var batch = Array.from(pendingIds).slice(0, 200);
      saving = true;
      window.fetch(readUrl, {
        method: 'POST',
        keepalive: true,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify({ keys: batch })
      }).then(function (response) {
        saving = false;
        if (!response.ok) return;
        batch.forEach(function (key) { serverIds.add(key); pendingIds.delete(key); });
        persistServer([]);
      }).catch(function () { saving = false; });
    }
    function badge() {
      var current = document.getElementById('notifBadge') || document.getElementById('trainerNotifBadge') || button.querySelector('.notification-badge');
      if (!current) {
        current = document.createElement('span');
        current.className = 'notification-badge';
        button.appendChild(current);
      }
      return current;
    }
    function update() {
      var allItems = items();
      var unread = 0;
      allItems.forEach(function (item) {
        var isRead = readIds.indexOf(readKey(item)) !== -1;
        item.classList.toggle('notification-is-read', isRead);
        item.setAttribute('aria-label', (isRead ? 'Read: ' : 'Unread: ') + (item.textContent || '').replace(/\s+/g, ' ').trim());
        var dot = item.querySelector('.notif-dot, .trainer-notification-dot');
        if (dot) dot.hidden = isRead;
        if (!item.hidden && !isRead) unread++;
      });
      var countBadge = badge();
      countBadge.textContent = unread > 99 ? '99+' : String(unread);
      countBadge.hidden = unread === 0;
      button.setAttribute('aria-label', unread ? 'Notifications, ' + unread + ' unread' : 'Notifications, none unread');
      var countLabel = notificationControl && menu.querySelector('#notifContextMeta');
      if (countLabel && countLabel.textContent !== unread + ' unread') countLabel.textContent = unread + ' unread';
      var markAll = menu.querySelector('[data-notification-mark-all]');
      if (markAll) markAll.hidden = unread === 0;
      var total = menu.querySelector('.trainer-notification-total');
      if (total) { total.textContent = unread + ' new'; total.hidden = unread === 0; }
    }
    function markRead(readItems) {
      var newlyRead = [];
      readItems.forEach(function (item) {
        var id = readKey(item);
        if (readIds.includes(id)) return;
        readIds.push(id);
        newlyRead.push(id);
        if (seenObserver) seenObserver.unobserve(item);
        visibleOnScreen.delete(item);
      });
      if (!newlyRead.length) return;
      save();
      persistServer(newlyRead);
      update();
    }
    function bindItems() {
      items().forEach(function (item) {
        if (item.dataset.notificationBound === 'true') return;
        item.dataset.notificationBound = 'true';
        if (item.tagName !== 'BUTTON' && item.tagName !== 'A') {
          item.setAttribute('role', 'button');
          item.setAttribute('tabindex', '0');
          item.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); item.click(); }
          });
        }
        item.addEventListener('click', function () {
          markRead([item]);
        });
      });
      update();
    }

    var existingMarkAll = menu.querySelector('[data-notification-mark-all]') || document.getElementById('markAllReadBtn');
    var markAll = existingMarkAll || document.createElement('button');
    markAll.type = 'button';
    markAll.dataset.notificationMarkAll = 'true';
    if (!existingMarkAll) {
      markAll.className = 'notification-mark-all';
      markAll.textContent = 'Mark all read';
      var close = menu.querySelector('#notifCloseBtn, #trainerNotifClose');
      if (close) close.parentNode.insertBefore(markAll, close);
    }
    markAll.addEventListener('click', function () {
      var restoreFocus = document.activeElement === markAll;
      markRead(visibleItems());
      if (restoreFocus && markAll.hidden) {
        var close = menu.querySelector('#notifCloseBtn, #trainerNotifClose');
        if (close) close.focus({ preventScroll: true });
      }
    });

    document.addEventListener('artemis:notification-context-changed', function () { update(); watchVisibleItems(); });
    window.addEventListener('online', function () { persistServer([]); });

    function upgradeReadKeys() {
      items().forEach(function (item) {
        var key = item.dataset.readKey;
        if (key && !readIds.includes(key) && readIds.includes(fingerprint(item))) readIds.push(key);
      });
    }
    upgradeReadKeys();
    save();
    bindItems();
    if (window.fetch) {
      window.fetch(readUrl, { cache: 'no-store', headers: { 'Accept': 'application/json' } })
        .then(function (response) { if (response.ok) return response.json(); return { keys: [] }; })
        .then(function (data) {
          var serverKeys = Array.isArray(data.keys) ? data.keys : [];
          serverKeys.forEach(function (key) { serverIds.add(key); pendingIds.delete(key); });
          readIds = readIds.concat(serverKeys);
          upgradeReadKeys();
          var localOnly = readIds.filter(function (id) { return serverKeys.indexOf(id) === -1; });
          save();
          update();
          persistServer(localOnly.filter(function (key) { return !serverIds.has(key); }));
        })
        .catch(function () { persistServer(readIds); });
    }
    var scheduled = false;
    new MutationObserver(function () {
      if (scheduled) return;
      scheduled = true;
      window.requestAnimationFrame(function () { scheduled = false; bindItems(); });
    }).observe(menu, { childList: true, subtree: true });

    var liveUrl = menu.dataset.liveNotificationUrl;
    if (liveUrl && notificationList && window.fetch) {
      var refreshing = false;
      var stopped = false;
      async function refreshVideoNotifications() {
        if (document.hidden || refreshing || stopped) return;
        refreshing = true;
        var controller = new AbortController();
        var timeout = setTimeout(function () { controller.abort(); }, 8000);
        try {
          var response = await fetch(liveUrl, { cache: 'no-store', redirect: 'manual', signal: controller.signal });
          if (response.type === 'opaqueredirect' || response.status === 401 || response.status === 403) {
            stopped = true;
            return;
          }
          if (!response.ok) return;
          if (response.headers.get('X-Artemis-Notification-Scope') !== document.body.dataset.notificationScope) {
            stopped = true;
            return;
          }

          var template = document.createElement('template');
          template.innerHTML = await response.text();
          var incoming = Array.from(template.content.querySelectorAll('[data-live-notification]'));
          var current = Array.from(notificationList.querySelectorAll('[data-live-notification]'));
          var readsChanged = false;
          incoming.filter(function (item) { return item.hasAttribute('data-server-read'); }).forEach(function (item) {
            var key = readKey(item);
            serverIds.add(key);
            pendingIds.delete(key);
            if (!readIds.includes(key)) {
              readIds.push(key);
              readsChanged = true;
            }
          });
          var itemsChanged = incoming.length !== current.length
            || incoming.some(function (item, index) { return readKey(item) !== readKey(current[index]); });
          if (itemsChanged) {
            var existing = new Map(current.map(function (item) { return [readKey(item), item]; }));
            var nextKeys = new Set(incoming.map(readKey));
            var restoreFocus = current.some(function (item) {
              return item === document.activeElement && !nextKeys.has(readKey(item));
            });
            current.forEach(function (item) { if (!nextKeys.has(readKey(item))) item.remove(); });
            var before = notificationList.firstElementChild;
            incoming.forEach(function (item) {
              var node = existing.get(readKey(item)) || item;
              if (node !== before) notificationList.insertBefore(node, before);
              before = node.nextElementSibling;
            });
            menu.querySelector('#notifEmptyState')?.classList.toggle('hidden', visibleItems().length > 0);
            window.lucide?.createIcons();
            bindItems();
            if (restoreFocus) (menu.classList.contains('hidden') ? button : dismiss).focus({ preventScroll: true });
          }
          if (readsChanged) {
            save();
            update();
          }
          if (itemsChanged || readsChanged) watchVisibleItems();
        } catch (error) {
          // Leave the current inbox available and retry on the next check.
        } finally {
          clearTimeout(timeout);
          refreshing = false;
        }
      }
      setInterval(refreshVideoNotifications, 10000);
      document.addEventListener('visibilitychange', refreshVideoNotifications);
      window.addEventListener('focus', refreshVideoNotifications);
      window.addEventListener('online', refreshVideoNotifications);
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initNotifications);
  else initNotifications();
})();

/* Shared profile dropdown for authenticated workspaces. */
(function () {
  function initRoleProfiles() {
    var profiles = Array.prototype.slice.call(document.querySelectorAll('[data-role-profile]'));
    if (!profiles.length) return;

    function closeProfile(profile) {
      var trigger = profile.querySelector('[data-role-profile-trigger]');
      var menu = profile.querySelector('[data-role-profile-menu]');
      if (!trigger || !menu) return;
      menu.classList.add('hidden');
      trigger.setAttribute('aria-expanded', 'false');
    }
    function closeAllProfiles(except) {
      profiles.forEach(function (profile) { if (profile !== except) closeProfile(profile); });
    }
    function closeNotificationMenus() {
      ['notifDropdown', 'trainerNotifDropdown'].forEach(function (id) {
        var menu = document.getElementById(id);
        if (menu) menu.classList.add('hidden');
      });
      ['notifBtn', 'trainerNotifBtn'].forEach(function (id) {
        var trigger = document.getElementById(id);
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
      });
    }

    profiles.forEach(function (profile) {
      var trigger = profile.querySelector('[data-role-profile-trigger]');
      var menu = profile.querySelector('[data-role-profile-menu]');
      if (!trigger || !menu) return;
      trigger.addEventListener('click', function (event) {
        event.stopPropagation();
        var open = menu.classList.contains('hidden');
        closeAllProfiles(profile);
        closeNotificationMenus();
        menu.classList.toggle('hidden', !open);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      trigger.addEventListener('keydown', function (event) {
        if (event.key !== 'ArrowDown') return;
        event.preventDefault();
        if (menu.classList.contains('hidden')) trigger.click();
        menu.querySelector('[role="menuitem"]').focus();
      });
      menu.addEventListener('focusout', function (event) {
        if (event.relatedTarget && !profile.contains(event.relatedTarget)) closeProfile(profile);
      });
    });

    document.addEventListener('click', function (event) {
      if (event.target.closest('#notifBtn,#trainerNotifBtn')) {
        closeAllProfiles();
        return;
      }
      if (!event.target.closest('[data-role-profile]')) closeAllProfiles();
    }, true);
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') return;
      var trigger = document.querySelector('[data-role-profile-trigger][aria-expanded="true"]');
      if (trigger) {
        closeAllProfiles();
        trigger.focus({ preventScroll: true });
      }
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initRoleProfiles);
  else initRoleProfiles();
})();

/* Philippine time for workspace headers. */
(function () {
  var clock = document.querySelector('[data-workspace-clock]');
  if (!clock) return;

  var timeZone = clock.dataset.workspaceClock;
  var times = new Intl.DateTimeFormat('en-US', { timeZone: timeZone, hour: 'numeric', minute: '2-digit', hour12: true });
  var dates = new Intl.DateTimeFormat('en-US', { timeZone: timeZone, year: 'numeric', month: 'long', day: 'numeric' });
  var dateKeys = new Intl.DateTimeFormat('en-US', { timeZone: timeZone, year: 'numeric', month: '2-digit', day: '2-digit' });
  var dateElements = clock.closest('.workspace-topbar').querySelectorAll('[data-workspace-date]');
  var timer;

  function updateClock() {
    clearTimeout(timer);
    var now = new Date();
    clock.textContent = times.format(now);
    clock.dateTime = now.toISOString();
    var parts = Object.fromEntries(dateKeys.formatToParts(now).map(function (part) { return [part.type, part.value]; }));
    var dateKey = parts.year + '-' + parts.month + '-' + parts.day;
    dateElements.forEach(function (element) {
      if (element.dateTime === dateKey) return;
      element.dateTime = dateKey;
      element.textContent = dates.format(now);
    });
    timer = setTimeout(updateClock, 60000 - (Date.now() % 60000));
  }

  document.addEventListener('visibilitychange', function () { if (!document.hidden) updateClock(); });
  updateClock();
})();
