(() => {
  'use strict';

  const panel = document.getElementById('auditionDriveMedia');
  if (!panel) return;
  const form = panel.closest('form');
  const choice = form.elements.save_to_my_drive;
  const status = panel.querySelector('[data-drive-status]');
  const attachments = [
    { input: form.elements.audition_headshot, link: form.elements.audition_photo_link, limit: 5, label: 'photo' },
    { input: form.elements.audition_video, link: form.elements.audition_video_link, limit: 100, label: 'video' }
  ];
  const driveFileLink = /^https:\/\/drive\.google\.com\/file\/d\/[A-Za-z0-9_-]+\/view(?:\?[A-Za-z0-9_=&%-]{1,300})?$/;
  for (const { input, link } of attachments) {
    let hadAttachment = Boolean(input.files.length);
    input.addEventListener('change', () => {
      if (hadAttachment) link.value = '';
      hadAttachment = Boolean(input.files.length);
      link.setCustomValidity('');
      status.textContent = '';
    });
    link.addEventListener('input', () => {
      link.setCustomValidity('');
      status.textContent = '';
    });
    form.addEventListener('reset', () => {
      hadAttachment = false;
      link.setCustomValidity('');
    });
  }
  form.addEventListener('reset', () => {
    status.textContent = '';
    panel.open = false;
  });
  form.addEventListener('submit', event => {
    for (const { input, link, label } of attachments) {
      if (link.disabled || !link.value) continue;
      const message = !driveFileLink.test(link.value.trim())
        ? `Use the Google Drive file link for the ${label}.`
        : label === 'photo' && !input.files.length ? 'Attach the same photo above so ARTEMIS can review it.' : '';
      if (!message) continue;
      event.preventDefault();
      event.stopImmediatePropagation();
      panel.open = true;
      status.textContent = message;
      link.setCustomValidity(message);
      link.reportValidity();
      return;
    }
  }, true);
  if (!choice) return;

  const scope = 'https://www.googleapis.com/auth/drive.file';
  const api = 'https://www.googleapis.com/drive/v3';
  const upload = 'https://www.googleapis.com/upload/drive/v3/files';
  const fileIds = new WeakMap();
  let sdkLoading;
  let busy = false;
  let submitting = false;

  function loadGoogle() {
    if (window.google?.accounts?.oauth2) return Promise.resolve();
    if (!sdkLoading) sdkLoading = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = 'https://accounts.google.com/gsi/client';
      script.onload = resolve;
      script.onerror = () => {
        script.remove();
        sdkLoading = null;
        reject(new Error('Google sign-in could not load. Check your connection or paste your Drive links.'));
      };
      document.head.appendChild(script);
    });
    return sdkLoading;
  }

  choice.addEventListener('change', () => {
    status.textContent = '';
    if (choice.checked) loadGoogle().catch(error => {
      if (choice.checked && !choice.disabled) status.textContent = error.message;
    });
  });

  function askGoogle() {
    return new Promise((resolve, reject) => {
      const oauth = window.google.accounts.oauth2;
      oauth.initTokenClient({
        client_id: panel.dataset.clientId,
        scope,
        include_granted_scopes: false,
        callback: result => {
          if (result.access_token && oauth.hasGrantedAllScopes(result, scope)) resolve(result.access_token);
          else reject(new Error('Drive permission is required to save these files. You can retry or use the file links.'));
        },
        error_callback: () => reject(new Error('Google sign-in did not finish. Allow the popup and retry.'))
      }).requestAccessToken({ prompt: 'select_account' });
    });
  }

  async function driveRequest(url, options) {
    const response = await fetch(url, { ...options, signal: AbortSignal.timeout(180000) });
    if (!response.ok) throw new Error('Drive could not finish the upload (' + response.status + '). Retry or paste a Drive file link.');
    return response;
  }

  async function saveFile(file, token, owner) {
    const headers = { Authorization: 'Bearer ' + token };
    let saved = fileIds.get(file);
    if (!saved || saved.owner !== owner) {
      const ids = await (await driveRequest(api + '/files/generateIds?count=1', { headers })).json();
      if (!ids.ids?.[0]) throw new Error('Drive did not allocate a file. Please retry.');
      saved = { owner, id: ids.ids[0] };
      fileIds.set(file, saved);
    } else {
      // Recover a completed upload even when the browser missed the final response.
      const existing = await fetch(api + '/files/' + encodeURIComponent(saved.id) + '?fields=id,size,trashed', { headers, signal: AbortSignal.timeout(15000) });
      if (existing.ok) {
        const meta = await existing.json();
        if (!meta.trashed && Number(meta.size) === file.size) return saved.id;
        throw new Error('The uploaded Drive file changed. Select the attachment again.');
      }
      if (existing.status !== 404) throw new Error('Drive could not check the previous upload. Please retry.');
    }

    const mediaType = file.type || 'application/octet-stream';
    const start = await driveRequest(upload + '?uploadType=resumable&fields=id,size', {
      method: 'POST',
      headers: { ...headers, 'Content-Type': 'application/json', 'X-Upload-Content-Type': mediaType },
      body: JSON.stringify({ id: saved.id, name: file.name, mimeType: mediaType })
    });
    const location = new URL(start.headers.get('Location') || 'about:blank');
    if (location.origin !== 'https://www.googleapis.com') throw new Error('Drive returned an invalid upload session.');
    const completed = await (await driveRequest(location.href, {
      method: 'PUT', headers: { 'Content-Type': mediaType }, body: file
    })).json();
    if (completed.id !== saved.id || Number(completed.size) !== file.size) throw new Error('Drive has not confirmed the complete file. Retry to check it.');
    return saved.id;
  }

  function reportDriveUpload(phase, message) {
    const handled = !form.dispatchEvent(new CustomEvent('artemis:drive-upload', {
      detail: { phase, message }, cancelable: true
    }));
    status.textContent = !handled || phase === 'ready' ? message : '';
    return handled;
  }

  form.addEventListener('submit', async event => {
    if (submitting || choice.disabled || !choice.checked) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    if (busy) return;
    panel.open = true;
    const selected = attachments.filter(slot => !slot.input.disabled && slot.input.files.length);
    if (!selected.length) {
      reportDriveUpload('error', 'Choose a photo or performance video first.');
      choice.focus();
      return;
    }
    const invalid = selected.find(slot => !slot.input.files[0].size || slot.input.files[0].size > slot.limit * 1024 * 1024);
    if (invalid) {
      reportDriveUpload('error', 'Select a nonempty ' + invalid.label + ' of up to ' + invalid.limit + ' MB.');
      choice.focus();
      return;
    }

    busy = true;
    form.inert = !reportDriveUpload('start', 'Choose the Google account where you want to keep your files.');
    try {
      await loadGoogle();
      const token = await askGoogle();
      const about = await (await driveRequest(api + '/about?fields=user(permissionId)', {
        headers: { Authorization: 'Bearer ' + token }
      })).json();
      const owner = about.user?.permissionId;
      if (!owner) throw new Error('Drive could not identify the destination account.');
      for (const slot of selected) {
        reportDriveUpload('progress', 'Saving your ' + slot.label + ' to My Drive…');
        const id = await saveFile(slot.input.files[0], token, owner);
        slot.link.value = 'https://drive.google.com/file/d/' + encodeURIComponent(id) + '/view';
      }
      form.inert = false;
      reportDriveUpload('ready', 'Files saved to My Drive.');
      submitting = true;
      try { form.requestSubmit(event.submitter || undefined); }
      finally { submitting = false; }
    } catch (error) {
      reportDriveUpload('error', error.message || 'Upload interrupted. Your application is still open.');
    } finally {
      busy = false;
      form.inert = false;
    }
  }, true);
})();
