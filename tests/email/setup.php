<?php
/**
 * Email test fixture setup (run with `wp eval-file tests/email/setup.php`).
 *
 * Creates a published Elemailer template and a CF7 form that uses it, and
 * installs a test-only mail-capture mu-plugin so the real CF7 submission
 * made by tests/email/run.mjs can be asserted without sending mail.
 * Prints a JSON line: {"form_id":N,"template_id":N}
 */

$admins = get_users(array('role' => 'administrator', 'number' => 1));
if (!empty($admins)) {
    wp_set_current_user($admins[0]->ID);
}

// Remove fixtures from previous runs.
foreach (array('em-form-template', 'wpcf7_contact_form') as $type) {
    $old = get_posts(array(
        'post_type' => $type,
        'post_status' => 'any',
        'posts_per_page' => -1,
        'meta_key' => '_elemailer_email_test_fixture',
        'fields' => 'ids',
    ));
    foreach ($old as $old_id) {
        wp_delete_post($old_id, true);
    }
}

// The Lite 3-template limit can force new templates to draft; free slots by
// drafting other published fixture-era templates only if needed.
$published = get_posts(array(
    'post_type' => 'em-form-template',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'fields' => 'ids',
));
while (count($published) >= 3) {
    wp_update_post(array('ID' => array_pop($published), 'post_status' => 'draft'));
}

$data = array(array(
    'id' => 'emsec1',
    'elType' => 'section',
    'settings' => array(),
    'isInner' => false,
    'elements' => array(array(
        'id' => 'emcol1',
        'elType' => 'column',
        'settings' => array('_column_size' => 100),
        'isInner' => false,
        'elements' => array(
            array(
                'id' => 'emw0',
                'elType' => 'widget',
                'widgetType' => 'elemailer-heading',
                'settings' => array('title' => 'Hello [your-name]'),
                'elements' => array(),
            ),
            array(
                'id' => 'emw1',
                'elType' => 'widget',
                'widgetType' => 'elemailer-text-editor',
                'settings' => array('text_editor' => '<p>Email: [your-email]</p><p>Message: [your-message]</p>'),
                'elements' => array(),
            ),
            array(
                'id' => 'emw2',
                'elType' => 'widget',
                'widgetType' => 'elemailer-button',
                'settings' => array('text' => 'Visit Site', 'link' => array('url' => 'https://example.com')),
                'elements' => array(),
            ),
        ),
    )),
));

$template_id = wp_insert_post(array(
    'post_type' => 'em-form-template',
    'post_status' => 'publish',
    'post_title' => 'Email Test Fixture',
));
update_post_meta($template_id, '_elemailer_email_test_fixture', 1);
update_post_meta($template_id, '_elementor_data', wp_slash(wp_json_encode($data)));
update_post_meta($template_id, '_elementor_edit_mode', 'builder');
if (defined('ELEMENTOR_VERSION')) {
    update_post_meta($template_id, '_elementor_version', ELEMENTOR_VERSION);
}
if ('publish' !== get_post_status($template_id)) {
    fwrite(STDERR, "Fixture template was not published (status: " . get_post_status($template_id) . ")\n");
    exit(1);
}

$form_id = wp_insert_post(array(
    'post_type' => 'wpcf7_contact_form',
    'post_status' => 'publish',
    'post_title' => 'Email Test Fixture Form',
    'post_content' => "[text* your-name]\n[email* your-email]\n[textarea your-message]\n[submit \"Send\"]",
));
update_post_meta($form_id, '_elemailer_email_test_fixture', 1);
update_post_meta($form_id, '_form', "[text* your-name]\n[email* your-email]\n[textarea your-message]\n[submit \"Send\"]");
update_post_meta($form_id, '_mail', array(
    'subject' => 'Email test from [your-name]',
    'sender' => 'Email Test <wordpress@example.com>',
    'body' => '[elemailer:id="' . $template_id . '"]',
    'recipient' => 'test-recipient@example.com',
    'additional_headers' => 'Reply-To: [your-email]',
    'attachments' => '',
    'use_html' => 1,
    'exclude_blank' => 0,
));

// Test-only mail capture mu-plugin (captures instead of sending).
$mu_dir = WP_CONTENT_DIR . '/mu-plugins';
if (!is_dir($mu_dir)) {
    wp_mkdir_p($mu_dir);
}
$capture = <<<'PHP'
<?php
// Test-only: capture wp_mail() output for the Elemailer email test.
add_filter('pre_wp_mail', function ($pre, $atts) {
    $dir = WP_CONTENT_DIR . '/uploads';
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    $line = wp_json_encode(array(
        'to' => $atts['to'],
        'subject' => $atts['subject'],
        'message' => $atts['message'],
        'headers' => $atts['headers'],
    ));
    file_put_contents($dir . '/elemailer-test-mail-capture.jsonl', $line . "\n", FILE_APPEND);
    return true;
}, 10, 2);
PHP;
file_put_contents($mu_dir . '/elemailer-test-mail-capture.php', $capture);
$capture_file = WP_CONTENT_DIR . '/uploads/elemailer-test-mail-capture.jsonl';
if (file_exists($capture_file)) {
    unlink($capture_file);
}

echo wp_json_encode(array('form_id' => $form_id, 'template_id' => $template_id)) . "\n";
