<?php
/**
 * Prints the last captured test email as JSON (wp eval-file).
 */
$file = WP_CONTENT_DIR . '/uploads/elemailer-test-mail-capture.jsonl';
if (!file_exists($file)) {
    fwrite(STDERR, "No captured mail found\n");
    exit(1);
}
$lines = array_filter(explode("\n", trim(file_get_contents($file))));
echo end($lines) . "\n";
