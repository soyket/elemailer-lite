# Change Elementor editor UI

Use this for Elementor editor, app-bar, menu, promotion, template-library, or editor asset changes.

## Workflow

1. Read `AGENTS.md`, `docs/tasks/current-task.md`, the relevant architecture section, and `.agents/rules/elemailer-architecture.md`.
2. Find the Elementor action ID, setting, hook, or rendered selector in the installed Elementor assets before choosing an approach.
3. Prefer Elementor hooks, localized settings, or the menu registry over CSS. Use CSS only for rendered output that has no stable PHP/JS control point.
4. Scope editor changes to Elemailer document types unless the task explicitly requires broader behavior.
5. Comment non-obvious Elementor internal IDs and why a registry, filter, or CSS fallback is used.

## Verification

- Run syntax checks for changed PHP/JS/CSS paths.
- Test an Elemailer template and a regular Elementor page. Regular pages must not inherit Elemailer-only editor restrictions or fatals.
- Check the browser console, network asset status, and `debug.log` for new errors.
- Verify promotions, app-bar actions, main-menu items, panel search results, and widget-creation surfaces match the requested Elemailer editor behavior.

## Handoff

- Record the Elementor version and action IDs relied on in `docs/tasks/current-task.md` when they affect future maintenance.
- Update this playbook in the same branch if Elementor internals, action IDs, or the preferred control point changes.
