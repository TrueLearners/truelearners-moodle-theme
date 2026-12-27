<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig && is_siteadmin()) {
    $settings = new admin_settingpage(
        'local_teamdirectory',
        new lang_string('pluginname', 'local_teamdirectory')
    );

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcheckbox(
            'local_teamdirectory/pageenabled',
            'Public page visible',
            'Turn this off to hide the public Meet the Team page and remove it from Moodle navigation. System administrators can still preview and edit the page.',
            1
        ));

        $settings->add(new admin_setting_configtext(
            'local_teamdirectory/tutorcohortid',
            new lang_string('tutorcohortid', 'local_teamdirectory'),
            new lang_string('tutorcohortiddesc', 'local_teamdirectory'),
            '',
            PARAM_INT
        ));

        $settings->add(new admin_setting_description(
            'local_teamdirectory/navigationinfo',
            new lang_string('showinnavigation', 'local_teamdirectory'),
            new lang_string('showinnavigationdesc', 'local_teamdirectory')
        ));

        $settings->add(new admin_setting_heading(
            'local_teamdirectory/herosettings',
            'Hero',
            ''
        ));
        foreach ([
            'heroeyebrow' => 'The people behind the learning',
            'herotitle1' => 'MEET',
            'herotitle2' => 'THE',
            'herotitle3' => 'TEAM.',
            'herosubtitle' => 'A team of students, educators, and tutors who believe learning should feel welcoming, exciting, and genuinely meaningful.',
        ] as $key => $default) {
            $type = ($key === 'herosubtitle') ? PARAM_TEXT : PARAM_TEXT;
            $settings->add(new admin_setting_configtext(
                'local_teamdirectory/'.$key,
                new lang_string($key, 'local_teamdirectory'),
                '',
                $default,
                $type
            ));
        }

        $settings->add(new admin_setting_heading(
            'local_teamdirectory/statements',
            'Statement and footer',
            ''
        ));
        foreach ([
            'statement' => 'Different people. Different strengths. One shared belief: learning should be exciting.',
            'footerline1' => 'Learn together.',
            'footerline2' => 'Grow together.',
            'footercredit' => 'TrueLearners',
            'collabemail' => '',
        ] as $key => $default) {
            $settings->add(new admin_setting_configtext(
                'local_teamdirectory/'.$key,
                new lang_string($key, 'local_teamdirectory'),
                '',
                $default,
                PARAM_TEXT
            ));
        }

        $settings->add(new admin_setting_heading(
            'local_teamdirectory/boardsettings',
            new lang_string('board', 'local_teamdirectory'),
            'Configure the five board cards on the public page.'
        ));

        for ($i = 1; $i <= 5; $i++) {
            $settings->add(new admin_setting_heading(
                'local_teamdirectory/board'.$i,
                new lang_string('boardmember', 'local_teamdirectory', $i),
                ''
            ));
            $settings->add(new admin_setting_configtext(
                'local_teamdirectory/board'.$i.'name',
                new lang_string('name', 'local_teamdirectory'),
                '',
                'Your Name',
                PARAM_TEXT
            ));
            $settings->add(new admin_setting_configtext(
                'local_teamdirectory/board'.$i.'role',
                new lang_string('role', 'local_teamdirectory'),
                '',
                'Board Member',
                PARAM_TEXT
            ));
            $settings->add(new admin_setting_configtext(
                'local_teamdirectory/board'.$i.'email',
                'Email address',
                'Used by the Email me and appointment buttons.',
                '',
                PARAM_EMAIL
            ));
            $settings->add(new admin_setting_configtext(
                'local_teamdirectory/board'.$i.'appointment',
                'Appointment URL (optional)',
                'Paste a booking link. If left blank, Schedule an appointment opens an email request.',
                '',
                PARAM_URL
            ));
            $settings->add(new admin_setting_configtextarea(
                'local_teamdirectory/board'.$i.'description',
                new lang_string('description', 'local_teamdirectory'),
                '',
                'Add a short description about this person.',
                PARAM_RAW
            ));
            $settings->add(new admin_setting_description(
                'local_teamdirectory/board'.$i.'imageuploadinfo',
                'Board photo',
                'Use the <a href="' . (new moodle_url('/local/teamdirectory/manage.php'))->out() . '">Manage Meet the Team</a> page to upload the board photo. Images are stored in Moodle and can be replaced there.'
            ));
        }
    }

    $ADMIN->add('localplugins', $settings);

    $ADMIN->add('local_teamdirectory',
        new admin_externalpage(
            'local_teamdirectory_manage',
            new lang_string('manage', 'local_teamdirectory'),
            new moodle_url('/local/teamdirectory/manage.php'),
            'local/teamdirectory:manage'
        )
    );
}
