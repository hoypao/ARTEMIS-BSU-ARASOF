const { chromium } = require('playwright-core');

const BASE = process.env.ARTEMIS_BASE_URL || 'http://127.0.0.1:8000';
const UAT = process.env.UAT_RUN || `UAT-${new Date().toISOString().replace(/[-:TZ.]/g, '').slice(0, 14)}`;
const EXISTING_APPLICATION_CODE = process.env.UAT_APPLICATION_CODE || '';
const TITLE = `[UAT TEST] Visual Arts Audition ${UAT}`;
const RESUME = 'C:/xampp/htdocs/artemis-laravel/storage/app/private/uploads/documents/2/APP-2026-013/workflow-profile.pdf';
const accounts = {
  admin: ['admin@batstate-u.edu.ph', 'admin123'],
  student: ['23-75900@g.batstate-u.edu.ph', 'student123'],
  trainer: ['jerico.mendoza@batstate-u.edu.ph', 'trainer123'],
};
const report = { run: UAT, title: TITLE, checks: [], records: {} };

function check(name, passed, detail = '') {
  report.checks.push({ name, passed: Boolean(passed), detail });
  console.log(`${passed ? 'PASS' : 'FAIL'}  ${name}${detail ? ` — ${detail}` : ''}`);
  if (!passed) throw new Error(`${name}${detail ? `: ${detail}` : ''}`);
}

async function login(page, role) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', accounts[role][0]);
  await page.fill('#password', accounts[role][1]);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    page.click('button[type="submit"]'),
  ]);
}

async function logout(page) {
  await page.goto(`${BASE}/logout`, { waitUntil: 'networkidle' });
}

async function loadAdminApplication(page, code) {
  await page.goto(`${BASE}/admin/dashboard?section=applications`, { waitUntil: 'networkidle' });
  return page.evaluate((applicationCode) => APPLICATIONS.find((item) => item.code === applicationCode) || null, code);
}

async function openAdminApplication(page, code) {
  await loadAdminApplication(page, code);
  await page.locator(`.app-view-trigger[data-app="${code}"]:visible`).first().click();
  await page.locator('#viewAppModal').waitFor({ state: 'visible' });
}

async function callCard(page) {
  const card = page.locator('article[data-audition-call-id]').filter({ hasText: TITLE });
  check('UAT audition call is visible in OCA recruitment pipeline', await card.count() === 1);
  return card;
}

async function transitionCall(page, toStatus, note) {
  const card = await callCard(page);
  const form = card.locator('.audition-transition-form');
  const radio = form.locator(`input[name="to_status"][value="${toStatus}"]`);
  if (await radio.count() && await radio.getAttribute('type') === 'radio') await radio.locator('xpath=..').click();
  await form.locator('input[name="note"]').fill(note);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    form.locator('button[type="submit"]').click(),
  ]);
  const updated = await callCard(page);
  check(`OCA moved audition call to ${toStatus}`, (await updated.innerText()).includes(toStatus));
}

(async () => {
  const browser = await chromium.launch({
    executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    headless: true,
  });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
  const browserErrors = [];
  page.on('pageerror', (error) => browserErrors.push(error.message));
  page.on('console', (message) => { if (message.type() === 'error') browserErrors.push(message.text()); });

  try {
    console.log(`\nARTEMIS permanent UAT run: ${UAT}\n`);

    // OCA creates, assigns, approves, and publishes the controlled audition call.
    await login(page, 'admin');
    await page.goto(`${BASE}/admin/dashboard?section=audition-calls`, { waitUntil: 'networkidle' });
    check('OCA Admin login reaches the admin dashboard', page.url().includes('/admin/dashboard'));
    const existingCall = page.locator('article[data-audition-call-id]').filter({ hasText: TITLE });
    if (await existingCall.count() === 0) {
      const create = page.locator('.audition-create-card');
      await create.locator('summary').click();
      const form = create.locator('.audition-create-form');
      await form.locator('select[name="talent_category_id"]').selectOption('15');
      await form.locator('input[name="title"]').fill(TITLE);
      await form.locator('input[name="rpag_group"]').fill('[UAT TEST] BatStateU SIKHA');
      await form.locator('input[name="venue"]').fill('[UAT TEST] OCA Visual Arts Studio');
      await form.locator('input[name="registration_opens_at"]').fill('2026-10-01T08:00');
      await form.locator('input[name="registration_closes_at"]').fill('2026-10-20T17:00');
      await form.locator('input[name="audition_at"]').fill('2026-10-22T09:00');
      await form.locator('input[name="request_note"]').fill(`${UAT}: Validate the complete OCA-led audition workflow.`);
      await form.locator('input[name="approval_reference"]').fill(`OCA-UAT-APPROVAL-${UAT}`);
      await form.locator('input[name="publication_note"]').fill(`${UAT}: Published only for controlled system validation.`);
      await form.locator('select[name="evaluation_completion_rule"]').selectOption('all_assigned');
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        form.locator('button[type="submit"]').click(),
      ]);
    }
    let card = await callCard(page);
    report.records.auditionCallId = Number(await card.getAttribute('data-audition-call-id'));
    report.records.auditionCallTitle = TITLE;
    check('OCA audition-call record persists in the recruitment pipeline', report.records.auditionCallId > 0, `call id ${report.records.auditionCallId}`);

    const assign = card.locator('.audition-assignment-form');
    if (!(await card.innerText()).includes('Jerico Mendoza')) {
      await assign.locator('select[name="trainer_id"]').selectOption('9');
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        assign.locator('button[type="submit"]').click(),
      ]);
    }
    card = await callCard(page);
    check('OCA assigned an authorized trainer/evaluator', (await card.innerText()).includes('Jerico Mendoza'));

    let callText = await (await callCard(page)).innerText();
    if (callText.includes('\nDraft\n')) {
      await transitionCall(page, 'Endorsed for Approval', `${UAT}: OCA documented the endorsement for approval.`);
      callText = await (await callCard(page)).innerText();
    }
    if (callText.includes('\nEndorsed for Approval\n')) {
      await transitionCall(page, 'Approved', `${UAT}: Authorized approval reference verified by OCA.`);
      callText = await (await callCard(page)).innerText();
    }
    if (callText.includes('\nApproved\n')) {
      await transitionCall(page, 'Published', `${UAT}: OCA published the approved recruitment call.`);
    }
    await logout(page);

    // Student uses the real application interface and leaves the submission in the database.
    await login(page, 'student');
    await page.goto(`${BASE}/student/dashboard?tab=applications`, { waitUntil: 'networkidle' });
    check('Student login reaches the Student Artist dashboard', page.url().includes('/student/dashboard'));
    if (!EXISTING_APPLICATION_CODE) {
      await page.click('#sidebarApplyBtn');
      await page.click('.apptype-btn[data-type-code="audition_recruitment"]');
      const studentForm = page.locator('#applyFormModal form');
      await studentForm.locator('#auditionCallInput').selectOption(String(report.records.auditionCallId));
      check('Published OCA audition call is selectable by the student', await studentForm.locator('#talentCategoryInput').inputValue() === '15');
      await studentForm.locator('select[name="proficiency_level"]').selectOption('Advanced');
      await studentForm.locator('#addTalentDeclaration').click();
      await studentForm.locator('.additional-talent-category').selectOption('6');
      await studentForm.locator('select[name="additional_proficiency_levels[]"]').selectOption('Intermediate');
      await studentForm.locator('#portfolioNoteInput').fill(`${UAT}: Visual arts portfolio with additional choir experience.`);
      await studentForm.locator('#optionalApplicationNote summary').click();
      await studentForm.locator('#detailsInput').fill(`[UAT TEST] Permanent end-to-end audition submission for ${UAT}.`);
      await studentForm.locator('#applyContinueBtn').click();
      await studentForm.locator('#auditionResumeInput').setInputFiles(RESUME);
      await studentForm.locator('#intelligenceConsentInput').check();
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        studentForm.locator('button[type="submit"]').click(),
      ]);
      check('Student audition application submission returned to dashboard', page.url().includes('/student/dashboard'));
      await page.goto(`${BASE}/student/dashboard?tab=applications`, { waitUntil: 'networkidle' });
    }
    const studentApplication = await page.evaluate((existingCode) => {
      if (existingCode) return APPLICATIONS.find((item) => item.code === existingCode) || null;
      const matches = APPLICATIONS.filter((item) => item.typeCode === 'audition_recruitment'
        && !['Approved', 'Rejected'].includes(item.status));
      return matches.sort((a, b) => b.id - a.id)[0] || null;
    }, EXISTING_APPLICATION_CODE);
    check('Permanent audition application appears in the student register', Boolean(studentApplication));
    report.records.applicationId = studentApplication.id;
    report.records.applicationCode = studentApplication.code;
    await logout(page);

    // OCA starts review and routes the application to the assigned trainer.
    await login(page, 'admin');
    const adminApplication = await loadAdminApplication(page, report.records.applicationCode);
    check('OCA application queue receives the student submission', Boolean(adminApplication), report.records.applicationCode);
    await page.locator(`.app-view-trigger[data-app="${report.records.applicationCode}"]:visible`).first().click();
    check('OCA can open the submitted application review', await page.locator('#viewAppModal').isVisible());
    const screenEvidence = page.locator('#viewAppAssistantBox [data-assistant-action="screen"]');
    if (await screenEvidence.isVisible().catch(() => false)) {
      await screenEvidence.click();
      await page.waitForTimeout(1200);
    }
    const screenedApplication = await loadAdminApplication(page, report.records.applicationCode);
    check('OCA document screening produced evidence results', (screenedApplication.docs || []).length > 0
      && (screenedApplication.docs || []).every((doc) => Boolean(doc.screening)));
    let stageAfterOca = await page.evaluate((code) => APPLICATIONS.find((item) => item.code === code), report.records.applicationCode);
    if (stageAfterOca.stage === 1) {
      await openAdminApplication(page, report.records.applicationCode);
      await page.locator('#viewAdvanceBtn').click();
      await page.waitForTimeout(900);
      stageAfterOca = await loadAdminApplication(page, report.records.applicationCode);
    }
    check('OCA started document screening / review', stageAfterOca.stage >= 2, JSON.stringify({ stage: stageAfterOca.stage, status: stageAfterOca.status }));
    if (stageAfterOca.stage === 2) {
      await openAdminApplication(page, report.records.applicationCode);
      await page.locator('#viewAdvanceBtn').click();
      await page.waitForTimeout(900);
    }
    const routed = await loadAdminApplication(page, report.records.applicationCode);
    check('OCA routed the reviewed application to Trainer Evaluation', routed.stage === 3 && routed.status === 'Evaluation', JSON.stringify({ stage: routed.stage, status: routed.status }));
    await logout(page);

    // Assigned trainer evaluates like a real evaluator.
    await login(page, 'trainer');
    await page.goto(`${BASE}/trainer/dashboard?tab=auditions`, { waitUntil: 'networkidle' });
    check('Assigned trainer login reaches the trainer dashboard', page.url().includes('/trainer/dashboard'));
    await page.locator('.dash-nav-btn[data-tab="auditions"]').click();
    await page.evaluate(() => setTab('auditions'));
    const rateForm = page.locator(`form[action$="/trainer/audition/rate"]`).filter({ has: page.locator(`input[name="application_id"][value="${report.records.applicationId}"]`) });
    check('Trainer receives the UAT application for evaluation', await rateForm.count() === 1);
    check('Trainer evaluation form exists for assigned application', await rateForm.count() === 1);
    const existingScore = await rateForm.locator('input[name="score"]').inputValue();
    if (existingScore !== '88.00') {
      await rateForm.locator('input[name="score"]').fill('88');
      const intelligenceReview = rateForm.locator('select[name="intelligence_review"]');
      if (await intelligenceReview.count()) await intelligenceReview.selectOption('Partially Confirmed');
      await rateForm.locator('select[name="decision"]').selectOption('Pass');
      await rateForm.locator('textarea[name="remarks"]').fill(`${UAT}: Portfolio evidence and declared multi-talent experience meet the audition criteria.`);
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        rateForm.locator('button[type="submit"]').click(),
      ]);
    }
    const savedRateForm = page.locator(`form[action$="/trainer/audition/rate"]`).filter({ has: page.locator(`input[name="application_id"][value="${report.records.applicationId}"]`) });
    check('Trainer evaluation was recorded through the dashboard', await savedRateForm.locator('input[name="score"]').inputValue() === '88.00');
    await logout(page);

    // OCA remains final authority and releases the result.
    await login(page, 'admin');
    await openAdminApplication(page, report.records.applicationCode);
    const evaluated = await page.evaluate((code) => APPLICATIONS.find((item) => item.code === code), report.records.applicationCode);
    check('OCA can see completed trainer panel evidence', evaluated.panelCompletion && evaluated.panelCompletion.complete === true, JSON.stringify(evaluated.panelCompletion));
    await page.locator('#viewAdvanceBtn').click();
    await page.waitForTimeout(900);
    const decisionStage = await loadAdminApplication(page, report.records.applicationCode);
    check('OCA advanced the evaluated record to its decision stage', decisionStage.stage === 4, JSON.stringify({ stage: decisionStage.stage, status: decisionStage.status }));
    await openAdminApplication(page, report.records.applicationCode);
    await page.locator('#viewApproveBtn').click();
    await page.waitForTimeout(250);
    const remarksModal = page.locator('#remarksModal');
    if (await remarksModal.isVisible()) {
      const textarea = remarksModal.locator('textarea');
      if (await textarea.count()) await textarea.fill(`${UAT}: OCA accepted the trainer recommendation and released the result.`);
      await remarksModal.locator('#remarksDecisionReference').fill(`OCA-UAT-DECISION-${UAT}`);
      const submit = remarksModal.locator('#remarksSaveBtn');
      await submit.click();
      await page.waitForTimeout(900);
    }
    const finalRecord = await loadAdminApplication(page, report.records.applicationCode);
    check('OCA recorded and released the final audition result', finalRecord.status === 'Approved' && finalRecord.stage === 5, JSON.stringify({ stage: finalRecord.stage, status: finalRecord.status }));

    check('Core UAT journey produced no browser errors', browserErrors.length === 0, browserErrors.join(' | '));
    console.log(`\nUAT_RESULT=${JSON.stringify(report)}\n`);
  } finally {
    await browser.close();
  }
})().catch((error) => {
  report.error = error.stack || error.message;
  console.error(`\nUAT FAILED: ${error.stack || error.message}`);
  console.log(`UAT_RESULT=${JSON.stringify(report)}`);
  process.exitCode = 1;
});
