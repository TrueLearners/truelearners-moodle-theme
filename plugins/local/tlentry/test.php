<?php
// This file is part of Moodle - http://moodle.org/
require(__DIR__ . '/../../config.php');
require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);
if (get_config('local_tlentry', 'diagnosticsenabled') === '0') {
    throw new moodle_exception('Feature disabled', 'error');
}

use local_tlentry\local\issuer as issuer_helper;

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/tlentry/test.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title('TrueLearners Gateway Tests');
$PAGE->set_heading('TrueLearners Gateway Tests');

$checks = [];
$checks[] = ['Gateway enabled', (bool)get_config('local_tlentry', 'enabled'), 'Master switch controls gateway routing.'];
$checks[] = ['OAuth 2 authentication enabled', is_enabled_auth('oauth2'), 'Moodle OAuth 2 authentication plugin must be enabled.'];
foreach (['google' => 'Google', 'clerk' => 'Clerk', 'auth0' => 'Auth0'] as $key => $label) {
    $id = (int)get_config('local_tlentry', $key . 'issuer');
    $issuer = $id ? issuer_helper::get_available($id) : null;
    $checks[] = [$label . ' issuer selected', $id > 0, $id ? 'Configured issuer ID: ' . $id : 'Choose an issuer in plugin settings.'];
    $checks[] = [$label . ' issuer available for login', (bool)$issuer, $issuer ? format_string($issuer->get_display_name()) : 'Issuer is missing, disabled, or unavailable.'];
}
$checks[] = ['Clerk importer page exists', file_exists(__DIR__ . '/import.php'), 'Administrator-only account migration preview.'];
$checks[] = ['Clerk API key configured', trim((string)get_config('local_tlentry', 'clerksecretkey')) !== '', 'Secret is checked for presence only; its value is never displayed.'];
$checks[] = ['Gateway page exists', file_exists(__DIR__ . '/index.php'), 'Gateway entry point.'];
$checks[] = ['Legacy-login bridge exists', file_exists(__DIR__ . '/oldlogin.php'), 'Sets /my/ as the post-login destination before opening Moodle login.'];
$checks[] = ['Gateway stylesheet exists', file_exists(__DIR__ . '/styles.css'), 'Gateway styling file.'];
$pluginloginurl = (new moodle_url('/local/tlentry/index.php'))->out(false);
$alternateurl = empty($CFG->alternateloginurl) ? '' : (new moodle_url($CFG->alternateloginurl))->out(false);
$checks[] = ['Alternate login URL compatibility', empty($alternateurl) || $alternateurl === $pluginloginurl, $alternateurl === $pluginloginurl ? 'Runtime gateway URL is supplied by this plugin; no Moodle setting was changed.' : (empty($alternateurl) ? 'No alternate login URL is configured.' : 'A different site-level Alternate login URL takes precedence. Review the Moodle setting.')];

echo $OUTPUT->header();
echo $OUTPUT->heading('Configuration and availability checks');
echo $OUTPUT->notification('These are read-only configuration checks. They do not perform an external OAuth sign-in, verify a Clerk/Auth0 secret, or modify user accounts.', \core\output\notification::NOTIFY_INFO);
$table = new html_table();
$table->head = ['Check', 'Result', 'Details'];
foreach ($checks as [$name, $passed, $detail]) {
    $table->data[] = [s($name), $passed ? $OUTPUT->pix_icon('i/valid', 'Passed') . ' Passed' : $OUTPUT->pix_icon('i/warning', 'Review') . ' Review', s($detail)];
}
echo html_writer::table($table);
echo html_writer::div(html_writer::link(new moodle_url('/admin/settings.php', ['section' => 'local_tlentry']), 'Return to plugin settings'), 'mt-3');
echo $OUTPUT->footer();
