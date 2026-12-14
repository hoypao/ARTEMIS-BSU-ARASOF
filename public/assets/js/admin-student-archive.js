(function () {
  'use strict';

  const workspace = document.getElementById('studentArchiveWorkspace');
  if (!workspace) return;

  const archiveUrl = new URL(workspace.dataset.archiveUrl, window.location.origin);
  const paneUrl = new URL(workspace.dataset.archivePane, window.location.origin);
  const statusBox = workspace.querySelector('[data-archive-status]');
  const statusText = statusBox.querySelector('[role="status"]');
  const retry = statusBox.querySelector('[data-archive-retry]');
  let content = workspace.querySelector('[data-student-archive-content]');
  let pending;
  let nextUrl = new URL(window.location.href);

  function isArchive(url) {
    return url.origin === archiveUrl.origin && url.pathname === archiveUrl.pathname &&
      url.searchParams.get('section') === 'student-archive';
  }

  function updateAddress(url) {
    window.history.replaceState(window.history.state, '', url.pathname + url.search);
  }

  async function loadArchive(url, focusSelector) {
    nextUrl = url;
    pending?.abort();
    const request = new AbortController();
    pending = request;
    const endpoint = new URL(paneUrl);
    for (const key of ['sr_code', 'archive_filter', 'archive_page']) {
      if (url.searchParams.has(key)) endpoint.searchParams.set(key, url.searchParams.get(key));
    }
    workspace.setAttribute('aria-busy', 'true');
    statusText.textContent = 'Loading student records…';
    statusBox.hidden = false;
    retry.hidden = true;

    try {
      const response = await fetch(endpoint, {
        headers: { Accept: 'text/html' },
        cache: 'no-store',
        signal: request.signal,
      });
      if (!response.ok || response.redirected) throw new Error('Archive request unavailable');
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const fragment = page.querySelector('[data-student-archive-content][data-archive-loaded]');
      if (!fragment) throw new Error('Missing student archive content');
      if (pending !== request) return;
      content.replaceWith(fragment);
      content = fragment;
      if (window.lucide) window.lucide.createIcons();
      updateAddress(url);
      statusBox.hidden = true;
      const heading = focusSelector && (content.querySelector(focusSelector) ||
        content.querySelector('#studentArchiveLookupTitle'));
      if (heading) {
        heading.tabIndex = -1;
        heading.focus();
      }
    } catch (error) {
      if (pending !== request) return;
      statusText.textContent = 'Could not load the Student Archive. Check your OCA session and try again.';
      retry.hidden = false;
    } finally {
      if (pending === request) {
        pending = null;
        workspace.removeAttribute('aria-busy');
      }
    }
  }

  document.addEventListener('artemis:admin-section', event => {
    const { section, previousSection } = event.detail;
    if (section === 'student-archive') {
      const current = new URL(window.location.href);
      loadArchive(isArchive(current) ? current : archiveUrl);
      return;
    }
    if (previousSection !== 'student-archive') return;
    pending?.abort();
    pending = null;
    workspace.removeAttribute('aria-busy');
    statusBox.hidden = true;
    const current = new URL(window.location.href);
    if (current.searchParams.get('section') === 'student-archive') {
      for (const key of ['section', 'sr_code', 'archive_filter', 'archive_page']) current.searchParams.delete(key);
      updateAddress(current);
    }
  });

  workspace.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('.student-archive-filters a, .student-archive-list a, .student-archive-pagination a');
    if (!link || link.target || !isArchive(new URL(link.href))) return;
    event.preventDefault();
    loadArchive(new URL(link.href), link.closest('.student-archive-list') ? '#studentArchiveHistoryTitle' : '#studentArchiveDirectoryTitle');
  });

  workspace.addEventListener('submit', event => {
    if (!event.target.matches('form.student-archive-form')) return;
    event.preventDefault();
    const url = new URL(event.target.action);
    url.search = new URLSearchParams(new FormData(event.target));
    loadArchive(url, '#studentArchiveResultTitle');
  });

  retry.addEventListener('click', () => loadArchive(nextUrl, '#studentArchiveDirectoryTitle'));
})();
