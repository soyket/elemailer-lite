<?php
/**
 * Prints all captured test emails as a JSON array (wp eval-file).
 */
$file = WP_CONTENT_DIR . '/uploads/elemailer-test-mail-capture.jsonl';
if (!file_exists($file)) {
    echo "[]\n";
    exit(0);
}

$mails = array();
foreach (array_filter(explode("\n", trim(file_get_contents($file)))) as $line) {
    $mail = json_decode($line, true);
    if (is_array($mail)) {
        $mails[] = $mail;
    }
}

echo wp_json_encode($mails) . "\n";
