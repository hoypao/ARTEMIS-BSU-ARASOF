// Independent practice scores never enter the official evaluation form or storage.
document.querySelectorAll('[data-reference-open]').forEach(button => {
  const dialog = document.getElementById(button.dataset.referenceOpen);
  if (!dialog) return;
  const form = dialog.querySelector('form');
  const rows = Array.from(form.querySelectorAll('[data-reference-row]'));
  const result = form.querySelector('[data-reference-result]');
  const submit = form.querySelector('[type=submit]');
  const hint = result.textContent;
  const fmt = n => Number(n.toFixed(2)).toString();
  button.addEventListener('click', () => dialog.showModal());
  dialog.querySelector('[data-reference-close]').addEventListener('click', () => dialog.close());
  form.addEventListener('submit', event => {
    event.preventDefault();
    if (submit.disabled || !form.reportValidity()) return;
    let human = 0, ai = 0, difference = 0;
    for (const row of rows) {
      const input = row.querySelector('input');
      const rating = input.valueAsNumber;
      const model = Number(row.dataset.points);
      const gap = Math.abs(model - rating);
      row.querySelector('[data-model]').textContent = fmt(model);
      row.querySelector('[data-gap]').textContent = fmt(gap);
      input.readOnly = true;
      human += rating;
      ai += model;
      difference += gap;
    }
    result.textContent = 'You scored ' + fmt(human) + '/100. AI scored ' + fmt(ai) +
      '/100. Average absolute gap per criterion is ' + fmt(difference / rows.length) + ' out of 20. No rating saved.';
    submit.disabled = true;
    result.scrollIntoView({block:'nearest'});
  });
  dialog.addEventListener('close', () => {
    const video = dialog.querySelector('video');
    video.pause();
    video.currentTime = 0;
    form.reset();
    rows.forEach(row => {
      row.querySelector('input').readOnly = false;
      row.querySelector('[data-model]').textContent = '—';
      row.querySelector('[data-gap]').textContent = '—';
    });
    result.textContent = hint;
    submit.disabled = false;
  });
});
