# Testing rules

Automated tests live in `tests/`: PHPUnit unit tests for logic that can run without a WordPress request, and a wp-env smoke test for WordPress runtime behavior.

- Use tiered checks to save agent tokens: run the smallest relevant check first, and let CI cover full syntax/PHPCS/CF7 sequences when it will run anyway.
- GitHub Actions `Quality checks` is intentionally coarse for now: `paths-ignore` skips the whole workflow only when every changed file is Markdown, `docs/**`, or `.agents/**`; once triggered, `syntax`, `unit`, and `tests` run in full rather than being gated by changed paths. `phpcs-changed` is PR-only and advisory: it reports PHPCS findings for changed PHP files (whole-file legacy debt can appear) without failing the workflow. Do not add path-based job gating unless the owner asks; it would save Actions time but adds workflow complexity and a risk of skipping indirect regressions.
- For changed PHP files, run `php -l` on those files locally. Run `composer lint:syntax` only when Composer is available or when a full local syntax pass is needed.
- When PHP generates JavaScript or HTML (inline `admin_head`/`admin_footer` scripts, localized data, AJAX payloads, email HTML), test the generated output, not only the PHP handler: capture the output and assert it contains no literal `<?php` tag, parse or browser-check generated JS when practical, and check one non-Elementor admin page for console errors when the script is printed across wp-admin. Compute nonces/URLs in PHP before echoing JS; do not place `<?php ... ?>` inside a quoted PHP string.
- Run `composer test:unit` when PHP logic or unit-covered code changes and Composer is available; for docs-only or test-wording changes, state that unit tests were not relevant instead of running them.
- For WordPress runtime behavior, run `npm run env:start`, `npm run test:smoke`, `npm run test:integration`, `npm run test:email`, and `npm run env:stop` when Docker is available. If Docker is not available, state that in the pull request and use the manual smoke test below. `test:email` submits a real CF7 form, asserts the captured email HTML, and screenshots it with Playwright (baseline: `tests/email/baseline.png`; refresh with `npm run test:email -- --update-baseline`). When Elementor Pro is installed and active on the test site, also run `npm run test:email:pro` for Pro Forms or email-output changes; it submits real Pro Forms through `elementor_pro_forms_send_form`, asserts Email/Email 2/BCC/fallback captures, and screenshots the main email (baseline: `tests/email/baseline-pro.png`; refresh with `npm run test:email:pro -- --update-baseline`). Public CI does not run the Pro test because Elementor Pro is licensed and is not committed to the repo.
- Run `composer lint:phpcs:changed` when Composer is available and PHP files changed; otherwise rely on PR CI PHPCS and state that local PHPCS was skipped. Use the full `composer lint:phpcs` only when you need a whole-repo report; its output is large. Do not reformat unrelated code.
- Manual smoke test for any change (WP_DEBUG and WP_DEBUG_LOG on, Elementor active):
  1. Elemailer > Form Templates: create a template through the modal (the modal has a single Template Name field), edit it in Elementor, confirm only Elemailer widgets appear.
  2. Reopen the template from the list (Edit link) and confirm the modal loads its name.
  3. Confirm creating a 4th template is refused.
  4. Copy the shortcode `[elemailer:id="ID"]` from the list table.
  5. With Elementor Pro: run `npm run test:email:pro` when Pro is active on the test site; if Pro is unavailable, add a Form widget manually, choose the template under Email and Email 2, submit, check the received email, and state that the scripted Pro test was not run.
  6. With Contact Form 7: paste the shortcode as the mail body, submit, check the received email.
  7. In the editor, add Latest Posts and Selected Posts widgets and confirm the taxonomy and term dropdowns fill in.
  8. Open the template library (folder icon in the add-section area), preview a free template and import it.
  9. For widget changes, add the changed widget to a template, send a test submission, and read the email in a real client.
  10. Check `wp-content/debug.log` for new notices.
- The plugin rewrites `app/form-template/view/default-elementor-style.php` on page loads. If Git shows it modified and you did not change `public/assets/css/elemailer-mail.css`, do not commit it.
- Email rendering changes must be checked in at least Gmail web and one other client. Preview in the editor is not proof.
- Logic that can run without WordPress (string and CSS processing in `Helpers\Util`) is a good first target for PHPUnit tests.
- State exactly what you ran and the result in the pull request.
