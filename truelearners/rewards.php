<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__ . '/../../config.php');
if(class_exists('\\local_tlsparks\\local\\ledger')){redirect(new moodle_url('/local/tlsparks/rewards.php',['course'=>optional_param('course',0,PARAM_INT),'shop'=>optional_param('shop',0,PARAM_BOOL),'id'=>optional_param('id',0,PARAM_INT)]));}

require_once($CFG->libdir . '/enrollib.php');
require_login();
if (isguestuser()) {
    throw new require_login_exception();
}
$url = new moodle_url('/theme/truelearners/rewards.php');
$courseid = optional_param('course', 0, PARAM_INT);
$PAGE->set_context(context_system::instance());
$courses = enrol_get_my_courses('visible', 'fullname ASC', 0, [], false);
if ($courseid) {
    require_login($courseid);
    $PAGE->set_course($COURSE);
    $PAGE->set_context(context_course::instance($courseid));
    $PAGE->set_pagelayout('incourse');
    $url->param('course', $courseid);
}
$PAGE->set_title('Leaderboard');
$PAGE->set_heading('Leaderboard');
$rows = [];
$shop = optional_param('shop', 0, PARAM_BOOL);
if ($shop) { $url->param('shop', 1); $PAGE->set_heading('Shop'); $PAGE->set_title('Shop'); }
$PAGE->set_url($url);
if ($courseid && isset($courses[$courseid]) && $courses[$courseid]->visible) {
    $context = context_course::instance($courseid);
    $group = 0;
    $ownonly = false;
    if (groups_get_course_groupmode($COURSE) == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $context)) {
        $group = groups_get_course_group($COURSE);
        $ownonly = !$group || !groups_is_member($group);
    }
    [$enrolled, $params] = get_enrolled_sql($context, '', $group, true);
    $params += ['contextid'=>$context->id, 'courseid'=>$courseid, 'student'=>'student'];
    $where = 'u.deleted = 0 AND u.suspended = 0';
    if ($ownonly) {
        $where .= ' AND u.id = :self';
        $params['self'] = $USER->id;
    }
    $names = implode(', ', array_map(static fn($n) => 'u.'.$n, \core_user\fields::get_name_fields()));
    $sql = "SELECT u.id, $names, COUNT(done.id) AS completed
              FROM {user} u JOIN ($enrolled) e ON e.id = u.id
         LEFT JOIN {course_modules} cm ON cm.course = :courseid AND cm.completion > 0 AND cm.deletioninprogress = 0
         LEFT JOIN {course_modules_completion} done ON done.coursemoduleid = cm.id AND done.userid = u.id
                   AND done.completionstate IN (1,2)
             WHERE $where AND EXISTS (SELECT 1 FROM {role_assignments} ra JOIN {role} r ON r.id = ra.roleid
                   WHERE ra.userid = u.id AND ra.contextid = :contextid AND r.archetype = :student)
          GROUP BY u.id, $names ORDER BY completed DESC, u.firstname, u.id";
    $rows = $DB->get_records_sql($sql, $params);
    foreach ($rows as $id => $row) {
        if (is_siteadmin($id) || has_capability('moodle/course:manageactivities', $context, $id) ||
                has_capability('moodle/grade:grade', $context, $id)) {
            unset($rows[$id]);
        }
    }
}
$mine = $rows[$USER->id] ?? null;
if ($shop) {
    require(__DIR__.'/shopview.php');
    exit;
}
echo $OUTPUT->header(), '<section class="tl-rewards"><h2>Course standings</h2>';
$options = [];
foreach ($courses as $c) {
    if ($c->visible) {
        $options[$c->id] = format_string($c->fullname);
    }
}
echo $OUTPUT->single_select(new moodle_url('/theme/truelearners/rewards.php'), 'course', $options, $courseid);
if ($courseid) {
    echo '<p>Each completed or passed activity earns 10 Sparks. Spending Sparks keeps your ranking intact.</p><ol>';
    foreach ($rows as $row) {
        echo '<li>', s($row->firstname), ' <strong>', 10 * $row->completed, ' Sparks</strong></li>';
    }
    echo '</ol>';
    if (!$rows) {
        echo '<p>No eligible students in this view.</p>';
    }
}
if ($mine) {
    echo '<h2>Practice notebook</h2><p>Draft a practice question here. If your administrator enabled AI in the editor, use its Generate text action. Your draft lasts for this visit.</p>';
    $draft = new \theme_truelearners\local\practice_form(null, ['context'=>$context]);
    $draft->display();
}
echo '</section>', $OUTPUT->footer();
