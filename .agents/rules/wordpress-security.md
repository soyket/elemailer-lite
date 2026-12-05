# Security rules for this repository

These rules come from patterns actually present in the code (see docs/known-issues.md and docs/core-changes-needed.md). Follow them in all new and changed code.

## REST API
- `Core\Api::init()` registers routes with a `manage_options` permission callback (C4). Keep a real `permission_callback`; do not regress to `__return_true`.
- Every action method, including read-only `get_*` methods, must also check a capability that matches the data it returns.
- Keep the existing `elemailer_lite/v1/form-templates/{action}/{id}` URL working.
- Validate that an ID refers to the expected post type (`em-form-template`) before reading or writing it.
- The admin script `public/assets/js/admin/form-template-functions.js` reads the REST nonce from the modal form (`#elemailer-modal-settings`); keep that behavior when changing the modal or REST calls.

## AJAX
- The three handlers in `core/global.php` are logged-in only (`wp_ajax_`, no `wp_ajax_nopriv_`) and require `edit_posts` plus the `wp_rest` nonce (C7). Do not add public handlers unless the feature truly needs logged-out access.
- Library handlers in `integrations/elementor/library.php` use `check_ajax_referer( 'elemailer-lite-check', '_ajax_nonce' )` plus `current_user_can( 'edit_posts' )`. For any action that deletes, reads post meta, or fetches a URL, `edit_posts` is not enough: check the specific post (`current_user_can( 'delete_post', $id )` or `edit_post`) and its post type.
- `Helpers\Notice::dismiss()` (`wp_ajax_elemailer-notices`) requires a nonce and only accepts Elemailer notice ids/meta types (C5). Keep that allowlist pattern.
- A nonce proves intent, not permission. Always add a capability check.

## Input and output
- `Action::sanitize()` accepts only known fields with scalar values and stores `sanitize_text_field()` values (C8), preserving shortcode text such as `[your-email]`. Keep per-field sanitization when adding fields, and escape on output.
- Never read `$_GET`, `$_POST`, or `$_REQUEST` without `wp_unslash()` and a sanitizer.
- Do not change state from a GET request without a nonce and a capability check.
- Use `$wpdb->prepare()` for dynamic SQL (the current code does not run custom SQL).
- `Helpers\Notice::markup()` prints `message` and `data` unescaped. Only pass plugin-controlled strings to `Notice::push()`.
- In widget `render()` methods, escape every value that goes into a `style`, `href`, `src`, `alt` or `title` attribute (`esc_attr`, `esc_url`). Most widgets do; `heading.php`, `image.php` and `image-box.php` do not fully (core-changes item C16). Do not use `esc_attr()` for URLs.
- In the Elementor panel templates (`public/views/templates.php`), use `{{ }}` (escaped) and not `{{{ }}}` for any value that comes from the remote library.
- For PHP-generated JavaScript, prefer `wp_enqueue_script()` with `wp_localize_script()` or `wp_add_inline_script()` over echoing a `<script>` block. If an inline script is unavoidable, compute nonces/URLs in PHP first, escape JS strings with `esc_js()` or JSON encoding, scope the output to the screens that need it, and never place `<?php ... ?>` inside a quoted PHP string.

## Outbound requests
- User-supplied library URLs must use `wp_safe_remote_get()` with the `lib.elemailer.com` HTTPS allowlist, a timeout, and `WP_Error` handling (C2). The fixed library-list URL uses `wp_remote_get()` because some environments resolve `lib.elemailer.com` to a non-external address that `wp_safe_remote_get()` rejects; do not widen that exception to user-supplied URLs.
- Never use `unserialize()` or `file_get_contents()` on a remote URL. Use `wp_remote_get()` and `json_decode()` (see the Vimeo branch in `widgets/video/video.php`, core-changes item C9).
- Cache remote data in a transient; do not fetch it on every render or page load.

## Email content
- Do not log recipient addresses, form values, or rendered email bodies.
- Rendered templates pass through `Util::get_email_html_template()` and a CSS inliner. Keep user-controlled text out of the HTML unescaped.
- Selected Posts renders whatever post ids are stored in the widget. Do not extend it to show non-public content.
