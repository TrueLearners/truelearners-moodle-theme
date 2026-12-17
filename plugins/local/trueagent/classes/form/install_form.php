<?php
namespace local_trueagent\form;
defined('MOODLE_INTERNAL') || die();
require_once($GLOBALS['CFG']->libdir.'/formslib.php');
final class install_form extends \moodleform {
    protected function definition() {
        $this->_form->addElement('filepicker','zipfile','Plugin ZIP',null,
            ['accepted_types'=>['.zip'],'maxbytes'=>20*1024*1024]);
        $this->_form->addRule('zipfile',null,'required');
        $this->add_action_buttons(true,'Validate plugin package');
    }
}
