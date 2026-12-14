// Run with node --test tests/training-forms.test.cjs. No portal or database access.
const { test } = require('node:test');
const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('playwright-core');

test('roster buttons send their action to the session URL', async t => {
  const browser = await chromium.launch({
    executablePath: process.env.ARTEMIS_CHROME ||
      (process.platform === 'win32' ? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe' : undefined),
  });
  t.after(() => browser.close());
  const page = await browser.newPage();
  const endpoint = 'https://portal.invalid/training/42';
  await page.route('**/*', route => route.fulfill({ status: 422, json: { message: 'Review required' } }));
  const actions = ['close', 'verify', 'verify_qr', 'cancel'];
  await page.setContent('<div class="ar-panel"><form method="post" action="' + endpoint + '">' +
    '<input type="hidden" name="entry" value="77">' +
    actions.map(action => '<button name="action" value="' + action + '">' + action + '</button>').join('') +
    '</form></div>');
  await page.addScriptTag({ path: path.join(__dirname, '../public/assets/js/student-records.js') });
  for (const action of actions) {
    const [request] = await Promise.all([
      page.waitForRequest(r => r.method() === 'POST', { timeout: 5000 }),
      page.getByRole('button', { name: action, exact: true }).click(),
    ]);
    assert.equal(request.url(), endpoint);
    const body = request.postDataBuffer().toString();
    assert.ok(body.includes('name="action"\r\n\r\n' + action));
    assert.ok(body.includes('name="entry"\r\n\r\n77'));
  }
});
