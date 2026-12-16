const { chromium } = require('playwright-core');

const BASE = process.env.ARTEMIS_BASE_URL || 'http://127.0.0.1:8000';
const RUN = process.env.UAT_FULL_RUN || `UAT-FULL-${new Date().toISOString().replace(/[-:TZ.]/g, '').slice(0, 14)}`;
const PDF = 'C:/xampp/htdocs/artemis-laravel/storage/app/private/uploads/documents/2/APP-2026-013/workflow-profile.pdf';
const TODAY = '2026-10-03';
const RESUME_CODES = JSON.parse(process.env.UAT_FULL_CODES || '{}');
const accounts = {
  student: ['carlo.reyes@g.batstate-u.edu.ph', 'student123'],
  admin: ['admin@batstate-u.edu.ph', 'admin123'],
  pathfit: ['andrea.bautista@batstate-u.edu.ph', 'pathfit123'],
  trainer: ['trainer@batstate-u.edu.ph', 'trainer123'],
  dean: ['corazon.ibarra@batstate-u.edu.ph', 'dean123'],
  tao: ['tao.central@batstate-u.edu.ph', 'tao123'],
};
const report = { run: RUN, checks: [], records: {} };

function check(name, ok, detail = '') {
  report.checks.push({ name, passed: Boolean(ok), detail });
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${detail ? ` — ${detail}` : ''}`);
  if (!ok) throw new Error(`${name}${detail ? `: ${detail}` : ''}`);
}

async function login(page, role) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', accounts[role][0]);
  await page.fill('#password', accounts[role][1]);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    page.click('button[type="submit"]'),
  ]);
  check(`${role} login`, !page.url().includes('/login'));
}

async function logout(page) {
  await page.goto(`${BASE}/logout`, { waitUntil: 'networkidle' });
}

async function submitApplication(page, typeCode, configure) {
  await page.goto(`${BASE}/student/dashboard?tab=applications`, { waitUntil: 'networkidle' });
  if (RESUME_CODES[typeCode]) {
    const existing = await page.evaluate((code) => APPLICATIONS.find((item) => item.code === code) || null, RESUME_CODES[typeCode]);
    check(`student resumed ${typeCode}`, Boolean(existing), RESUME_CODES[typeCode]);
    return existing;
  }
  await page.click('#sidebarApplyBtn');
  await page.click(`.apptype-btn[data-type-code="${typeCode}"]`);
  const form = page.locator('#applyFormModal form');
  await form.locator('#optionalApplicationNote summary').click();
  await form.locator('#detailsInput').fill(`[UAT TEST] ${RUN} ${typeCode} live handoff validation.`);
  if (configure) await configure(form);
  await form.locator('#applyContinueBtn').click();
  const required = form.locator('#requiredDocsContainer input.doc-slot-input[required]');
  for (let i = 0; i < await required.count(); i++) await required.nth(i).setInputFiles(PDF);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    form.locator('button[type="submit"]').click(),
  ]);
  await page.goto(`${BASE}/student/dashboard?tab=applications`, { waitUntil: 'networkidle' });
  const app = await page.evaluate((typeCode) => APPLICATIONS
    .filter((item) => item.typeCode === typeCode)
    .sort((a, b) => b.id - a.id)[0] || null, typeCode);
  check(`student submitted ${typeCode}`, Boolean(app), app ? app.code : 'record not found');
  return app;
}

async function adminApp(page, code) {
  await page.goto(`${BASE}/admin/dashboard?section=applications`, { waitUntil: 'networkidle' });
  return page.evaluate((applicationCode) => APPLICATIONS.find((item) => item.code === applicationCode) || null, code);
}

async function review(page, code, action, remarks = '', extra = {}, requireSuccess = true) {
  const result = await page.evaluate(async ({ code, action, remarks, extra }) => {
    const app = APPLICATIONS.find((item) => item.code === code);
    if (!app) return { ok: false, status: 404, data: { error: 'Application not in current role queue.' } };
    const response = await fetch(`${APP_URL}/admin/applications/review`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(Object.assign({ csrf_token: CSRF_TOKEN, application_id: app.appId, action, remarks }, extra)),
    });
    return { ok: response.ok, status: response.status, data: await response.json() };
  }, { code, action, remarks, extra });
  if (requireSuccess) check(`${action} ${code}`, result.ok, JSON.stringify(result.data));
  return result;
}

async function advanceToDecision(page, code, typeLabel) {
  let app = await adminApp(page, code);
  check(`OCA sees ${typeLabel}`, Boolean(app), code);
  while (app.stage < 4) {
    await review(page, code, 'advance', app.stage === 1 ? '' : `${RUN}: OCA verified stage ${app.stage} evidence for ${typeLabel}.`);
    app = await adminApp(page, code);
  }
  return app;
}

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
  const browserErrors = [];
  page.on('pageerror', (error) => browserErrors.push(error.message));
  page.on('console', (message) => {
    if (message.type() !== 'error') return;
    const text = message.text();
    // Duplicate-benefit submissions intentionally return 409 and are asserted below.
    if (/Failed to load resource: the server responded with a status of 409 \(Conflict\)/.test(text)) return;
    browserErrors.push(text);
  });

  try {
    console.log(`\nARTEMIS full live handoff UAT: ${RUN}\n`);

    await login(page, 'student');
    report.records.external = await submitApplication(page, 'external_invitation');
    report.records.bantog = await submitApplication(page, 'bantog_recognition', async (form) => {
      await form.locator('select[name="bantog_category"]').selectOption({ index: 1 });
    });
    report.records.stipend = await submitApplication(page, 'stipend', async (form) => {
      await form.locator('input[name="hours_claimed"]').fill('6');
    });
    report.records.pathfit = await submitApplication(page, 'pathfit_exemption', async (form) => {
      await form.locator('input[name="pathfit_subject_code"]').fill('PATHFIT 3');
      await form.locator('input[name="pathfit_section"]').fill('UAT-CARLO-2026');
      await form.locator('select[name="pathfit_semester"]').selectOption('2nd');
      await form.locator('input[name="pathfit_academic_year"]').fill('2026-2027');
      await form.locator('select[name="pathfit_faculty_id"]').selectOption({ index: 1 });
    });
    await logout(page);

    // External invitation: OCA return -> student correction -> OCA controlled decision.
    await login(page, 'admin');
    let app = await adminApp(page, report.records.external.code);
    if (!['Approved', 'Rejected'].includes(app.status)) {
      await review(page, report.records.external.code, 'request_correction', `${RUN}: attach a clearer signed trainer endorsement.`);
      let corrected = await adminApp(page, report.records.external.code);
      check('OCA returned external invitation for correction', corrected.status === 'Incomplete', corrected.status);
      await logout(page);

      await login(page, 'student');
      await page.goto(`${BASE}/student/dashboard?tab=applications`, { waitUntil: 'networkidle' });
      const correctionForm = page.locator('form[action$="/applications/resubmit"]').filter({ has: page.locator(`input[name="application_id"][value="${report.records.external.id}"]`) });
      check('student received correction task', await correctionForm.count() === 1);
      await correctionForm.locator('input[type="file"]').setInputFiles(PDF);
      await correctionForm.locator('textarea[name="details"]').fill(`[UAT TEST] ${RUN} corrected trainer endorsement resubmission.`);
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        correctionForm.locator('button[type="submit"]').click(),
      ]);
      check('student resubmitted correction', page.url().includes('/student/dashboard'));
      await logout(page);

      await login(page, 'admin');
      await advanceToDecision(page, report.records.external.code, 'external invitation');
      await review(page, report.records.external.code, 'approve', `${RUN}: corrected endorsement and coordination references verified.`, {
        decision_reference: `OCA-UAT-EXT-${RUN}`,
        decision_date: TODAY,
      });
      app = await adminApp(page, report.records.external.code);
    }
    check('OCA finalized external invitation', app.status === 'Approved' && app.stage === 5, `${app.status}/stage ${app.stage}`);

    // BANTOG: score is committee evidence; OCA controls the final release.
    app = await adminApp(page, report.records.bantog.code);
    if (!['Approved', 'Rejected'].includes(app.status)) {
      await review(page, report.records.bantog.code, 'score', `${RUN}: committee scoring record.`, {
        score_training: 18, score_production: 35, score_award: 32, award_title: '',
      });
      await advanceToDecision(page, report.records.bantog.code, 'BANTOG recognition');
      const duplicateBenefit = await review(page, report.records.bantog.code, 'approve', `${RUN}: BANTOG evidence and committee score verified.`, {
        decision_reference: `OCA-UAT-BANTOG-${RUN}`,
        decision_date: TODAY,
      }, false);
      check('duplicate active BANTOG benefit is a controlled conflict', duplicateBenefit.status === 409
        && /already has an active BANTOG Recognition/.test(duplicateBenefit.data.error || ''), JSON.stringify(duplicateBenefit.data));
      await review(page, report.records.bantog.code, 'reject', `${RUN}: existing active BANTOG benefit for the same academic period prevents a duplicate grant.`, {
        decision_reference: `OCA-UAT-BANTOG-DUP-${RUN}`,
        decision_date: TODAY,
      });
      app = await adminApp(page, report.records.bantog.code);
    }
    check('OCA finalized duplicate BANTOG application accurately', app.status === 'Rejected' && app.stage === 5, `${app.status}/stage ${app.stage}`);

    // Stipend: stages first, then verified attendance and structured references.
    app = await adminApp(page, report.records.stipend.code);
    if (!['Approved', 'Rejected'].includes(app.status)) {
      await advanceToDecision(page, report.records.stipend.code, 'student stipend');
      await page.goto(`${BASE}/admin/dashboard?section=finance`, { waitUntil: 'networkidle' });
      await page.evaluate(() => setSection('finance'));
      let disbursementForm = page.locator('form[action$="/admin/finance/stipend-disbursements"]').filter({ has: page.locator(`input[name="application_id"][value="${report.records.stipend.id}"]`) });
      const hasVerifiedHours = await disbursementForm.count() && await disbursementForm.locator('option[value="OCA Verified"]:enabled').count();
      if (!hasVerifiedHours) {
        await page.locator('[data-stipend-dialog="stipendManualEntry"]:not([data-stipend-attendance])').click();
        const attendanceForm = page.locator('form[action$="/admin/finance/stipend-attendance"]');
        await attendanceForm.locator('select[name="application_id"]').selectOption(String(report.records.stipend.id));
        await attendanceForm.locator('input[name="activity_date"]').fill(TODAY);
        await attendanceForm.locator('select[name="activity_type"]').selectOption('Training');
        await attendanceForm.locator('select[name="hours_whole"]').selectOption('3');
        await attendanceForm.locator('select[name="minutes_rendered"]').selectOption('30');
        await attendanceForm.locator('input[name="evidence_reference"]').fill(`UAT-DTR-${RUN}`);
        await Promise.all([
          page.waitForNavigation({ waitUntil: 'networkidle' }),
          attendanceForm.locator('button[type="submit"]').click(),
        ]);
        disbursementForm = page.locator('form[action$="/admin/finance/stipend-disbursements"]').filter({ has: page.locator(`input[name="application_id"][value="${report.records.stipend.id}"]`) });
      }
      check('OCA stipend disbursement record created', await disbursementForm.count() === 1);
      if (await disbursementForm.locator('option[value="OCA Verified"]').count()) {
        await disbursementForm.locator('xpath=ancestor::div[contains(@class,"stipend-record")]/button[@data-stipend-dialog]').click();
        await disbursementForm.locator('select[name="next_status"]').selectOption('OCA Verified');
        await disbursementForm.locator('input[name="committee_reference"]').fill(`UAT-COMMITTEE-${RUN}`);
        await disbursementForm.locator('input[name="authority_reference"]').fill(`UAT-AUTHORITY-${RUN}`);
        await disbursementForm.locator('input[name="review_note"]').fill(`${RUN}: eligibility and verified participation confirmed.`);
        await Promise.all([
          page.waitForNavigation({ waitUntil: 'networkidle' }),
          disbursementForm.locator('button[type="submit"]').click(),
        ]);
      }
      await adminApp(page, report.records.stipend.code);
      const duplicateStipend = await review(page, report.records.stipend.code, 'approve', `${RUN}: stipend committee and authority references verified.`, {
        decision_reference: `OCA-UAT-STIPEND-${RUN}`,
        decision_date: TODAY,
      }, false);
      check('duplicate active stipend is a controlled conflict', duplicateStipend.status === 409
        && /already has an active Stipend/.test(duplicateStipend.data.error || ''), JSON.stringify(duplicateStipend.data));
      await review(page, report.records.stipend.code, 'reject', `${RUN}: an active stipend already exists for the same academic period.`, {
        decision_reference: `OCA-UAT-STIPEND-DUP-${RUN}`,
        decision_date: TODAY,
      });
      app = await adminApp(page, report.records.stipend.code);
    }
    check('OCA finalized duplicate stipend accurately', app.status === 'Rejected' && app.stage === 5, `${app.status}/stage ${app.stage}`);
    const pathfitBefore = await adminApp(page, report.records.pathfit.code);
    await logout(page);

    // PATHFit Faculty owns qualification and final academic decision; OCA monitors the record.
    if (!(pathfitBefore.status === 'Approved' && pathfitBefore.stage === 5)) {
      await login(page, 'pathfit');
      await page.goto(`${BASE}/pathfit-faculty/dashboard`, { waitUntil: 'networkidle' });
      check('PATHFit faculty receives assigned request', (await page.locator('body').innerText()).includes(report.records.pathfit.code));
      let pathfitResult = await page.evaluate(async ({ appId, marker }) => {
      const response = await fetch(`${APP_URL}/applications/review`, {
        method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ csrf_token: CSRF_TOKEN, application_id: appId, action: 'pathfit_qualify', remarks: `${marker}: initial qualification evidence verified.` }),
      });
      return { ok: response.ok, data: await response.json() };
    }, { appId: report.records.pathfit.id, marker: RUN });
      check('PATHFit faculty recorded initial qualification', pathfitResult.ok && pathfitResult.data.stage === 2, JSON.stringify(pathfitResult.data));
      await logout(page);

      await login(page, 'student');
      await page.goto(`${BASE}/student/dashboard?tab=applications`, { waitUntil: 'networkidle' });
      const evidenceForm = page.locator('form[action$="/applications/pathfit-evidence"]').filter({ has: page.locator(`input[name="application_id"][value="${report.records.pathfit.id}"]`) });
      check('student received PATHFit final-evidence task', await evidenceForm.count() === 1);
      const finalEvidence = evidenceForm.locator('input[type="file"][required]');
      for (let i = 0; i < await finalEvidence.count(); i++) await finalEvidence.nth(i).setInputFiles(PDF);
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        evidenceForm.locator('button[type="submit"]').click(),
      ]);
      await logout(page);

      await login(page, 'pathfit');
      await page.goto(`${BASE}/pathfit-faculty/dashboard`, { waitUntil: 'networkidle' });
      pathfitResult = await page.evaluate(async ({ appId, marker }) => {
      const response = await fetch(`${APP_URL}/applications/review`, {
        method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ csrf_token: CSRF_TOKEN, application_id: appId, action: 'approve', remarks: `${marker}: final evidence verified against PATHFit objectives.` }),
      });
      return { ok: response.ok, data: await response.json() };
    }, { appId: report.records.pathfit.id, marker: RUN });
      check('PATHFit faculty granted exemption', pathfitResult.ok && pathfitResult.data.status === 'Approved', JSON.stringify(pathfitResult.data));
      pathfitResult = await page.evaluate(async ({ appId, marker }) => {
      const response = await fetch(`${APP_URL}/applications/review`, {
        method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ csrf_token: CSRF_TOKEN, application_id: appId, action: 'pathfit_transmit_grade', remarks: `UAT-REGISTRAR-${marker}` }),
      });
      return { ok: response.ok, data: await response.json() };
    }, { appId: report.records.pathfit.id, marker: RUN });
      check('PATHFit grade transmittal recorded', pathfitResult.ok && pathfitResult.data.transmittalStatus === 'Transmitted', JSON.stringify(pathfitResult.data));
      await logout(page);
    } else {
      check('PATHFit completed handoff retained for rerun', true, `${pathfitBefore.status}/stage ${pathfitBefore.stage}`);
    }

    await login(page, 'admin');
    app = await adminApp(page, report.records.pathfit.code);
    check('OCA can monitor completed PATHFit record', app.status === 'Approved' && app.stage === 5, `${app.status}/stage ${app.stage}`);

    check('full handoff run has no browser errors', browserErrors.length === 0, browserErrors.join(' | '));
    console.log(`\nUAT_FULL_RESULT=${JSON.stringify(report)}\n`);
  } finally {
    await browser.close();
  }
})().catch((error) => {
  report.error = error.stack || error.message;
  console.error(`\nFULL UAT FAILED: ${error.stack || error.message}`);
  console.log(`UAT_FULL_RESULT=${JSON.stringify(report)}`);
  process.exitCode = 1;
});
