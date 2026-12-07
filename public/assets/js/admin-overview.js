/* Live overview only; existing modules still own their records and workflow actions. */
(function () {
  'use strict';
  var overview = document.getElementById('adminOverview');
  if (!overview) return;
  var dashboard = overview.closest('[data-section="dashboard"]');
  var refreshButton = document.getElementById('overviewRefresh');
  var status = document.getElementById('overviewSyncStatus');
  var endpoint = new URL(overview.dataset.attentionUrl, window.location.href);
  var adminPrefix = endpoint.pathname.replace(/\/dashboard\/attention$/, '/');
  var nativeFetch = window.fetch;
  var inFlight = false, queued = false, refreshTimer;
  function element(tag, text, className) {
    var node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
  }
  function icon(name) { var node = element('i'); node.dataset.lucide = name; return node; }
  function priorityButton(item, expanded) {
    var button = element('button', undefined, expanded ? 'is-' + item.tone : 'overview-priority is-' + item.tone);
    button.type = 'button'; button.dataset.sectionLink = item.section; button.title = item.note;
    if (expanded) {
      var symbol = element('span'); symbol.append(icon(item.icon)); button.append(symbol);
      var copy = element('span'); copy.append(element('strong', item.label), element('small', item.note)); button.append(copy);
    } else button.append(icon(item.icon), element('span', item.label));
    button.append(element('b', String(item.value)), icon(expanded ? 'arrow-up-right' : 'chevron-right'));
    return button;
  }
  function render(data) {
    if (!Array.isArray(data.priorities) || !Array.isArray(data.kpis)) throw new Error('Invalid overview response');
    document.getElementById('overviewAttentionCount').textContent = data.areaCount;
    document.getElementById('overviewAttentionLabel').textContent = (data.areaCount === 1 ? 'area needs' : 'areas need') + ' follow-up';
    document.getElementById('overviewOpenApplications').textContent = data.openApplications;
    document.getElementById('overviewOverdueApplications').textContent = data.overdueApplications;
    var top = document.getElementById('overviewAttentionItems');
    var queue = document.querySelector('#overviewPriorityQueue .admin-priority-list');
    top.replaceChildren(); queue.replaceChildren();
    if (!data.priorities.length) {
      var empty = element('div', undefined, 'admin-command-all-clear');
      var copy = element('span'); copy.append(element('strong', 'All caught up'), element('small', 'No recorded follow-up areas.'));
      empty.append(icon('circle-check-big'), copy); top.append(empty); queue.append(empty.cloneNode(true));
    } else {
      data.priorities.slice(0, 3).forEach(function (item) { top.append(priorityButton(item, false)); });
      data.priorities.forEach(function (item) { queue.append(priorityButton(item, true)); });
    }
    data.kpis.forEach(function (metric) {
      var card = document.querySelector('.admin-command-kpi[data-section-link="' + metric[4] + '"]');
      if (!card) return;
      var copy = card.children[1];
      copy.querySelector('strong').textContent = metric[1];
      copy.querySelector('b').textContent = metric[0];
      copy.querySelector('small').textContent = metric[2];
    });
    if (data.analytics && window.refreshOcaDashboardAnalytics) window.refreshOcaDashboardAnalytics(data.analytics);
    var time = new Date(data.updatedAt);
    status.textContent = 'Updated ' + time.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    overview.dataset.updatedAt = data.updatedAt;
    overview.dataset.syncState = 'current';
    if (window.lucide) window.lucide.createIcons();
  }
  function isVisible() { return !document.hidden && dashboard.getClientRects().length > 0; }
  async function refresh(force) {
    if (!force && !isVisible()) return;
    if (inFlight) { queued = true; return; }
    inFlight = true; refreshButton.disabled = true; overview.dataset.syncState = 'loading';
    var controller = new AbortController();
    var timeout = setTimeout(function () { controller.abort(); }, 15000);
    try {
      var response = await nativeFetch(endpoint.href, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store', signal: controller.signal });
      if (!response.ok || !/application\/json/i.test(response.headers.get('Content-Type') || '')) throw new Error('Refresh unavailable');
      render(await response.json());
    } catch (error) {
      status.textContent = 'Could not refresh · try again';
      overview.dataset.syncState = 'error';
    } finally {
      clearTimeout(timeout); inFlight = false; refreshButton.disabled = false;
      if (queued) { queued = false; schedule(true); }
    }
  }
  function schedule(force) {
    clearTimeout(refreshTimer);
    refreshTimer = setTimeout(function () { refresh(force); }, 350);
  }
  refreshButton.addEventListener('click', function () { refresh(true); });
  overview.addEventListener('click', function (event) {
    if (!event.target.closest('[data-overview-all]')) return;
    var queue = document.getElementById('overviewPriorityQueue');
    var disclosure = queue.closest('details');
    if (disclosure) disclosure.open = true;
    queue.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    queue.focus({ preventScroll: true });
  });
  // Observe successful admin writes without changing their response or UI handlers.
  window.fetch = function (input, options) {
    var args = arguments, context = this;
    return nativeFetch.apply(context, args).then(function (response) {
      try {
        var url = new URL(typeof input === 'string' || input instanceof URL ? input : input.url, window.location.href);
        var method = String(options && options.method || input && input.method || 'GET').toUpperCase();
        if (url.origin === endpoint.origin && url.pathname.indexOf(adminPrefix) === 0 && !['GET', 'HEAD', 'OPTIONS'].includes(method) && response.ok) {
          response.clone().json().then(function (body) { if (!body.error && body.success !== false) schedule(true); }).catch(function () {});
        }
      } catch (error) { /* The original response remains available to its caller. */ }
      return response;
    });
  };
  new MutationObserver(function () { if (isVisible()) schedule(false); }).observe(dashboard, { attributes: true, attributeFilter: ['class'] });
  document.addEventListener('visibilitychange', function () { if (isVisible()) schedule(false); });
  window.addEventListener('focus', function () { if (isVisible()) schedule(false); });
  setInterval(function () { refresh(false); }, 30000);
  render(JSON.parse(document.getElementById('overviewInitialData').textContent));
})();
