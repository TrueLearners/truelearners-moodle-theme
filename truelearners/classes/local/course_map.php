<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\local;

defined('MOODLE_INTERNAL') || die();

final class course_map {
    public static function for_page(\moodle_page $page): array {
        global $CFG;
        if (($GLOBALS['SCRIPT'] ?? '') !== '/course/view.php' || $page->user_is_editing() ||
                !isloggedin() || isguestuser() || !is_enrolled($page->context, null, '', true)) {
            return [];
        }

        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->dirroot . '/course/format/lib.php');
        $course = $page->course;
        $format = course_get_format($course);
        if (!$format->uses_course_index()) {
            return [];
        }

        $completion = new \completion_info($course);
        $modinfo = get_fast_modinfo($course);
        $sections = [];
        $done = $total = 0;
        $next = null;
        foreach ($modinfo->get_section_info_all() as $number => $section) {
            if (!$section->uservisible) {
                continue;
            }
            $steps = [];
            foreach ($modinfo->sections[$number] ?? [] as $id) {
                $cm = $modinfo->get_cm($id);
                if (!$cm->has_view() || !$cm->is_visible_on_course_page() || !$cm->url ||
                        (!$cm->uservisible && empty($cm->availableinfo))) {
                    continue;
                }

                $tracked = $completion->is_enabled($cm);
                $finished = $tracked && in_array((int)$completion->get_data($cm, true)->completionstate,
                    [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true);
                $total += (int)(bool)$tracked;
                $done += (int)$finished;
                $name = format_string($cm->name, true, ['context'=>\context_module::instance($id)]);
                $isnext = $cm->uservisible && $tracked && !$finished && $next === null;
                $step = ['name'=>$name, 'url'=>$cm->uservisible ? $cm->url->out(false) : '',
                    'done'=>$finished, 'next'=>$isnext, 'locked'=>!$cm->uservisible,
                    'icon'=>['quiz'=>'trophy','assign'=>'star','resource'=>'book','folder'=>'folder-open',
                        'url'=>'book','page'=>'book-open','book'=>'book','forum'=>'comments','lesson'=>'route',
                        'choice'=>'list-check','feedback'=>'comment-dots','h5pactivity'=>'puzzle-piece',
                        'scorm'=>'puzzle-piece','lti'=>'arrow-up-right-from-square','workshop'=>'users'][$cm->modname]??'circle-play',
                    'restriction'=>!$cm->uservisible?format_text($cm->availableinfo,FORMAT_HTML,['context'=>\context_module::instance($id),'filter'=>false]):''];
                $steps[] = $step;
                if ($isnext) {
                    $next = $step;
                }
            }
            if ($steps) {
                $sections[] = ['name'=>$format->get_section_name($section), 'steps'=>$steps];
            }
        }
        return $sections ? ['sections'=>$sections, 'tracked'=>$total > 0, 'done'=>$done, 'total'=>$total, 'next'=>$next] : [];
    }
}
