(() => {
  'use strict';

  const dialog = document.getElementById('auditionCreateDialog');
  const openButton = document.getElementById('createAuditionBtn');
  if (!dialog || !openButton) return;

  openButton.addEventListener('click', () => dialog.showModal());
  dialog.querySelectorAll('[data-close-audition]').forEach(button => {
    button.addEventListener('click', () => dialog.close());
  });
  dialog.addEventListener('close', () => openButton.focus());
  // Reveal any invalid field inside a collapsed optional section before focus.
  dialog.addEventListener('invalid', event => {
    const section = event.target.closest('details');
    if (section) section.open = true;
  }, true);

  const rule = document.getElementById('auditionCompletionRule');
  const minimumField = document.getElementById('auditionMinimumField');
  const updateRule = () => {
    const usesMinimum = rule.value === 'minimum_count';
    minimumField.hidden = !usesMinimum;
    minimumField.querySelector('input').disabled = !usesMinimum;
    minimumField.querySelector('input').required = usesMinimum;
  };
  rule.addEventListener('change', updateRule);
  updateRule();

  const search = document.getElementById('auditionSearch');
  const status = document.getElementById('auditionStatusFilter');
  const cards = [...document.querySelectorAll('[data-audition-call-id]')];
  const filterCalls = () => {
    const query = search.value.trim().toLocaleLowerCase();
    let count = 0;
    cards.forEach(card => {
      const matches = card.dataset.callSearch.toLocaleLowerCase().includes(query)
        && (!status.value || card.dataset.callStatus === status.value);
      card.hidden = !matches;
      if (matches) count++;
    });
    document.getElementById('auditionResults').textContent = `${count} of ${cards.length} calls`;
    document.getElementById('auditionNoResults').hidden = count > 0 || cards.length === 0;
  };
  search.addEventListener('input', filterCalls);
  status.addEventListener('change', filterCalls);
  const detailDialogs = [...document.querySelectorAll('.audition-details-dialog')];
  const detailTriggers = [...document.querySelectorAll('[data-open-audition-details]')];
  let detailReturnFocus = null;
  const openCallDetails = (id, trigger) => {
    const modal = document.getElementById('auditionDetails-' + id);
    if (!modal) return;
    detailDialogs.forEach(other => { if (other !== modal && other.open) other.close(); });
    detailReturnFocus = trigger || document.querySelector('[data-open-audition-details="' + id + '"]');
    if (!modal.open) modal.showModal();
    modal.querySelector('.audition-record-body').scrollTop = 0;
    document.documentElement.classList.add('audition-details-open');
    if (detailReturnFocus) detailReturnFocus.setAttribute('aria-expanded', 'true');
  };
  detailTriggers.forEach(trigger => trigger.addEventListener('click', () => openCallDetails(trigger.dataset.openAuditionDetails, trigger)));
  detailDialogs.forEach(modal => {
    modal.querySelector('[data-close-audition-details]').addEventListener('click', () => modal.close());
    modal.addEventListener('click', event => {
      if (event.target !== modal) return;
      const rect = modal.getBoundingClientRect();
      if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) modal.close();
    });
    modal.addEventListener('close', () => {
      document.documentElement.classList.remove('audition-details-open');
      detailTriggers.forEach(trigger => trigger.setAttribute('aria-expanded', 'false'));
      if (detailReturnFocus && detailReturnFocus.isConnected) detailReturnFocus.focus({ preventScroll: true });
    });
    modal.addEventListener('invalid', event => {
      const section = event.target.closest('details');
      if (section) section.open = true;
    }, true);
  });

  // Other dashboard panels can jump directly to a particular audition.
  document.addEventListener('click', event => {
    const link = event.target.closest('[data-call-id]');
    if (!link || link.dataset.appCode || link.closest('#notifList')) return;
    search.value = '';
    status.value = '';
    filterCalls();
    const card = document.getElementById('audition-call-' + link.dataset.callId);
    if (card) {
      if (typeof setSection === 'function') setSection('audition-calls');
      openCallDetails(link.dataset.callId, card.querySelector('[data-open-audition-details]'));
    }
  }, true);
  filterCalls();
})();
