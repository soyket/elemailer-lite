/**
 * Automated Elemailer Elementor Pro Forms email test.
 *
 * Creates Pro Form fixtures (tests/email/pro-setup.php), submits them through
 * Elementor Pro's real AJAX form endpoint, reads the captured wp_mail() output,
 * asserts Email/Email 2/fallback behavior, and screenshots the main email.
 * Elementor Pro must already be installed and active on the test site; the
 * licensed Pro zip is not part of the public CI environment.
 *
 * Usage:
 *   npm run test:email:pro
 *   npm run test:email:pro -- --update-baseline
 *
 * Environment:
 *   ELEMAILER_TEST_BASE_URL  Site URL (default http://localhost:8888)
 *   ELEMAILER_WP_CLI         WP-CLI command prefix
 *                            (default "npx wp-env run cli wp")
 *   ELEMAILER_PLUGIN_PATH    Plugin path for wp eval-file fixtures
 *   ELEMAILER_CHROMIUM_PATH  Optional Chromium executable for Playwright
 */
import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, writeFileSync, copyFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';
import { PNG } from 'pngjs';
import pixelmatch from 'pixelmatch';

const here = dirname(fileURLToPath(import.meta.url));
const artifacts = join(here, 'artifacts');
const baselinePath = join(here, 'baseline-pro.png');
const updateBaseline = process.argv.includes('--update-baseline');
const baseUrl = (process.env.ELEMAILER_TEST_BASE_URL || 'http://localhost:8888').replace(/\/$/, '');
const wpCli = (process.env.ELEMAILER_WP_CLI || 'npx wp-env run cli wp').split(' ');
const pluginPath = process.env.ELEMAILER_PLUGIN_PATH || 'wp-content/plugins/elemailer-lite';

mkdirSync(artifacts, { recursive: true });

let failures = 0;
function check(name, ok, detail = '') {
  console.log(`${ok ? 'PASS' : 'FAIL'}: ${name}${ok ? '' : ` ${detail}`}`);
  if (!ok) failures++;
}

function wpEvalFile(relPath) {
  const out = execFileSync(wpCli[0], [...wpCli.slice(1), 'eval-file', relPath], { encoding: 'utf8' });
  return out.trim().split('\n').pop();
}

function parseJson(text, label) {
  try {
    return JSON.parse(text);
  } catch (error) {
    const jsonStart = text.indexOf('{');
    const jsonEnd = text.lastIndexOf('}');
    if (jsonStart === -1 || jsonEnd === -1 || jsonEnd <= jsonStart) {
      throw new Error(`${label} response was not JSON: ${text.slice(0, 500)}`);
    }
    console.warn(`Warning: ${label} response contained non-JSON output before the JSON body.`);
    return JSON.parse(text.slice(jsonStart, jsonEnd + 1));
  }
}

async function submitProForm(pageId, formId) {
  const body = new URLSearchParams();
  body.set('action', 'elementor_pro_forms_send_form');
  body.set('post_id', String(pageId));
  body.set('form_id', formId);
  body.set('referer_title', 'Elemailer Pro Email Test');
  body.set('form_fields[name]', 'Andrew & Co');
  body.set('form_fields[email]', 'andrew@example.com');
  body.set('form_fields[message]', 'Testing "quotes" & <b>bold</b> 100% done');

  const res = await fetch(`${baseUrl}/wp-admin/admin-ajax.php`, {
    method: 'POST',
    body,
  });
  return parseJson(await res.text(), 'Elementor Pro form');
}

function readCaptures() {
  return JSON.parse(wpEvalFile(`${pluginPath}/tests/email/read-captures.php`));
}

function headersToString(mail) {
  if (!mail) return '';
  return Array.isArray(mail.headers) ? mail.headers.join('\n') : String(mail.headers || '');
}

function findMail(captures, subject, recipient) {
  return captures.find((mail) => mail.subject === subject && String(mail.to).includes(recipient));
}

// 1. Fixture: templates + Pro Form pages + mail capture.
const fixture = JSON.parse(wpEvalFile(`${pluginPath}/tests/email/pro-setup.php`));
console.log(`Fixture: page=${fixture.page_id} form=${fixture.form_id} template=${fixture.template_id} template2=${fixture.template2_id}`);

// 2. Real Pro Forms submission through admin-ajax.
const response = await submitProForm(fixture.page_id, fixture.form_id);
check('Pro submission succeeds', response.success === true, `(got ${JSON.stringify(response).slice(0, 300)})`);

let captures = readCaptures();
check('Pro submission captures Email, BCC, and Email 2', captures.length >= 3, `(got ${captures.length})`);

const mail = findMail(captures, 'Pro email from Andrew & Co', 'pro-recipient@example.com');
const bcc = findMail(captures, 'Pro email from Andrew & Co', 'pro-bcc@example.com');
const mail2 = findMail(captures, 'Pro email2 for andrew@example.com', 'pro-second@example.com');
const html = mail?.message || '';
const html2 = mail2?.message || '';
writeFileSync(join(artifacts, 'pro-email.html'), html);
writeFileSync(join(artifacts, 'pro-email2.html'), html2);

check('Pro Email captured', Boolean(mail));
check('Pro Email BCC captured as separate mail', Boolean(bcc));
check('Pro Email 2 captured', Boolean(mail2));
check('Pro Email uses HTML content type', /Content-Type:\s*text\/html/i.test(headersToString(mail)));
check('Pro Email Reply-To uses submitted email field', headersToString(mail).includes('Reply-To: andrew@example.com'));
check('Pro Email HTML has doctype', /<!doctype/i.test(html));
check('Pro field shortcode replaced', html.includes('Hello Andrew'));
check('Pro email field replaced', html.includes('andrew@example.com'));
check('Pro all-fields expanded', html.includes('Name:') && html.includes('Message:'));
check('Pro no leftover field shortcodes', !html.includes('[field') && !html.includes('[all-fields]'));
check('Pro HTML in message not injected', !html.includes('<b>bold</b>'));
check('Pro no section tags in email HTML', !html.includes('<section'));
check('Pro branding present', html.includes('Powered by'));
check('Pro branding logo uses bundled plugin asset', html.includes('elemailer-logo.png') && !html.includes('elemailer.com/wp-content/uploads'));
check('Pro Email 2 uses second template', html2.includes('Email 2 copy') && html2.includes('Second template'));
check('Pro Email 2 no leftover field shortcodes', !html2.includes('[field') && !html2.includes('[all-fields]'));
check('Pro Email 2 Reply-To uses Email 2 setting', headersToString(mail2).includes('Reply-To: reply2@example.com'));

// 3. Fallback paths: switcher off and missing template should still send mail.
const fallbackResponse = await submitProForm(fixture.fallback_page_id, fixture.fallback_form_id);
check('Pro fallback submission succeeds', fallbackResponse.success === true, `(got ${JSON.stringify(fallbackResponse).slice(0, 300)})`);
captures = readCaptures();
const fallback = findMail(captures, 'Fallback from Andrew & Co', 'fallback@example.com');
check('Pro switcher-off fallback captured', Boolean(fallback));
check('Pro switcher-off uses configured content', Boolean(fallback?.message?.includes('Fallback body for Andrew')));
check('Pro switcher-off does not use Elemailer template', !fallback?.message?.includes('Hello Andrew'));

const missingResponse = await submitProForm(fixture.missing_page_id, fixture.missing_form_id);
check('Pro missing-template submission succeeds', missingResponse.success === true, `(got ${JSON.stringify(missingResponse).slice(0, 300)})`);
captures = readCaptures();
const missing = findMail(captures, 'Missing template from Andrew & Co', 'missing@example.com');
check('Pro missing-template fallback captured', Boolean(missing));
check('Pro missing-template mail is not blank', Boolean(missing?.message?.includes('Missing template fallback for Andrew')));

// 4. Screenshot + optional baseline comparison.
const browser = await chromium.launch(
  process.env.ELEMAILER_CHROMIUM_PATH ? { executablePath: process.env.ELEMAILER_CHROMIUM_PATH } : {}
);
const page = await browser.newPage({ viewport: { width: 700, height: 900 } });
await page.setContent(html, { waitUntil: 'networkidle' });
const shotPath = join(artifacts, 'screenshot-pro.png');
await page.screenshot({ path: shotPath, fullPage: true });
await browser.close();
console.log(`Screenshot: ${shotPath}`);

if (updateBaseline) {
  copyFileSync(shotPath, baselinePath);
  console.log(`Baseline updated: ${baselinePath}`);
} else if (existsSync(baselinePath)) {
  const a = PNG.sync.read(readFileSync(baselinePath));
  const b = PNG.sync.read(readFileSync(shotPath));
  if (a.width !== b.width || a.height !== b.height) {
    check('Pro screenshot matches baseline', false, `(size ${b.width}x${b.height} vs baseline ${a.width}x${a.height})`);
  } else {
    const diff = new PNG({ width: a.width, height: a.height });
    const diffPixels = pixelmatch(a.data, b.data, diff.data, a.width, a.height, { threshold: 0.1 });
    writeFileSync(join(artifacts, 'diff-pro.png'), PNG.sync.write(diff));
    const ratio = diffPixels / (a.width * a.height);
    check('Pro screenshot matches baseline', ratio <= 0.01, `(diff ratio ${ratio.toFixed(4)})`);
  }
} else {
  console.log('No baseline-pro.png yet; run with --update-baseline to create one. Screenshot saved as artifact only.');
}

console.log(failures === 0 ? 'PRO EMAIL TEST: PASS' : `PRO EMAIL TEST: ${failures} FAILURE(S)`);
process.exit(failures === 0 ? 0 : 1);
