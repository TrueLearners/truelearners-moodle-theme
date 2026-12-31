<?php
// This file is part of Moodle - http://moodle.org/
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_tlentry', get_string('pluginname', 'local_tlentry'));
    $ADMIN->add('localplugins', $settings);
    $settings->add(new admin_setting_description('local_tlentry/testlink', 'Diagnostics', html_writer::link(new moodle_url('/local/tlentry/test.php'), 'Run gateway tests')));
    $settings->add(new admin_setting_configcheckbox('local_tlentry/diagnosticsenabled', 'Enable diagnostics page', 'Show the administrator test page.', 1));
    $settings->add(new admin_setting_configcheckbox('local_tlentry/autoimportenabled', 'Automatically provision Moodle accounts in Clerk', 'Automatically queue all non-@truelearners.org Moodle accounts for Clerk provisioning after installation/upgrade and during the daily scheduled run. Includes all Moodle authentication types, including Google OAuth2.', 1));
    $settings->add(new admin_setting_configpasswordunmask('local_tlentry/clerksecretkey', 'Clerk secret key', 'Clerk Backend API secret key. Stored server-side in Moodle configuration; never expose it to browsers or logs.', ''));
    $settings->add(new admin_setting_configtext('local_tlentry/importdomain', 'Primary email domain', 'Accounts ending in this domain are excluded from Clerk import. Default: truelearners.org.', 'truelearners.org', PARAM_TEXT));
    $settings->add(new admin_setting_configcheckbox('local_tlentry/importpasswordhashes', 'Import compatible password hashes', 'Legacy option retained for settings compatibility. The automatic importer only transfers recognized bcrypt digests; otherwise it creates a passwordless Clerk user when the Clerk sign-in configuration supports a non-password method.', 1));
    $settings->add(new admin_setting_configcheckbox('local_tlentry/showgoogle', 'Show Google sign-in option', 'Show Google as a Student / Family sign-in choice when its Moodle OAuth issuer is configured.', 1));
    $settings->add(new admin_setting_configcheckbox('local_tlentry/showoldlogin', 'Show old Moodle login link', 'Show the fallback link at the bottom of the gateway.', 1));
    $settings->add(new admin_setting_description('local_tlentry/importlink', 'Account migration', html_writer::link(new moodle_url('/local/tlentry/import.php'), 'Open Clerk account importer')));

    $settings->add(new admin_setting_heading('local_tlentry/branding', get_string('branding', 'local_tlentry'), ''));
    $settings->add(new admin_setting_configcheckbox('local_tlentry/enabled', get_string('enabled', 'local_tlentry'), get_string('enabled_desc', 'local_tlentry'), 0));
    $settings->add(new admin_setting_configtext('local_tlentry/heading', get_string('heading', 'local_tlentry'), '', get_string('gatewaytitle', 'local_tlentry'), PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_tlentry/subtitle', get_string('subtitle', 'local_tlentry'), '', get_string('gatewaysubtitle', 'local_tlentry'), PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_tlentry/logourl', get_string('logourl', 'local_tlentry'), '', '', PARAM_URL));
    $settings->add(new admin_setting_configtext('local_tlentry/studenttitle', get_string('studentcardtitle', 'local_tlentry'), '', get_string('studenttitle', 'local_tlentry'), PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_tlentry/studentdescription', get_string('studentcarddesc', 'local_tlentry'), '', get_string('studentdescription', 'local_tlentry'), PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_tlentry/stafftitle', get_string('staffcardtitle', 'local_tlentry'), '', get_string('stafftitle', 'local_tlentry'), PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_tlentry/staffdescription', get_string('staffcarddesc', 'local_tlentry'), '', get_string('staffdescription', 'local_tlentry'), PARAM_TEXT));

    $settings->add(new admin_setting_heading('local_tlentry/colors', get_string('colors', 'local_tlentry'), ''));
    foreach ([
        'primarycolor' => ['primarycolor', '#244A3D'],
        'accentcolor' => ['accentcolor', '#B9654B'],
        'cardcolor' => ['cardcolor', '#FFFFFF'],
        'textcolor' => ['textcolor', '#202421'],
        'mutedcolor' => ['mutedcolor', '#68716B'],
        'pagecolor' => ['pagecolor', '#F7F5F0'],
    ] as $name => [$label, $default]) {
        $settings->add(new admin_setting_configcolourpicker('local_tlentry/' . $name, get_string($label, 'local_tlentry'), '', $default));
    }

    $settings->add(new admin_setting_heading('local_tlentry/buttons', get_string('buttonlabels', 'local_tlentry'), ''));
    $settings->add(new admin_setting_configtext('local_tlentry/googlebutton', get_string('googlebutton', 'local_tlentry'), '', get_string('googlelabel', 'local_tlentry'), PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_tlentry/clerkbutton', get_string('clerkbutton', 'local_tlentry'), '', get_string('clerklabel', 'local_tlentry'), PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_tlentry/auth0button', get_string('auth0button', 'local_tlentry'), '', get_string('auth0label', 'local_tlentry'), PARAM_TEXT));

    $settings->add(new admin_setting_heading('local_tlentry/routing', get_string('authentication', 'local_tlentry'), get_string('issuer_desc', 'local_tlentry') . '<br><br>' . get_string('routing_desc', 'local_tlentry')));
    foreach (['google' => 'googleissuer', 'clerk' => 'clerkissuer', 'auth0' => 'auth0issuer'] as $key => $label) {
        $settings->add(new admin_setting_configselect('local_tlentry/' . $key . 'issuer', get_string($label, 'local_tlentry'), get_string('issuer_desc', 'local_tlentry'), 0, \local_tlentry\local\issuer::options()));
        $selectedid = (int)get_config('local_tlentry', $key . 'issuer');
        if ($selectedid > 0 && !\local_tlentry\local\issuer::get_available($selectedid)) {
            $settings->add(new admin_setting_description('local_tlentry/' . $key . 'issuerwarning', '', html_writer::tag('span', get_string('issuerwarning', 'local_tlentry'), ['class' => 'alert alert-warning'])));
        }
    }

    $settings->add(new admin_setting_heading('local_tlentry/carouselheading',get_string('carousel','local_tlentry'),''));
    $settings->add(new admin_setting_configcheckbox('local_tlentry/carouselenabled',get_string('carouselenabled','local_tlentry'),'',0));
    $settings->add(new admin_setting_configstoredfile('local_tlentry/carouselimages',get_string('carouselimages','local_tlentry'),get_string('carouselhelp','local_tlentry'),'carousel',0,['maxfiles'=>-1,'maxbytes'=>10485760,'accepted_types'=>['.jpg','.jpeg','.png','.webp']]));
    $settings->add(new admin_setting_configtextarea('local_tlentry/carouselcaptions',get_string('carouselcaptions','local_tlentry'),get_string('captionformat','local_tlentry'),'',PARAM_TEXT));
    $settings->add(new admin_setting_configcheckbox('local_tlentry/testimonialsenabled',get_string('testimonials','local_tlentry'),get_string('testimonialshelp','local_tlentry'),0));
    $settings->add(new admin_setting_configtextarea('local_tlentry/testimonials',get_string('testimonialtext','local_tlentry'),get_string('testimonialformat','local_tlentry'),'',PARAM_TEXT));
}
