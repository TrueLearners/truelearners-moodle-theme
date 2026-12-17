<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
require_once($CFG->libdir.'/adminlib.php');
use theme_truelearners\local\home_layout;

admin_externalpage_setup('theme_truelearners_studio');
require_capability('moodle/site:config', context_system::instance());
$url = new moodle_url('/theme/truelearners/studio.php');
$PAGE->requires->js(new moodle_url('/theme/truelearners/assets/studio.js',['v'=>2026121701]));
$state = home_layout::get();
$retrybase = null;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $draftid = required_param('draftid',PARAM_ALPHANUM);
    $base = $SESSION->truelearners_layout_drafts[$draftid] ?? null;
    if (!$base) {
        $error = 'This draft expired. Review the current layout and try again.';
    } else {
        $mine = $base;
        $preset = required_param('preset',PARAM_ALPHA);
        $order = explode(',',required_param('order',PARAM_RAW_TRIMMED));
        if (isset(home_layout::PRESETS[$preset]) && count($order)===count(home_layout::BLOCKS) &&
                !array_diff(array_keys(home_layout::BLOCKS),$order)) {
            $mine['preset'] = $preset;
            $mine['order'] = $order;
            foreach (home_layout::BLOCKS as $key=>$label) {
                $mine[$key] = (bool)optional_param('show_'.$key,0,PARAM_BOOL);
            }

            $lock = \core\lock\lock_config::get_lock_factory('theme_truelearners')->get_lock('home_layout',5);
            if (!$lock) {
                $error = 'Another administrator is publishing. Try again in a moment.';
                $state = $mine;
                $retrybase = $base;
            } else {
                try {
                    $latest = home_layout::get();
                    $merged = home_layout::merge($base,$mine,$latest);
                    if ($merged !== null) {
                        set_config('home_layout',json_encode($merged,JSON_THROW_ON_ERROR),'theme_truelearners');
                        unset($SESSION->truelearners_layout_drafts[$draftid]);
                    } else {
                        $state = $latest;
                        $error = 'Another administrator changed the same part. Review the current layout before publishing again.';
                    }
                } finally {
                    $lock->release();
                }
                if ($merged !== null) {
                    redirect($url,'Homepage layout published.',null,\core\output\notification::NOTIFY_SUCCESS);
                }
            }
        }
    }
}
$draftid = bin2hex(random_bytes(16));
$SESSION->truelearners_layout_drafts = array_slice($SESSION->truelearners_layout_drafts ?? [],-8,null,true) + [$draftid=>($retrybase ?? $state)];
echo $OUTPUT->header(), '<section class="tl-studio"><h2>Homepage studio</h2><p>Arrange the sections below the course list. Publish applies the layout to the whole site.</p>';
if ($error) {
    echo $OUTPUT->notification(s($error),'error');
}
echo '<form method="post" data-tl-studio action="',$url->out(),'"><input type="hidden" name="sesskey" value="',sesskey(),
    '"><input type="hidden" name="draftid" value="',$draftid,'"><input type="hidden" name="order" value="',s(implode(',',$state['order'])),
    '"><label for="tl-preset">Palette</label>',
    html_writer::select(home_layout::PRESETS,'preset',$state['preset'],false,['id'=>'tl-preset','class'=>'form-control mb-3']),
    '<ol class="tl-studio-stack" aria-label="Homepage sections">';
foreach ($state['order'] as $key) {
    echo '<li draggable="true" data-section="',$key,'"><label><input type="checkbox" value="1" name="show_',$key,'"',
        $state[$key]?' checked':'','> ',s(home_layout::BLOCKS[$key]),'</label>',
        '<button type="button" class="btn btn-secondary" data-move="up" aria-label="Move ',s(home_layout::BLOCKS[$key]),' up">↑</button>',
        '<button type="button" class="btn btn-secondary" data-move="down" aria-label="Move ',s(home_layout::BLOCKS[$key]),' down">↓</button></li>';
}
echo '</ol><p role="status" data-studio-status></p><button class="btn btn-primary">Publish layout</button> ',
    html_writer::link(new moodle_url('/'),'View homepage',['class'=>'btn btn-secondary']),'</form></section>',$OUTPUT->footer();
