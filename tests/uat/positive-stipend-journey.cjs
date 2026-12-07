const { chromium } = require('playwright-core');

const BASE = process.env.ARTEMIS_BASE_URL || 'http://localhost:8000';
const RUN = process.env.UAT_STIPEND_RUN || `UAT-STIPEND-${new Date().toISOString().replace(/[-:TZ.]/g, '').slice(0, 14)}`;
const PDF = 'C:/xampp/htdocs/artemis-laravel/storage/app/private/uploads/documents/2/APP-2026-013/workflow-profile.pdf';
const TODAY = '2026-10-03';
const report = { run: RUN, checks: [], record: {} };

function check(name, ok, detail = '') {
  report.checks.push({ name, passed: Boolean(ok), detail });
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${detail ? ` — ${detail}` : ''}`);
  if (!ok) throw new Error(`${name}: ${detail}`);
}

async function login(page, email, password) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', email);
  await page.fill('#password', password);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('button[type="submit"]')]);
  check(`login ${email}`, !page.url().includes('/login'));
}

async function csrf(page) {
  return page.evaluate(() => (typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : document.querySelector('input[name="csrf_token"]')?.value));
}

async function postJson(page, path, payload) {
  const token = await csrf(page);
  const response = await page.evaluate(async ({ path, payload, token }) => {
    const res = await fetch(path, {
      method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(Object.assign({ csrf_token: token }, payload)),
    });
    return { status: res.status, data: await res.json() };
  }, { path, payload, token });
  check(`${path} accepted`, response.status === 200, JSON.stringify(response.data));
  return response.data;
}

async function postForm(page, path, values) {
  const response = await page.request.post(`${BASE}${path}`, { form: Object.assign({ csrf_token: await csrf(page) }, values) });
  check(`${path} form accepted`, response.ok(), `${response.status()} ${response.url()}`);
}

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  page.on('console', (message) => { if (message.type() === 'error') errors.push(message.text()); });
  try {
    console.log(`\nARTEMIS positive stipend UAT: ${RUN}\n`);
    await login(page, 'ana.lim@g.batstate-u.edu.ph', 'student123');
    await page.goto(`${BASE}/student/dashboard?tab=applications`, { waitUntil: 'networkidle' });
    await page.click('#sidebarApplyBtn');
    await page.click('.apptype-btn[data-type-code="stipend"]');
    const form = page.locator('#applyFormModal form');
    await form.locator('#optionalApplicationNote summary').click();
    await form.locator('#detailsInput').fill(`[UAT TEST] ${RUN}: positive student stipend journey.`);
    await form.locator('input[name="hours_claimed"]').fill('4');
    await form.locator('#applyContinueBtn').click();
    const required = form.locator('#requiredDocsContainer input.doc-slot-input[required]');
    for (let i = 0; i < await required.count(); i++) await required.nth(i).setInputFiles(PDF);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), form.locator('button[type="submit"]').click()]);
    await page.goto(`${BASE}/student/dashboard?tab=applications`, { waitUntil: 'networkidle' });
    const application = await page.evaluate(() => APPLICATIONS.filter((item) => item.typeCode === 'stipend').sort((a, b) => b.id - a.id)[0]);
    check('student submitted new stipend application', Boolean(application), application?.code || 'missing');
    report.record.application = { id: application.id, code: application.code };
    await page.goto(`${BASE}/logout`, { waitUntil: 'networkidle' });

    await login(page, 'admin@batstate-u.edu.ph', 'admin123');
    let app;
    do {
      await page.goto(`${BASE}/admin/dashboard?section=applications`, { waitUntil: 'networkidle' });
      app = await page.evaluate((code) => APPLICATIONS.find((item) => item.code === code), application.code);
      check('OCA sees stipend application', Boolean(app), application.code);
      if (app.stage < 4) await postJson(page, '/admin/applications/review', {
        application_id: app.appId, action: 'advance', remarks: app.stage === 1 ? '' : `${RUN}: OCA verified stipend evidence at stage ${app.stage}.`,
      });
    } while (app.stage < 4);

    await page.goto(`${BASE}/admin/dashboard?section=finance`, { waitUntil: 'networkidle' });
    await postForm(page, '/admin/finance/stipend-attendance', {
      application_id: String(application.id), activity_date: TODAY, activity_type: 'Training',
      hours_whole: '2', minutes_rendered: '30', evidence_reference: `UAT-STIPEND-DTR-${RUN}`,
    });
    await postForm(page, '/admin/finance/stipend-disbursements', {
      application_id: String(application.id), next_status: 'OCA Verified',
      committee_reference: `UAT-STIPEND-COMMITTEE-${RUN}`, authority_reference: `UAT-STIPEND-AUTHORITY-${RUN}`,
      review_note: `${RUN}: eligibility and verified participation confirmed.`,
    });
    await page.goto(`${BASE}/admin/dashboard?section=applications`, { waitUntil: 'networkidle' });
    app = await page.evaluate((code) => APPLICATIONS.find((item) => item.code === code), application.code);
    const approved = await postJson(page, '/admin/applications/review', {
      application_id: app.appId, action: 'approve', remarks: `${RUN}: approved from 2.50 OCA-verified hours.`,
      decision_reference: `OCA-STIPEND-DEC-${RUN}`, decision_date: TODAY,
    });
    check('stipend benefit computed at Php 60 per verified hour', approved.benefit && Number(approved.benefit.amount) === 150, JSON.stringify(approved.benefit));
    await page.goto(`${BASE}/admin/dashboard?section=applications`, { waitUntil: 'networkidle' });
    app = await page.evaluate((code) => APPLICATIONS.find((item) => item.code === code), application.code);
    check('OCA released final approved application status', app.status === 'Approved' && app.stage === 5, `${app.status}/stage ${app.stage}`);
    check('positive stipend journey has no browser errors', errors.length === 0, errors.join(' | '));
    report.record.status = app.status;
    report.record.amount = 150;
    console.log(`\nUAT_STIPEND_RESULT=${JSON.stringify(report)}\n`);
  } finally {
    await browser.close();
  }
})().catch((error) => {
  report.error = error.stack || error.message;
  console.error(`\nSTIPEND UAT FAILED: ${report.error}`);
  console.log(`UAT_STIPEND_RESULT=${JSON.stringify(report)}`);
  process.exitCode = 1;
});
