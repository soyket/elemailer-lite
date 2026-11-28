/**
 * Automated Elemailer email test: real CF7 submission + screenshot check.
 *
 * No AI/agent involved at run time: this script creates a fixture template
 * and CF7 form (tests/email/setup.php), submits the form through CF7's real
 * REST feedback endpoint, reads the captured email, asserts the output, and
 * screenshots it with Playwright. When tests/email/baseline.png exists, the
 * screenshot is pixel-compared against it.
 *
 * Usage:
 *   npm run test:email                    # run against wp-env (default)
 *   npm run test:email -- --update-baseline
 *
 * Environment:
 *   ELEMAILER_TEST_BASE_URL  Site URL (default http://localhost:8888)
 *   ELEMAILER_WP_CLI         WP-CLI command prefix
 *                            (default "npx wp-env run cli wp")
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
const baselinePath = join(here, 'baseline.png');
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

// 1. Fixture: template + CF7 form + mail capture.
const fixture = JSON.parse(wpEvalFile(`${pluginPath}/tests/email/setup.php`));
console.log(`Fixture: form=${fixture.form_id} template=${fixture.template_id}`);

// 2. Real CF7 submission through the REST feedback endpoint.
const form = new FormData();
form.set('_wpcf7', String(fixture.form_id));
form.set('_wpcf7_version', '6.2.6');
form.set('_wpcf7_locale', 'en_US');
form.set('_wpcf7_unit_tag', `wpcf7-f${fixture.form_id}-p0-o1`);
form.set('_wpcf7_container_post', '0');
form.set('your-name', 'Andrew & Co');
form.set('your-email', 'andrew@example.com');
form.set('your-message', 'Testing "quotes" & <b>bold</b> 100% done');

const res = await fetch(`${baseUrl}/wp-json/contact-form-7/v1/contact-forms/${fixture.form_id}/feedback`, {
  method: 'POST',
  body: form,
});
const feedbackText = await res.text();
let feedback;
try {
  feedback = JSON.parse(feedbackText);
} catch (error) {
  const jsonStart = feedbackText.indexOf('{');
  const jsonEnd = feedbackText.lastIndexOf('}');
  if (jsonStart === -1 || jsonEnd === -1 || jsonEnd <= jsonStart) {
    throw new Error(`CF7 feedback response was not JSON: ${feedbackText.slice(0, 500)}`);
  }
  console.warn('Warning: CF7 feedback response contained non-JSON output before the JSON body.');
  feedback = JSON.parse(feedbackText.slice(jsonStart, jsonEnd + 1));
}
check('CF7 submission returns mail_sent', feedback.status === 'mail_sent', `(got ${feedback.status})`);

// 3. Captured email assertions.
const mail = JSON.parse(wpEvalFile(`${pluginPath}/tests/email/read-capture.php`));
const html = mail.message || '';
writeFileSync(join(artifacts, 'email.html'), html);

check('Subject substituted', mail.subject === 'Email test from Andrew & Co', `(got "${mail.subject}")`);
check('Email HTML has doctype', /<!doctype/i.test(html));
check('Name placeholder replaced', html.includes('Hello Andrew'));
check('Email placeholder replaced', html.includes('andrew@example.com'));
check('No leftover placeholders', !html.includes('[your-'));
check('Ampersand escaped', html.includes('&amp; Co'));
check('Quotes escaped', html.includes('&quot;quotes&quot;'));
check('HTML in message escaped, not injected', html.includes('&lt;b&gt;') && !html.includes('<b>bold</b>'));
check('No section tags in email HTML', !html.includes('<section'));
check('Branding present', html.includes('Powered by'));
check('Branding logo uses bundled plugin asset', html.includes('elemailer-logo.png') && !html.includes('elemailer.com/wp-content/uploads'));

// 4. Screenshot + optional baseline comparison.
const browser = await chromium.launch(
  process.env.ELEMAILER_CHROMIUM_PATH ? { executablePath: process.env.ELEMAILER_CHROMIUM_PATH } : {}
);
const page = await browser.newPage({ viewport: { width: 700, height: 900 } });
await page.setContent(html, { waitUntil: 'networkidle' });
const shotPath = join(artifacts, 'screenshot.png');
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
    check('Screenshot matches baseline', false, `(size ${b.width}x${b.height} vs baseline ${a.width}x${a.height})`);
  } else {
    const diff = new PNG({ width: a.width, height: a.height });
    const diffPixels = pixelmatch(a.data, b.data, diff.data, a.width, a.height, { threshold: 0.1 });
    writeFileSync(join(artifacts, 'diff.png'), PNG.sync.write(diff));
    const ratio = diffPixels / (a.width * a.height);
    check('Screenshot matches baseline', ratio <= 0.01, `(diff ratio ${ratio.toFixed(4)})`);
  }
} else {
  console.log('No baseline.png yet; run with --update-baseline to create one. Screenshot saved as artifact only.');
}

console.log(failures === 0 ? 'EMAIL TEST: PASS' : `EMAIL TEST: ${failures} FAILURE(S)`);
process.exit(failures === 0 ? 0 : 1);
