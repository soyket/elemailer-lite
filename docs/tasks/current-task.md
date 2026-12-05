# Current task

## Goal
Owner review of `fix/c1-c8-security-tests-1-4`: C1-C8/C11/C14 fixes, automated smoke/integration/email tests in GitHub Actions, bundled branding logo, and the Elementor current-editor save-template restriction. No changes to `master` without explicit owner approval.

## Scope / out of scope
In scope: review and manual verification of the fix branch, then the next backlog item the owner chooses.
Out of scope: merges to `master`, tags/releases, and unrequested follow-up fixes.

## Acceptance criteria
- [x] `.wp-env.json`, `package.json`, `composer.json`, and `phpunit.xml.dist` parse
- [x] `composer test:unit` passes where PHP/Composer are available
- [x] `composer lint:syntax` passes
- [x] `composer lint:phpcs:changed` passes or reports only pre-existing issues outside changed lines
- [x] WordPress runtime tests run in GitHub Actions with wp-env (WordPress 7.1.5, PHP 8.3, Elementor 4.4.2, Contact Form 7 6.2.6)
- [x] Agent playbooks added under `.agents/playbooks/` with an `AGENTS.md` update rule; `.agents` remains export-ignored from release-style exports
- [x] Elementor Pro Forms email test passes on the local branch test site with Elementor Pro active
- [ ] Owner reviews the branch diff and completes manual checks

## Manual test steps
Compare the branch test site (`https://localdev.elemailer.com/`) with the original-code site (`https://localdev.elemailer.com/original/`): template modal Add/Edit, 3-template limit, Elementor editor widgets, template library first load/import, post-widget dropdowns, CF7 email output, notices, save-template Pro restriction, and logged-out REST access returning 401/403.

## Status / handoff
Done: C1-C8 and C14 security fixes with integration tests; C11 library-list transient cache/retry; bundled branding logo; automated email test (`npm run test:email`, real CF7 submission + Playwright screenshot/baseline compare, baseline committed); Elementor Pro Forms email test (`npm run test:email:pro`, real `elementor_pro_forms_send_form` submissions for Email/Email 2/BCC/fallback paths + Playwright screenshot/baseline compare, baseline committed; verified on the local branch test site with Elementor Pro 4.4.2 active, while public CI still runs the CF7 sequence because Pro is licensed); GitHub Actions `tests` job with wp-env retry, Playwright/wp-env caching, concurrency cancellation, and email artifacts; save-template restriction updated for Elementor's current editor UI (`library/save-template` modal view, DOM fallback, form-submit backstop, Elementor template-library footer and header actions hidden in the restricted view; obsolete `editor_v2` filter removed); version/tested metadata bumped to 2.8.1 / WordPress 7.1.5 / Elementor 4.4.2 at owner request for test-site identification; editor UI cleanup comments out template-import console debug calls, hides Elementor Pro navigator/sticky promotions for Elemailer documents, disables Angie auto-show, disables Design System/Angie app-bar actions and the Site Settings/Theme Builder/Connect main-menu items through Elementor's menu registry, points Help Center to Elemailer documentation, keeps CSS hiding for What's New and the Angie guide card in the Elemailer editor, removes Pro setup/search promotion data plus the widget-creation package/Get Pro banner for Elemailer documents, hides the Page Settings Advanced tab in Email Settings via `#elementor-panel-page-settings` (tab class/data-tab checked against Elementor 3.35.3 and 4.4.2), and escapes attachment alt/title plus sanitizes image width/URL output for the CVE-2026-144399 stored-XSS fix in 2.8.2; `register_document_config()` now returns the incoming config for non-Elemailer post types so regular Elementor pages do not fatal on Elementor 4.4.x, with integration checks covering the direct callback and the full document-config filter chain for a normal page; agent playbooks added for plugin-change verification, Elementor editor UI, email output, security fixes, and release bumps, with `AGENTS.md` requiring the matching playbook to be updated when workflow changes. Playbook updated: yes, new playbooks added; test instructions now use tiered token-saving checks (smallest relevant local check first, full syntax/PHPCS/CF7 in CI, Composer unit/PHPCS only when relevant and available). wp-env pins WordPress 7.1.5 because CF7 6.2.6 requires WordPress 7.1+, and `WP_DEBUG_DISPLAY` is off so PHP deprecations log instead of corrupting REST JSON.
Remaining: owner review/manual checks of `fix/c1-c8-security-tests-1-4` only if the owner chooses to continue; agents should not chase CI status, test-site checks, or manual-gate updates unless the owner explicitly asks. Open backlog items remain C9, C10, C12, C13, C15-C27, C29-C31, C33-C38 (C25 is the vendored CSS-inliner deprecation seen in CI logs).
Blockers: none for review. Docker is unavailable in the Muse VM, so Docker-backed verification happens in GitHub Actions or on a Docker-capable machine.
Next step: wait for owner direction. If the owner asks to continue, review the branch diff and manual checks above; for future Pro Forms or email-output changes, run `npm run test:email:pro` on a test site with Elementor Pro active, then choose the next backlog item or test group.
