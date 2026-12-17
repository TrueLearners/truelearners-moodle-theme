<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\local;
defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');
final class practice_form extends \moodleform {
    protected function definition() {
        $this->_form->addElement('editor', 'practice', 'Practice question', null,
            ['context'=>$this->_customdata['context'], 'maxfiles'=>0]);
        $this->_form->setType('practice', PARAM_RAW);
    }
}
