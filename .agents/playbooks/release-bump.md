# Bump a release version

Use this only when the owner explicitly asks for a version or release-metadata bump.

## Workflow

1. Read `AGENTS.md`, `docs/tasks/current-task.md`, and `docs/release-process.md`.
2. Do not create a Git tag or GitHub release. Tags trigger the WordPress.org deploy path.
3. Update the version in the plugin header in `elemailer-lite.php`, `ELE_MAILER_LITE_VERSION` in `plugin.php`, and `Stable tag` plus changelog in `readme.txt`.
4. Update WordPress or Elementor tested-up-to metadata only for versions actually tested or explicitly directed by the owner for test-site identification.
5. Keep `package.json` stale unless the task explicitly makes it a release source of truth.

## Verification

- Search for the old and new version strings to confirm the intended places changed and stale references are understood.
- Run syntax and unit checks. Run WordPress runtime tests or GitHub Actions when runtime behavior or metadata affects test setup.
- Confirm `.gitattributes` export-ignore still excludes agent docs, tests, and developer tooling from release-style exports.

## Handoff

- Record the exact version and tested-up-to values in `docs/tasks/current-task.md`.
- Update this playbook or `docs/release-process.md` in the same branch if release steps, version locations, or package contents change.
