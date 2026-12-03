# Make a security fix

Use this for AJAX, REST, remote URL, input handling, output escaping, capability, nonce, or template-access changes.

## Workflow

1. Read `AGENTS.md`, `docs/tasks/current-task.md`, `.agents/rules/wordpress-security.md`, and the relevant C-item or known-issue entry.
2. Separate intent from authorization: a nonce proves the request came from the intended UI; a capability check authorizes the data or action.
3. Add object-specific checks where the action reads, edits, deletes, imports, or fetches a specific post or template.
4. Validate post types and object identity before acting on user-supplied IDs.
5. Sanitize known input fields and escape output for its context. Do not broaden accepted input without a task reason.
6. For user-supplied remote URLs, use the safe remote request path and allowlist in the security rules. Keep the fixed library-list URL exception explicit and documented.

## Verification

- Add or update a regression test for the blocked or authorized path.
- Check logged-out and insufficient-capability requests fail with the expected status.
- Run syntax, unit, and relevant WordPress runtime tests for the touched endpoint or handler.
- Tick the fixed C-item in `docs/core-changes-needed.md` and `docs/tasks/backlog.md`, and remove it from `docs/known-issues.md` when it is fully fixed.

## Handoff

- Explain the security tradeoff in `docs/tasks/current-task.md` when a fix keeps compatibility behavior instead of removing a feature.
- Update the security rule or this playbook in the same branch if the accepted security pattern changes.
