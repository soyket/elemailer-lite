# Elemailer Lite: instructions for AI agents

Elemailer Lite is the free WordPress plugin that lets users design form emails with Elementor. Elemailer (Pro) is a separate premium plugin. The owner states that Pro does not require Lite to be installed or active, so there is no file or compatibility dependency between them. Do not add code that assumes either plugin needs the other.

## Read first (tiered, to save tokens)
Always read: this file and docs/tasks/current-task.md.
Then read only what the task needs:
- The relevant item in docs/core-changes-needed.md (ids C1, C2, ...), not the whole file.
- The relevant section of docs/architecture.md (how the code is wired, with file paths).
- The relevant rule file in .agents/rules/ (architecture, testing, or wordpress-security).
- The matching playbook in .agents/playbooks/ only: `verify-plugin-change.md` by default, `editor-ui-change.md` for Elementor editor UI, `email-output-change.md` for email output, `security-fix.md` for security work, or `release-bump.md` for owner-requested version bumps.
- docs/known-issues.md only for the area you are changing (verified problems, do not repeat them in new code).

## Token budget
- Search first (grep for the function, hook, or string), then read the matching function or line range. Do not read whole large files when a range answers the question.
- Do not read `helpers/vendor/`, `helpers/src/`, root `vendor/` or `node_modules/` if present, `.wordpress-org/`, `languages/elemailer-lite.pot`, lockfiles (`composer.lock`, `package-lock.json`), images, or `app/form-template/view/default-elementor-style.php` unless the task is specifically about them.
- Keep command output small: run PHPCS on changed files only (`composer lint:phpcs:changed`), and summarize findings in docs/tasks/current-task.md instead of pasting long logs.

## Facts you must know
- Read the current plugin version and declared Elementor compatibility from `elemailer-lite.php`, and WordPress and PHP requirements and tested-up-to metadata from `readme.txt`. These are release declarations; use the release handoff for versions actually tested. `readme.txt` says PHP 7.2, but the bundled Composer code (`helpers/vendor`) refuses to run below **PHP 7.2.5**, so treat 7.2.5 as the real minimum. Write code that works on 7.2.5: no typed properties, arrow functions, `match`, named arguments, nullsafe `?->`, `str_contains()`, `??=`.
- Text domain `elemailer-lite`. Namespace `Elemailer_Lite`. Constants prefix `ELE_MAILER_LITE_`.
- Classes are autoloaded from a lowercase, hyphenated path (see docs/architecture.md, Autoloader). Name new classes and files to match.
- Do not edit `helpers/vendor/` (Composer output: symfony/css-selector 5.4.3, symfony/polyfill-php80 1.24.0, tijsverkoyen/css-to-inline-styles 2.2.4). `helpers/src/` is an unused copy of the inliner, and `lib/` only holds an `index.php` stub.
- **Generated file:** `app/form-template/view/default-elementor-style.php` is rewritten by `Plugin::init()` from `public/assets/css/elemailer-mail.css` on every request, and it is tracked in Git. Edit the CSS source, never this file. If Git shows it modified and you did not change the CSS source, do not commit it.
- Do not edit `languages/elemailer-lite.pot` by hand. A GitHub Action regenerates it on every push to `master`.
- Front-end and editor CSS/JS are plain files enqueued directly from `public/assets/` and `integrations/elementor/assets/`. No PHP code references a build step. There is no `src/` directory, so `npm run build` is not a real build for this repo.
- Every folder has an `index.php` stub (53 bytes). Keep adding one to new folders.
- Each Elementor widget repeats the same inline-style code for margin, padding and background. Email clients ignore most external CSS, so widgets write inline styles on purpose.

## Hard rules
- Never commit to `master` unless the owner explicitly asks for that exact `master` change. Otherwise work on a branch and open a pull request. Updating `docs/tasks/current-task.md` does not authorize a `master` change; when the owner explicitly approves a `master` change and the task state changed, include the tracking update in that same approved change.
- Never create a Git tag or a GitHub release. Pushing any tag triggers an automatic deploy to WordPress.org (see docs/release-process.md).
- Keep stable: CPT slugs `em-form-template` (and the reserved `em-emails-template`), REST namespace `elemailer_lite/v1`, option keys (`elemailer_lite_info`, `elemailer_hide_mail_branding`, `elemailer_lite_notice_never_show`, `elemailer_lite_notice_not_now_time`), post meta key `elemailer__template_setting`, shortcode format `[elemailer:id="ID"]`, widget names (`elemailer-*`, used by wpml-config.xml and saved Elementor data), action/filter names beginning `elemailer_lite/`. Changing any of these requires an entry in docs/decisions.md and a migration plan for existing sites.
- Keep the free limit of 3 templates unless the task explicitly changes it. It is enforced in two places (see docs/architecture.md).
- All user-facing strings use the `elemailer-lite` text domain.
- Follow .agents/rules/wordpress-security.md. Do not copy the weak patterns listed in docs/known-issues.md.
- When you fix an item from docs/core-changes-needed.md, tick it there and in docs/tasks/backlog.md, and remove it from docs/known-issues.md in the same pull request.
- No unrelated refactors. Keep diffs small.
- Verify identifiers before using them. Search the repo or installed WordPress/Elementor code for the exact constant, function, hook, class, file path, option key, or API before editing; do not invent names from naming patterns. `php -l` does not prove a constant or hook exists, so run the affected runtime path when a change could fail at runtime.
- Stop after reporting the requested task. Do not run follow-up CI checks, test-site verification, manual-gate chasing, or progress updates unless the owner explicitly asks for that follow-up. Remaining/next-step notes are handoff context only, not authorization to keep working.

## Commands
- Syntax lint: run `php -l` on changed PHP files locally; full `composer lint:syntax` runs in CI or when Composer is available
- Unit tests: `composer test:unit` when PHP logic or unit-covered code changes and Composer is available; otherwise state it was skipped
- WordPress runtime tests: `npm install`, `npm run env:start`, `npm run test:smoke`, `npm run test:integration`, `npm run test:email`, `npm run env:stop` (needs Docker; GitHub Actions runs the same sequence). Elementor Pro Forms email test: `npm run test:email:pro` on a test site with Elementor Pro active; public CI does not run it because Pro is licensed.
- Coding standards on changed files (advisory, legacy code has violations): `composer lint:phpcs:changed` when Composer is available; PR CI also runs PHPCS on changed PHP files
- Translations: `npm run i18n` (needs WP-CLI)

## Definition of done
- Relevant checks pass for the change type; do not run full Composer/PHPCS/unit checks for docs-only or test-only wording changes
- Changed PHP files pass `php -l` locally, and full syntax/PHPCS checks pass in CI or when Composer is available
- `composer test:unit` passes when PHP logic or unit-covered code changes and Composer is available; otherwise the handoff states it was skipped
- `npm run test:smoke`, `npm run test:integration`, and `npm run test:email` pass when the change touches WordPress runtime behavior and Docker is available (or in GitHub Actions); run only the smallest relevant runtime test locally when CI will cover the full sequence
- No new PHPCS errors in lines you changed (`composer lint:phpcs:changed` or PR CI)
- Manually tested in WordPress with Elementor active and WP_DEBUG on, no new notices in debug.log (see docs/local-setup.md)
- Docs updated if behavior changed
- Relevant playbook updated in the same branch when the change alters workflow, test commands, security checks, editor behavior, email verification, or release steps; if no playbook applies, the handoff says so
- docs/tasks/current-task.md updated

## Version bump (manual, 4 places)
Only bump versions when the owner asks. Match the `elemailer-lite.php` header, `ELE_MAILER_LITE_VERSION` in `plugin.php`, and `Stable tag` plus the newest changelog entry in `readme.txt`. Review Markdown for current release, compatibility, and test environment claims; prefer references to source files in standing instructions and preserve dated history and test handoffs. Follow the [release playbook](.agents/playbooks/release-bump.md). Keep `package.json` outside the release source of truth unless explicitly directed otherwise.

## Handoff protocol (model or account switch)
Before stopping: commit and push your branch, then update docs/tasks/current-task.md with done, remaining, blockers, the exact next command if the owner asks to continue, and whether a playbook was updated or not applicable. If the owner explicitly approved a `master` change, include that tracking update in the same approved `master` change when the task state changed. The next agent must resume from the repository, not from chat history, and must not treat remaining/next-step notes as permission to continue without a new owner request.
