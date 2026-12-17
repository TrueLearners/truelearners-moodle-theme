<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
$catalog = [];
foreach ((array)get_config('theme_truelearners') as $key=>$value) {
    if (str_starts_with($key, 'prize_') && ($prize = json_decode($value))) {
        $catalog[$prize->id] = $prize;
    }
}
$staff = isset($context) && (has_capability('moodle/grade:grade', $context) || has_capability('moodle/course:manageactivities', $context));
$target = optional_param('student', $USER->id, PARAM_INT);
if ($target != $USER->id && (!$staff || !isset($rows[$target]))) {
    throw new moodle_exception('invalidrequest');
}
if ($target != $USER->id) {
    $url->param('student', $target);
}
// Each holding records quantity and expenditure together. Redemption never refunds XP.
$holdings = function(int $userid) use ($DB) {
    $items = [];
    foreach ($DB->get_records('user_preferences', ['userid'=>$userid], 'id', 'id,name,value') as $row) {
        if (preg_match('/^tlprize_(\d+)_(\d+)$/D', $row->name, $match)) {
            $items[$row->name] = json_decode($row->value, true) + ['course'=>(int)$match[1], 'prize'=>(int)$match[2]];
        }
    }
    return $items;
};
$remaining = function($items) use ($mine, $courseid, $USER) {
    $legacy = json_decode(get_user_preferences('theme_truelearners_stamps_'.$courseid, '{}', $USER->id), true);
    $spent = array_sum($legacy ?: []);
    foreach ($items as $holding) {
        if ($holding['course'] == $courseid) {
            $spent += $holding['spent'];
        }
    }
    return max(0, 10 * ($mine->completed ?? 0) - $spent);
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    $id = required_param('prize', PARAM_INT);
    $nonce = required_param('receipt', PARAM_ALPHANUM);
    if (empty($SESSION->tlshopreceipts[$nonce])) {
        redirect($url);
    }
    unset($SESSION->tlshopreceipts[$nonce]);
    $gift = $staff && isset($rows[$target]) && $target != $USER->id;
    if (!isset($catalog[$id]) || !in_array($action, ['buy','award','redeem'], true) ||
            ($action === 'buy' ? (!$mine || $target != $USER->id) : !$gift)) {
        throw new moodle_exception('invalidrequest');
    }
    $lock = \core\lock\lock_config::get_lock_factory('theme_truelearners')->get_lock('inventory_'.$target, 5);
    if (!$lock) { throw new moodle_exception('locktimeout'); }
    try {
        $items = $holdings($target);
        $prize = $catalog[$id];
        $key = 'tlprize_'.$courseid.'_'.$id;
        $record = $items[$key] ?? ['qty'=>0, 'spent'=>0];
        if ($action === 'redeem') {
            foreach ($items as $name=>$holding) {
                if ($holding['prize'] == $id && $holding['qty'] > 0) {
                    $holding['qty']--;
                    set_user_preference($name, json_encode($holding), $target);
                    break;
                }
            }
        } else if ($prize->active && ($action === 'award' || $remaining($items) >= $prize->price)) {
            $record['qty']++;
            if ($action === 'buy') { $record['spent'] += $prize->price; }
            set_user_preference($key, json_encode($record), $target);
        }
    } finally {
        $lock->release();
    }
    redirect($url);
}
$items = $holdings($target);
$qty = [];
foreach ($items as $holding) {
    $qty[$holding['prize']] = ($qty[$holding['prize']] ?? 0) + $holding['qty'];
}
$nonce = bin2hex(random_bytes(16));
$SESSION->tlshopreceipts = array_slice($SESSION->tlshopreceipts ?? [], -15, null, true) + [$nonce=>true];
$button = function($action, $id, $label) use ($url, $nonce) {
    return '<form method="post" action="'.$url->out().'"><input type="hidden" name="sesskey" value="'.sesskey().'">'.
        '<input type="hidden" name="receipt" value="'.$nonce.'"><input type="hidden" name="prize" value="'.(int)$id.'">'.
        '<button class="btn btn-primary" name="action" value="'.$action.'">'.s($label).'</button></form>';
};
echo $OUTPUT->header(), '<div class="tl-prizes">';
$shopurl = new moodle_url('/theme/truelearners/rewards.php', ['shop'=>1]);
$options = [];
foreach ($courses as $c) {
    if ($c->visible) { $options[$c->id] = format_string($c->fullname); }
}
echo '<p>Select a course to spend its XP or manage a student’s prizes.</p>',
    $OUTPUT->single_select($shopurl, 'course', $options, $courseid);
if ($staff) {
    $shopurl->param('course', $courseid);
    groups_print_course_menu($COURSE, $shopurl);
    $students = [];
    foreach ($rows as $r) { $students[$r->id] = fullname($r); }
    echo $OUTPUT->single_select($shopurl, 'student', $students, $target);
}
if ($mine && $target == $USER->id) { echo '<p><strong>'.$remaining($items).' XP</strong> available</p>'; }
if (has_capability('moodle/site:config', context_system::instance())) {
    echo html_writer::link(new moodle_url('/theme/truelearners/prizes.php'), 'Manage prize catalog');
}
echo '<h2>Prize shelf</h2>';
$active = array_filter($catalog, fn($p)=>$p->active);
if (!$active) { echo '<p>The prize shelf is empty.</p>'; }
foreach ($active as $prize) {
    echo '<article class="tl-prize">';
    $sys = context_system::instance();
    $files = get_file_storage()->get_area_files($sys->id, 'theme_truelearners', 'prize', $prize->id, 'id', false);
    if ($file = reset($files)) {
        $src = moodle_url::make_pluginfile_url($sys->id, 'theme_truelearners', 'prize', $prize->id, '/', $file->get_filename());
        echo html_writer::empty_tag('img', ['src'=>$src, 'alt'=>'', 'loading'=>'lazy']);
    }
    echo '<div><h3>', s($prize->name), '</h3><p>', nl2br(s($prize->description)), '</p><strong>', (int)$prize->price, ' XP</strong></div>';
    if ($target != $USER->id) { echo $button('award', $prize->id, 'Award free'); }
    else if ($mine && $remaining($items) >= $prize->price) { echo $button('buy', $prize->id, 'Buy prize'); }
    echo '</article>';
}
echo '<h2>', $target == $USER->id ? 'Your inventory' : s(fullname($rows[$target])).' · inventory', '</h2>';
if (!array_sum($qty)) { echo '<p>No prizes collected yet.</p>'; }
foreach ($qty as $id=>$count) {
    if ($count && isset($catalog[$id])) {
        echo '<article class="tl-prize"><strong>', s($catalog[$id]->name), ' × ', $count, '</strong>';
        if ($target != $USER->id) { echo $button('redeem', $id, 'Mark one used'); }
        echo '</article>';
    }
}
echo '</div>', $OUTPUT->footer();
