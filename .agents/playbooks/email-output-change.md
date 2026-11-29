# Change email output

Use this for widgets, template rendering, CSS inlining, shortcode replacement, Contact Form 7 integration, Elementor Pro Forms email actions, or email HTML changes.

## Workflow

1. Read `AGENTS.md`, `docs/tasks/current-task.md`, the relevant architecture section, and `.agents/rules/testing.md`.
2. Identify whether the change affects rendering, placeholder replacement, escaping, inline styles, template lifecycle, or mail sending.
3. Keep widget output email-safe: inline styles where needed, no reliance on external CSS for critical layout, and no unescaped user content.
4. Preserve stable widget names, shortcode format, post meta keys, and template post types unless the task explicitly changes them with a migration plan.

## Verification

- Use a real Contact Form 7 submission path for CF7 email behavior, not only a render bypass (`npm run test:email`).
- When Elementor Pro is active on the test site, run `npm run test:email:pro` for Pro Forms email behavior; it submits through the real `elementor_pro_forms_send_form` AJAX endpoint and checks Email, Email 2, BCC, switcher-off fallback, and missing-template fallback captures. If Pro is unavailable, state that the Pro test was not run instead of treating CF7 coverage as Pro coverage.
- Check submitted values are substituted, escaped correctly, and no placeholders remain in the captured email.
- Inspect the captured email HTML and screenshot/baseline when visual output changes.
- Test the 3-template limit when template creation, publishing, import, or lifecycle behavior changes.
- Compare against original behavior only when the output difference matters for the decision.

## Handoff

- Record the form/template IDs or fixture names used for verification in `docs/tasks/current-task.md` when they help the next agent resume.
- Update this playbook in the same branch if the email verification path, fixtures, or placeholder rules change.
