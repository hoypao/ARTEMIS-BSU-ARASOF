(function () {
  'use strict';
  var board = document.querySelector('[data-progress-url]');
  if (!board) return;
  var boards = Array.from(document.querySelectorAll('[data-progress-url]'));
  var labels = { complete: 'Completed', current: 'Current stage', action: 'Action needed', closed: 'Not approved', upcoming: 'Upcoming' };
  var busy = false;
  var ended = false;
  var checked = 0;
  var needsReload = false;
  var listChanged = false;
  var escape = function (value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' }[c]; }); };
  function stepsHtml(steps, notStarted) {
    return steps.map(function (step) {
      return '<li class="is-' + escape(step.state) + '"' + (['current','action','closed'].includes(step.state) ? ' aria-current="step"' : '') + '><b>' + (step.state === 'complete' ? '<i data-lucide="check" aria-hidden="true"></i>' : step.number) + '</b><span>' + escape(step.label) + '<small>' + escape(notStarted ? 'Not started' : labels[step.state]) + '</small></span></li>';
    }).join('');
  }
  function statusHtml(status) {
    return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium" style="background:' + (window.STATUS_BG[status] || '#f1f3f5') + ';color:' + (window.STATUS_TEXT[status] || '#374151') + '"><span class="w-1.5 h-1.5 rounded-full" style="background:' + (window.STATUS_COLORS[status] || '#64748b') + '"></span>' + escape(status) + '</span>';
  }
  window.StudentJourney = {
    progressHtml: function (app) { return '<ol class="student-journey-stages" aria-label="Application stages">' + stepsHtml(app.steps || []) + '</ol>'; }
  };
  function updateSpotlight(board) {
    var picker = board.querySelector('[data-journey-picker]');
    var benefits = board.querySelector('[data-approved-benefits]');
    var app = benefits ? (picker ? window.APPLICATIONS.find(function (record) { return record.id === Number(picker.value); }) : window.APPLICATIONS[0])
      : window.APPLICATIONS.find(function (record) { return record.typeCode === 'audition_recruitment'; });
    if (!app) return;
    if (benefits) benefits.hidden = !(app.typeCode === 'audition_recruitment' && app.stage === 5 && app.status === 'Approved');
    board.querySelector('[data-journey-summary]').innerHTML = '<div class="student-journey-record"><div><strong>' + escape(app.code) + '</strong><span>' + escape(app.group || app.type) + '</span></div>' + statusHtml(app.status) + '</div>';
    board.querySelector('[data-journey-stages]').innerHTML = stepsHtml(app.steps);
    board.querySelector('[data-journey-action]').textContent = app.studentAction;
    var last = app.history[app.history.length - 1];
    board.querySelector('[data-journey-updated]').textContent = last ? 'Updated ' + last.date : '';
  }
  boards.forEach(function (panel) {
    var picker = panel.querySelector('[data-journey-picker]');
    if (picker) picker.addEventListener('change', function () {
      updateSpotlight(panel);
      if (window.lucide) lucide.createIcons();
    });
  });
  function showSync(message, stale) {
    boards.forEach(function (panel) {
      var sync = panel.querySelector('[data-progress-sync]');
      sync.classList.toggle('is-stale', stale);
      sync.textContent = message;
    });
  }
  function updateRecord(app) {
    document.querySelectorAll('[data-progress-status="' + app.id + '"]').forEach(function (node) { node.innerHTML = statusHtml(app.status); });
    document.querySelectorAll('[data-progress-bars="' + app.id + '"]').forEach(function (node) {
      node.innerHTML = app.steps.map(function (step) { return '<span class="is-' + escape(step.state) + '" title="' + escape(step.label + ' · ' + labels[step.state]) + '"></span>'; }).join('');
    });
    document.querySelectorAll('[data-progress-label="' + app.id + '"]').forEach(function (node) { node.textContent = app.steps[app.stage - 1].label; });
    document.querySelectorAll('[data-progress-app="' + app.id + '"]').forEach(function (row) {
      var owner = row.querySelector('[data-progress-owner]');
      var next = row.querySelector('[data-progress-next]');
      if (owner) owner.textContent = app.owner;
      if (next) next.textContent = app.nextAction;
      row.dataset.search = [app.code, app.type, app.status, app.owner].join(' ').toLowerCase();
    });
    var evidence = document.getElementById('application-evidence-' + app.id);
    if (evidence) evidence.style.display = app.actionRequired ? '' : 'none';
    var modal = document.getElementById('viewAppModal');
    if (modal && !modal.classList.contains('hidden') && Number(modal.dataset.applicationId) === app.id && window.renderViewApplication) window.renderViewApplication(app);
  }
  function updateCounts() {
    var counts = { total: window.APPLICATIONS.length, open: 0, review: 0 };
    var types = {};
    window.APPLICATIONS.forEach(function (app) {
      counts[app.status] = (counts[app.status] || 0) + 1;
      if (['Pending','Under Review','Evaluation','Incomplete'].includes(app.status)) counts.open++;
      if (['Under Review','Evaluation'].includes(app.status)) counts.review++;
      types[app.type] = (types[app.type] || 0) + 1;
    });
    document.querySelectorAll('[data-student-count]').forEach(function (node) { node.textContent = counts[node.dataset.studentCount] || 0; });
    if (window.Chart && Chart.getChart) {
      var statusChart = Chart.getChart('statusDonut');
      if (statusChart) { statusChart.data.datasets[0].data = statusChart.data.labels.map(function (label) { return counts[label] || 0; }); statusChart.update('none'); }
      var typeChart = Chart.getChart('typeBar');
      if (typeChart) { typeChart.data.labels = Object.keys(types); typeChart.data.datasets[0].data = Object.values(types); typeChart.update('none'); }
    }
  }
  async function refresh() {
    if (busy || ended || document.hidden || Date.now() - checked < 1500) return;
    busy = true;
    var controller = new AbortController();
    var timeout = setTimeout(function () { controller.abort(); }, 12000);
    try {
      var response = await fetch(board.dataset.progressUrl, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' }, signal: controller.signal });
      if (response.redirected || response.status === 401 || response.status === 403) { ended = true; throw new Error('session'); }
      if (!response.ok) throw new Error('refresh');
      var snapshot = await response.json();
      if (String(snapshot.studentId) !== board.dataset.studentId) { ended = true; throw new Error('session'); }
      if (!Array.isArray(snapshot.applications)) throw new Error('format');
      var old = new Map(window.APPLICATIONS.map(function (app) { return [app.id, app]; }));
      var incoming = new Map(snapshot.applications.map(function (app) { return [app.id, app]; }));
      var changed = snapshot.applications.filter(function (app) { return JSON.stringify(old.get(app.id)) !== JSON.stringify(app); });
      if (old.size !== incoming.size || snapshot.applications.some(function (app) { return !old.has(app.id); })) listChanged = true;
      window.APPLICATIONS = snapshot.applications;
      needsReload = listChanged || snapshot.applications.some(function (app) { return app.actionRequired && !document.getElementById('application-evidence-' + app.id); });
      if (changed.length) {
        changed.forEach(updateRecord);
        boards.forEach(updateSpotlight); updateCounts();
        if (window.lucide) lucide.createIcons();
      }
      checked = Date.now();
      showSync(needsReload ? 'Application changed · Reload for new records or forms' : 'Checked ' + new Date(snapshot.checkedAt).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }), false);
    } catch (error) {
      showSync(ended ? 'Session changed · Reload to continue' : 'Could not refresh · Showing last update', true);
    } finally { clearTimeout(timeout); busy = false; }
  }
  setInterval(refresh, 30000);
  window.addEventListener('focus', refresh);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });
})();
