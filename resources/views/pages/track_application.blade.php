<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $pageTitle }} · {{ APP_NAME }}</title>
<link rel="manifest" href="{{ asset('manifest.json') }}">
<link rel="apple-touch-icon" href="{{ asset('assets/images/bsulogo.jpg') }}">
<meta name="theme-color" content="#B11226">
<link rel="stylesheet" href="{{ asset('assets/css/tailwind.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/modern.css') }}?v={{ filemtime(public_path('assets/css/modern.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/application-tracker.css') }}?v={{ filemtime(public_path('assets/css/application-tracker.css')) }}">
<script src="{{ asset('assets/js/lucide.js') }}"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="tracker-page">
<div id="scrollProgressBar" aria-hidden="true"></div>
<nav class="tracker-header" aria-label="Application Tracker navigation">
  <div id="trackerHeaderPill" class="tracker-header-inner">
    <div class="tracker-header-start">
      <a href="{{ route('home') }}" class="tracker-back" aria-label="Back to ARTEMIS home"><i data-lucide="chevron-left" aria-hidden="true"></i><span>Back</span></a>
      <span class="tracker-header-divider" aria-hidden="true"></span>
      <div class="tracker-brand">
        <span class="tracker-brand-logo"><img src="{{ asset('assets/images/bsulogo.jpg') }}" width="52" height="52" alt="BatStateU OCA seal"></span>
        <span class="tracker-brand-copy"><strong>ARTEMIS</strong><small>Application Tracker</small></span>
      </div>
    </div>
    <a href="{{ $portalUrl }}" class="tracker-portal" aria-label="{{ $user ? 'Go to Dashboard' : 'Login to Portal' }}"><i data-lucide="{{ $user ? 'layout-dashboard' : 'log-in' }}" aria-hidden="true"></i><span>{{ $user ? 'Go to Dashboard' : 'Login to Portal' }}</span></a>
  </div>
</nav>

<main class="tracker-content">
  <div id="lookupView">
    <header class="tracker-intro">
      <div class="tracker-intro-icon" aria-hidden="true"><i data-lucide="scan-search"></i></div>
      <div class="tracker-eyebrow">OCA APPLICATION STATUS</div>
      <h1>Track Your Application</h1>
      <p>Use the reference you received when you submitted, along with your student ID or appeal email.</p>
    </header>
    <section class="tracker-card tracker-lookup-card" aria-labelledby="trackerLookupTitle">
      <div class="tracker-card-head">
        <div><h2 id="trackerLookupTitle">Find your record</h2><p>Enter the same details you submitted to OCA.</p></div>
        <span class="tracker-card-badge"><i data-lucide="shield-check" aria-hidden="true"></i> Private lookup</span>
      </div>
      <form id="trackForm" class="tracker-form" data-lookup-url="{{ route('track.lookup') }}">
        <div>
          <label for="appCodeInput">Application ID or Appeal Reference</label>
          <div class="tracker-input-shell"><i data-lucide="file-text" aria-hidden="true"></i><input id="appCodeInput" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="APP-2026-019 or APPEAL-00001" required></div>
        </div>
        <div>
          <label for="studentIdInput">Student ID or Appeal Email</label>
          <div class="tracker-input-shell"><i data-lucide="user-round" aria-hidden="true"></i><input id="studentIdInput" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="Student ID or email" required></div>
        </div>
        <p id="lookupError" class="tracker-error" role="alert" hidden></p>
        <button type="submit" id="trackSubmitBtn" class="tracker-primary tracker-submit"><span id="trackSubmitLabel">Track status</span><i data-lucide="arrow-right" aria-hidden="true"></i></button>
      </form>
      <p class="tracker-privacy-note"><i data-lucide="lock-keyhole" aria-hidden="true"></i> We use these details to match your record.</p>
    </section>
    <div class="tracker-hints">
      @if (app()->environment(['local', 'testing']))
        <section class="tracker-demo" id="trackerDemo" aria-label="Demo records">
          <p>Demo records</p>
          <div class="tracker-demo-list">
            <button type="button" data-code="APP-2026-019" data-id="21-10234">APP-2026-019 · 21-10234</button>
            <button type="button" data-code="APP-2026-002" data-id="21-10891">APP-2026-002 · 21-10891</button>
          </div>
        </section>
      @endif
      <div class="tracker-guide-grid">
        <article><span class="tracker-guide-icon"><i data-lucide="file-key-2" aria-hidden="true"></i></span><div><h3>Application or appeal reference</h3><p>Look for the code in your submission confirmation.</p></div></article>
        <article><span class="tracker-guide-icon"><i data-lucide="contact-round" aria-hidden="true"></i></span><div><h3>Student ID or email</h3><p>Use your BatStateU ID for an application, or your submitted email for an appeal.</p></div></article>
      </div>
    </div>

    <article id="resultArea" class="tracker-result" aria-labelledby="resultTitle" hidden>
      <div class="tracker-card tracker-result-summary">
        <header class="tracker-result-head">
          <div><p id="resultReference" class="tracker-reference"></p><h2 id="resultTitle" tabindex="-1"></h2><p id="resultType" class="tracker-help"></p></div>
          <span id="resultStatus" class="tracker-status"></span>
        </header>
        <section class="tracker-progress" aria-labelledby="resultProgressTitle">
          <h3 id="resultProgressTitle">Application progress</h3>
          <ol id="resultSteps" class="tracker-steps"></ol>
        </section>
      </div>
    <section class="tracker-next" aria-labelledby="resultNextTitle">
      <h3 id="resultNextTitle">Next step</h3>
      <p id="resultNext"></p>
      <div id="resultNote" hidden><h4>OCA remarks</h4><p id="resultRemarks"></p></div>
    </section>
    <details class="tracker-card tracker-record"><summary>Record details</summary><dl id="resultDetails"></dl></details>
    <div class="tracker-actions">
      <button type="button" id="trackAnotherBtn" class="tracker-secondary">Track another record</button>
      <a id="resultPortal" class="tracker-primary" href="{{ ($user['role'] ?? null) === 'student' ? route('student.dashboard', ['tab' => 'applications']) : $portalUrl }}">{{ $user ? 'Open dashboard' : 'Sign in to ARTEMIS' }}</a>
    </div>
  </article>
  </div>
</main>

<footer class="tracker-footer">&copy; {{ date('Y') }} ARTEMIS · BatStateU ARASOF-Nasugbu Culture and Arts Office</footer>

@include('partials.ask_spartan_widget')

<script>
(() => {
  const stagesByType = @json(application_progress_stages_by_type());
  const appealChain = @json(ARTEMIS_APPEAL_CHAIN);
  const applicationStatuses = {
    Pending: ['Pending', 'current', 'Your application is waiting for OCA review.'],
    'Under Review': ['Under review', 'current', 'OCA is reviewing your documents. Wait for the next update.'],
    Evaluation: ['In evaluation', 'current', 'The assigned reviewer is evaluating your application. Wait for the next update.'],
    Incomplete: ['Corrections required', 'action', 'Sign in to ARTEMIS, open your application, and resubmit the requested documents.'],
    Approved: ['Approved', 'complete', 'Open your student dashboard for the next instructions from OCA.'],
    Rejected: ['Rejected', 'closed', 'Review any OCA remarks below. Contact OCA if you have questions.'],
  };
  const appealStatuses = {
    Submitted: ['Submitted', 'current', 'OCA received your appeal. Check back for updates.'],
    'Under Review (OCA)': ['Under review', 'current', 'OCA is reviewing your documents and achievements.'],
    'Evaluation Stage (OCA)': ['In evaluation', 'current', 'OCA is evaluating your appeal. Check back for updates.'],
    'For OCA Decision': ['Awaiting decision', 'current', 'OCA is preparing the decision. Check back for the result.'],
    Approved: ['Approved', 'complete', 'Check your email for instructions from OCA.'],
    Rejected: ['Rejected', 'closed', 'Review any OCA remarks below. Contact OCA if you have questions.'],
  };
  const stepLabels = {complete: 'Completed', current: 'Current step', upcoming: 'Upcoming', action: 'Action needed', closed: 'Closed'};
  const byId = (id) => document.getElementById(id);
  const form = byId('trackForm');
  const codeInput = byId('appCodeInput');
  const identityInput = byId('studentIdInput');
  const submit = byId('trackSubmitBtn');
  const error = byId('lookupError');
  const result = byId('resultArea');
  const demo = byId('trackerDemo');
  const submitLabel = byId('trackSubmitLabel');
  const scrollProgress = byId('scrollProgressBar');
  const hintArea = document.querySelector('.tracker-hints');

  function updateScrollProgress() {
    const distance = document.documentElement.scrollHeight - window.innerHeight;
    scrollProgress.style.width = distance > 0 ? Math.min(100, Math.max(0, window.scrollY / distance * 100)) + '%' : '0%';
  }
  window.addEventListener('scroll', updateScrollProgress, {passive: true});
  window.addEventListener('resize', updateScrollProgress);

  function element(tag, text) {
    const node = document.createElement(tag);
    node.textContent = text;
    return node;
  }

  function renderSteps(labels, stage, state) {
    byId('resultSteps').replaceChildren(...labels.map((label, index) => {
      const number = index + 1;
      const stepState = number < stage ? 'complete' : number === stage ? state : 'upcoming';
      const step = document.createElement('li');
      step.dataset.state = stepState;
      if (number === stage && state !== 'complete') step.setAttribute('aria-current', 'step');
      const marker = element('span', stepState === 'complete' ? '✓' : number);
      marker.className = 'tracker-step-marker';
      marker.setAttribute('aria-hidden', 'true');
      const copy = document.createElement('div');
      copy.append(element('strong', label === 'Approved / Rejected' ? 'Result released' : label), element('span', stepLabels[stepState]));
      step.append(marker, copy);
      return step;
    }));
  }

  function showResult(data) {
    const appeal = data.kind === 'appeal';
    const labels = appeal ? stagesByType.appeal_admission : stagesByType[data.type_code] || stagesByType.default;
    const knownAppealStage = appealChain.indexOf(data.status) + 1;
    const finished = data.status === 'Approved' || data.status === 'Rejected';
    const rawStage = appeal ? knownAppealStage || (finished ? labels.length : 1) : Number(data.stage) || 1;
    const stage = Math.max(1, Math.min(labels.length, rawStage));
    const statuses = appeal ? appealStatuses : applicationStatuses;
    const awaitingRelease = !appeal && data.type_code === 'audition_recruitment' && stage === labels.length - 1 && finished;
    const [label, state, next] = awaitingRelease
      ? ['Awaiting release', 'current', 'OCA is preparing to release your result. Check back for updates.']
      : statuses[data.status] || ['Status unavailable', 'current', 'Contact OCA for an update.'];
    const fields = appeal
      ? [['Submitted', data.submitted_at], ['Discipline', data.discipline], ['School', data.secondary_school], ['Campus', data.campus]]
      : [['Submitted', data.submitted_at], ['Student ID', data.student_id], ['Course', data.course]];

    byId('resultTitle').textContent = appeal ? data.full_name : data.name;
    byId('resultType').textContent = appeal ? 'Admission appeal' : data.type_name;
    byId('resultReference').textContent = appeal ? data.reference : data.application_code;
    byId('resultStatus').textContent = label;
    byId('resultStatus').dataset.state = state;
    byId('resultNext').textContent = next;
    byId('resultNote').hidden = !data.remarks;
    byId('resultRemarks').textContent = data.remarks || '';
    byId('resultPortal').hidden = appeal;
    result.querySelector('.tracker-record').open = false;
    byId('resultDetails').replaceChildren(...fields.filter(([, value]) => value).map(([field, value]) => {
      const row = document.createElement('div');
      row.append(element('dt', field), element('dd', value));
      return row;
    }));
    renderSteps(labels, stage, state);
    hintArea.hidden = true;
    result.hidden = false;
    result.scrollIntoView({block: 'start'});
    updateScrollProgress();
    byId('resultTitle').focus({preventScroll: true});
  }

  demo?.querySelectorAll('button').forEach((button) => button.addEventListener('click', () => {
    codeInput.value = button.dataset.code;
    identityInput.value = button.dataset.id;
    error.hidden = true;
    submit.focus();
  }));

  byId('trackAnotherBtn').addEventListener('click', () => {
    form.reset();
    error.hidden = true;
    result.hidden = true;
    hintArea.hidden = false;
    window.scrollTo(0, 0);
    codeInput.focus({preventScroll: true});
    updateScrollProgress();
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const code = codeInput.value.trim();
    const identity = identityInput.value.trim();
    if (submit.disabled) return;
    if (!code || !identity) {
      error.textContent = 'Enter both the reference and your student ID or appeal email.';
      error.hidden = false;
      return;
    }
    error.hidden = true;
    submit.disabled = true;
    submit.setAttribute('aria-busy', 'true');
    submitLabel.textContent = 'Checking…';
    codeInput.readOnly = identityInput.readOnly = true;
    if (demo) demo.hidden = true;
    try {
      const response = await fetch(form.dataset.lookupUrl, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: JSON.stringify({application_code: code, id_number: identity}),
      });
      const data = await response.json();
      if (!response.ok) {
        error.textContent = response.status === 404
          ? 'No record matches those details. Check your reference and student ID or appeal email.'
          : data.error || 'Could not check your status. Please try again.';
        error.hidden = false;
        return;
      }
      showResult(data);
    } catch {
      error.textContent = 'Could not check your status. Please try again.';
      error.hidden = false;
    } finally {
      submit.disabled = false;
      submit.removeAttribute('aria-busy');
      submitLabel.textContent = 'Track status';
      codeInput.readOnly = identityInput.readOnly = false;
      if (demo) demo.hidden = false;
    }
  });

  lucide.createIcons();
})();
</script>
</body>
</html>
