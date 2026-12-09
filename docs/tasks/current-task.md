# Current task

## Goal
Keep Elemailer Lite agent-ready on `master` at version 2.8.2, with the WordPress.org security fix and current Elementor editor compatibility fixes in place. No changes to `master` without explicit owner approval.

## Scope / out of scope
In scope: owner-directed fixes, release preparation when the owner asks, and keeping this handoff current when task state changes.
Out of scope: tags/releases, WordPress.org submission/reply, merges, and unrequested follow-up fixes unless the owner explicitly asks.

## Acceptance criteria
- [x] CVE-2026-144399 stored-XSS fix is on `master` in 2.8.2: image alt/title escaped, image width/style values sanitized, heading/post URLs use `esc_url()`
- [x] Regular Elementor pages no longer fatal from `register_document_config()` returning `null`
- [x] Notice dismiss script builds its AJAX nonce in PHP instead of printing a literal PHP tag into JavaScript
- [x] Elemailer editor promotion is restored while Elementor sticky promotion guards remain in place
- [x] Agent instructions require identifier verification before edits and generated-JS output checks
- [x] PHP 8.5 reflection deprecation is guarded: `setAccessible(true)` runs only on PHP `< 8.1`
- [x] Plugin bootstrap requires are anchored to the plugin directory, so WP-CLI working-directory files cannot shadow `autoloader.php`, `plugin.php`, or `core/global.php`
- [ ] Owner completes any manual editor checks he chooses to run
- [ ] Owner directs WordPress.org release steps: Plugin Check, tag/SVN, and security-report reply/re-review

## Manual test steps
Use the test sites only when the owner asks. Useful checks: open an Elemailer template in the Elementor editor, confirm Elemailer Pro promotion is present, confirm Elementor sticky promotion is absent after hard refresh, open Email Settings and confirm only Settings remains visible (Style and Advanced hidden) with Order, Hide Title, and Page Layout controls gone, open Save Template and confirm the restricted view shows the Elemailer Pro message without the Elementor library header menu/import path, check a non-Elementor admin page for notice-script console errors, and run CF7/Pro email tests for email-output changes.

## Status / handoff
Release documentation maintenance: proposed updates require Markdown review during version or compatibility metadata changes, and replace stale current-version claims with source references. Plugin metadata was checked for consistency; runtime verification was outside this documentation-only task. Owner approved pushing this documentation update; any merge to master requires explicit owner approval.
Done: 2.8.2 security patch on `master`; notice-script syntax fix; editor promotion restore and sticky-promotion guards; save-template restriction hides the Elementor library header menu in the current route-based view; Page Settings hides Style as well as Advanced and filters out WordPress page layout/order/title-display controls; readme 2.8.2 changelog refreshed for the security, notice-script, save-view, editor UI/UX, and PHP 8.5 compatibility fixes; identifier-verification rule in `AGENTS.md` and the verify playbook; PHP 8.5 reflection guard with the obsolete 1.8 fake-loop comment removed; bootstrap requires in `elemailer-lite.php` anchored with `__DIR__` so same-named files in the process working directory cannot be loaded instead of Lite's files. Local integration checks passed 65/65 for the latest runtime change. Legacy save-template click bindings remain for older Elementor footer/context-menu save entries; remove them only after the minimum supported Elementor version no longer renders `#elementor-panel-footer-sub-menu-item-save-template` or `.elementor-context-menu-list__group-save` and the route restriction is verified on that minimum version.
Remaining: WordPress.org release path is not done: no Plugin Check run, tag, SVN commit, or security-report reply/re-review is recorded. Open backlog items remain C9, C10, C12, C13, C15-C27, C29-C31, C33-C38 (C25 is the vendored CSS-inliner deprecation seen in CI logs).
Blockers: none for code review. Docker is unavailable in the Muse VM, so Docker-backed verification happens in GitHub Actions or on a Docker-capable machine.
Next step: wait for owner direction. Agents should not chase CI status, test-site checks, manual gates, or release steps unless the owner explicitly asks.
