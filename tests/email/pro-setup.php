<?php
/**
 * Elementor Pro Forms email test fixture setup.
 *
 * Run with `wp eval-file tests/email/pro-setup.php`. Creates Elemailer
 * templates plus Elementor pages containing Pro Form widgets, and installs the
 * same test-only mail capture used by the CF7 email test.
 * Prints one JSON line with the fixture IDs.
 */

require_once ABSPATH . 'wp-admin/includes/plugin.php';

$admins = get_users(array('role' => 'administrator', 'number' => 1));
if (!empty($admins)) {
    wp_set_current_user($admins[0]->ID);
}

if (!is_plugin_active('elementor-pro/elementor-pro.php')) {
    fwrite(STDERR, "Elementor Pro is not active; the Pro Forms email test cannot run.\n");
    exit(1);
}

function elemailer_pro_fixture_delete_old()
{
    foreach (array('em-form-template', 'page') as $type) {
        $old = get_posts(array(
            'post_type' => $type,
            'post_status' => 'any',
            'posts_per_page' => -1,
            'meta_key' => '_elemailer_pro_email_test_fixture',
            'fields' => 'ids',
        ));
        foreach ($old as $old_id) {
            wp_delete_post($old_id, true);
        }
    }
}

function elemailer_pro_fixture_free_template_slots($needed)
{
    $published = get_posts(array(
        'post_type' => 'em-form-template',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ));

    while (count($published) + $needed > 3) {
        $draft_id = null;
        foreach ($published as $published_id) {
            if (get_post_meta($published_id, '_elemailer_email_test_fixture', true)) {
                $draft_id = $published_id;
                break;
            }
        }
        if (null === $draft_id) {
            // Test sites can already hold three published templates from prior
            // simulations; match the CF7 fixture and draft the oldest extra.
            $draft_id = array_pop($published);
        } else {
            $published = array_values(array_diff($published, array($draft_id)));
        }
        wp_update_post(array('ID' => $draft_id, 'post_status' => 'draft'));
    }
}

function elemailer_pro_fixture_save_elementor_data($post_id, $data)
{
    $document = \Elementor\Plugin::$instance->documents->get($post_id);
    if ($document) {
        // Save through Elementor so quoted Pro field shortcodes are stored the
        // same way the editor stores them.
        $document->save(array('elements' => $data));
        return;
    }

    update_post_meta($post_id, '_elementor_data', wp_slash(wp_json_encode($data)));
}

function elemailer_pro_fixture_template_data($heading, $body)
{
    return array(array(
        'id' => 'prosec1',
        'elType' => 'section',
        'settings' => array(),
        'isInner' => false,
        'elements' => array(array(
            'id' => 'procol1',
            'elType' => 'column',
            'settings' => array('_column_size' => 100),
            'isInner' => false,
            'elements' => array(
                array(
                    'id' => 'prow0',
                    'elType' => 'widget',
                    'widgetType' => 'elemailer-heading',
                    'settings' => array('title' => $heading),
                    'elements' => array(),
                ),
                array(
                    'id' => 'prow1',
                    'elType' => 'widget',
                    'widgetType' => 'elemailer-text-editor',
                    'settings' => array('text_editor' => $body),
                    'elements' => array(),
                ),
                array(
                    'id' => 'prow2',
                    'elType' => 'widget',
                    'widgetType' => 'elemailer-button',
                    'settings' => array('text' => 'Visit Site', 'link' => array('url' => 'https://example.com')),
                    'elements' => array(),
                ),
            ),
        )),
    ));
}

function elemailer_pro_fixture_create_template($title, $heading, $body)
{
    $template_id = wp_insert_post(array(
        'post_type' => 'em-form-template',
        'post_status' => 'publish',
        'post_title' => $title,
    ));

    if (is_wp_error($template_id) || !$template_id) {
        fwrite(STDERR, "Pro fixture template could not be created.\n");
        exit(1);
    }

    update_post_meta($template_id, '_elemailer_pro_email_test_fixture', 1);
    elemailer_pro_fixture_save_elementor_data($template_id, elemailer_pro_fixture_template_data($heading, $body));
    update_post_meta($template_id, '_elementor_edit_mode', 'builder');
    update_post_meta($template_id, '_elementor_template_type', 'wp-page');
    if (defined('ELEMENTOR_VERSION')) {
        update_post_meta($template_id, '_elementor_version', ELEMENTOR_VERSION);
    }

    if ('publish' !== get_post_status($template_id)) {
        fwrite(STDERR, "Pro fixture template was not published (status: " . get_post_status($template_id) . "). Draft another published Elemailer template on the test site and rerun.\n");
        exit(1);
    }

    return $template_id;
}

function elemailer_pro_fixture_fields()
{
    return array(
        array(
            '_id' => 'fieldname',
            'custom_id' => 'name',
            'field_type' => 'text',
            'field_label' => 'Name',
            'placeholder' => 'Name',
            'required' => 'true',
            'width' => '100',
        ),
        array(
            '_id' => 'fieldemail',
            'custom_id' => 'email',
            'field_type' => 'email',
            'field_label' => 'Email',
            'placeholder' => 'Email',
            'required' => 'true',
            'width' => '100',
        ),
        array(
            '_id' => 'fieldmessage',
            'custom_id' => 'message',
            'field_type' => 'textarea',
            'field_label' => 'Message',
            'placeholder' => 'Message',
            'width' => '100',
        ),
    );
}

function elemailer_pro_fixture_email_settings($suffix, $overrides)
{
    $settings = array(
        'email_to' . $suffix => 'pro-recipient@example.com',
        'email_subject' . $suffix => 'Pro email from [field id="name"]',
        'email_content' . $suffix => 'Fallback content should not be used [all-fields]',
        'email_from_name' . $suffix => 'Elemailer Pro Test',
        'email_from' . $suffix => 'pro@example.com',
        'email_reply_to' . $suffix => 'email',
        'email_to_cc' . $suffix => '',
        'email_to_bcc' . $suffix => '',
        'form_metadata' . $suffix => array(),
        'email_content_type' . $suffix => 'html',
    );

    return array_merge($settings, $overrides);
}

function elemailer_pro_fixture_create_page($title, $form_id, $settings)
{
    $settings = array_merge(array(
        'form_name' => $title,
        'form_fields' => elemailer_pro_fixture_fields(),
        'button_text' => 'Send',
    ), $settings);

    $data = array(array(
        'id' => $form_id . 'sec',
        'elType' => 'section',
        'settings' => array(),
        'isInner' => false,
        'elements' => array(array(
            'id' => $form_id . 'col',
            'elType' => 'column',
            'settings' => array('_column_size' => 100),
            'isInner' => false,
            'elements' => array(array(
                'id' => $form_id,
                'elType' => 'widget',
                'widgetType' => 'form',
                'settings' => $settings,
                'elements' => array(),
            )),
        )),
    ));

    $page_id = wp_insert_post(array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
    ));

    if (is_wp_error($page_id) || !$page_id) {
        fwrite(STDERR, "Pro fixture page could not be created.\n");
        exit(1);
    }

    update_post_meta($page_id, '_elemailer_pro_email_test_fixture', 1);
    elemailer_pro_fixture_save_elementor_data($page_id, $data);
    update_post_meta($page_id, '_elementor_edit_mode', 'builder');
    update_post_meta($page_id, '_elementor_template_type', 'wp-page');
    if (defined('ELEMENTOR_VERSION')) {
        update_post_meta($page_id, '_elementor_version', ELEMENTOR_VERSION);
    }

    return $page_id;
}

elemailer_pro_fixture_delete_old();
elemailer_pro_fixture_free_template_slots(2);

$template_id = elemailer_pro_fixture_create_template(
    'Pro Email Test Fixture',
    'Pro Email Test',
    '<p>Hello [field id="name"]</p><p>Email: [field id="email"]</p><p>Message: [field id="message"]</p><p>[all-fields]</p>'
);
$template2_id = elemailer_pro_fixture_create_template(
    'Pro Email 2 Test Fixture',
    'Email 2 Copy',
    '<p>Email 2 copy for [field id="email"]</p><p>Second template for [field id="name"]</p><p>[all-fields]</p>'
);

$main_settings = array_merge(
    array('submit_actions' => array('email', 'email2')),
    elemailer_pro_fixture_email_settings('', array(
        'email_to_bcc' => 'pro-bcc@example.com',
        'show_elemailer_email_template_selector' => 'yes',
        'select_elemailer_email_template' => (string) $template_id,
    )),
    elemailer_pro_fixture_email_settings('_2', array(
        'email_to_2' => 'pro-second@example.com',
        'email_subject_2' => 'Pro email2 for [field id="email"]',
        'email_from_name_2' => 'Elemailer Pro Test 2',
        'email_from_2' => 'pro2@example.com',
        'email_reply_to_2' => 'reply2@example.com',
        'show_elemailer_email_template_selector_2' => 'yes',
        'select_elemailer_email_template_2' => (string) $template2_id,
    ))
);
$page_id = elemailer_pro_fixture_create_page('Pro Email Test Fixture Page', 'proform1', $main_settings);

$fallback_settings = array_merge(
    array('submit_actions' => array('email')),
    elemailer_pro_fixture_email_settings('', array(
        'email_to' => 'fallback@example.com',
        'email_subject' => 'Fallback from [field id="name"]',
        'email_content' => 'Fallback body for [field id="name"] [all-fields]',
        'show_elemailer_email_template_selector' => 'no',
        'select_elemailer_email_template' => (string) $template_id,
    ))
);
$fallback_page_id = elemailer_pro_fixture_create_page('Pro Email Fallback Fixture Page', 'proform2', $fallback_settings);

$missing_settings = array_merge(
    array('submit_actions' => array('email')),
    elemailer_pro_fixture_email_settings('', array(
        'email_to' => 'missing@example.com',
        'email_subject' => 'Missing template from [field id="name"]',
        'email_content' => 'Missing template fallback for [field id="name"]',
        'show_elemailer_email_template_selector' => 'yes',
        'select_elemailer_email_template' => '999999',
    ))
);
$missing_page_id = elemailer_pro_fixture_create_page('Pro Email Missing Template Fixture Page', 'proform3', $missing_settings);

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

echo wp_json_encode(array(
    'template_id' => $template_id,
    'template2_id' => $template2_id,
    'page_id' => $page_id,
    'form_id' => 'proform1',
    'fallback_page_id' => $fallback_page_id,
    'fallback_form_id' => 'proform2',
    'missing_page_id' => $missing_page_id,
    'missing_form_id' => 'proform3',
)) . "\n";
