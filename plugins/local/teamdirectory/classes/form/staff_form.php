<?php
namespace local_teamdirectory\form;

defined('MOODLE_INTERNAL') || die();
require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class staff_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $staff = $this->_customdata['staff'] ?? null;
        $contextid = \context_system::instance()->id;

        $mform->addElement('hidden', 'id', $staff ? $staff->id : 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'sesskey', sesskey());
        $mform->setType('sesskey', PARAM_ALPHANUM);

        $mform->addElement('text', 'name', 'Name');
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->setDefault('name', $staff->name ?? '');

        $mform->addElement('text', 'roleclass', 'Role / class teaching');
        $mform->setType('roleclass', PARAM_TEXT);
        $mform->setDefault('roleclass', $staff->roleclass ?? '');

        $fileoptions = [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => 10 * 1024 * 1024,
            'areamaxbytes' => FILE_AREA_MAX_BYTES_UNLIMITED,
            'accepted_types' => ['image'],
        ];
        $draftid = 0;
        if ($staff) {
            file_prepare_draft_area($draftid, $contextid, 'local_teamdirectory', 'staffimage', $staff->id, $fileoptions);
        } else {
            $draftid = file_get_unused_draft_itemid();
        }
        $mform->addElement('filemanager', 'image', 'Photo', null, $fileoptions);
        $mform->setDefault('image', $draftid);

        $this->add_action_buttons(true, $staff ? 'Save staff member' : 'Add staff member');
    }
}
