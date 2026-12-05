# Verify a plugin change

Use this as the default playbook when no narrower playbook matches.

## Workflow

1. Read `AGENTS.md` and `docs/tasks/current-task.md`.
2. Read only the relevant C-item, architecture section, rule file, known-issue area, and narrower playbook for the change.
3. Search for the function, hook, string, or file path before reading code. Read the matching range, not whole large files.
4. Verify every identifier you plan to use exists with that exact spelling: constants, functions, hooks, classes, file paths, option keys, and Elementor/WordPress APIs. Do not infer a name from a naming pattern.
5. Keep the diff small and scoped to the requested change. Do not read or edit vendor/library folders unless the task is specifically about them.
6. Add concise comments only where the reason, constraint, or Elementor/WordPress internal behavior would otherwise need to be re-derived.

## Verification

- Use tiered checks: run the smallest relevant local check first, and let GitHub Actions cover full syntax/PHPCS/CF7 sequences when it will run anyway.
- For changed PHP files, run `php -l` locally. Run `composer lint:syntax` and `composer test:unit` only when Composer is available and the change touches PHP logic or unit-covered code; otherwise state the skipped check in the handoff.
- `php -l` only proves syntax. If the change adds or uses a constant, hook, class, file path, or API, verify it exists and exercise the affected runtime path or state why that path could not be run.
- Run `npm run test:smoke`, `npm run test:integration`, and `npm run test:email` when the change touches WordPress runtime behavior and Docker is available, or rely on GitHub Actions for the same sequence. Locally, run only the smallest relevant runtime test when CI will cover the full sequence. When the change touches Elementor Pro Forms or email output and Elementor Pro is active on the test site, also run `npm run test:email:pro`; public CI does not run it because Pro is licensed.
- Run `composer lint:phpcs:changed` when Composer is available and PHP files changed; otherwise rely on PR CI PHPCS and fix new issues in changed lines.
- Manually test in WordPress with Elementor active and `WP_DEBUG` on when the change affects admin, editor, template, or email behavior. Check for new `debug.log` notices.
- If PHP emits JavaScript/HTML, verify the emitted output itself: no literal `<?php` in generated JS, generated JS parses or the relevant admin page has no new console error, and admin-wide inline scripts are checked on a non-Elementor admin page too.

## Handoff

- Update docs when behavior, commands, or verification steps change.
- Update `docs/tasks/current-task.md` with done, remaining, blockers, exact next step, and whether a playbook was updated or not applicable. This tracking update does not authorize a `master` change; if the owner explicitly approved a `master` change and the task state changed, include the tracking update in that same approved change.
- If this change alters the workflow, test commands, or verification path, update the matching playbook in the same branch.
