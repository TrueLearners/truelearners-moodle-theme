<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\output\core;

defined('MOODLE_INTERNAL') || die();

class course_renderer extends \core_course_renderer {
    private bool $arranging = false;
    private string $announcements = '';

    // Preserve the full Moodle permission, formatting, enrolment and pagination pipeline.
    public function frontpage() {
        if (!\theme_truelearners\local\design::usehome($this->page)) {
            return parent::frontpage();
        }
        $this->arranging = true;
        try {
            $parts = parent::frontpage();
            return $parts . $this->announcements;
        } finally {
            $this->announcements = '';
            $this->arranging = false;
        }
    }

    private bool $availablelist = false;

    public function frontpage_available_courses() {
        $this->availablelist = true;
        try {
            return parent::frontpage_available_courses();
        } finally {
            $this->availablelist = false;
        }
    }

    protected function coursecat_courses(\coursecat_helper $chelper, $courses, $totalcount = null) {
        global $DB;
        if ($courses && ($this->availablelist || $this->arranging || ($GLOBALS['SCRIPT'] ?? '') === '/index.php')) {
            $ids = [];
            foreach ($courses as $course) {
                $ids[] = $course->id;
            }
            [$insql, $params] = $DB->get_in_or_equal($ids);
            $visible = $DB->get_fieldset_sql("SELECT c.id FROM {course} c
                JOIN {course_categories} cat ON cat.id = c.category
                WHERE c.visible = 1 AND cat.visible = 1 AND c.id $insql", $params);
            $allowed = array_fill_keys($visible, true);
            foreach ($courses as $id => $course) {
                if (!isset($allowed[$course->id])) {
                    unset($courses[$id]);
                    if ($totalcount !== null) {
                        $totalcount--;
                    }
                }
            }
        }
        return parent::coursecat_courses($chelper, $courses, $totalcount);
    }

    protected function frontpage_part($skipdivid, $contentsdivid, $header, $contents) {
        $html = parent::frontpage_part($skipdivid, $contentsdivid, $header, $contents);
        if ($this->arranging && $contentsdivid === 'site-news-forum') {
            $this->announcements .= $html;
            return '';
        }
        return $html;
    }

    protected function course_overview_files(\core_course_list_element $course): string {
        $html = parent::course_overview_files($course);
        if ($this->arranging && get_config('theme_truelearners', 'coursebanners') === '0') {
            return preg_replace('~<div class="courseimage">.*?</div>~s', '', $html);
        }
        return $html;
    }

    protected function course_contacts(\core_course_list_element $course) {
        if (!$this->arranging) {
            return parent::course_contacts($course);
        }
        $items = '';
        foreach ($course->get_course_contacts() as $contact) {
            $user = $contact['user'];
            $roles = array_column($contact['roles'], 'displayname');
            $photo = $this->output->user_picture($user, [
                'size' => 40, 'link' => false, 'alttext' => false, 'courseid' => $course->id,
            ]);
            $profile = \core_user::get_profile_url($user, \context_system::instance());
            $items .= \html_writer::tag('li', $photo . \html_writer::tag('span',
                \html_writer::tag('small', implode(', ', $roles)) .
                \html_writer::link($profile, $contact['username'])));
        }
        return $items ? \html_writer::tag('ul', $items, ['class' => 'tl-tutors']) : '';
    }

    protected function coursecat_coursebox_content(\coursecat_helper $chelper, $course) {
        $html = parent::coursecat_coursebox_content($chelper, $course);
        if (!$this->arranging || !$html) {
            return $html;
        }
        return '<details class="tl-detail"><summary>Course details</summary>' . $html . '</details>';
    }
}
