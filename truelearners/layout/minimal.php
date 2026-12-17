<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

$secure = $PAGE->pagelayout === 'secure';
$blocks = '';
if (($secure || $PAGE->pagelayout === 'embedded') &&
        in_array('side-pre', $PAGE->blocks->get_regions(), true)) {
    $blocks = $OUTPUT->blocks('side-pre');
}
echo $OUTPUT->render_from_template('theme_truelearners/minimal', [
    'siteicon'=>!during_initial_install() && get_config('core_admin','favicon'),
    'output'=>$OUTPUT, 'bodyattributes'=>$OUTPUT->body_attributes(), 'secure'=>$secure,
    'activity'=>($secure && $PAGE->cm) ? $PAGE->activityheader->export_for_template($OUTPUT) : [],
    'login'=>$PAGE->pagelayout === 'login' && ($GLOBALS['SCRIPT'] ?? '') !== '/login/index.php', 'blocks'=>$blocks,
    'heading'=>in_array($PAGE->pagelayout, ['maintenance','print','frametop'], true),
]);
