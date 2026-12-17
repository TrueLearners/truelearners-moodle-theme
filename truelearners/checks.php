<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later

// Read-only report. This endpoint performs no submissions or outbound requests.
require_once(__DIR__ . '/../../config.php');
require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/theme/truelearners/checks.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_cacheable(false);
$PAGE->set_title('TrueLearners compatibility checks');
$PAGE->set_heading('TrueLearners compatibility checks');
$table = new html_table();
$table->head = ['Check', 'Observed', 'What to verify'];
$add = static function($check, $value, $detail) use ($table) {
    $table->data[] = [s($check), s((string)$value), s($detail)];
};
$add('Moodle branch', $CFG->branch, 'Target 405');
$add('PHP', PHP_VERSION . ' (' . (PHP_INT_SIZE * 8) . '-bit)', 'Use a PHP version supported by Moodle 4.5.');
$add('PHP memory limit', ini_get('memory_limit'), 'Check the cache rebuild on staging.');
$add('Upload / POST', ini_get('upload_max_filesize') . ' / ' . ini_get('post_max_size'), 'Check both limits before uploading a replacement ZIP.');
$add('Max input variables', ini_get('max_input_vars'), 'Moodle 4.5 requires at least 5000.');
$add('Current theme for this page', $PAGE->theme->name, 'Check user, course and site theme overrides separately.');
$add('Configured site theme', $CFG->theme, 'Standalone theme, no parent. Keep the previous installation for rollback.');
$add('Moove version', get_config('theme_moove', 'version') ?: 'Unavailable', 'Optional source of saved contact and home settings.');
$add('Force login', empty($CFG->forcelogin) ? 'Off' : 'On', 'When on, visitors may be redirected before seeing the homepage.');
$add('Team path', get_config('theme_truelearners', 'tlteam') ?: 'No link', 'Compare with the existing Meet the Team navbar link.');
foreach (['navbarplus', 'tlentry', 'teamdirectory', 'meettheteam', 'botpress'] as $key) {
    $add('local_' . $key, is_dir($CFG->dirroot . '/local/' . $key) ? 'Directory present' : 'No matching local directory',
        'Does not detect script embeds, alternative names or enabled state.');
}
$footer = (array)get_config('theme_moove');
$found = array_intersect(['mail','mobile','facebook','twitter','linkedin','youtube','instagram','website','telegram',
    'whatsapp'], array_keys(array_filter($footer)));
$add('Imported contact fields', implode(', ', $found) ?: 'None', 'Review all destinations in the footer.');
$add('Additional HTML', !empty($CFG->additionalhtmlfooter) ? 'Footer HTML present' : 'No footer HTML detected',
    'Verify Brevo, Botpress and Givebutter in a browser. They may be loaded by other plugins.');
$add('Custom page parser', \theme_truelearners\local\pages::parse((string)get_config('theme_truelearners', 'tlpages')) === null
    ? 'Review settings' : 'Valid', 'Check public, signed-in and draft access independently.');
foreach (['runtime','public','editor','ui'] as $name) {
    $path = __DIR__ . '/amd/build/' . $name . '-lazy.min.js';
    $add('AMD ' . $name, is_readable($path) && filesize($path) > 0 ? 'Present' : 'Missing', 'Verify browser loading after clearing theme caches.');
}
echo $OUTPUT->header();
echo $OUTPUT->heading('Staging checks');
echo html_writer::tag('p', 'This report reads configuration only. It cannot prove that links, payments, email or popups work.');
echo html_writer::table($table);
echo html_writer::link(new moodle_url('/admin/settings.php', ['section' => 'themesettingtruelearners']), 'Theme settings');
echo $OUTPUT->footer();
