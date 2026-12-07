(function () {
  var form = document.getElementById('landingGalleryForm');
  if (!form) return;
  var file = document.getElementById('landingGalleryFile');
  var preview = document.getElementById('landingGalleryPreview');
  var message = document.getElementById('landingGalleryMessage');
  var objectUrl = null;
  var busy = false;
  function showMessage(text) { message.textContent = text; }
  function setBusy(value) { busy = value; form.querySelector('button[type="submit"]').disabled = value; document.querySelectorAll('[data-gallery-manage]').forEach(function (button) { if (value) { button.dataset.previousDisabled = String(button.disabled); button.disabled = true; } else { button.disabled = button.dataset.previousDisabled === 'true'; } }); }
  function refresh() { window.location.assign(form.action.replace(/\/admin\/landing-gallery$/, '/admin/dashboard?section=settings#landingGalleryManager')); }
  file.addEventListener('change', function () {
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    var image = file.files[0];
    preview.hidden = !image;
    if (image) { objectUrl = URL.createObjectURL(image); preview.src = objectUrl; }
  });
  async function send(url, payload) {
    var response = await fetch(url, { method:'POST', headers:{'Accept':'application/json'}, body:payload });
    if (response.redirected) throw new Error('Your session expired. Sign in again before changing the gallery.');
    var result = await response.json().catch(function () { return {message:'Unable to save. Please reload the page and try again.'}; });
    if (!response.ok) throw new Error(result.errors ? Object.values(result.errors).flat().join(' ') : result.message || 'Unable to save the gallery.');
    refresh();
  }
  form.addEventListener('submit', async function (event) {
    event.preventDefault(); if (busy) return;
    if (file.files[0] && file.files[0].size > 5 * 1024 * 1024) { showMessage('Choose an image smaller than 5 MB.'); return; }
    setBusy(true); showMessage('Uploading photo…');
    try { await send(form.action, new FormData(form)); } catch (error) { showMessage(error.message); setBusy(false); }
  });
  document.querySelectorAll('[data-gallery-manage]').forEach(function (button) {
    button.addEventListener('click', async function () {
      if (busy) return;
      if (button.dataset.galleryManage === 'remove' && !window.confirm('Remove this photo from the public gallery?')) return;
      var data = new FormData(); data.append('_token', form.querySelector('[name="_token"]').value); data.append('id', button.dataset.photoId); data.append('action', button.dataset.galleryManage);
      setBusy(true); showMessage('Saving gallery…');
      try { await send(form.action + '/manage', data); } catch (error) { showMessage(error.message); setBusy(false); }
    });
  });
})();
