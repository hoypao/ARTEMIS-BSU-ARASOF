/**
 * ARTEMIS (Laravel) smoke test suite — port of the legacy tests/smoke.js.
 *
 * Read-only by design: it never submits applications, approves/rejects
 * anything, or writes to the database. Safe to re-run anytime.
 *
 * Requires:
 *   - XAMPP MySQL running (artemis_db)
 *   - The Laravel dev server:  C:\xampp\php83\php.exe artisan serve
 *   - Chrome installed for Playwright to drive
 *
 * Usage:  npm run test:smoke
 * Env overrides:
 *   ARTEMIS_BASE_URL   default http://127.0.0.1:8000
 *   ARTEMIS_CHROME     default C:\Program Files\Google\Chrome\Application\chrome.exe
 *   ARTEMIS_PHP        default C:\xampp\php83\php.exe
 *
 * Note: the logged-in checks do a REAL login with the demo accounts. When
 * reCAPTCHA keys are configured in .env the scripted login cannot solve the
 * widget, so those checks are reported as SKIP (not FAIL). To run them,
 * temporarily blank RECAPTCHA_SITE_KEY / RECAPTCHA_SECRET_KEY and restart
 * the dev server.
 */
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright-core');

const ROOT = path.join(__dirname, '..');
const BASE = process.env.ARTEMIS_BASE_URL || 'http://127.0.0.1:8000';
const CHROME_PATH = process.env.ARTEMIS_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const PHP = process.env.ARTEMIS_PHP || 'C:\\xampp\\php83\\php.exe';

const STUDENT = { email: '23-75900@g.batstate-u.edu.ph', password: 'student123' };
const ADMIN = { email: 'admin@batstate-u.edu.ph', password: 'admin123' };
const TRAINER = { email: 'trainer@batstate-u.edu.ph', password: 'trainer123' };

const BENIGN_CONSOLE_NOISE = [
  /Permissions policy violation: compute-pressure/i,
  /www\.google\.com\/recaptcha/i, // widget domain warning when browsing via 127.0.0.1
];
function isBenignNoise(text) {
  return BENIGN_CONSOLE_NOISE.some(re => re.test(text));
}

let pass = 0;
let fail = 0;
let skip = 0;
function check(name, ok, detail) {
  if (ok) { pass++; console.log(`  PASS  ${name}`); }
  else { fail++; console.log(`  FAIL  ${name}${detail ? ' — ' + detail : ''}`); }
}
function skipCheck(name, why) {
  skip++;
  console.log(`  SKIP  ${name} — ${why}`);
}

function walkPhpFiles(dir, out) {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    if (entry.name === 'node_modules' || entry.name === 'vendor' || entry.name.startsWith('.')) continue;
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) walkPhpFiles(full, out);
    else if (entry.name.endsWith('.php')) out.push(full);
  }
  return out;
}

async function login(page, creds) {
  await page.goto(`${BASE}/login`, { waitUntil: 'load' });
  await page.fill('#email', creds.email);
  await page.fill('#password', creds.password);
  await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('#submitBtn')]);
  return !page.url().includes('/login');
}

async function main() {
  console.log('== PHP lint (app code only, vendor excluded) ==');
  const phpFiles = [];
  for (const dir of ['app', 'routes', 'config', 'bootstrap', 'public']) {
    walkPhpFiles(path.join(ROOT, dir), phpFiles);
  }
  let lintFailures = 0;
  for (const file of phpFiles) {
    try {
      execFileSync(PHP, ['-l', file], { stdio: 'pipe' });
    } catch (e) {
      lintFailures++;
      console.log(`  FAIL  ${path.relative(ROOT, file)}\n${e.stdout}`);
    }
  }
  check(`${phpFiles.length} PHP files parse cleanly`, lintFailures === 0, `${lintFailures} file(s) failed`);

  const browser = await chromium.launch({ executablePath: CHROME_PATH, headless: true });

  console.log('\n== Public pages ==');
  {
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    for (const route of ['/', '/login', '/events', '/track', '/ask-spartan']) {
      const errors = [];
      page.removeAllListeners('pageerror');
      page.removeAllListeners('console');
      page.on('pageerror', e => errors.push(e.message));
      page.on('console', m => { if (m.type() === 'error' && !isBenignNoise(m.text())) errors.push(m.text()); });
      const res = await page.goto(`${BASE}${route}`, { waitUntil: 'load' });
      check(`${route} responds 200`, res.status() === 200, `got ${res.status()}`);
      check(`${route} has no console/page errors`, errors.length === 0, errors.join(' | '));
      if (route === '/' || route === '/events') {
        const publicLogo = await page.evaluate(() => {
          const image = document.querySelector('.public-nav-logo img');
          if (!image) return null;
          const box = image.closest('.public-nav-logo').getBoundingClientRect();
          return { loaded: image.complete && image.naturalWidth > 0, width: Math.round(box.width), height: Math.round(box.height) };
        });
        check(`${route} keeps the public navigation logo contained`, Boolean(publicLogo && publicLogo.loaded && publicLogo.width <= 50 && publicLogo.height <= 50), JSON.stringify(publicLogo));
      }
    }

    await page.goto(`${BASE}/events`, { waitUntil: 'load' });
    check('Events removes the discarded marketing copy and duplicate login CTA', await page.evaluate(() => {
      const copy = document.body.innerText;
      return !copy.includes('clearly organized.')
        && !copy.includes('RSVP availability, eligibility, travel acknowledgments')
        && !copy.includes('Sign in to RSVP');
    }));
    await page.evaluate(() => window.scrollTo(0, 900));
    await page.waitForTimeout(350);
    const eventStickyUi = await page.evaluate(() => {
      const filter = document.getElementById('filterBar');
      const nav = document.getElementById('eventsNav');
      const filterBox = filter.getBoundingClientRect();
      return {
        position: getComputedStyle(filter).position,
        filterTop: Math.round(filterBox.top),
        navVisible: !nav.classList.contains('nav-hidden') && nav.getBoundingClientRect().bottom > 0,
      };
    });
    check('Events keeps its navigation and filter toolbar visible while scrolling', eventStickyUi.position === 'sticky' && eventStickyUi.filterTop >= 70 && eventStickyUi.filterTop <= 100 && eventStickyUi.navVisible, JSON.stringify(eventStickyUi));

    await page.locator('.event-card').first().click();
    await page.waitForTimeout(250);
    const eventDialogUi = await page.evaluate(() => {
      const modal = document.getElementById('eventModal');
      const panel = modal.querySelector('.event-detail-dialog');
      const box = panel.getBoundingClientRect();
      const imagePanel = panel.querySelector('.event-detail-visual');
      const detailsPanel = panel.querySelector('.event-detail-surface');
      const backdropImage = imagePanel && imagePanel.querySelector('img');
      return {
        visible: !modal.classList.contains('hidden'),
        width: Math.round(box.width),
        radius: parseFloat(getComputedStyle(panel).borderRadius),
        factCards: panel.querySelectorAll('.event-detail-meta-item').length,
        twoPanelLayout: Boolean(imagePanel && detailsPanel && backdropImage && backdropImage.getAttribute('src') && getComputedStyle(panel).display === 'grid'),
      };
    });
    check('View event opens separate image and details panels', eventDialogUi.visible && eventDialogUi.width <= 980 && eventDialogUi.radius >= 22 && eventDialogUi.factCards === 5 && eventDialogUi.twoPanelLayout, JSON.stringify(eventDialogUi));
    await page.click('#modalCloseBtn');
    await page.close();
  }

  console.log('\n== Guest guards ==');
  {
    const page = await browser.newPage();
    const res = await page.goto(`${BASE}/student/dashboard`, { waitUntil: 'load' });
    check('guest on /student/dashboard lands on /login', page.url().includes('/login'), `landed on ${page.url()}`);
    const res2 = await page.goto(`${BASE}/admin/dashboard`, { waitUntil: 'load' });
    check('guest on /admin/dashboard lands on /login', page.url().includes('/login'), `landed on ${page.url()}`);
    await page.close();
  }

  console.log('\n== Ask Spartan endpoint ==');
  {
    const page = await browser.newPage();
    await page.goto(`${BASE}/ask-spartan`, { waitUntil: 'load' });
    const reply = await page.evaluate(async base => {
      const r = await fetch(base + '/chat', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: 'What is BANTOG?' }),
      });
      return (await r.json()).reply || '';
    }, BASE);
    check('/chat replies about BANTOG', /BANTOG/i.test(reply), reply.slice(0, 80));
    await page.close();
  }

  console.log('\n== Student dashboard + document requirements ==');
  {
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', m => { if (m.type() === 'error' && !isBenignNoise(m.text())) errors.push(m.text()); });

    if (!(await login(page, STUDENT))) {
      skipCheck('student dashboard checks', 'login blocked (reCAPTCHA keys configured?)');
    } else {
      await page.goto(`${BASE}/events`, { waitUntil: 'load' });
      check('signed-in student sees a profile control on Events', await page.locator('#eventsNavProfileBtn').isVisible());
      await page.click('#eventsNavProfileBtn');
      check('student profile control opens dashboard and sign-out actions', await page.locator('#eventsNavProfileDropdown').isVisible()
        && await page.locator('#eventsNavProfileDropdown a').count() === 2);

      const res = await page.goto(`${BASE}/student/dashboard`, { waitUntil: 'load' });
      check('/student/dashboard responds 200', res.status() === 200, `got ${res.status()}`);
      check('student dashboard uses the shared Inter font', await page.evaluate(() => getComputedStyle(document.body).fontFamily.includes('Inter')));
      check('student dashboard exposes five focused workspaces', await page.locator('.dash-nav-btn').count() === 5);
      check('student sidebar starts with the student profile without an ARTEMIS logo row', await page.locator('.role-sidebar--student .role-sidebar-head').evaluate((head) => {
        return !head.querySelector('.role-sidebar-brand, .role-sidebar-brand-logo')
          && Boolean(head.querySelector('.role-sidebar-user strong'))
          && getComputedStyle(head.querySelector('.role-sidebar-user')).marginTop === '0px';
      }));

      await page.click('.dash-nav-btn[data-tab="rpag"]');
      check('My RPAG workspace renders its modern hero', await page.locator('[data-panel="rpag"] .student-workspace-hero').isVisible());
      await page.click('.dash-nav-btn[data-tab="support"]');
      check('Student Support workspace renders its modern hero', await page.locator('[data-panel="support"] .student-workspace-hero').isVisible());
      const supportColumns = await page.locator('[data-panel="support"] .student-support-board').evaluate((board) => {
        const columns = [...board.querySelectorAll(':scope > .student-support-column')];
        const firstCards = columns.map((column) => column.querySelector(':scope > .student-surface-card'));
        const secondCards = columns.map((column) => column.querySelectorAll(':scope > .student-surface-card')[1]);
        return {
          display: getComputedStyle(board).display,
          columnCount: columns.length,
          firstCardsAligned: firstCards.every(Boolean)
            && Math.max(...firstCards.map((card) => card.getBoundingClientRect().top))
              - Math.min(...firstCards.map((card) => card.getBoundingClientRect().top)) < 2,
          compactColumnGaps: columns.every((column, index) => {
            if (!firstCards[index] || !secondCards[index]) return false;
            const firstBox = firstCards[index].getBoundingClientRect();
            const secondBox = secondCards[index].getBoundingClientRect();
            return secondBox.top - firstBox.bottom <= 16;
          }),
        };
      });
      check('Student Support uses aligned independent columns without oversized row gaps', supportColumns.display === 'grid'
        && supportColumns.columnCount === 2 && supportColumns.firstCardsAligned && supportColumns.compactColumnGaps,
      JSON.stringify(supportColumns));
      check('Student Support exposes the controlled class-excuse request', await page.locator('[data-panel="support"] .student-excuse-list').count() === 1
        && (await page.locator('[data-panel="support"]').innerText()).includes('Class excuse requests'));
      await page.click('.dash-nav-btn[data-tab="applications"]');

      // Ground truth straight from the ported PHP source of truth.
      const dumpFile = path.join(ROOT, 'storage', 'app', 'doc_requirements_dump.php');
      fs.writeFileSync(dumpFile, `<?php
require_once '${ROOT.replace(/\\/g, '/')}/app/Support/document_requirements.php';
echo json_encode(application_document_requirements());
`);
      const expected = JSON.parse(execFileSync(PHP, [dumpFile]).toString());
      fs.rmSync(dumpFile);

      await page.click('#sidebarApplyBtn, #mobileApplyBtn').catch(() => {});
      await page.waitForTimeout(300);
      check('prospective admission appeal is not offered to existing Student Artists', await page.locator('.apptype-btn[data-type-code="appeal_admission"]').count() === 0);
      for (const typeCode of Object.keys(expected).filter(typeCode => typeCode !== 'appeal_admission')) {
        await page.click(`.apptype-btn[data-type-code="${typeCode}"]`);
        await page.waitForTimeout(250);
        if (typeCode === 'audition_recruitment') {
          check('audition form exposes multi-talent and human-governed evidence controls',
            await page.locator('#auditionResumeInput').count() === 1
              && await page.locator('#addTalentDeclaration').count() === 1
              && await page.locator('#intelligenceConsentInput').count() === 1
              && (await page.locator('#profileFieldsContainer').innerText()).includes('does not approve or reject'));
          await page.click('#addTalentDeclaration');
          check('student can declare more than one performance talent', await page.locator('.student-additional-talent-row').count() === 1);
          const danceValue = await page.locator('#talentCategoryInput option').evaluateAll(options => {
            const option = options.find(item => /dance/i.test(item.textContent || ''));
            return option ? option.value : null;
          });
          if (danceValue) {
            await page.selectOption('#talentCategoryInput', danceValue);
            check('dance applications require a résumé and performance video without a photo',
              await page.locator('#danceEvidenceFields').isVisible()
                && await page.locator('[name="audition_headshot"], [name="audition_photo_link"]').count() === 0
                && await page.locator('#auditionResumeInput').getAttribute('required') !== null
                && await page.locator('#auditionVideoInput').getAttribute('required') !== null);
          }
        }
        const rendered = await page.$$eval('#requiredDocsContainer input[type="file"]', els =>
          els.map(e => ({ key: e.name.replace(/^doc_/, ''), required: e.hasAttribute('required') }))
        );
        const renderedMap = Object.fromEntries(rendered.map(r => [r.key, r.required]));
        const expectedMap = expected[typeCode];
        const mismatches = Object.keys(expectedMap).filter(k => renderedMap[k] !== expectedMap[k]);
        check(`${typeCode}: rendered docs match document_requirements.php`, mismatches.length === 0, mismatches.join(', '));
        await page.goto(`${BASE}/student/dashboard`, { waitUntil: 'load' });
        await page.click('#sidebarApplyBtn, #mobileApplyBtn').catch(() => {});
        await page.waitForTimeout(300);
      }

      check('no console/page errors on student dashboard', errors.length === 0, errors.join(' | '));
      await page.goto(`${BASE}/logout`, { waitUntil: 'load' });
      check('logout redirects to the landing page', new URL(page.url()).pathname === '/', `landed on ${page.url()}`);
    }
    await page.close();
  }

  console.log('\n== Admin dashboard ==');
  {
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', m => { if (m.type() === 'error' && !isBenignNoise(m.text())) errors.push(m.text()); });

    if (!(await login(page, ADMIN))) {
      skipCheck('admin dashboard checks', 'login blocked (reCAPTCHA keys configured?)');
    } else {
      const res = await page.goto(`${BASE}/admin/dashboard`, { waitUntil: 'load' });
      check('/admin/dashboard responds 200', res.status() === 200, `got ${res.status()}`);
      await page.click('.admin-nav-btn[data-section="applications"]');
      await page.waitForTimeout(400);
      const rowCount = await page.evaluate(() => APPLICATIONS.length);
      check('admin sees seeded applications', rowCount >= 5, `saw ${rowCount}`);
      const finalScoreLocked = await page.evaluate(() => {
        const app = APPLICATIONS.find(app => app.typeCode === 'bantog_recognition' && ['Approved', 'Rejected'].includes(app.status));
        if (!app) return false;
        openViewApp(app.code);
        return ['bantogScoreTraining', 'bantogScoreProduction', 'bantogScoreAward', 'bantogAwardTitle', 'saveBantogScoreBtn']
          .every(id => document.getElementById(id).disabled);
      });
      check('Final BANTOG decisions lock the OCA scoring controls', finalScoreLocked);
      await page.locator('#viewAppModal .view-app-close').first().click();

      await page.click('#notifBtn');
      const applicationNotifications = await page.evaluate(() => {
        const visible = [...document.querySelectorAll('#notifList .notif-item')].filter(item => !item.hidden);
        return {
          title: document.getElementById('notifContextTitle')?.textContent.trim(),
          count: visible.length,
          sections: [...new Set(visible.map(item => item.dataset.section))],
        };
      });
      check('Applications shows only application notifications', applicationNotifications.title === 'Application activity' && applicationNotifications.count > 0 && applicationNotifications.sections.length === 1 && applicationNotifications.sections[0] === 'applications', JSON.stringify(applicationNotifications));
      await page.click('#notifCloseBtn');

      await page.click('.admin-nav-btn[data-section="audition-calls"]');
      await page.click('#notifBtn');
      const auditionNotifications = await page.evaluate(() => {
        const visible = [...document.querySelectorAll('#notifList .notif-item')].filter(item => !item.hidden);
        return {
          title: document.getElementById('notifContextTitle')?.textContent.trim(),
          count: visible.length,
          sections: [...new Set(visible.map(item => item.dataset.section))],
        };
      });
      check('Audition Calls shows only audition notifications', auditionNotifications.title === 'Audition call activity' && auditionNotifications.count > 0 && auditionNotifications.sections.length === 1 && auditionNotifications.sections[0] === 'audition-calls', JSON.stringify(auditionNotifications));
      await page.click('#notifCloseBtn');

      await page.click('.admin-nav-btn[data-section="dashboard"]');
      await page.click('#notifBtn');
      const dashboardNotifications = await page.evaluate(() => {
        const visible = [...document.querySelectorAll('#notifList .notif-item')].filter(item => !item.hidden);
        return {
          title: document.getElementById('notifContextTitle')?.textContent.trim(),
          count: visible.length,
          sections: [...new Set(visible.map(item => item.dataset.section))],
          panelWidth: document.getElementById('notifDropdown').getBoundingClientRect().width,
          panelRadius: parseFloat(getComputedStyle(document.getElementById('notifDropdown')).borderRadius),
        };
      });
      check('Dashboard notification center combines module activity', dashboardNotifications.title === 'All activity' && dashboardNotifications.count >= applicationNotifications.count + auditionNotifications.count && dashboardNotifications.sections.length > 2, JSON.stringify(dashboardNotifications));
      check('Admin notification center uses a compact rounded panel', dashboardNotifications.panelWidth >= 340 && dashboardNotifications.panelWidth <= 370 && dashboardNotifications.panelRadius >= 20, JSON.stringify(dashboardNotifications));
      await page.click('#notifCloseBtn');

      const moduleContextAudit = await page.evaluate(() => Object.keys(titles)
        .filter(section => section !== 'dashboard')
        .map(section => {
          setSection(section);
          const visible = [...document.querySelectorAll('#notifList .notif-item')].filter(item => !item.hidden);
          const emptyVisible = !document.getElementById('notifEmptyState').classList.contains('hidden');
          return {
            section,
            isolated: visible.every(item => item.dataset.section === section),
            emptyStateCorrect: visible.length > 0 ? !emptyVisible : emptyVisible,
          };
        }));
      check('all admin modules isolate their own notification context', moduleContextAudit.every(result => result.isolated && result.emptyStateCorrect), JSON.stringify(moduleContextAudit.filter(result => !result.isolated || !result.emptyStateCorrect)));
      await page.evaluate(() => setSection('dashboard'));

      await page.click('.admin-nav-btn[data-section="talent"]');
      await page.waitForTimeout(250);
      const talentUi = await page.evaluate(() => ({
        title: document.querySelector('[data-section="talent"] h2')?.textContent.trim(),
        metrics: document.querySelectorAll('[data-section="talent"] .talent-match-overview > div').length,
        cardText: document.getElementById('talentMatchList')?.innerText || '',
        cards: document.querySelectorAll('#talentMatchList .talent-match-card').length,
        modeInsideToolbar: Boolean(document.querySelector('[data-section="talent"] .talent-match-toolbar > .talent-match-controls .talent-mode-switch')),
        standaloneModeSwitch: Boolean(document.querySelector('[data-section="talent"] > .talent-mode-switch')),
        globalSearchRemoved: !document.getElementById('searchInput'),
      }));
      check('Talent Match uses the simplified member workspace', talentUi.title === 'Active RPAG Members' && talentUi.metrics === 4, JSON.stringify(talentUi));
      check('Talent Match combines view controls with its search toolbar', talentUi.modeInsideToolbar && !talentUi.standaloneModeSwitch && talentUi.globalSearchRemoved, JSON.stringify(talentUi));
      check('Talent Match cards keep secondary evidence out of the main view', talentUi.cards > 0 && !talentUi.cardText.includes('Benefit evidence'), `${talentUi.cards} cards`);

      await page.click('.admin-nav-btn[data-section="partnerships"]');
      await page.waitForTimeout(250);
      await page.click('#partnersGrid .partner-edit-btn');
      await page.waitForTimeout(200);
      const partnerDialog = await page.evaluate(() => {
        const modal = document.getElementById('partnerModal');
        const panel = modal.querySelector('.partner-editor-panel');
        const body = modal.querySelector('.partner-editor-body');
        const box = panel.getBoundingClientRect();
        return {
          position: getComputedStyle(modal).position,
          parentIsBody: modal.parentElement === document.body,
          bodyLocked: document.body.classList.contains('partner-modal-open'),
          scrollTop: body.scrollTop,
          centerDeltaX: Math.abs((box.left + box.width / 2) - innerWidth / 2),
          centerDeltaY: Math.abs((box.top + box.height / 2) - innerHeight / 2),
        };
      });
      check('Partnership editor is centered at viewport level', partnerDialog.position === 'fixed' && partnerDialog.parentIsBody && partnerDialog.centerDeltaX < 3 && partnerDialog.centerDeltaY < 3, JSON.stringify(partnerDialog));
      check('Partnership editor opens at the first section with page scroll locked', partnerDialog.bodyLocked && partnerDialog.scrollTop === 0, JSON.stringify(partnerDialog));
      await page.click('#partnerModalCloseBtn');

      await page.click('.admin-nav-btn[data-section="trainers"]');
      await page.waitForTimeout(250);
      check('Trainer administration keeps service evidence and honorarium claims together', await page.locator('div[data-section="trainers"] .trainer-payment-center').count() === 1
        && (await page.locator('div[data-section="trainers"]').innerText()).includes('Computed service claims'));

      await page.click('.admin-nav-btn[data-section="finance"]');
      await page.waitForTimeout(250);
      const stipendSectionText = await page.locator('div[data-section="finance"]').innerText();
      check('Student Stipends contains only student allowance records', await page.locator('div[data-section="finance"] .stipend-panel').count() === 1
        && stipendSectionText.includes('Stipend applications') && !stipendSectionText.includes('Computed trainer claims'));
      await page.locator('[data-stipend-dialog="stipendManualEntry"]:not([data-stipend-attendance])').click();
      await page.selectOption('#stipendHoursWhole', '2');
      await page.selectOption('#stipendMinutesRendered', '30');
      const stipendDuration = await page.evaluate(() => ({
        decimal: document.getElementById('stipendHoursDecimal').value,
        preview: document.getElementById('stipendDurationPreview').textContent,
      }));
      check('Student Stipends uses an easy hours-and-minutes duration input', stipendDuration.decimal === '2.50'
        && stipendDuration.preview.includes('2 hrs 30 min') && stipendDuration.preview.includes('Php 150.00'), JSON.stringify(stipendDuration));

      await page.click('.admin-nav-btn[data-section="settings"]');
      await page.waitForTimeout(250);
      check('OCA Settings exposes the Work Instruction policy register', await page.locator('div[data-section="settings"] .policy-center').count() === 1
        && (await page.locator('div[data-section="settings"] .policy-center').innerText()).includes('WI-OCA-03'));

      check('no console/page errors on admin dashboard', errors.length === 0, errors.join(' | '));
      await page.goto(`${BASE}/logout`, { waitUntil: 'load' });
    }
    await page.close();
  }

  console.log('\n== Trainer service records ==');
  {
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', m => { if (m.type() === 'error' && !isBenignNoise(m.text())) errors.push(m.text()); });
    if (!(await login(page, TRAINER))) {
      skipCheck('trainer service record checks', 'login blocked (reCAPTCHA keys configured?)');
    } else {
      const res = await page.goto(`${BASE}/trainer/dashboard?tab=records`, { waitUntil: 'load' });
      check('/trainer/dashboard service records responds 200', res.status() === 200, `got ${res.status()}`);
      await page.click('.dash-nav-btn[data-tab="records"]');
      await page.waitForTimeout(250);
      const recordText = await page.locator('[data-panel="records"]').innerText();
      const recordTextLower = recordText.toLowerCase();
      check('Trainer records use dated evidence instead of aggregate self-reported hours', recordText.includes('Record attendance')
        && recordText.includes('DTR/IAWAAR') && !recordText.includes('Update Hours'));
      check('Trainer sees claim and private document ledgers', recordTextLower.includes('honorarium claims') && recordTextLower.includes('private document ledger'));
      check('no console/page errors on trainer service records', errors.length === 0, errors.join(' | '));
      await page.goto(`${BASE}/logout`, { waitUntil: 'load' });
    }
    await page.close();
  }

  await browser.close();

  console.log(`\n${pass} passed, ${fail} failed, ${skip} skipped`);
  process.exit(fail > 0 ? 1 : 0);
}

main().catch(e => { console.error(e); process.exit(1); });
