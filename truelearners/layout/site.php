<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

use theme_truelearners\local\design;

if (preg_match('~^/(local/tlentry|login)/~', $GLOBALS['SCRIPT'] ?? '')) {
    include(__DIR__ . '/minimal.php');
    return;
}
$home = $PAGE->pagelayout === 'frontpage' && design::usehome($PAGE);
$primary = (new \core\navigation\output\primary($PAGE))->export_for_template($OUTPUT);
$script = $GLOBALS['SCRIPT'] ?? '';
$calendar = $script === '/calendar/view.php';
$dashboard = $PAGE->pagelayout === 'mydashboard' || $script === '/my/index.php';
$coursecalendar = $PAGE->course->id != SITEID && ($calendar || in_array($PAGE->pagelayout, ['course','incourse'], true));
$calendartab = null;
if (isloggedin() && !isguestuser() && ($dashboard || $calendar || $coursecalendar)) {
    $target = $coursecalendar ? new moodle_url('/calendar/view.php', ['view'=>'month','course'=>$PAGE->course->id])
        : new moodle_url('/calendar/view.php', ['view'=>'month']);
    $back = $coursecalendar ? new moodle_url('/course/view.php', ['id'=>$PAGE->course->id]) : new moodle_url('/my/');
    $calendartab = ['url'=>$target->out(false),'active'=>$calendar,'back'=>$back->out(false),
        'backlabel'=>$coursecalendar ? get_string('course') : get_string('myhome'),
        'label'=>get_string('calendar','calendar')];
}
$coursetabs = [];
$coursefallback = null;
if (isloggedin() && !isguestuser() && $PAGE->course->id != SITEID &&
        ($coursecalendar || in_array($PAGE->pagelayout, ['course','incourse'], true))) {
    $rewardsview = $script === '/theme/truelearners/rewards.php';
    $shopview = $rewardsview && optional_param('shop', 0, PARAM_BOOL);
    foreach (['leaderboard'=>'Leaderboard', 'shop'=>'Shop'] as $key=>$label) {
        $params = ['course'=>$PAGE->course->id];
        if ($key === 'shop') $params['shop'] = 1;
        $coursetabs[] = ['key'=>'tl_course_'.$key, 'label'=>$label,
            'url'=>(new moodle_url('/theme/truelearners/rewards.php', $params))->out(false),
            'active'=>$rewardsview && ($key === 'shop' ? $shopview : !$shopview)];
    }
}
$pocket = null;
if (isloggedin() && !isguestuser() && get_config('local_tlpwa', 'enabled') &&
        class_exists(\local_tlpwa\local\exporter::class)) {
    $params = [];
    if ($PAGE->course->id != SITEID && has_capability('local/tlpwa:download', context_course::instance($PAGE->course->id))) {
        $params['courseid'] = $PAGE->course->id;
    }
    if ($params || $dashboard || $script === '/my/courses.php') {
        $pocket = ['url'=>(new moodle_url('/local/tlpwa/index.php', $params))->out(false),
            'label'=>$params ? get_string('download', 'local_tlpwa') : get_string('pluginname', 'local_tlpwa')];
    }
}
$secondary = [];
$overflow = '';
if (!$home && $PAGE->has_secondary_navigation()) {
    $nav = $PAGE->secondarynav;
    if ($coursecalendar && $calendartab) {
        $calendarnode = $nav->add($calendartab['label'], new moodle_url($calendartab['url']), navigation_node::TYPE_CUSTOM,
            null, 'tl_course_calendar');
        if ($calendar) {
            $active = $nav->find_active_node();
            if ($active) {
                $active->make_inactive();
            }
            $calendarnode->make_active();
        }
        $calendartab = null;
    }
    foreach ($coursetabs as $tab) {
        $node = $nav->find($tab['key'], navigation_node::TYPE_CUSTOM);
        if (!$node) $node = $nav->add($tab['label'], new moodle_url($tab['url']), navigation_node::TYPE_CUSTOM,
            null, $tab['key']);
        if ($tab['active']) {
            $active = $nav->find_active_node();
            if ($active) $active->make_inactive();
            $node->make_active();
        }
    }
    $secondary = (new \core\navigation\output\more_menu($nav, 'nav-tabs', true,
        $PAGE->has_tablist_secondary_navigation()))->export_for_template($OUTPUT);
    $extra = $nav->get_overflow_menu_data();
    if ($extra) {
        $overflow = $OUTPUT->render($extra);
    }
}
if ($coursetabs && !$secondary) {
    $rewardsview = $script === '/theme/truelearners/rewards.php';
    $coursefallback = ['tabs'=>array_merge([
        ['url'=>(new moodle_url('/course/view.php', ['id'=>$PAGE->course->id]))->out(false),
            'label'=>get_string('course'), 'active'=>!$rewardsview && !$calendar],
    ], $coursetabs, $calendartab ? [['url'=>$calendartab['url'], 'label'=>$calendartab['label'],
        'active'=>$calendartab['active']]] : [])];
    $calendartab = null;
}
$blocks = '';
if (in_array('side-pre', $PAGE->blocks->get_regions(), true) &&
        ($PAGE->blocks->region_has_content('side-pre', $OUTPUT) || $PAGE->user_is_editing())) {
    $blocks = $OUTPUT->addblockbutton('side-pre') . $OUTPUT->blocks('side-pre');
}
$index = false;
if ($PAGE->course->id != SITEID && in_array($PAGE->pagelayout, ['course','incourse'], true)) {
    require_once($CFG->dirroot . '/course/format/lib.php');
    $index = course_get_format($PAGE->course)->uses_course_index();
}
$activity = $PAGE->cm && empty($PAGE->layout_options['noactivityheader']) ?
    $PAGE->activityheader->export_for_template($OUTPUT) : [];
$data = [
    'siteicon'=>!during_initial_install() && get_config('core_admin','favicon'),
    'output'=>$OUTPUT, 'bodyattributes'=>$OUTPUT->body_attributes(), 'home'=>$home,
    'brand'=>(new moodle_url('/theme/truelearners/assets/logo.webp'))->out(false),
    'root'=>(new moodle_url('/'))->out(false), 'primary'=>$primary['moremenu'] ?? [],
    'user'=>$primary['user'] ?? [], 'visitor'=>!isloggedin() || isguestuser(),
    'agenturl'=>class_exists(\local_trueagent\ui::class) && \local_trueagent\ui::available(),
    'pocket'=>$pocket, 'calendartab'=>$calendartab, 'coursefallback'=>$coursefallback,
    'secondary'=>$secondary, 'overflow'=>$overflow, 'blocks'=>$blocks, 'courseindex'=>$index,
    'activityskip'=>!empty($PAGE->cm) && empty($activity) && empty($PAGE->layout_options['noactivityheader']),
    'activity'=>$activity, 'mail'=>$OUTPUT->tlmail(), 'year'=>date('Y'),
    'courseview'=>$PAGE->pagelayout === 'course',
    'coursemap'=>\theme_truelearners\local\course_map::for_page($PAGE),
    'custom'=>($GLOBALS['SCRIPT'] ?? '') === '/theme/truelearners/view.php',
];
if ($home) {
    $data += design::home($PAGE);
}
echo $OUTPUT->render_from_template('theme_truelearners/site', $data);
