<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later

require_once(__DIR__ . '/../../config.php');

use theme_truelearners\local\pages;

$slug = optional_param('page', '', PARAM_RAW);
$row = pages::all()[$slug] ?? null;
$PAGE->set_context(context_system::instance());
$PAGE->set_url(pages::url($slug));
$PAGE->set_pagelayout('standard');
if (!empty($CFG->forcelogin) || ($row && $row['access'] === 'members')) {
    require_login(null, false);
}
if ($row && $row['access'] === 'members' && (!isloggedin() || isguestuser())) {
    $row = null;
}
if ($row && $row['access'] === 'draft' && !has_capability('moodle/site:config', context_system::instance())) {
    $row = null;
}
if (!$row) {
    http_response_code(404);
}
$PAGE->set_cacheable(false);
$PAGE->set_title($row ? $row['title'] : 'Page not found');
$PAGE->set_heading($SITE->fullname);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_truelearners/page', [
    'entry' => $row ?: false,
    'root' => (new moodle_url('/'))->out(false),
    'catalogue' => (new moodle_url('/course/index.php'))->out(false),
]);
echo $OUTPUT->footer();
