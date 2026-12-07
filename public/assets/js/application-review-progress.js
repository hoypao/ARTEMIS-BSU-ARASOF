// Admin and trainer reviews share the stage labels supplied by Laravel.
function renderApplicationReviewProgress(container, labels, currentStage, status, typeCode) {
  const stage = Math.max(1, Math.min(labels.length, Number.parseInt(currentStage, 10) || 1));
  const releaseRequired = ['audition_recruitment', 'pathfit_exemption'].includes(typeCode);
  const outcome = (!releaseRequired || stage === labels.length) && ['Approved', 'Rejected'].includes(status)
    ? status.toLowerCase()
    : null;
  const stateLabels = {
    complete: 'Completed',
    current: 'Current stage',
    upcoming: 'Upcoming',
    approved: 'Approved',
    rejected: 'Rejected',
  };
  const create = (tag, className, content) => {
    const element = document.createElement(tag);
    element.className = className;
    if (content) element.textContent = content;
    return element;
  };

  container.querySelector('.review-progress-count').textContent = `Stage ${stage} of ${labels.length}`;
  const steps = container.querySelector('.review-progress-steps');
  steps.style.setProperty('--stage-count', labels.length);

  steps.replaceChildren(...labels.map((label, index) => {
    const number = index + 1;
    const state = number < stage ? 'complete' : (number === stage ? (outcome || 'current') : 'upcoming');
    const step = create('li', 'review-progress-step');
    step.dataset.stageState = state;
    if (number === stage) step.setAttribute('aria-current', 'step');

    const glyph = state === 'complete' || state === 'approved' ? '✓' : (state === 'rejected' ? '×' : String(number));
    const marker = create('span', 'review-progress-marker', glyph);
    marker.setAttribute('aria-hidden', 'true');
    const copy = create('div', 'review-progress-copy');
    copy.append(create('strong', 'review-progress-label', label), create('span', 'review-progress-state', stateLabels[state]));
    step.append(marker, copy);
    return step;
  }));
}
