(() => {
  'use strict';
  const one = (selector, root = document) => root.querySelector(selector);
  const all = (selector, root = document) => [...root.querySelectorAll(selector)];
  const reveal = el => {
    if (!el) return;
    if (!el.hasAttribute('tabindex')) el.tabIndex = -1;
    el.focus({ preventScroll: true });
    el.scrollIntoView({ block: 'start', behavior: 'instant' });
  };
  all('[data-jump]').forEach(button => button.addEventListener('click', () => {
    requestAnimationFrame(() => reveal(document.getElementById(button.dataset.jump)));
  }));
  const benefits = one('[data-benefits]');
  if (benefits) {
    const choices = all('.ar-choice', benefits);
    choices.forEach(choice => choice.addEventListener('click', () => {
      choices.forEach(btn => {
        btn.setAttribute('aria-pressed', String(btn === choice));
        document.getElementById(btn.getAttribute('aria-controls')).hidden = btn !== choice;
      });
      if (matchMedia('(max-width: 900px)').matches) reveal(document.getElementById(choice.getAttribute('aria-controls')));
    }));
    all('[data-benefit-apply]').forEach(btn => btn.addEventListener('click', () => {
      openApplyFlow(btn);
      one('.apptype-btn[data-type-code="' + btn.dataset.benefitApply + '"]')?.click();
    }));
  }

  one('[data-toggle-session]')?.addEventListener('click', e => {
    const form = one('#newTraining');
    form.hidden = !form.hidden;
    e.currentTarget.setAttribute('aria-expanded', String(!form.hidden));
    if (!form.hidden) one('input[name="title"]', form).focus();
  });
  one('[data-session-select]')?.addEventListener('change', e => {
    if (e.target.value) location.assign(e.target.value);
  });
  const report = one('[data-attendance-report]');
  if (report) {
    const rows = all('[data-report-status]', report);
    const filter = () => {
      const query = one('[data-report-search]', report).value.trim().toLowerCase();
      const status = one('[data-report-filter]', report).value;
      let shown = 0;
      rows.forEach(row => {
        row.hidden = (!!status && row.dataset.reportStatus !== status) || !row.cells[0].textContent.toLowerCase().includes(query);
        if (!row.hidden) shown++;
      });
      one('[data-report-count]', report).textContent = shown + ' of ' + rows.length + ' members';
    };
    one('[data-report-search]', report).addEventListener('input', filter);
    one('[data-report-filter]', report).addEventListener('change', filter);
  }
  one('[data-roster-search]')?.addEventListener('input', e => {
    const query = e.target.value.trim().toLowerCase();
    all('[data-person]').forEach(row => { row.hidden = !row.dataset.index.toLowerCase().includes(query); });
    one('[data-roster-empty]').hidden = !!one('[data-person]:not([hidden])');
  });

  // Keep validation feedback next to the original form even inside a dashboard tab.
  all('.ar-panel form[method="post"]').forEach(form => form.addEventListener('submit', async e => {
    e.preventDefault();
    const submit = e.submitter || one('button', form);
    if (submit.disabled) return;
    const body = new FormData(form);
    if (submit.name) body.set(submit.name, submit.value);
    submit.disabled = true;
    try {
      // Roster submit buttons named "action" shadow the form.action property.
      const endpoint = form.getAttribute('action') || location.href;
      const response = await fetch(endpoint, { method: 'POST', body, headers: { Accept: 'application/json' } });
      if (response.redirected) throw Error('Session expired. Refresh and sign in again.');
      const result = await response.json().catch(() => ({}));
      if (response.ok && result.redirect) {
        location.assign(result.redirect);
        return;
      }
      throw Error(response.status === 422 && result.message ? result.message : 'Unable to save (HTTP ' + response.status + '). Refresh and check the latest record.');
    } catch (error) {
      let alert = one('[role="alert"]', form);
      if (!alert) {
        alert = document.createElement('p');
        alert.className = 'ar-note bad';
        alert.setAttribute('role', 'alert');
        form.append(alert);
      }
      alert.textContent = error.message;
      submit.disabled = false;
    }
  }));

  const scanner = one('[data-scanner]');
  if (!scanner) return;
  const camera = one('[data-camera]', scanner);
  const message = one('[data-scan-message]', scanner);
  const video = one('video', scanner);
  const imageInput = one('[data-read-qr]', scanner);
  const canvas = document.createElement('canvas');
  const context = canvas.getContext('2d', { willReadFrequently: true });
  let stream, mode = 'in', busy = false, startId = 0, lastToken, lastSeen = 0;
  const say = (text, tone = '') => {
    message.className = 'ar-note ' + tone;
    message.textContent = text;
  };
  function stop() {
    startId++;
    stream?.getTracks().forEach(track => track.stop());
    stream = null;
    video.srcObject = null;
    video.hidden = true;
    one('span', camera).textContent = 'Start scanner';
  }
  const modes = all('[data-mode]', scanner);
  modes.forEach(btn => btn.addEventListener('click', () => {
    if (busy || mode === btn.dataset.mode) return;
    stop();
    lastToken = null;
    mode = btn.dataset.mode;
    modes.forEach(b => {
      b.classList.toggle('soft', btn !== b);
      b.setAttribute('aria-pressed', String(b === btn));
    });
    say('Time ' + mode + ' selected. Start the scanner or choose a QR image.');
  }));
  function decode(source, width, height) {
    const scale = Math.min(1, 1000 / Math.max(width, height));
    canvas.width = Math.round(width * scale);
    canvas.height = Math.round(height * scale);
    context.drawImage(source, 0, 0, canvas.width, canvas.height);
    const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
    return window.jsQR(pixels.data, pixels.width, pixels.height)?.data;
  }
  async function scan(token) {
    if (busy) return;
    if (!/^[a-f0-9]{48}$/i.test(token)) return say('Use the personal QR from My RPAG.', 'bad');
    busy = true;
    say('Saving time ' + mode + '…');
    try {
      const response = await fetch(scanner.dataset.url, {
        method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json',
          'X-CSRF-TOKEN': one('input[name="_token"]', scanner.closest('.ar-panel')).value },
        body: JSON.stringify({ token, mode })
      });
      const data = await response.json();
      if (!response.ok) return say(response.status === 422 ? data.message : 'Refresh and check the roster.', 'bad');
      const row = one('[data-person="' + data.id + '"]');
      if (!row) return location.reload();
      one('[data-label]', row).textContent = data.label;
      one('[data-label]', row).className = 'ar-pill ' + data.tone;
      one('[data-times]', row).textContent = data.times;
      one('[data-duration]', row).textContent = data.duration;
      one('[data-excuse]', row)?.remove();
      one('[data-present]').textContent = all('[data-label].good').length;
      one('[data-review]').textContent = all('[data-label].wait').length;
      // The report shares the dashboard page with the scanner. Refresh its snapshot on tab change.
      if (report) report.dataset.stale = 'true';
      say(data.message, 'good');
    } catch {
      say('Could not confirm this scan. Refresh to check the roster before trying again.', 'bad');
    } finally { busy = false; }
  }
  async function frame(id) {
    if (!stream || id !== startId) return;
    if (!scanner.getClientRects().length) return stop();
    if (video.readyState >= 2 && !busy) {
      const token = decode(video, video.videoWidth, video.videoHeight);
      if (token && (token !== lastToken || Date.now() - lastSeen > 2500)) {
        lastToken = token;
        await scan(token);
      }
      if (token) lastSeen = Date.now();
    }
    setTimeout(() => frame(id), 250);
  }
  camera.addEventListener('click', async () => {
    if (stream) return stop();
    const id = ++startId;
    try {
      const active = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
      if (id !== startId || document.hidden || !scanner.getClientRects().length) {
        active.getTracks().forEach(t => t.stop());
        return;
      }
      stream = active;
      video.srcObject = active;
      video.hidden = false;
      await video.play();
      one('span', camera).textContent = 'Stop scanner';
      say('Ready for time ' + mode + '. Hold the QR inside the frame.');
      frame(id);
    } catch {
      stop();
      say('Allow camera access or select a QR image instead.', 'bad');
    }
  });
  imageInput.addEventListener('change', async () => {
    const file = imageInput.files[0];
    if (!file) return;
    stop();
    try {
      const image = await createImageBitmap(file);
      const token = decode(image, image.width, image.height);
      image.close();
      if (token) await scan(token);
      else say('No QR detected. Choose a clear image.', 'bad');
    } catch { say('Unable to read this image. Try a PNG or JPEG.', 'bad'); }
    imageInput.value = '';
  });
  window.addEventListener('pagehide', stop);
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });
})();
