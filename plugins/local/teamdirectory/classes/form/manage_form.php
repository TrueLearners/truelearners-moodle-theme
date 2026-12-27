<?php
namespace local_teamdirectory\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class manage_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $defaults = $this->_customdata['defaults'] ?? [];

        $mform->addElement('hidden', 'sesskey');
        $mform->setType('sesskey', PARAM_ALPHANUM);
        $mform->setDefault('sesskey', sesskey());

        $mform->addElement('hidden', 'savequick', '1');
        $mform->setType('savequick', PARAM_BOOL);

        $mform->addElement('header', 'connectionheader', 'Connection');
        $mform->addElement('text', 'tutorcohortid', 'Tutor cohort ID');
        $mform->setType('tutorcohortid', PARAM_INT);
        $mform->setDefault('tutorcohortid', $defaults['tutorcohortid'] ?? '');

        $mform->addElement('advcheckbox', 'pageenabled', 'Public page visible',
            'When off, visitors cannot access the public page and Meet the Team is removed from navigation. System administrators can still preview and edit it.');
        $mform->setDefault('pageenabled', !empty($defaults['pageenabled']));
        $mform->addElement('static', 'navigationstatus', 'Moodle navigation', 'Meet the Team is automatically added to Moodle primary navigation when the public page is visible.');

        $cohortid = (int)($defaults['tutorcohortid'] ?? 0);
        if ($cohortid > 0) {
            global $DB;
            $cohortusers = $DB->get_records_sql(
                "SELECT u.id, u.firstname, u.lastname FROM {cohort_members} cm JOIN {user} u ON u.id = cm.userid WHERE cm.cohortid = :cohortid AND u.deleted = 0 ORDER BY u.firstname, u.lastname",
                ['cohortid' => $cohortid]
            );
            if ($cohortusers) {
                $mform->addElement('header', 'staffcohortheader', 'Cohort staff — role / class');
                $mform->addElement('static', 'staffcohorthelp', '', 'These people are synced automatically from the cohort. Enter what they teach or their role; this does not change their Moodle account.');
                foreach ($cohortusers as $user) {
                    $field = 'staffuserrole_'.$user->id;
                    $mform->addElement('text', $field, fullname($user));
                    $mform->setType($field, PARAM_TEXT);
                    $mform->setDefault($field, $defaults[$field] ?? '');
                }
            }
        }

        $mform->addElement('header', 'heroheader', 'Hero');
        foreach (['heroeyebrow','herotitle1','herotitle2','herotitle3'] as $key) {
            $mform->addElement('text', $key, get_string($key, 'local_teamdirectory'));
            $mform->setType($key, PARAM_TEXT);
            $mform->setDefault($key, $defaults[$key] ?? '');
        }
        $mform->addElement('textarea', 'herosubtitle', 'Hero introduction', ['rows' => 3]);
        $mform->setType('herosubtitle', PARAM_TEXT);
        $mform->setDefault('herosubtitle', $defaults['herosubtitle'] ?? '');

        $mform->addElement('header', 'boardheader', 'Board — 5 members');
        $contextid = \context_system::instance()->id;
        $fileoptions = [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => 10 * 1024 * 1024,
            // Do not impose a small cumulative limit on this area. Each board
            // slot allows one image, and the site upload limit still applies.
            'areamaxbytes' => FILE_AREA_MAX_BYTES_UNLIMITED,
            // "image" lets Moodle accept image MIME types rather than one fixed extension.
            'accepted_types' => ['image'],
        ];

        for ($i = 1; $i <= 5; $i++) {
            $mform->addElement('html', '<h3 style="margin-top:24px">Board member ' . $i . '</h3>');
            foreach (['name','role','email','appointment'] as $key) {
                $field = 'board'.$i.$key;
                $mform->addElement('text', $field, ucfirst($key));
                $mform->setType($field, $key === 'email' ? PARAM_EMAIL : ($key === 'appointment' ? PARAM_URL : PARAM_TEXT));
                $mform->setDefault($field, $defaults[$field] ?? '');
            }
            $field = 'board'.$i.'description';
            $mform->addElement('textarea', $field, 'Description', ['rows' => 4]);
            $mform->setType($field, PARAM_RAW);
            $mform->setDefault($field, $defaults[$field] ?? '');

            $imagefield = 'board'.$i.'image';
            $mform->addElement('filemanager', $imagefield, 'Board member '.$i.' image', null, $fileoptions);
            $mform->setDefault($imagefield, $defaults[$imagefield] ?? 0);
        }

        // Manual staff are managed one person at a time from manage.php.
        // This keeps the list truly unlimited and avoids rendering empty placeholder slots.

        $mform->addElement('header', 'contactheader', 'Contact & collaboration');
        $mform->addElement('text', 'collabemail', 'Collaboration contact email');
        $mform->setType('collabemail', PARAM_EMAIL);
        $mform->setDefault('collabemail', $defaults['collabemail'] ?? '');
        $mform->addElement('static', 'contacthelp', '', 'Board members can have an Email me button and an optional appointment link. If an appointment link is left blank, the button opens an email to that board member.');

        $mform->addElement('header', 'statementheader', 'Statement & footer');
        $mform->addElement('textarea', 'statement', 'Statement', ['rows' => 3]);
        $mform->setType('statement', PARAM_TEXT);
        $mform->setDefault('statement', $defaults['statement'] ?? '');
        foreach (['footerline1','footerline2','footercredit'] as $key) {
            $mform->addElement('text', $key, ucwords(str_replace('footer', 'Footer ', $key)));
            $mform->setType($key, PARAM_TEXT);
            $mform->setDefault($key, $defaults[$key] ?? '');
        }

        $this->add_action_buttons(true, 'Save team page');
    }
}
