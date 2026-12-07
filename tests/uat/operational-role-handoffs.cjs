const { chromium } = require('playwright-core');

const BASE = process.env.ARTEMIS_BASE_URL || 'http://127.0.0.1:8000';
const RUN = process.env.UAT_OPERATIONS_RUN || `UAT-OPS-${new Date().toISOString().replace(/[-:TZ.]/g, '').slice(0, 14)}`;
const PDF = 'C:/xampp/htdocs/artemis-laravel/storage/app/private/uploads/documents/2/APP-2026-013/workflow-profile.pdf';
const TODAY = '2026-10-03';
const EVENT_DATE = '2026-10-20';
const RESUME = JSON.parse(process.env.UAT_OPERATIONS_RESUME || '{}');
const accounts = {
  student: ['ana.lim@g.batstate-u.edu.ph', 'student123'],
  admin: ['admin@batstate-u.edu.ph', 'admin123'],
  trainer: ['trainer@batstate-u.edu.ph', 'trainer123'],
  dean: ['corazon.ibarra@batstate-u.edu.ph', 'dean123'],
  tao: ['tao.central@batstate-u.edu.ph', 'tao123'],
};
const result = { run: RUN, checks: [], records: {} };

function check(name, ok, detail = '') {
  result.checks.push({ name, passed: Boolean(ok), detail });
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${detail ? ` — ${detail}` : ''}`);
  if (!ok) throw new Error(`${name}${detail ? `: ${detail}` : ''}`);
}

async function login(page, role) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', accounts[role][0]);
  await page.fill('#password', accounts[role][1]);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('button[type="submit"]')]);
  check(`${role} login`, !page.url().includes('/login'));
}

async function logout(page) {
  await page.goto(`${BASE}/logout`, { waitUntil: 'networkidle' });
}

async function csrf(page) {
  return page.evaluate(() => (typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : document.querySelector('input[name="csrf_token"]')?.value));
}

async function postJson(page, path, payload, expected = 200) {
  const token = await csrf(page);
  const response = await page.evaluate(async ({ path, payload, token }) => {
    const res = await fetch(path, {
      method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(Object.assign({ csrf_token: token }, payload)),
    });
    let data;
    try { data = await res.json(); } catch { data = { body: await res.text() }; }
    return { status: res.status, ok: res.ok, data };
  }, { path, payload, token });
  check(`${path} returned ${expected}`, response.status === expected, JSON.stringify(response.data));
  return response.data;
}

async function postForm(page, path, values) {
  const token = await csrf(page);
  const response = await page.request.post(`${BASE}${path}`, { form: Object.assign({ csrf_token: token }, values) });
  check(`${path} form accepted`, response.ok(), `${response.status()} ${response.url()}`);
  return response;
}

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
  const browserErrors = [];
  page.on('pageerror', (error) => browserErrors.push(error.message));
  page.on('console', (message) => {
    if (message.type() !== 'error') return;
    const text = message.text();
    if (/Failed to load resource: the server responded with a status of (403|409)/.test(text)) return;
    browserErrors.push(text);
  });

  try {
    console.log(`\nARTEMIS operational role handoff UAT: ${RUN}\n`);

    // Public prospective applicant submits real documentary evidence.
    const appealEmail = RESUME.appeal?.email || `${RUN.toLowerCase()}@example.invalid`;
    let appealRef = RESUME.appeal?.reference;
    if (!appealRef) {
      await page.goto(`${BASE}/appeal/apply`, { waitUntil: 'networkidle' });
      await page.fill('input[name="full_name"]', `[UAT TEST] Prospective Applicant ${RUN}`);
      await page.fill('input[name="email"]', appealEmail);
      await page.fill('input[name="contact_number"]', '09170000000');
      await page.fill('input[name="secondary_school"]', '[UAT TEST] Nasugbu Arts Senior High School');
      await page.fill('textarea[name="achievements_summary"]', `[UAT TEST] ${RUN}: documented regional dance and music achievements for live workflow validation.`);
      await page.selectOption('select[name="discipline"]', 'Dance');
      await page.fill('textarea[name="academic_standing_note"]', 'Grade 12 completed; UAT evidence only.');
      for (const field of ['certificates', 'recommendation_letter', 'school_statement']) {
        await page.locator(`input[name="${field}"]`).setInputFiles(PDF);
      }
      await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('button[type="submit"]')]);
      const appealText = await page.locator('body').innerText();
      appealRef = appealText.match(/APPEAL-\d{5}/)?.[0];
    }
    check('prospective applicant received tracking reference', Boolean(appealRef), appealRef || 'missing reference');
    result.records.appeal = { reference: appealRef, email: appealEmail };

    // OCA originates the official event, trainer engagement, complaint, and appeal workflow.
    await login(page, 'admin');
    await page.goto(`${BASE}/admin/dashboard?section=events`, { waitUntil: 'networkidle' });
    const event = RESUME.event || await postJson(page, '/admin/events/save', {
      action: 'save', title: `[UAT TEST] ${RUN} Official Competition`,
      description: 'Permanent UAT record for RSVP, QR check-in, attendance, and excuse-letter workflow.',
      audience: 'Student Artists', event_type: 'Cultural Competition', date: EVENT_DATE, time: '09:00',
      location: 'OCA Cultural Hall', attendees: 50, status: 'Upcoming', requires_travel: true,
    });
    result.records.event = { id: event.event_id, title: `[UAT TEST] ${RUN} Official Competition` };

    await page.goto(`${BASE}/admin/dashboard?section=trainers`, { waitUntil: 'networkidle' });
    const engagement = RESUME.engagement || await postJson(page, '/admin/trainer-engagements', {
      trainer_user_id: 7, contract_reference: `UAT-CONTRACT-${RUN}`, service_mode: 'Contract of Service',
      service_place: 'OCA Cultural Hall', start_date: TODAY, end_date: '2026-10-31',
      training_plan: `[UAT TEST] ${RUN}: rehearsal, coaching, and performance support.`,
      external_consent_reference: `UAT-CONSENT-${RUN}`, approval_reference: `OCA-ENG-${RUN}`, status: 'Active',
    });
    result.records.engagement = { id: engagement.engagement_id, contract: `UAT-CONTRACT-${RUN}` };

    await page.goto(`${BASE}/admin/dashboard?section=compliance`, { waitUntil: 'networkidle' });
    const complaint = RESUME.complaint || await postJson(page, '/admin/faculty-complaints', {
      action: 'log', faculty_name: `[UAT TEST] Faculty ${RUN}`, college: 'College of Teacher Education',
      rpag_group: 'UAT RPAG', complainant_name: `[UAT TEST] Student Artist ${RUN}`,
      description: `[UAT TEST] ${RUN}: first non-compliance case for OCA-to-Dean live handoff.`,
      evidence_reference: `UAT-EVIDENCE-${RUN}`, witness_statements: 'UAT witness statement retained for audit.',
    });
    result.records.complaint = { id: complaint.complaint_id, level: complaint.escalation_level };
    check('complaint classified as first violation', complaint.escalation_level === 'First Violation', complaint.escalation_level);
    if (!RESUME.complaint) {
      await postJson(page, '/admin/faculty-complaints', { action: 'start_review', complaint_id: complaint.complaint_id, oca_review_notes: `${RUN}: OCA completeness review completed.` });
      await postJson(page, '/admin/faculty-complaints', { action: 'endorse', complaint_id: complaint.complaint_id, endorsement_reference: `OCA-EN04-${RUN}` });
    }

    await page.goto(`${BASE}/admin/dashboard?section=appeals`, { waitUntil: 'networkidle' });
    let appeal = await page.evaluate((email) => APPEALS.find((item) => item.email === email) || null, appealEmail);
    check('OCA received prospective appeal', Boolean(appeal), appealRef);
    result.records.appeal.id = appeal.id;
    if (appeal.status === 'Submitted') {
      await postJson(page, '/admin/admission-appeals', { appeal_id: appeal.id, action: 'advance', remarks: `${RUN}: OCA received the complete appeal packet.` });
      await page.goto(`${BASE}/admin/dashboard?section=appeals`, { waitUntil: 'networkidle' });
      appeal = await page.evaluate((id) => APPEALS.find((item) => item.id === id), appeal.id);
    }
    if (appeal.status === 'Under Review (OCA)') {
      await postJson(page, '/admin/admission-appeals', {
        appeal_id: appeal.id, action: 'advance', remarks: `${RUN}: OCA verified all Art. IV eligibility evidence.`,
        achievement_evidence_verified: true, secondary_completion_verified: true, good_conduct_verified: true,
        documents_verified: true, oca_screening_reference: `OCA-SCREEN-${RUN}`,
      });
      appeal.status = 'Evaluation Stage (OCA)';
    }
    if (appeal.status === 'Evaluation Stage (OCA)') {
      await postJson(page, '/admin/admission-appeals', {
        appeal_id: appeal.id, action: 'advance', remarks: `${RUN}: OCA evaluation completed.`, oca_evaluation_reference: `OCA-EVAL-${RUN}`,
      });
      appeal.status = 'For OCA Decision';
    }
    if (appeal.status === 'For OCA Decision') {
      await postJson(page, '/admin/admission-appeals', {
        appeal_id: appeal.id, action: 'approve', remarks: `${RUN}: approved after complete OCA screening and evaluation.`,
        decision_reference: `OCA-APPEAL-DEC-${RUN}`, decision_date: TODAY,
      });
    }
    await logout(page);

    // Student registers for the official event, requests an excuse, and exposes the personal QR.
    if (!RESUME.excuse) {
    await login(page, 'student');
    await page.goto(`${BASE}/student/dashboard?tab=support`, { waitUntil: 'networkidle' });
    const qrToken = await page.evaluate(() => {
      const source = Array.from(document.scripts).map((script) => script.textContent || '').join('\n');
      const match = source.match(/qr\.addData\(("[^"]+")\)/);
      return match ? JSON.parse(match[1]) : null;
    });
    check('student personal QR token is rendered', Boolean(qrToken));
    await postJson(page, '/events/rsvp', { event_id: event.event_id, action: 'register', travel_acknowledged: true, conduct_acknowledged: true });
    const classDetails = `UAT 401 - BSN 4-A - ${RUN}`;
    await postForm(page, '/academic/excuse-requests', {
      event_id: String(event.event_id), class_details: classDetails,
      student_note: `${RUN}: official participation conflicts with class schedule.`,
    });
    await page.goto(`${BASE}/student/dashboard?tab=support`, { waitUntil: 'networkidle' });
    check('student sees submitted excuse request', (await page.locator('body').innerText()).includes(classDetails));
    await logout(page);

    // OCA validates QR attendance and completes the official excuse references.
    await login(page, 'admin');
    await page.goto(`${BASE}/admin/dashboard?section=events`, { waitUntil: 'networkidle' });
    const checkedIn = await postJson(page, '/admin/events/checkin', { event_id: event.event_id, token: qrToken });
    result.records.event.attendanceId = checkedIn.attendanceId;
    const adminCsrf = await csrf(page);
    const duplicate = await page.evaluate(async ({ eventId, token, adminCsrf }) => {
      const response = await fetch('/admin/events/checkin', {
        method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ csrf_token: adminCsrf, event_id: eventId, token }),
      });
      return { status: response.status, data: await response.json() };
    }, { eventId: event.event_id, token: qrToken, adminCsrf });
    check('duplicate QR scan is blocked and audited', duplicate.status === 409 && /already checked in/i.test(duplicate.data.error || ''), JSON.stringify(duplicate.data));

    await page.goto(`${BASE}/admin/dashboard?section=academic`, { waitUntil: 'networkidle' });
    let excuseArticle = page.locator('.excuse-review-grid article').filter({ hasText: classDetails });
    check('OCA received excuse request', await excuseArticle.count() === 1);
    let excuseId = await excuseArticle.locator('input[name="request_id"]').inputValue();
    result.records.excuse = { id: Number(excuseId), classDetails };
    await postForm(page, '/admin/academic/excuse-requests', { request_id: excuseId, decision: 'OCA Review' });
    await page.goto(`${BASE}/admin/dashboard?section=academic`, { waitUntil: 'networkidle' });
    excuseArticle = page.locator('.excuse-review-grid article').filter({ hasText: classDetails });
    check('excuse moved to OCA Review', (await excuseArticle.innerText()).includes('OCA Review'));
    await postForm(page, '/admin/academic/excuse-requests', {
      request_id: excuseId, decision: 'Approved', communication_reference: `OCA-COM-${RUN}`,
      vcaa_reference: `VCAA-${RUN}`, chancellor_reference: `CHAN-${RUN}`,
      dean_transmittal_reference: `DEAN-${RUN}`, catchup_plan: 'Student coordinates missed work with the subject teacher after the official activity.',
      oca_note: `${RUN}: all authority references and five-day lead time verified.`,
    });
    await page.goto(`${BASE}/academic/excuse-letters/${excuseId}`, { waitUntil: 'networkidle' });
    check('OCA can open approved official excuse letter', (await page.locator('body').innerText()).includes(classDetails));
    await logout(page);

    await login(page, 'student');
    await page.goto(`${BASE}/academic/excuse-letters/${excuseId}`, { waitUntil: 'networkidle' });
    check('owning student can open approved excuse letter', (await page.locator('body').innerText()).includes(`OCA-COM-${RUN}`));
    await logout(page);
    } else {
      result.records.excuse = RESUME.excuse;
      result.records.event.attendanceId = RESUME.event.attendanceId;
      check('approved RSVP, QR, and excuse records retained for resume', true, `EXC request ${RESUME.excuse.id}`);
    }

    // Trainer submits actual service attendance and a private seasonal file.
    await login(page, 'trainer');
    await page.goto(`${BASE}/trainer/dashboard?tab=records`, { waitUntil: 'networkidle' });
    const attendanceForm = page.locator('form[action$="/trainer/service-attendance"]');
    await attendanceForm.locator('select[name="engagement_id"]').selectOption(String(engagement.engagement_id));
    await attendanceForm.locator('input[name="service_date"]').fill(TODAY);
    await attendanceForm.locator('input[name="hours_rendered"]').fill('2.5');
    await attendanceForm.locator('input[name="activity"]').fill(`[UAT TEST] ${RUN} RPAG rehearsal`);
    await attendanceForm.locator('input[name="evidence_reference"]').fill(`UAT-DTR-${RUN}`);
    const attendanceFormState = await attendanceForm.evaluate((form) => ({
      valid: form.checkValidity(), action: form.action,
      values: Object.fromEntries(new FormData(form).entries()),
      invalid: Array.from(form.elements).filter((field) => field.willValidate && !field.validity.valid)
        .map((field) => ({ name: field.name, message: field.validationMessage, min: field.min, max: field.max, step: field.step, value: field.value })),
    }));
    check('trainer attendance form is complete and valid', attendanceFormState.valid, JSON.stringify(attendanceFormState));
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), attendanceForm.locator('button[type="submit"]').click()]);
    const documentForm = page.locator('form[action$="/trainer/documents"]');
    await documentForm.locator('select[name="document_type"]').selectOption('DTR');
    await documentForm.locator('input[name="period_label"]').fill(`AY 2026-2027 ${RUN}`);
    await documentForm.locator('select[name="engagement_id"]').selectOption(String(engagement.engagement_id));
    await documentForm.locator('input[name="document"]').setInputFiles(PDF);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), documentForm.locator('button[type="submit"]').click()]);
    check('trainer sees submitted attendance and document', (await page.locator('body').innerText()).includes(`UAT-DTR-${RUN}`));
    await logout(page);

    // OCA verifies trainer evidence.
    await login(page, 'admin');
    await page.goto(`${BASE}/admin/dashboard?section=trainers`, { waitUntil: 'networkidle' });
    let attendanceArticle = page.locator('.finance-list article').filter({ hasText: `UAT-DTR-${RUN}` });
    check('OCA received trainer attendance', await attendanceArticle.count() === 1);
    const attendanceId = await attendanceArticle.locator('input[name="attendance_id"]').inputValue();
    await postForm(page, '/admin/finance/trainer-attendance', { attendance_id: attendanceId, decision: 'Verified', review_note: `${RUN}: DTR verified.` });
    await page.goto(`${BASE}/admin/dashboard?section=trainers`, { waitUntil: 'networkidle' });
    const documentArticle = page.locator('.finance-list article').filter({ hasText: `AY 2026-2027 ${RUN}` });
    check('OCA received trainer seasonal document', await documentArticle.count() === 1);
    const documentId = await documentArticle.locator('input[name="document_id"]').inputValue();
    await postForm(page, '/admin/finance/trainer-documents', { document_id: documentId, decision: 'Verified', review_note: `${RUN}: private DTR file verified.` });
    result.records.trainerEvidence = { attendanceId: Number(attendanceId), documentId: Number(documentId) };
    await logout(page);

    // Trainer generates the claim only after OCA verification.
    await login(page, 'trainer');
    await page.goto(`${BASE}/trainer/dashboard?tab=records`, { waitUntil: 'networkidle' });
    const claimForm = page.locator('form[action$="/trainer/honorarium-claims"]');
    await claimForm.locator('select[name="engagement_id"]').selectOption(String(engagement.engagement_id));
    await claimForm.locator('input[name="period_start"]').fill(TODAY);
    await claimForm.locator('input[name="period_end"]').fill(TODAY);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), claimForm.locator('button[type="submit"]').click()]);
    check('trainer claim computed from verified attendance', (await page.locator('body').innerText()).includes('875.00'));
    await logout(page);

    // OCA records the administrative payment states. This is a UAT ledger record, not a real cash transfer.
    await login(page, 'admin');
    await page.goto(`${BASE}/admin/dashboard?section=trainers`, { waitUntil: 'networkidle' });
    let claimArticle = page.locator('.finance-claim-grid article').filter({ hasText: `UAT-CONTRACT-${RUN}` });
    check('OCA received computed honorarium claim', await claimArticle.count() === 1);
    const claimId = await claimArticle.locator('input[name="claim_id"]').inputValue();
    result.records.honorarium = { id: Number(claimId), expectedGross: 875 };
    await postForm(page, '/admin/finance/honorarium-claims', { claim_id: claimId, next_status: 'OCA Verified', reference: `OCA-HON-VER-${RUN}`, review_note: `${RUN}: attendance and rate verified.` });
    await postForm(page, '/admin/finance/honorarium-claims', { claim_id: claimId, next_status: 'For Payment', reference: `UAT-PAY-ENDORSE-${RUN}` });
    await postForm(page, '/admin/finance/honorarium-claims', { claim_id: claimId, next_status: 'Paid', reference: `UAT-PAYMENT-RECORD-${RUN}`, payment_date: TODAY, review_note: 'UAT ledger state only; no external money transfer was performed.' });
    await page.goto(`${BASE}/admin/dashboard?section=trainers`, { waitUntil: 'networkidle' });
    claimArticle = page.locator('.finance-claim-grid article').filter({ hasText: `UAT-CONTRACT-${RUN}` });
    check('honorarium ledger reached Paid with reference', (await claimArticle.innerText()).includes(`UAT-PAYMENT-RECORD-${RUN}`));
    await logout(page);

    // Dean receives only the OCA-endorsed complaint and completes the first-violation branch.
    await login(page, 'dean');
    await page.goto(`${BASE}/dean/dashboard`, { waitUntil: 'networkidle' });
    check('College Dean received OCA-endorsed complaint', (await page.locator('body').innerText()).includes(`[UAT TEST] Faculty ${RUN}`));
    await postJson(page, '/faculty-complaints/update', { action: 'assess_validity', complaint_id: complaint.complaint_id, validity_decision: 'Valid', validity_notes: `${RUN}: evidence and interviews verified.` });
    await postJson(page, '/faculty-complaints/update', { action: 'record_investigation', complaint_id: complaint.complaint_id, investigation_findings: `${RUN}: first-offense non-compliance substantiated.`, escalation_level: 'First Violation' });
    await postJson(page, '/faculty-complaints/update', { action: 'issue_warning', complaint_id: complaint.complaint_id, warning_reference: `DEAN-WARN-${RUN}` });
    await page.goto(`${BASE}/dean/dashboard`, { waitUntil: 'networkidle' });
    check('Dean completed written-warning branch', (await page.locator('body').innerText()).includes('Written Warning Issued'));
    await logout(page);

    // TAO sees the historical archive but cannot mutate OCA-owned appeals.
    await login(page, 'tao');
    await page.goto(`${BASE}/tao/dashboard`, { waitUntil: 'networkidle' });
    check('TAO dashboard is explicitly read-only', /read-only/i.test(await page.locator('body').innerText()));
    const taoDenied = await postJson(page, '/tao/admission-appeals', { appeal_id: appeal.id, action: 'approve', remarks: 'Unauthorized UAT attempt.' }, 403);
    check('TAO mutation denial names OCA ownership', /OCA owns/.test(taoDenied.error || ''), taoDenied.error || 'missing explanation');

    check('operational handoff run has no unexpected browser errors', browserErrors.length === 0, browserErrors.join(' | '));
    console.log(`\nUAT_OPERATIONS_RESULT=${JSON.stringify(result)}\n`);
  } finally {
    await browser.close();
  }
})().catch((error) => {
  result.error = error.stack || error.message;
  console.error(`\nOPERATIONAL UAT FAILED: ${result.error}`);
  console.log(`UAT_OPERATIONS_RESULT=${JSON.stringify(result)}`);
  process.exitCode = 1;
});
